<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Toda la web en obras, con un botón y, si se quiere, con la fecha en que se abre sola. Apagada por defecto.
 * No cambia ningún ajuste ni contenido de WordPress: se decide en cada visita, y se abre con otro clic.
 */

const TEMPORA_SITE_BLUR = 8;

/** Con fecha, se abre sola al llegar. @return array{on:bool,text:string,until:?\DateTimeImmutable,blur:int} */
function tempora_site(): array
{
    $site = tempora_get_settings()['site'] ?? [];
    $site = is_array($site) ? $site : [];

    $until = is_string($site['until'] ?? null) ? \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $site['until'], wp_timezone()) : false;

    return [
        'on' => !empty($site['on']) && ($until === false || $until->getTimestamp() > time()),
        'text' => is_string($site['text'] ?? null) ? $site['text'] : '',
        'until' => $until === false || $until->getTimestamp() <= time() ? null : $until,
        'blur' => min(24, max(0, is_numeric($site['blur'] ?? null) ? (int) $site['blur'] : TEMPORA_SITE_BLUR)),
    ];
}

/** Quien trabaja en la web la ve siempre; los clientes con cuenta, no. */
function tempora_works_here(): bool
{
    return current_user_can('edit_posts');
}

/** Lo que tiene que seguir funcionando: entrar, los robots, los certificados y quien vuelve de pagar. */
function tempora_site_lets_in(): bool
{
    if (is_robots() || is_favicon() || (tempora_has_shop() && isset($_GET['wc-ajax']))) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only decides which page is shown.
        return true;
    }
    if (tempora_has_shop() && is_checkout() && (is_wc_endpoint_url('order-received') || is_wc_endpoint_url('order-pay'))) {
        return true;
    }
    $path = static fn (string $url): string => trailingslashit((string) wp_parse_url($url, PHP_URL_PATH));
    $here = $path(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'] ?? '')));

    // La entrada puede ser una página cualquiera: hay plugins que la cambian de sitio.
    return str_starts_with($here, '/.well-known/') || ($here === $path(wp_login_url()) && $here !== $path(home_url('/')));
}

add_action('template_redirect', static function (): void {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a page, and only to who works on the site.
    $look = isset($_GET['tempora_site']) && tempora_works_here();
    $site = tempora_site();
    if (!$look && !$site['on']) {
        return;
    }
    tempora_do_not_cache();
    if (!$look && (tempora_works_here() || tempora_site_lets_in())) {
        return;
    }

    // 503: «vuelve luego». Los buscadores no borran lo que ya conocen.
    header('Retry-After: ' . ($site['until'] === null ? HOUR_IN_SECONDS : min(HOUR_IN_SECONDS, max(1, $site['until']->getTimestamp() - time()))));
    /* translators: %s: date */
    tempora_works_screen($site['text'] ?: __('We are working on it', 'tempora'), 503, $site['until'], __('Estimated opening: %s', 'tempora'), false);
    exit;
}, PHP_INT_MIN);

/** El contenido tampoco se lee por la API. Lo demás (formularios, avisos de pago) sigue. */
add_filter('rest_request_before_callbacks', static function (mixed $response, mixed $handler, mixed $request): mixed {
    if (!is_wp_error($response) && $request instanceof \WP_REST_Request && tempora_site()['on'] && !tempora_works_here()
        && preg_match('#^/(wp/v2|oembed/1\.0|wc/store(/v\d+)?/products)(/|$)#', $request->get_route()) === 1) {
        return new \WP_Error('tempora_site_closed', __('This site is under construction. Please come back soon.', 'tempora'), ['status' => 503]);
    }

    return $response;
}, 10, 3);

/** Que quien trabaja en ella no se olvide de abrirla. */
add_action('admin_bar_menu', static function (\WP_Admin_Bar $bar): void {
    if (tempora_site()['on'] && tempora_works_here()) {
        $bar->add_node([
            'id' => 'tempora-site',
            'title' => esc_html__('Site under construction: visitors cannot see it', 'tempora'),
            'href' => current_user_can('manage_options') ? admin_url('admin.php?page=tempora') : false,
        ]);
    }
}, 90);

/** La franja de la pantalla de Tempora. Va fuera del formulario de la agenda: no guarda nada más. */
function tempora_site_box(): void
{
    $site = tempora_site();
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="tp-site' . ($site['on'] ? ' is-on' : '') . '">';
    wp_nonce_field('tempora_site');
    // El primer botón es el que pulsa la tecla Intro: que guarde la frase, no que cierre la web.
    echo '<input type="hidden" name="action" value="tempora_site" /><button name="do" value="save" hidden></button><div class="tp-site-main"><p><strong>'
        . esc_html($site['on'] ? __('Your site is under construction', 'tempora') : __('Your site is open', 'tempora')) . '</strong>'
        . esc_html($site['on']
            ? __('Visitors only see the building site. You and whoever writes on the site still see everything.', 'tempora')
            : __('With one click, visitors see an “under construction” page instead of yours. You keep seeing your site.', 'tempora'));
    if (tempora_has_shop()) {
        echo ' ' . esc_html__('While it is closed, nobody new can come in to buy.', 'tempora');
    }
    echo '</p><a href="' . esc_url(add_query_arg('tempora_site', '1', home_url('/'))) . '" target="_blank" rel="noopener">' . esc_html__('See how it looks', 'tempora') . '</a>';
    echo '<button name="do" value="' . ($site['on'] ? 'open' : 'close') . '">' . esc_html($site['on'] ? __('Open the site', 'tempora') : __('Put the whole site under construction', 'tempora')) . '</button></div>';
    echo '<details><summary>' . esc_html__('Opening date, sentence and blur', 'tempora') . '</summary><div class="tp-grid tp-gap"><div class="tp-field"><label for="tp-site-until">' . esc_html__('Opening date', 'tempora') . '</label><input type="datetime-local" id="tp-site-until" name="until" aria-describedby="tp-site-until-help" value="' . esc_attr($site['until']?->format('Y-m-d\TH:i') ?? '') . '" /><p class="tp-help" id="tp-site-until-help">' . esc_html__('Adds the countdown, and the site opens by itself at that time. Leave it empty if you do not know yet.', 'tempora') . '</p></div>';
    echo '<div class="tp-field"><label for="tp-site-text">' . esc_html__('Your own sentence', 'tempora') . '</label><input type="text" id="tp-site-text" name="text" maxlength="120" placeholder="' . esc_attr__('We are working on it', 'tempora') . '" value="' . esc_attr($site['text']) . '" /></div>';
    echo '<div class="tp-field"><label for="tp-site-blur">' . esc_html__('Background blur', 'tempora') . '</label><input type="range" id="tp-site-blur" name="blur" min="0" max="24" aria-describedby="tp-site-blur-help" value="' . esc_attr((string) $site['blur']) . '" /><p class="tp-help" id="tp-site-blur-help">' . esc_html__('All the way to the left, the workers are seen in full detail.', 'tempora') . '</p></div></div>';
    echo '<p class="tp-help">' . esc_html__('Search engines are told to come back later. Do not leave it for weeks: they could start removing your pages.', 'tempora') . '</p><button class="button" name="do" value="save">' . esc_html__('Save these changes', 'tempora') . '</button></details></form>';
}

add_action('admin_post_tempora_site', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'tempora'));
    }
    check_admin_referer('tempora_site');
    $post = static fn (string $key): string => is_string($_POST[$key] ?? null) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    $do = $post('do');
    $until = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $post('until'), wp_timezone());
    $settings = tempora_get_settings();
    $settings['site'] = [
        'on' => $do === 'close' || ($do !== 'open' && tempora_site()['on']),
        'text' => mb_substr($post('text'), 0, 120),
        // Una fecha pasada abriría la web al momento de cerrarla.
        'until' => $until !== false && $until->getTimestamp() > time() ? $until->format('Y-m-d\TH:i') : '',
        'blur' => is_numeric($post('blur')) ? min(24, max(0, (int) $post('blur'))) : TEMPORA_SITE_BLUR,
    ];
    update_option('tempora_settings', $settings);
    tempora_purge_page_cache();
    wp_safe_redirect(admin_url('admin.php?page=tempora&saved=1'));
    exit;
});
