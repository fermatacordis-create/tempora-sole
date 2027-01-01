<?php

declare(strict_types=1);

use Tempora\Site\Agenda;

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Páginas que solo se pueden ver entre sus fechas.
 * No se toca la página: WordPress la sigue teniendo publicada y aquí se decide si se enseña.
 */

/** Páginas que no se pueden cerrar: sin ellas la web o la tienda dejan de funcionar. @return list<int> */
function tempora_fixed_pages(): array
{
    $ids = [(int) get_option('page_for_posts'), (int) get_option('wp_page_for_privacy_policy')];
    if (get_option('show_on_front') === 'page') {
        $ids[] = (int) get_option('page_on_front');
    }
    foreach (['shop', 'cart', 'checkout', 'myaccount', 'terms'] as $page) {
        $ids[] = (int) get_option('woocommerce_' . $page . '_page_id');
    }

    return array_values(array_filter($ids));
}

/**
 * Lo que decide el núcleo para ahora mismo. Se calcula una vez, en «init», antes de cambiar la portada.
 *
 * @return array{rows:array<int, list<array<string, mixed>>>,open:array<int, array<string, mixed>>}
 */
function tempora_pages_now(): array
{
    static $state = null;
    if ($state !== null) {
        return $state;
    }

    $state = ['rows' => [], 'open' => []];
    $settings = tempora_get_settings();
    $fixed = tempora_fixed_pages();
    $rows = [];
    foreach (Agenda::rows($settings) as $row) {
        if ($row['on'] && Agenda::isPage($row) && $row['page'] > 0 && !in_array($row['page'], $fixed, true)) {
            $rows[Agenda::eventId($row)] = $row;
            $state['rows'][$row['page']][] = $row;
        }
    }
    if ($rows === []) {
        return $state;
    }

    try {
        $timezone = tempora_resolve_timezone($settings);
        $bus = new \Tempora\Actions\ActionBus();
        $bus->subscribe($consumer = new \Tempora\Site\ActionConsumer());
        tempora_runtime()->run(
            ['agenda' => array_values($rows), 'bindings_json' => ''] + $settings,
            $timezone,
            new \DateTimeImmutable('now', new \DateTimeZone($timezone)),
            $bus
        );
        foreach ($consumer->messages('page') as $message) {
            $row = $rows[$message->eventId];
            $state['open'][$row['page']] ??= $row;
        }
    } catch (\Throwable) {
        // Ante la duda, cerrada: es peor enseñar una oferta antes de tiempo.
    }

    return $state;
}

/** @return list<int> */
function tempora_closed_pages(): array
{
    $now = tempora_pages_now();

    return array_keys(array_diff_key($now['rows'], $now['open']));
}

/**
 * Por qué está cerrada y hasta cuándo.
 *
 * @return array{row:array<string, mixed>,start:?\DateTimeImmutable,ended:bool}
 */
function tempora_closed_page(int $page): array
{
    $settings = tempora_get_settings();
    $now = new \DateTimeImmutable('now', new \DateTimeZone(tempora_resolve_timezone($settings)));
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $rows = tempora_pages_now()['rows'][$page];
    $found = ['row' => end($rows), 'start' => null, 'ended' => false];
    $recent = false;
    $known = false;

    foreach ($rows as $row) {
        $rule = Agenda::rule($row, $registry);
        if ($rule === null) {
            continue;
        }
        $known = true;
        $recent = $recent || $runtime->between($rule, $now->getTimezone()->getName(), $now->modify('-90 days'), $now) !== [];
        $next = $runtime->next($rule, $now->getTimezone()->getName(), $now);
        if ($next !== null && ($found['start'] === null || $next->start < $found['start'])) {
            $found = ['row' => $row, 'start' => $next->start] + $found;
        }
    }
    // Lo que se repite cada año: recién acabado se dice que ha terminado, no que abre dentro de once meses.
    $found['ended'] = $known && ($found['start'] === null || ($recent && $found['start'] > $now->modify('+90 days')));

    return $found;
}

/** Que ninguna caché guarde la respuesta: la página abre y cierra a su hora. */
/** En los demás sistemas Tempora no abre ni cierra páginas todavía. */
function tempora_has_pages(): bool
{
    return true;
}

function tempora_do_not_cache(): void
{
    defined('DONOTCACHEPAGE') || define('DONOTCACHEPAGE', true); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Name set by the caching plugins.
    do_action('litespeed_control_set_nocache', 'tempora'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Name set by the caching plugins.
    nocache_headers();
}

/** ¿Se oculta en esta petición? En el escritorio, la consola y las tareas programadas se ve todo. */
function tempora_hides_pages(): bool
{
    if (is_admin() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
        return false;
    }

    return !(defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_pages'));
}

add_action('init', static function (): void {
    if (!tempora_hides_pages()) {
        return;
    }

    // Portada de esos días. Los ajustes de WordPress no se tocan.
    foreach (tempora_pages_now()['open'] as $page => $row) {
        if (!$row['home'] || get_post_status($page) !== 'publish') {
            continue;
        }
        $instead = static fn (mixed $value): \Closure => static fn (mixed $own): mixed => defined('REST_REQUEST') && REST_REQUEST ? $own : $value;
        add_filter('pre_option_show_on_front', $instead('page'));
        add_filter('pre_option_page_on_front', $instead($page));
        // WordPress mandaría su dirección a la portada para siempre, y los navegadores lo recuerdan.
        add_filter('redirect_canonical', static fn (mixed $url): mixed => is_page($page) ? false : $url);
        break;
    }
}, 20);

/** Fuera de listas, buscador, mapa del sitio y API. La visita directa la atiende «template_redirect». */
add_action('pre_get_posts', static function (\WP_Query $query): void {
    if (!tempora_hides_pages() || ($query->is_main_query() && $query->is_singular())) {
        return;
    }
    $closed = tempora_closed_pages();
    if ($closed === []) {
        return;
    }

    $only = array_map('intval', (array) $query->get('post__in'));
    if ($only !== []) {
        $query->set('post__in', array_values(array_diff($only, $closed)) ?: [0]);
    } else {
        $query->set('post__not_in', array_merge((array) $query->get('post__not_in'), $closed));
    }
});

add_filter('wpseo_exclude_from_sitemap_by_post_ids', static fn (mixed $ids): array => array_merge((array) $ids, tempora_closed_pages()));

/** Menús clásicos. Lo que colgaba de la página cerrada sube un nivel. */
add_filter('wp_get_nav_menu_items', static function (mixed $items): mixed {
    if (!is_array($items) || !tempora_hides_pages() || tempora_closed_pages() === []) {
        return $items;
    }

    $closed = tempora_closed_pages();
    $urls = array_map(static fn (int $id): string => untrailingslashit((string) get_permalink($id)), $closed);
    $gone = [];
    foreach ($items as $i => $item) {
        if (($item->type === 'post_type' && in_array((int) $item->object_id, $closed, true))
            || ($item->type === 'custom' && in_array(untrailingslashit((string) $item->url), $urls, true))) {
            $gone[(int) $item->ID] = (int) $item->menu_item_parent;
            unset($items[$i]);
        }
    }
    foreach ($items as $item) {
        while (isset($gone[(int) $item->menu_item_parent])) {
            $item->menu_item_parent = (string) $gone[(int) $item->menu_item_parent];
        }
    }

    return array_values($items);
});

/** Menús de bloques. */
add_filter('render_block', static function (mixed $html, mixed $block): mixed {
    return in_array($block['blockName'] ?? '', ['core/navigation-link', 'core/navigation-submenu'], true)
        && ($block['attrs']['kind'] ?? '') !== 'taxonomy'
        && tempora_hides_pages() && in_array((int) ($block['attrs']['id'] ?? 0), tempora_closed_pages(), true) ? '' : $html;
}, 10, 2);

add_filter('rest_request_before_callbacks', static function (mixed $response, mixed $handler, mixed $request): mixed {
    if (!is_wp_error($response) && $request instanceof \WP_REST_Request
        && preg_match('#^/wp/v2/pages/(\d+)#', $request->get_route(), $found) === 1
        && in_array((int) $found[1], tempora_closed_pages(), true) && !current_user_can('edit_post', (int) $found[1])) {
        return new \WP_Error('rest_post_invalid_id', __('This page is not available right now.', 'tempora-sole'), ['status' => 404]);
    }

    return $response;
}, 10, 3);

add_filter('oembed_response_data', static fn (mixed $data, mixed $post): mixed => $post instanceof \WP_Post
    && in_array($post->ID, tempora_closed_pages(), true) && !current_user_can('edit_post', $post->ID) ? false : $data, 99, 2);

add_action('template_redirect', static function (): void {
    $page = is_page() ? get_queried_object_id() : 0;
    $now = tempora_pages_now();
    if (!isset($now['rows'][$page])) {
        return;
    }
    if (isset($now['open'][$page])) {
        // En la portada no: se vacía la caché al empezar y al acabar.
        if (!is_front_page()) {
            tempora_do_not_cache();
        }

        return;
    }

    tempora_do_not_cache();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Shows an editor what everybody else sees.
    if (current_user_can('edit_post', $page) && !isset($_GET['tempora_closed'])) {
        return;
    }

    $closed = tempora_closed_page($page);
    $row = $closed['row'];
    // Si el destino también está cerrado (o es ella misma), se explica en lugar de dar vueltas.
    if ($row['out'] === 'url' && $row['goto'] !== '' && !in_array(url_to_postid($row['goto']), tempora_closed_pages(), true)) {
        // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The administrator can choose an address on another site.
        wp_redirect($row['goto'], 302, 'Tempora');
        exit;
    }
    tempora_render_closed_page($closed);
    exit;
}, 1);

/** @param array{row:array<string, mixed>,start:?\DateTimeImmutable,ended:bool} $closed */
function tempora_render_closed_page(array $closed): void
{
    ['row' => $row, 'start' => $start, 'ended' => $ended] = $closed;
    $title = match (true) {
        $ended => $row['ended'] ?: __('This page has ended', 'tempora-sole'),
        $start !== null => $row['soon'] ?: ($row['works'] ? __('We are working on it', 'tempora-sole') : __('Not open yet', 'tempora-sole')),
        default => __('This page is not available right now', 'tempora-sole'),
    };
    $left = $ended || $start === null ? 0 : $start->getTimestamp() - time();
    if ($row['works'] && $left > 0) {
        /* translators: %s: date */
        tempora_works_screen($title, 404, $start, __('Opens on %s.', 'tempora-sole'), true);

        return;
    }
    tempora_closed_screen($title, $row['outcolor'], $ended && $start === null ? 410 : 404, static function () use ($left, $start): void {
        if ($left > 0) {
            $format = $start->format('Y') === wp_date('Y', null, $start->getTimezone()) ? 'day' : 'date';
            /* translators: %s: date */
            echo '<p>' . esc_html(sprintf(__('Opens on %s.', 'tempora-sole'), wp_date(tempora_format($format), $start->getTimestamp(), $start->getTimezone()))) . '</p>';
            if ($left < 90 * DAY_IN_SECONDS) {
                echo '<div class="tempora-count" role="timer" data-left="' . esc_attr((string) $left) . '" hidden>';
                foreach ([__('days', 'tempora-sole'), __('hours', 'tempora-sole'), __('min', 'tempora-sole'), __('sec', 'tempora-sole')] as $unit) {
                    echo '<span><b></b>' . esc_html($unit) . '</span>';
                }
                // Cuenta desde la hora del servidor; al llegar a cero, la página se abre sola.
                echo '</div><script>(function(){var c=document.querySelector(".tempora-count"),b=c.querySelectorAll("b"),z=performance.now()+c.dataset.left*1000,done;function t(){var s=Math.max(0,Math.ceil((z-performance.now())/1000));[Math.floor(s/86400),Math.floor(s/3600)%24,Math.floor(s/60)%60,s%60].forEach(function(v,i){b[i].textContent=i?("0"+v).slice(-2):v});c.hidden=false;if(!s&&!done){done=1;setTimeout(function(){location.reload()},1500)}}t();setInterval(t,1000)})()</script>';
            }
        }
        echo '<a class="tempora-go" href="' . esc_url(home_url('/')) . '">' . esc_html__('Go to the home page', 'tempora-sole') . '</a>';
    });
}

/** La pantalla de «cerrado»: el nombre de la web, la frase y lo que ponga cada caso. */
function tempora_closed_screen(string $title, string $color, int $status, \Closure $middle): void
{
    $name = (string) get_bloginfo('name');
    $logo = (int) get_theme_mod('custom_logo');

    status_header($status);
    header('Content-Type: text/html; charset=' . get_option('blog_charset'));
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress prepares the language attributes.
    echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr((string) get_option('blog_charset')) . '"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html($title . ' – ' . $name) . '</title>';
    tempora_front_style('tempora-closed');
    wp_styles()->do_items('tempora-closed');
    echo '<style>body{margin:0;background:' . esc_attr($color) . ';color:' . esc_attr(tempora_text_color($color)) . ';font:18px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}'
        . 'main{box-sizing:border-box;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:24px;min-height:100vh;padding:48px 24px;text-align:center}'
        . 'h1{max-width:18ch;margin:0;font-size:clamp(34px,7vw,64px);font-weight:600;line-height:1.1;letter-spacing:-.02em;text-wrap:balance}p{margin:0}'
        . '.site{font-weight:600}.site img{display:block;width:auto;max-width:220px;height:auto;max-height:80px}'
        . '.tempora-count{gap:10px}.tempora-count[hidden]{display:none}.tempora-count span{box-sizing:border-box;min-width:min(88px,20vw);padding:12px 6px 9px;border-radius:12px;font-size:14px}.tempora-count b{font-size:34px}.tempora-go{--tp-bg:' . esc_attr($color) . ';--tp-ink:' . esc_attr(tempora_text_color($color)) . ';padding:10px 24px;font-size:17px}';
    echo '</style></head><body><main>';
    $image = $logo > 0 ? wp_get_attachment_image($logo, 'medium', false, ['alt' => $name]) : '';
    echo '<div class="site">' . ($image !== '' ? wp_kses_post($image) : esc_html($name)) . '</div><h1>' . esc_html($title) . '</h1>';
    $middle();
    echo '</main>';
    echo '</body></html>';
}

/** Las escenas de fondo, con su nombre. @return array<string,string> */
function tempora_works_scenes(): array
{
    return [
        'works' => __('Building site', 'tempora-sole'),
        'office' => __('Office', 'tempora-sole'),
        'clock' => __('Clockwork', 'tempora-sole'),
        'factory' => __('Factory', 'tempora-sole'),
        'sculptor' => __('Sculptor', 'tempora-sole'),
        'chapel' => __('Chapel', 'tempora-sole'),
    ];
}

/**
 * Las frases encendidas, por bloques, con las propias de la web delante.
 *
 * @param list<string> $own
 * @return list<array{l:string,i:list<array{0:string,1:list<string>,2:string}>}>
 */
function tempora_works_say(array $quiet, array $own = []): array
{
    $quiet = array_flip($quiet);
    $groups = [];
    foreach (tempora_works_groups($own) as $group) {
        $items = [];
        foreach ($group['items'] as $item) {
            if (!isset($quiet[$item[0]])) {
                $items[] = [$item[1], $item[2], $item[3]];
            }
        }
        if ($items !== []) {
            // «o»: las de la web; works.js abre con una de ellas y luego saca una cada tres.
            $groups[] = ['l' => $group['label'], 'i' => $items] + ($group['key'] === 'own' ? ['o' => 1] : []);
        }
    }

    return $groups;
}

/**
 * La página «en construcción», para una página con fecha y para toda la web: la escena desenfocada
 * (assets/works*.svg, .css y .js, sin pedir nada más) y, delante, el cartel, la frase, la cuenta atrás si hay fecha
 * y el globo de las frases.
 */
function tempora_works_screen(string $title, int $status, ?\DateTimeImmutable $opens, string $when, bool $home): void
{
    $site = tempora_site();
    $name = (string) get_bloginfo('name');
    $charset = (string) get_option('blog_charset');
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Files that ship with the plugin.
    $file = static fn (string $file): string => (string) file_get_contents(TEMPORA_ROOT . '/adapters/wordpress/assets/' . $file);
    $left = $opens === null ? 0 : $opens->getTimestamp() - time();
    $scenes = array_keys(tempora_works_scenes());
    $scene = $site['scene'] === 'random' ? $scenes[wp_rand(0, count($scenes) - 1)] : $site['scene'];
    $default = $title === __('We are working on it', 'tempora-sole');
    $more = '';
    if ($default && $site['title'] === 'disaster') {
        /* translators: the words between [ and ] are highlighted; keep the brackets */
        $big = __('Disaster [in progress]', 'tempora-sole');
        $title = trim(str_replace(['[', ']'], '', $big));
        $headline = preg_replace('/\[(.+?)\]/u', '<span>$1</span>', esc_html($big)) . '<small>' . esc_html__('Welcome to the building site · come in and do not look too closely', 'tempora-sole') . '</small>';
        $more = __('A miracle. It happened. We will not do it again.', 'tempora-sole');
    } else {
        /* translators: this word is highlighted inside “We are working on it”, so write it exactly as it is there */
        $word = __('working', 'tempora-sole');
        $headline = $default && $word !== '' ? str_replace(esc_html($word), '<span>' . esc_html($word) . '</span>', esc_html($title)) : esc_html($title);
    }
    $drawing = '';
    foreach ($site['picker'] ? $scenes : [$scene] as $one) {
        $svg = $file($one === 'works' ? 'works.svg' : 'works-' . $one . '.svg');
        $drawing .= $one === $scene ? (string) preg_replace('/class="scene-svg"/', 'class="scene-svg active"', $svg, 1) : $svg;
    }

    status_header($status);
    header('Content-Type: text/html; charset=' . $charset);
    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress prepares the language attributes; the drawings and the styles ship with the plugin; the sentence is escaped above.
    echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr($charset) . '"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><meta name="theme-color" content="#07070c"><title>' . esc_html($title . ' – ' . $name) . '</title>'
        . '<style>:root{--blur:' . (int) $site['blur'] . 'px}' . $file('works.css') . '</style></head><body data-scene="' . esc_attr($scene) . '"' . ($site['picker'] ? ' class="has-picker"' : '') . '>'
        . '<div class="scene" id="scene" aria-hidden="true">' . $drawing . '</div><div class="vignette"></div>';
    // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    if ($site['picker']) {
        echo '<nav class="scene-picker" aria-label="' . esc_attr__('Scenes', 'tempora-sole') . '">';
        foreach (tempora_works_scenes() as $key => $label) {
            echo '<button type="button" data-scene="' . esc_attr($key) . '" aria-pressed="' . ($key === $scene ? 'true' : 'false') . '">' . esc_html($label) . '</button>';
        }
        echo '</nav>';
    }
    echo '<p class="live-badge" aria-hidden="true"><span class="rec"></span>' . esc_html__('Live', 'tempora-sole') . '</p>';
    echo '<main class="overlay"><p class="site">' . esc_html($name) . '</p><div class="sign"><div class="sign-inner"><span class="dot"></span>' . esc_html__('Under construction', 'tempora-sole') . '</div></div>'
        . '<h1 id="headline">' . wp_kses($headline, ['span' => [], 'small' => []]) . '</h1>';
    if ($left > 0) {
        echo '<div class="countdown" id="countdown" role="timer" data-left="' . esc_attr((string) $left) . '" data-open="' . esc_attr__('We are open!', 'tempora-sole') . '"' . ($more !== '' ? ' data-more="' . esc_attr($more) . '"' : '') . ' hidden>';
        foreach ([__('days', 'tempora-sole'), __('hours', 'tempora-sole'), __('min', 'tempora-sole'), __('sec', 'tempora-sole')] as $unit) {
            echo '<div class="cell"><b></b><small>' . esc_html($unit) . '</small></div>';
        }
        echo '</div><p class="sub">' . wp_kses(str_replace('%s', '<b>' . esc_html(wp_date(tempora_format('date'), $opens->getTimestamp(), $opens->getTimezone())) . '</b>', esc_html($when)), ['b' => []]) . '</p>';
    } else {
        echo '<p class="sub">' . esc_html__('Please come back soon.', 'tempora-sole') . '</p>';
    }
    $say = $site['say'] ? tempora_works_say($site['quiet'], $site['own']) : [];
    if ($say !== []) {
        // Sin aria-live: una frase nueva cada pocos segundos no se le lee a nadie.
        echo '<p class="ticker" id="ticker" hidden><span class="tag" id="tag"></span><span id="phrase"></span><span class="caret" aria-hidden="true">▌</span></p>';
    }
    if ($home) {
        echo '<a class="home" href="' . esc_url(home_url('/')) . '">' . esc_html__('Go to the home page', 'tempora-sole') . '</a>';
    }
    /* translators: %s: two keys of the keyboard, [ and ] */
    echo '</main><p class="hint" id="hint" aria-hidden="true">' . sprintf(esc_html__('Press %s to adjust the blur', 'tempora-sole'), '<kbd>[</kbd> <kbd>]</kbd>')
        . ($site['picker'] ? ' · ' . esc_html__('Change the scene at the top left', 'tempora-sole') : '') . '</p>'
        . '<button type="button" class="stop" id="stop" hidden data-other="' . esc_attr__('Resume the animation', 'tempora-sole') . '">' . esc_html__('Stop the animation', 'tempora-sole') . '</button>';
    if ($say !== []) {
        wp_print_inline_script_tag((string) wp_json_encode(['g' => $say], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE), ['type' => 'application/json', 'id' => 'tempora-say']);
    }
    /*
     * Esta pantalla no llama a wp_footer: aquí puede pintar lo suyo otro plugin (por ejemplo, el asistente de la web,
     * que escucha «tempora:say» y dice él las frases). Va antes del script de Tempora para que oiga ya la primera.
     */
    do_action('tempora_works_footer', ['phrases' => $say !== [], 'scene' => $scene]);
    wp_print_inline_script_tag($file('works.js'));
    echo '</body></html>';
}

/** Cómo está una página, en una frase. Vacía si Tempora no la lleva. */
function tempora_page_note(int $page): string
{
    $now = tempora_pages_now();
    if (!isset($now['rows'][$page])) {
        return '';
    }
    if (isset($now['open'][$page])) {
        return __('Tempora: open now', 'tempora-sole');
    }
    $closed = tempora_closed_page($page);

    return $closed['start'] === null
        ? __('Tempora: closed', 'tempora-sole')
        /* translators: %s: date */
        : sprintf(__('Tempora: closed until %s', 'tempora-sole'), wp_date(tempora_format('full'), $closed['start']->getTimestamp(), $closed['start']->getTimezone()));
}

add_filter('display_post_states', static function (mixed $states, mixed $post): mixed {
    $note = $post instanceof \WP_Post && $post->post_type === 'page' ? tempora_page_note($post->ID) : '';

    return $note === '' ? $states : (array) $states + ['tempora' => esc_html($note)];
}, 10, 2);

/** Quien puede editarla la ve siempre: que sepa que los demás no. */
add_action('admin_bar_menu', static function (\WP_Admin_Bar $bar): void {
    $page = !is_admin() && is_page() ? get_queried_object_id() : 0;
    if ($page > 0 && in_array($page, tempora_closed_pages(), true)) {
        $bar->add_node([
            'id' => 'tempora-page',
            'title' => esc_html(tempora_page_note($page) . '. ' . __('Visitors cannot see it', 'tempora-sole')),
            'href' => current_user_can('manage_options') ? admin_url('admin.php?page=tempora') : false,
        ]);
    }
}, 90);
