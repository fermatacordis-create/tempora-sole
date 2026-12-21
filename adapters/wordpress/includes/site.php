<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Toda la web en obras, con un botón y sin fechas. Apagada por defecto.
 * No cambia ningún ajuste ni contenido de WordPress: se decide en cada visita, y se abre con otro clic.
 */

const TEMPORA_SITE_COLOR = '#14213d';

/** @return array{on:bool,text:string,color:string} */
function tempora_site(): array
{
    $site = tempora_get_settings()['site'] ?? [];
    $site = is_array($site) ? $site : [];

    return [
        'on' => !empty($site['on']),
        'text' => is_string($site['text'] ?? null) ? $site['text'] : '',
        'color' => sanitize_hex_color(is_string($site['color'] ?? null) ? $site['color'] : '') ?: TEMPORA_SITE_COLOR,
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
    header('Retry-After: ' . HOUR_IN_SECONDS);
    tempora_closed_screen($site['text'] ?: __('We are working on it', 'tempora'), $site['color'], true, 503, static function (): void {
        echo '<p>' . esc_html__('This site is under construction. Please come back soon.', 'tempora') . '</p>';
    });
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
            : __('With one click, visitors see the Minutes at work instead of any page. You keep seeing your site.', 'tempora'));
    if (tempora_has_shop()) {
        echo ' ' . esc_html__('While it is closed, nobody new can come in to buy.', 'tempora');
    }
    echo '</p><a href="' . esc_url(add_query_arg('tempora_site', '1', home_url('/'))) . '" target="_blank" rel="noopener">' . esc_html__('See how it looks', 'tempora') . '</a>';
    echo '<button name="do" value="' . ($site['on'] ? 'open' : 'close') . '">' . esc_html($site['on'] ? __('Open the site', 'tempora') : __('Put the whole site under construction', 'tempora')) . '</button></div>';
    echo '<details><summary>' . esc_html__('Change the sentence and the color', 'tempora') . '</summary><div class="tp-grid tp-gap"><div class="tp-field"><label for="tp-site-text">' . esc_html__('Your own sentence', 'tempora') . '</label><input type="text" id="tp-site-text" name="text" maxlength="120" placeholder="' . esc_attr__('We are working on it', 'tempora') . '" value="' . esc_attr($site['text']) . '" /></div>';
    echo '<div class="tp-field"><label for="tp-site-color">' . esc_html__('Background color', 'tempora') . '</label><input type="color" id="tp-site-color" name="color" value="' . esc_attr($site['color']) . '" /></div></div>';
    echo '<p class="tp-help">' . esc_html__('Search engines are told to come back later. Do not leave it for weeks: they could start removing your pages.', 'tempora') . '</p><button class="button" name="do" value="save">' . esc_html__('Save the sentence and the color', 'tempora') . '</button></details></form>';
}

add_action('admin_post_tempora_site', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'tempora'));
    }
    check_admin_referer('tempora_site');
    $post = static fn (string $key): string => is_string($_POST[$key] ?? null) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    $do = $post('do');
    $color = $post('color');
    $settings = tempora_get_settings();
    $settings['site'] = [
        'on' => $do === 'close' || ($do !== 'open' && tempora_site()['on']),
        'text' => mb_substr($post('text'), 0, 120),
        'color' => (string) (strlen($color) === 7 ? sanitize_hex_color($color) : '') ?: TEMPORA_SITE_COLOR,
    ];
    update_option('tempora_settings', $settings);
    tempora_purge_page_cache();
    wp_safe_redirect(admin_url('admin.php?page=tempora&saved=1'));
    exit;
});
