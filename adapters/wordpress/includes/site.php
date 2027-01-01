<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Toda la web en obras (o solo algunas páginas), con un botón y, si se quiere, con la fecha en que se abre sola.
 * Apagada por defecto. No cambia ningún ajuste ni contenido de WordPress: se decide en cada visita, y se abre con otro clic.
 */

const TEMPORA_SITE_BLUR = 8;

/**
 * Con fecha, se abre sola al llegar.
 * @return array{on:bool,text:string,until:?\DateTimeImmutable,blur:int,scope:string,pages:list<int>,scene:string,picker:bool,title:string,say:bool,quiet:list<string>}
 */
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
        'scope' => ($site['scope'] ?? '') === 'pages' ? 'pages' : 'all',
        'pages' => array_values(array_filter(array_map('intval', is_array($site['pages'] ?? null) ? $site['pages'] : []), static fn (int $id): bool => $id > 0)),
        'scene' => is_string($site['scene'] ?? null) && ($site['scene'] === 'random' || isset(tempora_works_scenes()[$site['scene']])) ? $site['scene'] : 'works',
        'picker' => !array_key_exists('picker', $site) || !empty($site['picker']),
        'title' => ($site['title'] ?? '') === 'disaster' ? 'disaster' : 'working',
        'say' => !array_key_exists('say', $site) || !empty($site['say']),
        'quiet' => is_array($site['quiet'] ?? null) ? array_values(array_filter($site['quiet'], 'is_string')) : TEMPORA_WORKS_QUIET,
        'own' => is_array($site['own'] ?? null) ? tempora_works_own_clean($site['own']) : [],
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
    // Solo algunas páginas: las demás, y los listados, siguen abiertos.
    $here = $site['scope'] === 'all' || (is_singular() && in_array(get_queried_object_id(), $site['pages'], true));
    if (!$look && (!$site['on'] || !$here)) {
        return;
    }
    tempora_do_not_cache();
    if (!$look && (tempora_works_here() || tempora_site_lets_in())) {
        return;
    }

    // 503: «vuelve luego». Los buscadores no borran lo que ya conocen.
    header('Retry-After: ' . ($site['until'] === null ? HOUR_IN_SECONDS : min(HOUR_IN_SECONDS, max(1, $site['until']->getTimestamp() - time()))));
    /* translators: %s: date */
    tempora_works_screen($site['text'] ?: __('We are working on it', 'tempora-sole'), 503, $site['until'], __('Estimated opening: %s', 'tempora-sole'), false);
    exit;
}, PHP_INT_MIN);

/** El contenido tampoco se lee por la API. Lo demás (formularios, avisos de pago) sigue. */
add_filter('rest_request_before_callbacks', static function (mixed $response, mixed $handler, mixed $request): mixed {
    if (!is_wp_error($response) && $request instanceof \WP_REST_Request && tempora_site()['on'] && tempora_site()['scope'] === 'all' && !tempora_works_here()
        && preg_match('#^/(wp/v2|oembed/1\.0|wc/store(/v\d+)?/products)(/|$)#', $request->get_route()) === 1) {
        return new \WP_Error('tempora_site_closed', __('This site is under construction. Please come back soon.', 'tempora-sole'), ['status' => 503]);
    }

    return $response;
}, 10, 3);

/** Que quien trabaja en ella no se olvide de abrirla. */
add_action('admin_bar_menu', static function (\WP_Admin_Bar $bar): void {
    $site = tempora_site();
    if ($site['on'] && tempora_works_here() && ($site['scope'] === 'all' || $site['pages'] !== [])) {
        $bar->add_node([
            'id' => 'tempora-site',
            'title' => $site['scope'] === 'all' ? esc_html__('Site under construction: visitors cannot see it', 'tempora-sole') : esc_html__('Some pages under construction: visitors cannot see them', 'tempora-sole'),
            'href' => current_user_can('manage_options') ? admin_url('admin.php?page=tempora') : false,
        ]);
    }
}, 90);

/** La franja de la pantalla de Tempora. Va fuera del formulario de la agenda: no guarda nada más. */
function tempora_site_box(): void
{
    $site = tempora_site();
    $all = $site['scope'] === 'all';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="tp-site' . ($site['on'] ? ' is-on' : '') . '">';
    wp_nonce_field('tempora_site');
    // El primer botón es el que pulsa la tecla Intro: que guarde la frase, no que cierre la web.
    echo '<input type="hidden" name="action" value="tempora_site" /><button name="do" value="save" hidden></button><div class="tp-site-main"><p><strong>'
        . esc_html($site['on'] ? ($all ? __('Your site is under construction', 'tempora-sole') : __('Some of your pages are under construction', 'tempora-sole')) : __('Your site is open', 'tempora-sole')) . '</strong>'
        . esc_html($site['on']
            ? ($all ? __('Visitors only see the building site. You and whoever writes on the site still see everything.', 'tempora-sole') : __('Visitors see the building site on the pages you chose. You and whoever writes on the site still see everything.', 'tempora-sole'))
            : __('With one click, visitors see an “under construction” page instead of yours. You keep seeing your site.', 'tempora-sole'));
    if (tempora_has_shop() && $all) {
        echo ' ' . esc_html__('While it is closed, nobody new can come in to buy.', 'tempora-sole');
    }
    echo '</p><a href="' . esc_url(add_query_arg('tempora_site', '1', home_url('/'))) . '" target="_blank" rel="noopener">' . esc_html__('See how it looks', 'tempora-sole') . '</a>';
    echo '<button name="do" value="' . ($site['on'] ? 'open' : 'close') . '">' . esc_html($site['on'] ? ($all ? __('Open the site', 'tempora-sole') : __('Open the pages', 'tempora-sole')) : ($all ? __('Put the whole site under construction', 'tempora-sole') : __('Put the chosen pages under construction', 'tempora-sole'))) . '</button></div>';
    echo '<details open><summary>' . esc_html__('Pages, scene, messages, date and blur', 'tempora-sole') . '</summary>';

    echo '<fieldset class="tp-site-scope"><legend>' . esc_html__('What is under construction', 'tempora-sole') . '</legend><label><input type="radio" name="scope" value="all"' . checked($all, true, false) . ' /> ' . esc_html__('The whole site', 'tempora-sole') . '</label>'
        . '<label><input type="radio" name="scope" value="pages"' . checked($all, false, false) . ' /> ' . esc_html__('Only the pages ticked below', 'tempora-sole') . '</label><div class="tp-site-pages">';
    $chosen = array_flip($site['pages']);
    foreach (get_pages(['sort_column' => 'menu_order,post_title', 'number' => 300]) as $page) {
        $depth = count(get_post_ancestors($page));
        echo '<label><input type="checkbox" name="pages[]" value="' . esc_attr((string) $page->ID) . '"' . checked(isset($chosen[$page->ID]), true, false) . ' /> ' . esc_html(str_repeat('— ', $depth) . (get_the_title($page) ?: __('(no title)', 'tempora-sole'))) . '</label>';
    }
    echo '</div><p class="tp-help">' . esc_html__('The other pages, the lists of posts and the shop stay open.', 'tempora-sole') . '</p></fieldset>';

    echo '<div class="tp-grid tp-gap"><div class="tp-field"><label for="tp-site-scene">' . esc_html__('Scene', 'tempora-sole') . '</label><select id="tp-site-scene" name="scene">';
    foreach (tempora_works_scenes() + ['random' => __('A different one on each visit', 'tempora-sole')] as $key => $label) {
        echo '<option value="' . esc_attr($key) . '"' . selected($site['scene'], $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select><label class="tp-check"><input type="checkbox" name="picker" value="1"' . checked($site['picker'], true, false) . ' /> ' . esc_html__('Visitors can change the scene', 'tempora-sole') . '</label></div>';
    echo '<div class="tp-field"><label for="tp-site-title">' . esc_html__('Headline', 'tempora-sole') . '</label><select id="tp-site-title" name="title" aria-describedby="tp-site-title-help">'
        . '<option value="working"' . selected($site['title'], 'working', false) . '>' . esc_html__('We are working on it', 'tempora-sole') . '</option>'
        . '<option value="disaster"' . selected($site['title'], 'disaster', false) . '>' . esc_html(str_replace(['[', ']'], '', __('Disaster [in progress]', 'tempora-sole'))) . '</option></select>'
        . '<p class="tp-help" id="tp-site-title-help">' . esc_html__('Your own sentence, if you write one, goes in its place.', 'tempora-sole') . '</p></div>';
    echo '<div class="tp-field"><label for="tp-site-text">' . esc_html__('Your own sentence', 'tempora-sole') . '</label><input type="text" id="tp-site-text" name="text" maxlength="120" placeholder="' . esc_attr__('We are working on it', 'tempora-sole') . '" value="' . esc_attr($site['text']) . '" /></div>';
    echo '<div class="tp-field"><label for="tp-site-until">' . esc_html__('Opening date', 'tempora-sole') . '</label><input type="datetime-local" id="tp-site-until" name="until" aria-describedby="tp-site-until-help" value="' . esc_attr($site['until']?->format('Y-m-d\TH:i') ?? '') . '" /><p class="tp-help" id="tp-site-until-help">' . esc_html__('Adds the countdown, and the site opens by itself at that time. Leave it empty if you do not know yet.', 'tempora-sole') . '</p></div>';
    echo '<div class="tp-field"><label for="tp-site-blur">' . esc_html__('Background blur', 'tempora-sole') . '</label><input type="range" id="tp-site-blur" name="blur" min="0" max="24" aria-describedby="tp-site-blur-help" value="' . esc_attr((string) $site['blur']) . '" /><p class="tp-help" id="tp-site-blur-help">' . esc_html__('All the way to the left, the drawing is seen in full detail.', 'tempora-sole') . '</p></div></div>';

    $quiet = array_flip($site['quiet']);
    $groups = tempora_works_groups($site['own']);
    $total = 0;
    $lit = 0;
    foreach ($groups as $group) {
        foreach ($group['items'] as $item) {
            ++$total;
            $lit += isset($quiet[$item[0]]) ? 0 : 1;
        }
    }
    $moments = ['start' => __('when someone comes in', 'tempora-sole'), 'reload' => __('only after pressing F5', 'tempora-sole'), 'back' => __('only when someone comes back', 'tempora-sole'), 'mouse' => __('only when the mouse moves', 'tempora-sole')];
    $names = tempora_works_scenes();
    echo '<label class="tp-check"><input type="checkbox" name="say" value="1"' . checked($site['say'], true, false) . ' /> ' . esc_html__('Show messages in a speech bubble', 'tempora-sole') . '</label>';
    echo '<div class="tp-field"><label for="tp-site-own">' . esc_html__('Your own phrases', 'tempora-sole') . '</label><textarea id="tp-site-own" name="own" rows="5" aria-describedby="tp-site-own-help">' . esc_textarea(implode("\n", $site['own'])) . '</textarea><p class="tp-help" id="tp-site-own-help">'
        /* translators: 1: how many phrases, 2: how many characters each */
        . esc_html(sprintf(__('One per line, up to %1$d phrases of up to %2$d characters. One of yours comes right after the welcome, and then one in every three. You can switch them off like the others.', 'tempora-sole'), TEMPORA_WORKS_OWN_MAX, TEMPORA_WORKS_OWN_LENGTH)) . '</p></div>';
    /* translators: 1: messages switched on, 2: all the messages */
    echo '<details class="tp-say"><summary>' . esc_html(sprintf(__('Choose the messages (%1$d of %2$d on)', 'tempora-sole'), $lit, $total)) . '</summary><p class="tp-help">'
        . esc_html__('They take turns, jumping from one block to another. Untick any you do not want. The ones tied to a moment only appear when it really happens. If an assistant on your site listens to the “tempora:say” event, it can say them itself.', 'tempora-sole') . '</p><input type="hidden" name="say_list" value="1" />';
    foreach ($groups as $group) {
        echo '<fieldset class="tp-say-block"><legend><label><input type="checkbox" class="tp-say-all" /> ' . esc_html($group['label']) . '</label></legend>';
        foreach ($group['items'] as $item) {
            $notes = array_filter([$moments[$item[3]] ?? '', implode(', ', array_map(static fn (string $one): string => $names[$one] ?? $one, $item[2]))]);
            echo '<label><input type="checkbox" name="say_on[]" value="' . esc_attr($item[0]) . '"' . checked(!isset($quiet[$item[0]]), true, false) . ' /> ' . esc_html($item[1])
                . ($notes !== [] ? ' <em>(' . esc_html(implode(' · ', $notes)) . ')</em>' : '') . '</label>';
        }
        echo '</fieldset>';
    }
    echo '</details>';
    wp_print_inline_script_tag("document.querySelectorAll('.tp-say-block').forEach((block) => {const all = block.querySelector('.tp-say-all'); const boxes = [...block.querySelectorAll('input[name=\"say_on[]\"]')];"
        . " const sync = () => {const on = boxes.filter((box) => box.checked).length; all.checked = on === boxes.length; all.indeterminate = on > 0 && on < boxes.length;};"
        . " all.addEventListener('change', () => boxes.forEach((box) => { box.checked = all.checked; })); boxes.forEach((box) => box.addEventListener('change', sync)); sync();});");
    echo '<p class="tp-help">' . esc_html__('Search engines are told to come back later. Do not leave it for weeks: they could start removing your pages.', 'tempora-sole') . '</p><button class="button" name="do" value="save">' . esc_html__('Save these changes', 'tempora-sole') . '</button></details></form>';
}

add_action('admin_post_tempora_site', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'tempora-sole'));
    }
    check_admin_referer('tempora_site');
    $post = static fn (string $key): string => is_string($_POST[$key] ?? null) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    $do = $post('do');
    $until = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $post('until'), wp_timezone());
    $settings = tempora_get_settings();
    // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each one is turned into a number or checked against the list below.
    $pages = isset($_POST['pages']) && is_array($_POST['pages']) ? array_map('absint', wp_unslash($_POST['pages'])) : [];
    $on = isset($_POST['say_on']) && is_array($_POST['say_on']) ? array_map('sanitize_key', wp_unslash($_POST['say_on'])) : [];
    // phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $listed = $post('say_list') === '1';
    $before = tempora_site();
    // Las que había en la lista al guardar; una frase propia recién escrita no estaba, y entra encendida.
    $ids = [];
    foreach (tempora_works_groups($before['own']) as $group) {
        $ids = array_merge($ids, array_column($group['items'], 0));
    }
    $own = $listed && is_string($_POST['own'] ?? null) ? tempora_works_own_clean(sanitize_textarea_field(wp_unslash($_POST['own']))) : $before['own'];
    $scene = $post('scene');
    $settings['site'] = [
        'on' => $do === 'close' || ($do !== 'open' && tempora_site()['on']),
        'text' => mb_substr($post('text'), 0, 120),
        // Una fecha pasada abriría la web al momento de cerrarla.
        'until' => $until !== false && $until->getTimestamp() > time() ? $until->format('Y-m-d\TH:i') : '',
        'blur' => is_numeric($post('blur')) ? min(24, max(0, (int) $post('blur'))) : TEMPORA_SITE_BLUR,
        'scope' => $post('scope') === 'pages' ? 'pages' : 'all',
        'pages' => array_values(array_unique(array_filter($pages, static fn (int $id): bool => $id > 0 && get_post_type($id) === 'page'))),
        'scene' => $scene === 'random' || isset(tempora_works_scenes()[$scene]) ? $scene : 'works',
        'picker' => $post('picker') === '1',
        'title' => $post('title') === 'disaster' ? 'disaster' : 'working',
        'say' => $post('say') === '1',
        // Sin la lista (otro formulario), se quedan las que había.
        'quiet' => $listed ? array_values(array_diff($ids, $on)) : $before['quiet'],
        'own' => $own,
    ];
    update_option('tempora_settings', $settings);
    tempora_purge_page_cache();
    wp_safe_redirect(admin_url('admin.php?page=tempora&saved=1#works'));
    exit;
});
