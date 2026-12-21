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
        return new \WP_Error('rest_post_invalid_id', __('This page is not available right now.', 'tempora'), ['status' => 404]);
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
        $ended => $row['ended'] ?: __('This page has ended', 'tempora'),
        $start !== null => $row['soon'] ?: ($row['works'] ? __('We are working on it', 'tempora') : __('Not open yet', 'tempora')),
        default => __('This page is not available right now', 'tempora'),
    };
    $left = $ended || $start === null ? 0 : $start->getTimestamp() - time();
    tempora_closed_screen($title, $row['outcolor'], $row['works'] && $left > 0, $ended && $start === null ? 410 : 404, static function () use ($left, $start): void {
        if ($left > 0) {
            $format = $start->format('Y') === wp_date('Y', null, $start->getTimezone()) ? 'day' : 'date';
            /* translators: %s: date */
            echo '<p>' . esc_html(sprintf(__('Opens on %s.', 'tempora'), wp_date(tempora_format($format), $start->getTimestamp(), $start->getTimezone()))) . '</p>';
            if ($left < 90 * DAY_IN_SECONDS) {
                echo '<div class="tempora-count" role="timer" data-left="' . esc_attr((string) $left) . '" hidden>';
                foreach ([__('days', 'tempora'), __('hours', 'tempora'), __('min', 'tempora'), __('sec', 'tempora')] as $unit) {
                    echo '<span><b></b>' . esc_html($unit) . '</span>';
                }
                // Cuenta desde la hora del servidor; al llegar a cero, la página se abre sola.
                echo '</div><script>(function(){var c=document.querySelector(".tempora-count"),b=c.querySelectorAll("b"),z=performance.now()+c.dataset.left*1000,done;function t(){var s=Math.max(0,Math.ceil((z-performance.now())/1000));[Math.floor(s/86400),Math.floor(s/3600)%24,Math.floor(s/60)%60,s%60].forEach(function(v,i){b[i].textContent=i?("0"+v).slice(-2):v});c.hidden=false;if(!s&&!done){done=1;setTimeout(function(){location.reload()},1500)}}t();setInterval(t,1000)})()</script>';
            }
        }
        echo '<a class="tempora-go" href="' . esc_url(home_url('/')) . '">' . esc_html__('Go to the home page', 'tempora') . '</a>';
    });
}

/** La pantalla de «cerrado»: el nombre de la web, la frase, lo que ponga cada caso y, si se pide, la obra. */
function tempora_closed_screen(string $title, string $color, bool $works, int $status, \Closure $middle): void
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
    if ($works) {
        // La obra va al pie, siempre entera de alto; si no cabe de ancho, se ve el centro. La pausa es una variable porque llega también a las piezas repetidas del dibujo.
        echo 'body{display:flex;flex-direction:column;min-height:100vh;min-height:100svh}main{flex:1;min-height:0;gap:20px;padding:32px 24px 20px}h1{max-width:26ch;font-size:clamp(30px,5vw,54px)}.works{flex:none;overflow:hidden;padding-bottom:48px;background:linear-gradient(to top,#8792ad 50px,transparent 50px);text-align:center}.works svg{display:block;position:relative;left:50%;width:auto;height:clamp(220px,38vh,352px);aspect-ratio:1200/352;overflow:visible;transform:translateX(-50%)}.works.still{--obra:paused}.works button{position:absolute;z-index:1;margin-top:4px;min-height:32px;padding:4px 16px;transform:translateX(-50%);border:0;border-radius:99px;background:#1d2b4d;color:#fff;font:600 14px/1.5 system-ui,sans-serif;cursor:pointer}.works button:focus-visible{outline:3px solid #fff}@media(prefers-reduced-motion:reduce){.works button{display:none}.works{padding-bottom:0}}';
    }
    echo '</style></head><body><main>';
    $image = $logo > 0 ? wp_get_attachment_image($logo, 'medium', false, ['alt' => $name]) : '';
    echo '<div class="site">' . ($image !== '' ? wp_kses_post($image) : esc_html($name)) . '</div><h1>' . esc_html($title) . '</h1>';
    $middle();
    echo '</main>';
    if ($works) {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A drawing that ships with the plugin.
        echo '<div class="works"><div aria-hidden="true">' . file_get_contents(TEMPORA_ROOT . '/adapters/wordpress/assets/works.svg') . '</div>';
        echo '<button type="button" hidden data-other="' . esc_attr__('Resume the animation', 'tempora') . '">' . esc_html__('Stop the animation', 'tempora') . '</button></div>';
        wp_print_inline_script_tag('(function(){var w=document.querySelector(".works"),b=w.querySelector("button");b.hidden=false;b.onclick=function(){var t=b.textContent;w.classList.toggle("still");b.textContent=b.dataset.other;b.dataset.other=t}})()');
    }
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
        return __('Tempora: open now', 'tempora');
    }
    $closed = tempora_closed_page($page);

    return $closed['start'] === null
        ? __('Tempora: closed', 'tempora')
        /* translators: %s: date */
        : sprintf(__('Tempora: closed until %s', 'tempora'), wp_date(tempora_format('full'), $closed['start']->getTimestamp(), $closed['start']->getTimezone()));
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
            'title' => esc_html(tempora_page_note($page) . '. ' . __('Visitors cannot see it', 'tempora')),
            'href' => current_user_can('manage_options') ? admin_url('admin.php?page=tempora') : false,
        ]);
    }
}, 90);
