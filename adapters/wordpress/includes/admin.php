<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/wizard.php';

add_action('admin_menu', static function (): void {
    add_menu_page('Tempora', 'Tempora', 'manage_options', 'tempora', 'tempora_render_admin_page', 'dashicons-clock', 58);
    add_submenu_page('tempora', 'Tempora', __('Agenda', 'tempora'), 'manage_options', 'tempora', 'tempora_render_admin_page');
    add_submenu_page('tempora', __('Asistente de Tempora', 'tempora'), __('Asistente', 'tempora'), 'manage_options', 'tempora-asistente', 'tempora_render_wizard');
});

add_action('admin_enqueue_scripts', static function (string $hook): void {
    $wizard = str_ends_with($hook, '_page_tempora-asistente');
    if ($hook !== 'toplevel_page_tempora' && !$wizard) {
        return;
    }
    if (tempora_has_shop()) {
        // Buscador de productos de WooCommerce.
        wp_enqueue_style('woocommerce_admin_styles');
        wp_enqueue_script('wc-enhanced-select');
    }
    wp_enqueue_style('tempora-front', tempora_asset('front.css'), [], TEMPORA_VERSION);
    wp_enqueue_style('tempora-admin', tempora_asset('admin.css'), ['tempora-front'], TEMPORA_VERSION);
    wp_enqueue_script('tempora-effects', tempora_asset('effects.js'), [], TEMPORA_VERSION, true);
    if (!$wizard) {
        wp_enqueue_script('tempora-hours', tempora_asset('hours.js'), [], TEMPORA_VERSION, true);
        wp_enqueue_script('tempora-admin', tempora_asset('admin.js'), ['tempora-effects'], TEMPORA_VERSION, true);

        return;
    }
    wp_enqueue_script('tempora-wizard', tempora_asset('wizard.js'), ['tempora-effects'], TEMPORA_VERSION, true);
    wp_add_inline_script('tempora-wizard', 'window.TemporaWizard=' . wp_json_encode([
        'none' => __('Elige al menos una', 'tempora'),
        'one' => __('1 elegida', 'tempora'),
        /* translators: %d: number of templates */
        'many' => __('%d elegidas', 'tempora'),
        'order' => __('La fecha «hasta» es anterior a «desde».', 'tempora'),
        'yearly' => __('cada año', 'tempora'),
        'more' => __('Ver más', 'tempora'),
        'empty' => __('No has dejado nada marcado. Vuelve atrás y marca algo.', 'tempora'),
        /* translators: %s: calendar names */
        'packs' => __('Se marcarán estos calendarios, que son los que dan las fechas: %s.', 'tempora'),
        'units' => [__('días', 'tempora'), __('horas', 'tempora'), __('min', 'tempora'), __('seg', 'tempora')],
    ]) . ';', 'before');
});

/** Aviso anual: los calendarios cambian cada año y llegan con las versiones nuevas. */
add_action('admin_notices', static function (): void {
    $screen = get_current_screen();
    if ($screen === null || !in_array($screen->id, ['dashboard', 'plugins', 'toplevel_page_tempora'], true) || !current_user_can('manage_options')) {
        return;
    }

    $settings = tempora_get_settings();
    $now = new \DateTimeImmutable('now', wp_timezone());
    $month = (int) $now->format('n');
    $packs = is_array($settings['packs'] ?? null) ? array_map('strval', $settings['packs']) : [];
    if (($month > 1 && $month < 10) || ($packs === [] && ($settings['agenda'] ?? []) === [])) {
        return;
    }

    $year = \Tempora\CalendarReview::targetYear($now);
    if ((int) get_option('tempora_reviewed_year', 0) >= $year) {
        return;
    }

    $pending = \Tempora\CalendarReview::fromFile(TEMPORA_ROOT . '/data/calendar-review.json')->pending($packs, $year);
    /* translators: %d: year */
    $title = sprintf(__('Calendarios de %d', 'tempora'), $year);
    $text = $pending !== []
        /* translators: %d: year */
        ? sprintf(__('Esta versión de Tempora no trae revisadas las fechas de %d. Actualiza el plugin para recibirlas y repasa después tu agenda.', 'tempora'), $year)
        /* translators: %d: year */
        : sprintf(__('Tempora ya trae revisadas las fechas de %d. Repasa tu agenda: lo que no se repite cada año hay que volver a programarlo.', 'tempora'), $year);

    echo '<div class="notice notice-' . ($pending !== [] ? 'warning' : 'info') . '"><p><strong>' . esc_html($title) . '</strong><br />' . esc_html($text) . '</p>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0 0 12px">';
    wp_nonce_field('tempora_reviewed');
    echo '<input type="hidden" name="action" value="tempora_reviewed" />';
    if ($screen->id !== 'toplevel_page_tempora') {
        echo '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=tempora')) . '">' . esc_html__('Repasar la agenda', 'tempora') . '</a> ';
    }
    echo '<button class="button">' . esc_html__('Ya lo he repasado', 'tempora') . '</button></form></div>';
});

add_action('admin_post_tempora_reviewed', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Sin permiso.', 'tempora'));
    }
    check_admin_referer('tempora_reviewed');
    update_option('tempora_reviewed_year', \Tempora\CalendarReview::targetYear(new \DateTimeImmutable('now', wp_timezone())), false);
    wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=tempora'));
    exit;
});

/** @return array<string, string> */
function tempora_content_names(): array
{
    return [
        'banner' => __('Aviso', 'tempora'),
        'countdown' => __('Cuenta atrás', 'tempora'),
        'popup' => __('Ventana', 'tempora'),
    ];
}

/** Buscador de productos. Sin JavaScript se ven los ya elegidos. @param list<int> $chosen */
function tempora_product_picker(string $name, string $id, array $chosen): void
{
    echo '<select multiple class="wc-product-search" style="width:100%" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '[]" data-placeholder="' . esc_attr__('Escribe el nombre de un producto', 'tempora') . '" data-action="woocommerce_json_search_products">';
    foreach ($chosen as $product) {
        // Con su referencia, como en el buscador: puede haber dos con el mismo nombre.
        $item = tempora_has_shop() ? wc_get_product($product) : null;
        echo '<option value="' . esc_attr((string) $product) . '" selected>' . esc_html($item ? wp_strip_all_tags($item->get_formatted_name()) : '#' . $product) . '</option>';
    }
    echo '</select>';
}

/** @return array<string, string> */
function tempora_commerce_names(): array
{
    return [
        'discount' => __('Descuento', 'tempora'),
        'coupon' => __('Cupón', 'tempora'),
        'label' => __('Etiqueta', 'tempora'),
    ];
}

/** @return array<string, string> */
function tempora_page_names(): array
{
    return ['page' => __('Página con fecha', 'tempora')];
}

/**
 * Páginas que se pueden abrir y cerrar, con las de ahora aunque ya no estén.
 *
 * @return array<int, string>
 */
function tempora_page_options(int $current = 0): array
{
    static $pages = null;
    if ($pages === null) {
        $pages = [];
        $fixed = tempora_fixed_pages();
        foreach (get_pages(['post_status' => ['publish', 'draft', 'pending', 'future', 'private'], 'sort_column' => 'post_title']) ?: [] as $page) {
            if (!in_array($page->ID, $fixed, true)) {
                $title = $page->post_title !== '' ? $page->post_title : '#' . $page->ID;
                /* translators: %s: page title */
                $pages[$page->ID] = $page->post_status === 'publish' ? $title : sprintf(__('%s (sin publicar)', 'tempora'), $title);
            }
        }
    }

    return $pages + ($current > 0 ? [$current => '#' . $current] : []);
}

/** Cómo se llama una línea en la agenda. */
function tempora_row_title(array $row): string
{
    $amount = \Tempora\Adapters\WordPress\Agenda::amountText($row) . ($row['unit'] === 'fixed' && tempora_has_shop() ? ' ' . html_entity_decode(get_woocommerce_currency_symbol()) : '');

    return match (true) {
        /* translators: %s: discount, such as «20 %» */
        $row['what'] === 'discount' => sprintf(__('Descuento del %s', 'tempora'), $amount),
        /* translators: 1: coupon code, 2: discount */
        $row['what'] === 'coupon' => sprintf(__('Cupón %1$s: %2$s', 'tempora'), $row['code'], $amount),
        /* translators: %s: label text */
        $row['what'] === 'label' => sprintf(__('Etiqueta: %s', 'tempora'), $row['tag']),
        /* translators: %s: page title */
        $row['what'] === 'page' => sprintf(__('Página: %s', 'tempora'), $row['page'] > 0 ? (get_the_title($row['page']) ?: '#' . $row['page']) : '—'),
        \Tempora\Adapters\WordPress\Agenda::isEffect($row) || $row['text'] === '' => (tempora_content_names() + tempora_effect_names())[$row['what']],
        default => $row['text'],
    };
}

/**
 * Errores de una línea, también los que solo puede ver WordPress.
 *
 * @return list<string>
 */
function tempora_row_errors(array $row): array
{
    $errors = \Tempora\Adapters\WordPress\Agenda::errors($row);
    // Un cupón guardado en WooCommerce con el mismo código quedaría tapado.
    if ($row['what'] === 'coupon' && $row['code'] !== '' && tempora_has_shop() && wc_get_coupon_id_by_code($row['code']) > 0) {
        $errors[] = 'agenda_code_used';
    }
    if ($row['what'] === 'page' && $row['page'] > 0) {
        if (get_post_type($row['page']) !== 'page') {
            $errors[] = 'agenda_page';
        } elseif (in_array($row['page'], tempora_fixed_pages(), true)) {
            $errors[] = 'agenda_page_fixed';
        } elseif ($row['out'] === 'url' && $row['goto'] !== '' && url_to_postid($row['goto']) === $row['page']) {
            $errors[] = 'agenda_goto_same';
        }
    }

    return $errors;
}

/** @return array<string, string> */
function tempora_effect_names(): array
{
    return [
        'snow' => __('Nieve', 'tempora'),
        'lights' => __('Luces', 'tempora'),
        'fireworks' => __('Fuegos artificiales', 'tempora'),
        'confetti' => __('Confeti', 'tempora'),
        'hearts' => __('Corazones', 'tempora'),
        'petals' => __('Pétalos', 'tempora'),
        'leaves' => __('Hojas', 'tempora'),
        'rain' => __('Lluvia', 'tempora'),
        'lanterns' => __('Farolillos', 'tempora'),
        'lensflare' => __('Destello de sol', 'tempora'),
    ];
}

/** @return array<string, string> */
function tempora_class_names(): array
{
    return [
        'commercial' => __('Comercio', 'tempora'),
        'season' => __('Estaciones', 'tempora'),
        'civic' => __('Festivos por país', 'tempora'),
        'regional' => __('Fiestas y tradiciones', 'tempora'),
        'religious' => __('Religiones', 'tempora'),
        'culture' => __('Culturas', 'tempora'),
        'people' => __('Pueblos originarios', 'tempora'),
    ];
}

function tempora_date(\DateTimeImmutable $date, string $format = 'j M Y'): string
{
    return (string) wp_date($format, $date->getTimestamp(), $date->getTimezone());
}

/**
 * Estado de una línea de la agenda.
 *
 * @return array{state:string,label:string,dates:string}
 */
function tempora_agenda_status(array $row, ?\Tempora\Rules\Rule $rule, ?\Tempora\Resolver\Occurrence $next, \DateTimeImmutable $now): array
{
    $dates = '';
    if ($next !== null) {
        $from = tempora_date($next->start);
        $to = tempora_date($next->end);
        $dates = $from === $to ? $from : $from . ' – ' . $to;
    } elseif ($row['when'] === '' && $row['from'] !== '' && $row['to'] !== '') {
        $from = tempora_date(new \DateTimeImmutable($row['from'], $now->getTimezone()));
        $to = tempora_date(new \DateTimeImmutable($row['to'], $now->getTimezone()));
        $dates = $from === $to ? $from : $from . ' – ' . $to;
    }

    $page = \Tempora\Adapters\WordPress\Agenda::isPage($row) ? (get_post_status($row['page']) ?: 'gone') : '';

    return match (true) {
        !$row['on'] && $page === 'publish' => ['state' => 'off', 'label' => __('Apagado: se ve siempre', 'tempora'), 'dates' => $dates],
        !$row['on'] => ['state' => 'off', 'label' => __('Apagado', 'tempora'), 'dates' => $dates],
        \Tempora\Adapters\WordPress\Agenda::isCommerce($row) && !tempora_has_shop() => ['state' => 'error', 'label' => __('Necesita WooCommerce', 'tempora'), 'dates' => $dates],
        in_array($page, ['gone', 'trash'], true) => ['state' => 'error', 'label' => __('La página ya no existe', 'tempora'), 'dates' => $dates],
        $rule === null => ['state' => 'error', 'label' => __('Falta su calendario', 'tempora'), 'dates' => __('Márcalo en la pestaña Calendarios', 'tempora')],
        $next === null => ['state' => 'done', 'label' => __('Terminado', 'tempora'), 'dates' => $dates],
        !in_array($page, ['', 'publish'], true) => ['state' => 'error', 'label' => __('Falta publicar la página', 'tempora'), 'dates' => $dates],
        $next->contains($now) => ['state' => 'live', 'label' => __('Activo ahora', 'tempora'), 'dates' => $dates],
        default => ['state' => 'next', 'label' => __('Programado', 'tempora'), 'dates' => $dates],
    };
}

/** Entre dos fechas o un día del calendario. Con $margins, también cuántos días antes y después. */
function tempora_render_dates(string $name, string $id, array $row, array $events, bool $margins): void
{
    $input = static function (string $key, string $text, string $type, string $extra = '') use ($name, $id, $row): void {
        echo '<div class="tp-field tp-field-' . esc_attr($key) . '"><label for="' . esc_attr($id . '-' . $key) . '">' . esc_html($text) . '</label><input id="' . esc_attr($id . '-' . $key) . '" type="' . esc_attr($type) . '" name="' . esc_attr($name . '[' . $key . ']') . '" value="' . esc_attr((string) $row[$key]) . '" ' . $extra . ' /></div>';
    };

    echo '<div class="tp-grid"><div class="tp-field tp-field-when"><label for="' . esc_attr($id . '-when') . '">' . esc_html__('Fechas', 'tempora') . '</label>';
    echo '<select id="' . esc_attr($id . '-when') . '" name="' . esc_attr($name . '[when]') . '"><option value="">' . esc_html__('Entre dos fechas que elijo', 'tempora') . '</option>';
    $known = $row['when'] === '';
    foreach ($events as $group => $list) {
        echo '<optgroup label="' . esc_attr($group) . '">';
        foreach ($list as $eventId => $text) {
            $known = $known || $row['when'] === (string) $eventId;
            echo '<option value="' . esc_attr((string) $eventId) . '"' . selected($row['when'], (string) $eventId, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</optgroup>';
    }
    if (!$known) {
        echo '<option value="' . esc_attr($row['when']) . '" selected>' . esc_html($row['when']) . '</option>';
    }
    echo '</select>';
    if ($events === []) {
        echo '<p class="tp-help">' . esc_html__('Marca un calendario en su pestaña y guarda: aquí saldrán sus días, como Navidad o Black Friday.', 'tempora') . '</p>';
    }
    echo '</div>';
    $input('from', __('Desde', 'tempora'), 'date');
    $input('to', __('Hasta, incluido', 'tempora'), 'date');
    echo '<div class="tp-field tp-field-yearly"><label class="tp-check"><input type="checkbox" name="' . esc_attr($name . '[yearly]') . '" value="1"' . checked($row['yearly'], true, false) . ' /> ' . esc_html__('Repetir cada año', 'tempora') . '</label></div>';
    if ($margins) {
        $input('before', __('Empezar días antes', 'tempora'), 'number', 'min="0" max="90"');
        $input('after', __('Seguir días después', 'tempora'), 'number', 'min="0" max="90"');
    }
    echo '</div>';
}

/**
 * Formulario de una línea.
 *
 * @param list<string> $errors
 * @param array<string, array<string, string>> $events calendario => [event_id => nombre]
 * @param array<string, array<string, mixed>> $campaigns
 */
function tempora_render_fields(int $i, array $row, array $errors, array $events, bool $new, array $campaigns = []): void
{
    $name = static fn (string $key): string => esc_attr('tempora_agenda[' . $i . '][' . $key . ']');
    $id = static fn (string $key): string => esc_attr('tp-' . $i . '-' . $key);
    $label = static function (string $key, string $text) use ($id): void {
        echo '<label for="' . $id($key) . '">' . esc_html($text) . '</label>';
    };
    $input = static function (string $key, string $text, string $type, string $extra = '') use ($name, $id, $row, $label): void {
        echo '<div class="tp-field tp-field-' . esc_attr($key) . '">';
        $label($key, $text);
        echo '<input id="' . $id($key) . '" type="' . esc_attr($type) . '" name="' . $name($key) . '" value="' . esc_attr((string) $row[$key]) . '" ' . $extra . ' /></div>';
    };
    // Al añadir a una campaña no hay nada elegido: si no se toca, no se añade nada.
    $choose = $new && $row['camp'] !== '';
    $radio = static function (string $key, string $value, string $html, string $class) use ($name, $row, $choose): void {
        $on = $key === 'own' ? $row['own'] === ($value === '1') : $row[$key] === $value;
        echo '<label class="' . esc_attr($class) . '"><input type="radio" name="' . $name($key) . '" value="' . esc_attr($value) . '"' . checked($on && !($choose && $key === 'what'), true, false) . ' />' . $html . '</label>';
    };
    $check = static function (string $key, string $text, bool $on) use ($name): void {
        echo '<label class="tp-check"><input type="checkbox" name="' . $name($key) . '" value="1"' . checked($on, true, false) . ' /> ' . esc_html($text) . '</label>';
    };

    echo '<input type="hidden" name="' . $name('id') . '" value="' . esc_attr($row['id']) . '" /><input type="hidden" name="' . $name('tpl') . '" value="' . esc_attr($row['tpl']) . '" />';
    foreach ($errors as $code) {
        echo '<p class="tp-error">' . esc_html(tempora_error_text(['code' => $code, 'item' => ''])) . '</p>';
    }

    echo '<fieldset><legend>' . esc_html__('Qué pasa', 'tempora') . '</legend><div class="tp-tiles">';
    foreach (tempora_content_names() as $value => $text) {
        $radio('what', $value, '<span class="tp-mock tp-mock-' . esc_attr($value) . '" aria-hidden="true"><i></i></span><span>' . esc_html($text) . '</span>', 'tp-tile');
    }
    foreach (tempora_effect_names() as $value => $text) {
        $radio('what', $value, '<canvas data-effect="' . esc_attr($value) . '" aria-hidden="true"></canvas><span>' . esc_html($text) . '</span>', 'tp-tile tp-tile-effect');
    }
    // Una línea ya creada no se convierte en descuento por un clic: los precios solo se ofrecen al añadir.
    $commerce = \Tempora\Adapters\WordPress\Agenda::isCommerce($row) || ($new && tempora_has_shop());
    foreach ($commerce ? tempora_commerce_names() : [] as $value => $text) {
        $radio('what', $value, '<span class="tp-mock tp-mock-' . esc_attr($value) . '" aria-hidden="true"><i></i></span><span>' . esc_html($text) . '</span>', 'tp-tile tp-tile-commerce');
    }
    // Igual con las páginas: convertir un aviso en página la escondería sin querer.
    $page = \Tempora\Adapters\WordPress\Agenda::isPage($row) || $new;
    foreach ($page ? tempora_page_names() : [] as $value => $text) {
        $radio('what', $value, '<span class="tp-mock tp-mock-' . esc_attr($value) . '" aria-hidden="true"><i></i></span><span>' . esc_html($text) . '</span>', 'tp-tile tp-tile-page');
    }
    echo '</div></fieldset>';

    echo '<fieldset><legend>' . esc_html__('Cuándo', 'tempora') . '</legend>';
    if ($row['camp'] !== '') {
        echo '<div class="tp-choice tp-own">';
        $radio('own', '', '<span>' . esc_html__('Las fechas de la campaña', 'tempora') . '</span>', 'tp-pill');
        $radio('own', '1', '<span>' . esc_html__('Otras fechas', 'tempora') . '</span>', 'tp-pill');
        echo '</div>';
    }
    tempora_render_dates('tempora_agenda[' . $i . ']', 'tp-' . $i, $row, $events, true);
    echo '<input type="hidden" name="' . $name('shut') . '" value="0" /><div class="tp-for-content tp-gap">';
    $check('shut', __('Esos días estoy cerrado (para la pestaña Horario)', 'tempora'), $row['shut']);
    echo '</div></fieldset>';

    echo '<fieldset class="tp-for-content"><legend>' . esc_html__('Qué dice', 'tempora') . '</legend><div class="tp-grid">';
    $input('text', __('Texto', 'tempora'), 'text', 'maxlength="200" placeholder="' . esc_attr__('Rebajas de otoño: hasta un 30 %', 'tempora') . '"');
    $input('detail', __('Explicación', 'tempora'), 'text', 'maxlength="400"');
    $input('url', __('Enlace, si quieres', 'tempora'), 'text', 'placeholder="/rebajas/"');
    $input('link', __('Texto del botón', 'tempora'), 'text', 'maxlength="40" placeholder="' . esc_attr__('Ver más', 'tempora') . '"');
    $input('color', __('Color', 'tempora'), 'color');
    echo '<div class="tp-field tp-field-look"><span class="tp-label">' . esc_html__('Dónde sale', 'tempora') . '</span><div class="tp-choice">';
    $radio('look', 'bar', '<span>' . esc_html__('Barra arriba', 'tempora') . '</span>', 'tp-pill');
    $radio('look', 'card', '<span>' . esc_html__('Tarjeta en la esquina', 'tempora') . '</span>', 'tp-pill');
    echo '</div></div></div><p class="tp-label">' . esc_html__('Así se verá', 'tempora') . '</p><div class="tp-preview" aria-hidden="true"></div></fieldset>';

    if ($commerce) {
        echo '<fieldset class="tp-for-money"><legend>' . esc_html__('Cuánto se descuenta', 'tempora') . '</legend><div class="tp-grid">';
        echo '<div class="tp-only-coupon">';
        $input('code', __('Código', 'tempora'), 'text', 'maxlength="30" placeholder="GRACIAS10" autocomplete="off"');
        echo '</div>';
        $input('amount', __('Descuento', 'tempora'), 'text', 'inputmode="decimal" maxlength="9" placeholder="10"');
        echo '<div class="tp-field tp-only-coupon"><span class="tp-label">' . esc_html__('En', 'tempora') . '</span><div class="tp-choice">';
        $radio('unit', 'percent', '<span>%</span>', 'tp-pill');
        $radio('unit', 'fixed', '<span>' . esc_html(tempora_has_shop() ? html_entity_decode(get_woocommerce_currency_symbol()) : '€') . '</span>', 'tp-pill');
        echo '</div></div><div class="tp-only-coupon">';
        $input('min', __('Compra mínima, si quieres', 'tempora'), 'text', 'inputmode="decimal" maxlength="9"');
        echo '</div>';
        foreach (tempora_limit_names() as $key => $text) {
            $input($key, $text, 'number', 'min="1" max="9999999" placeholder="' . esc_attr__('Sin límite', 'tempora') . '"');
        }
        echo '</div><p class="tp-help">' . esc_html__('Cada pedido cuenta como una compra; si se cancela, queda sitio para otra. Al cliente se le reconoce por su cuenta o por su correo. Si lo repites cada año, la cuenta empieza de cero.', 'tempora') . '</p>';
        echo '<div class="tp-only-coupon tp-gap">';
        $check('nosale', __('No vale para productos que ya están rebajados', 'tempora'), $row['nosale']);
        echo '</div><div class="tp-only-discount tp-gap">';
        $check('show', __('Con límite de compras, enseñar en la ficha del producto cuántas quedan', 'tempora'), $row['show']);
        echo '</div><p class="tp-help tp-only-discount">' . esc_html__('El precio nuevo sale en la tienda con el anterior tachado. No se cambia ningún producto: al acabar o al agotarse, todo vuelve a su precio. Si un producto ya está rebajado, se queda el precio más bajo; no se suman.', 'tempora') . '</p>';
        echo '<p class="tp-help tp-only-discount">' . esc_html__('En la Unión Europea, el precio tachado debe ser el más bajo de los 30 días anteriores. Revísalo si has hecho otra rebaja hace poco.', 'tempora') . '</p></fieldset>';

        echo '<fieldset class="tp-for-label"><legend>' . esc_html__('Qué pone la etiqueta', 'tempora') . '</legend><div class="tp-grid">';
        $input('tag', __('Texto corto', 'tempora'), 'text', 'maxlength="20" placeholder="' . esc_attr__('Novedad', 'tempora') . '"');
        $input('tagcolor', __('Color', 'tempora'), 'color');
        echo '</div><p class="tp-help">' . esc_html__('Sale sobre la foto en la tienda y junto al nombre en la ficha.', 'tempora') . '</p></fieldset>';

        echo '<fieldset class="tp-for-commerce"><legend>' . esc_html__('En qué productos', 'tempora') . '</legend><div class="tp-grid"><div class="tp-field tp-field-products">';
        $label('products', __('Estos productos', 'tempora'));
        tempora_product_picker('tempora_agenda[' . $i . '][products]', 'tp-' . $i . '-products', $row['products']);
        echo '</div>';
        $terms = tempora_has_shop() ? get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'id=>name']) : [];
        echo '<div class="tp-field tp-field-cats">';
        $label('cats', __('Y todos los de estas categorías', 'tempora'));
        echo '<select multiple size="4" id="' . $id('cats') . '" name="' . $name('cats') . '[]">';
        foreach ((is_array($terms) ? $terms : []) + array_combine($row['cats'], array_map(static fn (int $c): string => '#' . $c, $row['cats'])) as $term => $text) {
            echo '<option value="' . esc_attr((string) $term) . '"' . selected(in_array($term, $row['cats'], true), true, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select><p class="tp-help">' . esc_html__('Con Ctrl o Cmd marcas varias.', 'tempora') . '</p></div></div><p class="tp-help tp-not-label">' . esc_html__('Sin elegir nada, vale para toda la tienda.', 'tempora') . '</p></fieldset>';
    }

    if ($page) {
        echo '<fieldset class="tp-for-page"><legend>' . esc_html__('Qué página', 'tempora') . '</legend><div class="tp-grid"><div class="tp-field tp-field-page">';
        $label('page', __('Se abre y se cierra sola en sus fechas', 'tempora'));
        echo '<select id="' . $id('page') . '" name="' . $name('page') . '"><option value="">' . esc_html__('Elige una página', 'tempora') . '</option>';
        foreach (tempora_page_options($row['page']) as $value => $text) {
            echo '<option value="' . esc_attr((string) $value) . '"' . selected($row['page'], $value, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select><p class="tp-help">' . esc_html__('Escríbela y publícala en WordPress como cualquier otra. Antes y después de sus fechas solo la ve quien puede editarla.', 'tempora') . ' <a href="' . esc_url($row['page'] > 0 ? (string) get_edit_post_link($row['page']) : admin_url('post-new.php?post_type=page')) . '">' . esc_html($row['page'] > 0 ? __('Editar la página', 'tempora') : __('Crear una página', 'tempora')) . '</a></p></div></div><div class="tp-gap">';
        $check('home', __('Ponerla también como portada esos días', 'tempora'), $row['home']);
        echo '</div></fieldset><fieldset class="tp-for-page"><legend>' . esc_html__('Si alguien entra antes o después', 'tempora') . '</legend><div class="tp-choice">';
        $radio('out', 'message', '<span>' . esc_html__('Explicarle que no está abierta', 'tempora') . '</span>', 'tp-pill');
        $radio('out', 'url', '<span>' . esc_html__('Llevarle a otra dirección', 'tempora') . '</span>', 'tp-pill');
        echo '</div><div class="tp-grid tp-gap tp-only-message">';
        $input('soon', __('Antes de abrir', 'tempora'), 'text', 'maxlength="200" placeholder="' . esc_attr__('Todavía no está abierta', 'tempora') . '"');
        $input('ended', __('Cuando ha terminado', 'tempora'), 'text', 'maxlength="200" placeholder="' . esc_attr__('Esta página ya ha terminado', 'tempora') . '"');
        $input('outcolor', __('Color de fondo', 'tempora'), 'color');
        echo '</div><p class="tp-help tp-only-message">' . esc_html__('Antes de abrir se añaden solos el día en que abre y una cuenta atrás.', 'tempora') . '</p><div class="tp-grid tp-gap tp-only-goto">';
        $input('goto', __('Dirección', 'tempora'), 'text', 'placeholder="/ofertas/"');
        echo '</div></fieldset>';
    }

    echo '<fieldset class="tp-for-effect"><legend>' . esc_html__('Cuánto dura en pantalla', 'tempora') . '</legend><div class="tp-choice">';
    $radio('mode', 'micro', '<span>' . esc_html__('Un momento: 3 segundos, una vez por visita', 'tempora') . '</span>', 'tp-pill');
    $radio('mode', 'persistent', '<span>' . esc_html__('Todo el rato, con botón para pararlo', 'tempora') . '</span>', 'tp-pill');
    echo '</div></fieldset>';

    echo '<input type="hidden" name="' . $name('was') . '" value="' . esc_attr($row['camp']) . '" />';
    if ($new || $campaigns === []) {
        echo '<input type="hidden" name="' . $name('camp') . '" value="' . esc_attr($row['camp']) . '" />';
    } else {
        echo '<div class="tp-field tp-field-camp"><label for="' . $id('camp') . '">' . esc_html__('Campaña', 'tempora') . '</label><select id="' . $id('camp') . '" name="' . $name('camp') . '"><option value="">' . esc_html__('Ninguna: va por su cuenta', 'tempora') . '</option>';
        foreach ($campaigns as $campaign) {
            echo '<option value="' . esc_attr($campaign['id']) . '"' . selected($row['camp'], $campaign['id'], false) . '>' . esc_html($campaign['name']) . '</option>';
        }
        echo '</select></div>';
    }
    echo '<div class="tp-foot">';
    $check('on', __('Encendido', 'tempora'), $row['on']);
    if (!$new) {
        $check('delete', __('Borrar al guardar', 'tempora'), false);
    }
    echo '</div>';
}

/** Una línea de la agenda, plegada. */
function tempora_render_item(int $i, array $item, array $agendaErrors, array $events, array $campaigns): void
{
    $bad = isset($agendaErrors[$i]);
    $thumb = \Tempora\Adapters\WordPress\Agenda::isEffect($item['row'])
        ? '<canvas class="tp-thumb" data-effect="' . esc_attr($item['row']['what']) . '" aria-hidden="true"></canvas>'
        : '<span class="tp-thumb tp-mock tp-mock-' . esc_attr($item['row']['what']) . '" style="--c:' . esc_attr($item['color']) . '" aria-hidden="true"><i></i></span>';
    echo '<details class="tp-item"' . ($bad ? ' open' : '') . '><summary>' . $thumb . '<span class="tp-name"><strong>' . esc_html($item['title']) . '</strong><small>'
        . esc_html(implode(' · ', array_unique(array_filter([$item['kind'] === $item['title'] ? '' : $item['kind'], $item['when'], $item['status']['dates'], $item['uses']])))) . '</small></span><span class="tp-state is-' . esc_attr($bad ? 'error' : $item['status']['state']) . '">'
        . esc_html($bad ? __('Por corregir', 'tempora') : $item['status']['label']) . '</span></summary><div class="tp-body" data-fill="' . esc_attr((string) wp_json_encode((object) array_diff_key($item['tokens'], ['left_id' => '']))) . '">';
    tempora_render_fields($i, $item['row'], $agendaErrors[$i] ?? [], $events, false, $campaigns);
    echo '</div></details>';
}

/** Nombre, fechas y encendido de una campaña. */
function tempora_render_campaign_fields(array $campaign, array $errors, array $events, bool $new): void
{
    $name = 'tempora_campaigns[' . $campaign['id'] . ']';
    $id = 'tc-' . $campaign['id'];
    echo '<input type="hidden" name="' . esc_attr($name . '[id]') . '" value="' . esc_attr($campaign['id']) . '" />';
    foreach ($errors as $code) {
        echo '<p class="tp-error">' . esc_html(tempora_error_text(['code' => $code, 'item' => ''])) . '</p>';
    }
    echo '<div class="tp-field tp-field-name"><label for="' . esc_attr($id . '-name') . '">' . esc_html__('Nombre, solo para ti', 'tempora') . '</label><input type="text" maxlength="60" id="' . esc_attr($id . '-name') . '" name="' . esc_attr($name . '[name]') . '" value="' . esc_attr($campaign['name']) . '" placeholder="' . esc_attr__('Lanzamiento de primavera', 'tempora') . '" /></div>';
    tempora_render_dates($name, $id, $campaign, $events, false);
    echo '<div class="tp-foot"><label class="tp-check"><input type="checkbox" name="' . esc_attr($name . '[on]') . '" value="1"' . checked($campaign['on'], true, false) . ' /> ' . esc_html__('Encendida', 'tempora') . '</label>';
    if (!$new) {
        echo '<label class="tp-check"><input type="checkbox" name="' . esc_attr($name . '[delete]') . '" value="1" /> ' . esc_html__('Borrar la campaña, con todo lo que lleva', 'tempora') . '</label>';
    } else {
        echo '<p class="tp-help">' . esc_html__('Guarda y podrás ir añadiendo lo que lleva dentro.', 'tempora') . '</p>';
    }
    echo '</div>';
}

function tempora_render_campaign(array $entry, array $agendaErrors, array $errors, array $events, array $campaigns, int $next): void
{
    $campaign = $entry['campaign'];
    $bad = $errors !== [] || array_intersect_key($agendaErrors, $entry['items']) !== [];
    /* translators: %d: number of things in the campaign */
    $many = sprintf(_n('%d cosa', '%d cosas', count($entry['items']), 'tempora'), count($entry['items']));
    echo '<details class="tp-item tp-campaign" data-camp="' . esc_attr($campaign['id']) . '"' . ($bad ? ' open' : '') . '><summary><span class="tp-thumb tp-stack" aria-hidden="true"><i></i><i></i><i></i></span><span class="tp-name"><strong>' . esc_html($campaign['name']) . '</strong><small>'
        . esc_html(implode(' · ', array_filter([__('Campaña', 'tempora'), $entry['status']['dates'], $many]))) . '</small></span><span class="tp-state is-' . esc_attr($bad ? 'error' : $entry['status']['state']) . '">' . esc_html($bad ? __('Por corregir', 'tempora') : $entry['status']['label']) . '</span></summary><div class="tp-camp-body">';
    tempora_render_campaign_fields($campaign, $errors, $events, false);

    echo '<div class="tp-order"><h3>' . esc_html__('Qué pasa, en este orden', 'tempora') . '</h3>';
    if ($entry['items'] !== []) {
        echo '<a class="button" target="_blank" href="' . esc_url(add_query_arg('tempora_ver', $campaign['id'], home_url('/'))) . '">' . esc_html__('Ver en la web', 'tempora') . '</a>';
    }
    echo '</div><p class="tp-help">' . esc_html__('Lo que va después de un efecto breve espera a que acabe, y lo que va después de una ventana, a que se cierre. Los descuentos, cupones, etiquetas y páginas valen desde el principio. «Ver en la web» enseña lo último que has guardado, solo a ti, aunque no sea su fecha.', 'tempora') . '</p>';
    echo '<ol class="tp-pieces">';
    foreach ($entry['items'] as $i => $item) {
        echo '<li>';
        tempora_render_item($i, $item, $agendaErrors, $events, $campaigns);
        echo '<span class="tp-move" hidden><button type="button" data-move="-1" aria-label="' . esc_attr(sprintf(/* translators: %s: item */ __('Subir: %s', 'tempora'), $item['title'])) . '">↑</button><button type="button" data-move="1" aria-label="' . esc_attr(sprintf(/* translators: %s: item */ __('Bajar: %s', 'tempora'), $item['title'])) . '">↓</button></span></li>';
    }
    echo '</ol><details class="tp-item tp-new"><summary><span class="tp-plus" aria-hidden="true">+</span><span class="tp-name"><strong>' . esc_html__('Añadir a esta campaña', 'tempora') . '</strong></span></summary><div class="tp-body">';
    tempora_render_fields($next, \Tempora\Adapters\WordPress\Agenda::normalize(['on' => '1', 'mode' => 'micro', 'nosale' => '1', 'camp' => $campaign['id'], 'when' => $campaign['when']]), [], $events, true);
    echo '</div></details><p class="tp-help">' . esc_html__('En los textos puedes escribir {descuento}, {codigo}, {compras} (para cuántas es la oferta) y {quedan}: se cambian solos por los de esta campaña. {vuelta} es el día siguiente al último. Si la oferta se agota, sus carteles dejan de salir.', 'tempora') . '</p></div></details>';
}

function tempora_render_admin_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings = tempora_get_settings();
    $hemisphere = (string) ($settings['hemisphere'] ?? '');
    $country = (string) ($settings['country'] ?? '');
    $enabled = is_array($settings['packs'] ?? null) ? $settings['packs'] : [];
    $packs = tempora_packs();
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $timezone = tempora_resolve_timezone($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));

    $catalogue = [];
    $events = [];
    $names = [];
    foreach ($packs->available() as $pack) {
        $info = $packs->describe($pack, get_locale(), $hemisphere);
        $catalogue[$info['class']][] = $info;
        if (in_array($pack, $enabled, true)) {
            $events[$info['title']] = $info['events'];
            $names += $info['events'];
        }
    }
    $own = array_diff_key($registry, $names);
    if ($own !== []) {
        $events[__('Eventos propios', 'tempora')] = array_combine(array_keys($own), array_map('strval', array_keys($own)));
        $names += $events[__('Eventos propios', 'tempora')];
    }

    // Lo rechazado se vuelve a enseñar para corregirlo, no se pierde.
    $draftKey = 'tempora_draft_' . get_current_user_id();
    $draft = get_transient($draftKey);
    $draft = is_array($draft) ? $draft : [];
    delete_transient($draftKey);
    $field = static fn (string $key): string => (string) ($draft['values'][$key] ?? $settings[$key] ?? '');
    $agendaErrors = $draft['agenda_errors'] ?? [];

    // Doce meses desde el primero de este.
    $from = $now->modify('first day of this month')->setTime(0, 0);
    $to = $from->modify('+12 months');
    $length = $to->getTimestamp() - $from->getTimestamp();
    $place = static fn (int $at): float => round(max(0, min(100, ($at - $from->getTimestamp()) / $length * 100)), 2);

    $items = [];
    $live = 0;
    $titles = tempora_content_names() + tempora_effect_names() + tempora_commerce_names() + tempora_page_names();
    $source = isset($draft['agenda']) ? $draft : $settings;
    $campaigns = \Tempora\Adapters\WordPress\Agenda::campaigns($source);
    $plain = \Tempora\Adapters\WordPress\Agenda::plain($source);
    $effective = \Tempora\Adapters\WordPress\Agenda::rows($source);
    $soldout = tempora_soldout_campaigns($effective);
    foreach ($effective as $i => $row) {
        $rule = \Tempora\Adapters\WordPress\Agenda::rule($row, $registry);
        $next = $rule === null ? null : $runtime->next($rule, $timezone, $now);
        $status = tempora_agenda_status($row, $rule, $next, $now);
        $uses = '';
        if (in_array($row['what'], ['coupon', 'discount'], true) && tempora_has_shop()) {
            $used = tempora_uses(\Tempora\Adapters\WordPress\Agenda::useKey($row, $next?->start));
            $uses = $row['max'] === ''
                /* translators: %d: number of uses */
                ? sprintf(_n('%d compra', '%d compras', $used, 'tempora'), $used)
                /* translators: 1: number of uses, 2: limit */
                : sprintf(__('%1$d de %2$d compras', 'tempora'), $used, (int) $row['max']);
            if ($status['state'] === 'live' && $row['max'] !== '' && $used >= (int) $row['max']) {
                $status = ['state' => 'done', 'label' => __('Agotado', 'tempora')] + $status;
            }
        }
        $effect = \Tempora\Adapters\WordPress\Agenda::isEffect($row);
        // Los carteles de una oferta agotada ya no salen.
        if ($status['state'] === 'live' && in_array($row['camp'], $soldout, true) && ($effect || in_array($row['what'], \Tempora\Adapters\WordPress\ActionConsumer::CONTENT, true))) {
            $status = ['state' => 'done', 'label' => __('Agotado', 'tempora')] + $status;
        }
        $live += $status['state'] === 'live' ? 1 : 0;
        $items[] = [
            'row' => $plain[$i], 'status' => $status, 'tokens' => tempora_tokens($row, $effective, $next?->end), 'kind' => $titles[$row['what']],
            'title' => tempora_fill(tempora_row_title($row), tempora_tokens($row, $effective, $next?->end)), 'uses' => $uses,
            'when' => $row['when'] === '' ? '' : ($names[$row['when']] ?? $row['when']),
            'color' => match (true) {
                $effect => '#f2a541',
                \Tempora\Adapters\WordPress\Agenda::isCommerce($row) => '#2f9e69',
                \Tempora\Adapters\WordPress\Agenda::isPage($row) => '#4a86e8',
                default => $row['color'],
            },
            'spans' => $rule === null || !$row['on'] ? [] : $runtime->between($rule, $timezone, $from, $to),
            'order' => [(int) array_search($status['state'], ['error', 'live', 'next', 'off', 'done'], true), $next === null ? 0 : $next->start->getTimestamp()],
        ];
    }
    // Cada campaña es una sola cosa, con sus líneas dentro y en su orden.
    $entries = [];
    $campErrors = $draft['camp_errors'] ?? [];
    foreach ($items as $i => $item) {
        if (!isset($campaigns[$item['row']['camp']])) {
            $entries[] = ['items' => [$i => $item]] + $item;
        }
    }
    foreach ($campaigns as $id => $campaign) {
        $inside = array_filter($items, static fn (array $item): bool => $item['row']['camp'] === $id);
        $base = \Tempora\Adapters\WordPress\Agenda::normalize($campaign + ['text' => $campaign['name']]);
        $rule = \Tempora\Adapters\WordPress\Agenda::rule($base, $registry);
        $status = tempora_agenda_status($base, $rule, $rule === null ? null : $runtime->next($rule, $timezone, $now), $now);
        $orders = array_column($inside, 'order');
        sort($orders);
        if ($campaign['on']) {
            $first = array_values(array_filter($inside, static fn (array $item): bool => $item['order'] === ($orders[0] ?? null)))[0] ?? null;
            $status = ($first === null ? ['state' => 'error', 'label' => __('No tiene nada dentro', 'tempora')] : ['state' => $first['status']['state'], 'label' => $first['status']['label']]) + $status;
        }
        $spans = array_merge(...array_column($inside, 'spans'));
        usort($spans, static fn ($a, $b): int => $a->start <=> $b->start);
        $merged = [];
        foreach ($spans as $span) {
            $last = end($merged);
            if ($last !== false && $span->start->getTimestamp() <= $last->end->getTimestamp() + 1) {
                $merged[key($merged)] = new \Tempora\Resolver\Occurrence($last->start, max($last->end, $span->end), $last->timezone, $last->source);
            } else {
                $merged[] = $span;
            }
        }
        $entries[] = ['campaign' => $campaign, 'items' => $inside, 'title' => $campaign['name'], 'status' => $status, 'spans' => $merged, 'color' => '#e86a92', 'order' => isset($campErrors[$id]) ? [0, 0] : ($orders[0] ?? [0, 0])];
    }
    // Primero lo que pide atención y lo activo; después, por fecha.
    usort($entries, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

    echo '<div class="wrap tp">';
    echo '<h1 class="screen-reader-text">Tempora</h1><hr class="wp-header-end" />';
    if ($agendaErrors !== [] || $campErrors !== []) {
        echo '<div class="notice notice-error"><p>' . esc_html__('La agenda no se ha guardado: corrige lo marcado en rojo.', 'tempora') . '</p></div>';
    }
    if (isset($draft['hours'])) {
        echo '<div class="notice notice-error"><p>' . esc_html__('El horario no se ha guardado: corrige lo marcado en rojo en su pestaña.', 'tempora') . '</p></div>';
    }
    foreach ($draft['errors'] ?? [] as $error) {
        echo '<div class="notice notice-error"><p>' . esc_html(tempora_error_text($error)) . '</p></div>';
    }
    if (isset($_GET['saved']) && $draft === []) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Guardado.', 'tempora') . '</p></div>';
    }
    if (isset($_GET['added'])) {
        $added = max(1, (int) $_GET['added']);
        /* translators: %d: number of agenda items */
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(sprintf(_n('Añadido %d elemento a tu agenda.', 'Añadidos %d elementos a tu agenda.', $added, 'tempora'), $added)) . '</p></div>';
    }
    $freedKey = 'tempora_freed_' . get_current_user_id();
    foreach ((array) (get_transient($freedKey) ?: []) as $freed) {
        /* translators: %s: page title */
        echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(__('«%s» ya no depende de Tempora: ahora la puede ver todo el mundo. Si no quieres, pásala a borrador.', 'tempora'), get_the_title((int) $freed))) . ' <a href="' . esc_url((string) get_edit_post_link((int) $freed)) . '">' . esc_html__('Editar la página', 'tempora') . '</a></p></div>';
    }
    delete_transient($freedKey);
    if (isset($_GET['cut'])) {
        echo '<div class="notice notice-error"><p>' . esc_html__('No se ha guardado nada: tu servidor no admite un formulario tan grande. Pide a tu alojamiento que suba «max_input_vars», o borra de la agenda lo que ya ha terminado.', 'tempora') . '</p></div>';
    }
    $unknown = \Tempora\Adapters\WordPress\SettingsValidator::unknownEvents((string) ($settings['bindings_json'] ?? ''), array_map('strval', array_keys($registry)));
    foreach ($unknown as $eventId) {
        /* translators: %s: event name */
        echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(__('El enlace con «%s» no hará nada: ese evento no existe o su calendario no está marcado.', 'tempora'), $eventId)) . '</p></div>';
    }

    // Cabecera: el año a la vista.
    echo '<header class="tp-year"><div class="tp-year-head"><p class="tp-brand">Tempora</p><p class="tp-today">' . esc_html(tempora_date($now, 'l, j \d\e F')) . '<br /><strong>'
        /* translators: %d: number of active items */
        . esc_html($live === 0 ? __('Hoy no hay nada activo', 'tempora') : sprintf(_n('%d cosa activa ahora', '%d cosas activas ahora', $live, 'tempora'), $live)) . '</strong></p></div>';
    echo '<div class="tp-strip"><div class="tp-months" aria-hidden="true">';
    for ($m = $from; $m < $to; $m = $m->modify('+1 month')) {
        echo '<span style="width:' . esc_attr((string) round((int) $m->format('t') * 86400 / $length * 100, 2)) . '%">' . esc_html(tempora_date($m, $m->format('n') === '1' ? 'M Y' : 'M')) . '</span>';
    }
    echo '</div><div class="tp-lanes">';
    $empty = true;
    foreach ($entries as $item) {
        if ($item['spans'] === []) {
            continue;
        }
        $empty = false;
        echo '<div class="tp-lane">';
        foreach ($item['spans'] as $span) {
            $left = $place($span->start->getTimestamp());
            $width = max(0.6, $place($span->end->getTimestamp()) - $left);
            $dates = tempora_date($span->start, 'j M') . ' – ' . tempora_date($span->end, 'j M');
            echo '<span class="tp-bar' . ($left + $width > 70 ? ' is-right' : '') . '" style="left:' . esc_attr((string) $left) . '%;width:' . esc_attr((string) $width) . '%;--c:' . esc_attr($item['color']) . '" title="' . esc_attr($item['title'] . ', ' . $dates) . '"><em>' . esc_html($item['title']) . '</em></span>';
        }
        echo '</div>';
    }
    if ($empty) {
        echo '<p class="tp-empty">' . esc_html__('Aquí verás tu año. Añade algo a la agenda y aparecerá en su fecha.', 'tempora') . '</p>';
    }
    echo '<div class="tp-days">';
    foreach ($registry as $eventId => $rule) {
        foreach ($runtime->between($rule, $timezone, $from, $to) as $span) {
            $label = ($names[$eventId] ?? (string) $eventId) . ', ' . tempora_date($span->start, 'j M');
            echo '<i style="left:' . esc_attr((string) $place($span->start->getTimestamp())) . '%" title="' . esc_attr($label) . '"></i>';
        }
    }
    echo '</div><span class="tp-now" style="left:' . esc_attr((string) $place($now->getTimestamp())) . '%"></span></div></div></header>';

    echo '<nav class="tp-tabs" role="tablist" aria-label="Tempora">';
    foreach (['agenda' => __('Agenda', 'tempora'), 'hours' => __('Horario', 'tempora'), 'calendars' => __('Calendarios', 'tempora'), 'settings' => __('Ajustes', 'tempora')] as $tab => $text) {
        echo '<button type="button" role="tab" id="tp-tab-' . esc_attr($tab) . '" aria-controls="tp-' . esc_attr($tab) . '" aria-selected="false">' . esc_html($text);
        if ($tab === 'calendars' && $enabled !== []) {
            echo ' <span class="tp-badge">' . count($enabled) . '</span>';
        }
        echo '</button>';
    }
    echo '</nav>';

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('tempora_save_settings', 'tempora_nonce');
    echo '<input type="hidden" name="action" value="tempora_save_settings" />';

    // Agenda.
    echo '<section class="tp-panel" id="tp-agenda" role="tabpanel" aria-labelledby="tp-tab-agenda">';
    echo '<div class="tp-start"><p><strong>' . esc_html($items === [] ? __('Empieza con el asistente', 'tempora') : __('Añade fechas con el asistente', 'tempora')) . '</strong>' . esc_html__('Plantillas listas para Navidad, Black Friday, cambios de temporada, vacaciones y más.', 'tempora') . '</p><a href="' . esc_url(tempora_wizard_url()) . '">' . esc_html__('Abrir el asistente', 'tempora') . '</a></div>';
    foreach ($entries as $entry) {
        if (isset($entry['campaign'])) {
            tempora_render_campaign($entry, $agendaErrors, $campErrors[$entry['campaign']['id']] ?? [], $events, $campaigns, count($items) + 1 + (int) array_search($entry['campaign']['id'], array_keys($campaigns), true));
            continue;
        }
        tempora_render_item((int) array_key_first($entry['items']), $entry, $agendaErrors, $events, $campaigns);
    }
    echo '<details class="tp-item tp-new"><summary><span class="tp-plus" aria-hidden="true">+</span><span class="tp-name"><strong>' . esc_html__('Añadir a la agenda', 'tempora') . '</strong><small>' . esc_html(tempora_has_shop() ? __('Un aviso, una cuenta atrás, una ventana, un efecto, una página, un descuento, un cupón o una etiqueta', 'tempora') : __('Un aviso, una cuenta atrás, una ventana, un efecto o una página', 'tempora')) . '</small></span></summary><div class="tp-body">';
    tempora_render_fields(count($items), \Tempora\Adapters\WordPress\Agenda::normalize(['on' => '1', 'mode' => 'micro', 'nosale' => '1']), [], $events, true);
    echo '</div></details>';
    $blank = \Tempora\Adapters\WordPress\Agenda::campaign(['on' => '1']);
    echo '<details class="tp-item tp-new tp-campaign" data-camp="' . esc_attr($blank['id']) . '"><summary><span class="tp-plus" aria-hidden="true">+</span><span class="tp-name"><strong>' . esc_html__('Nueva campaña', 'tempora') . '</strong><small>' . esc_html__('Varias cosas con las mismas fechas que salen en orden: confeti, después el cartel, después una barra', 'tempora') . '</small></span></summary><div class="tp-camp-body">';
    tempora_render_campaign_fields($blank, [], $events, true);
    echo '</div></details></section>';

    // Horario.
    echo '<section class="tp-panel" id="tp-hours" role="tabpanel" aria-labelledby="tp-tab-hours">';
    tempora_render_hours_tab($draft['hours'] ?? tempora_hours($settings), $draft['hours_errors'] ?? [], $settings, isset($draft['hours']));
    echo '</section>';

    // Calendarios.
    echo '<section class="tp-panel" id="tp-calendars" role="tabpanel" aria-labelledby="tp-tab-calendars"><p class="tp-lead">' . esc_html__('Marca los que representan a tu público. Ninguno se activa solo, y marcar uno no pone nada en la web: solo te deja elegir sus días en la agenda.', 'tempora') . '</p>';
    $suggested = tempora_suggested_pack($settings);
    foreach (tempora_class_names() as $class => $className) {
        if (!isset($catalogue[$class])) {
            continue;
        }
        echo '<h2>' . esc_html($className) . '</h2><div class="tp-cards">';
        foreach ($catalogue[$class] as $info) {
            $on = in_array($info['id'], $enabled, true);
            $dates = [];
            foreach ($packs->load($info['id']) as $eventId => $rule) {
                $next = $runtime->next($rule, $timezone, $now);
                if ($next !== null) {
                    $dates[] = [$next->start->getTimestamp(), $info['events'][$eventId], $next];
                }
            }
            sort($dates);
            echo '<div class="tp-card"><label class="tp-card-head"><input type="checkbox" name="tempora_packs[]" value="' . esc_attr($info['id']) . '"' . checked($on, true, false) . ' /><span><strong>' . esc_html($info['title']) . '</strong>';
            if ($info['id'] === $suggested && !$on) {
                echo '<em>' . esc_html__('Sugerido para tu país o idioma', 'tempora') . '</em>';
            }
            if ($dates !== []) {
                [, $text, $first] = $dates[0];
                echo '<small>' . esc_html($first->contains($now)
                    /* translators: 1: event name, 2: end date */
                    ? sprintf(__('Ahora: %1$s, hasta el %2$s', 'tempora'), $text, tempora_date($first->end, 'j M'))
                    /* translators: 1: event name, 2: date */
                    : sprintf(__('Próximo: %1$s, %2$s', 'tempora'), $text, tempora_date($first->start, 'j M'))) . '</small>';
            }
            /* translators: %d: number of dates */
            echo '</span></label><details><summary>' . esc_html(sprintf(_n('Ver %d fecha', 'Ver %d fechas', count($dates), 'tempora'), count($dates))) . '</summary><ul>';
            foreach ($dates as [, $text, $o]) {
                $a = tempora_date($o->start);
                $b = tempora_date($o->end);
                echo '<li><span>' . esc_html($text) . '</span><span>' . esc_html($a === $b ? $a : tempora_date($o->start, 'j M') . ' – ' . $b) . '</span></li>';
            }
            echo '</ul>' . ($info['note'] !== '' ? '<p class="tp-help">' . esc_html($info['note']) . '</p>' : '') . '</details></div>';
        }
        echo '</div>';
    }
    echo '</section>';

    // Ajustes.
    echo '<section class="tp-panel" id="tp-settings" role="tabpanel" aria-labelledby="tp-tab-settings"><div class="tp-box"><div class="tp-grid">';
    echo '<div class="tp-field"><label for="tempora_timezone">' . esc_html__('Zona horaria', 'tempora') . '</label><input type="text" id="tempora_timezone" name="tempora_timezone" list="tp-zones" value="' . esc_attr($field('timezone')) . '" placeholder="' . esc_attr(wp_timezone_string()) . '" /><datalist id="tp-zones">';
    foreach (\DateTimeZone::listIdentifiers() as $zone) {
        echo '<option value="' . esc_attr($zone) . '"></option>';
    }
    echo '</datalist><p class="tp-help">' . esc_html__('Vacía, usa la de WordPress.', 'tempora') . '</p></div>';
    $selects = [
        'hemisphere' => [__('Hemisferio', 'tempora'), $hemisphere, ['' => __('Sin definir', 'tempora'), 'north' => __('Norte', 'tempora'), 'south' => __('Sur', 'tempora')], __('Pone nombre a las estaciones.', 'tempora')],
        'country' => [__('País', 'tempora'), $country, ['' => __('Sin definir', 'tempora')] + tempora_countries(), __('Solo para sugerirte un calendario.', 'tempora')],
    ];
    foreach ($selects as $key => [$text, $current, $options, $help]) {
        echo '<div class="tp-field"><label for="tempora_' . esc_attr($key) . '">' . esc_html($text) . '</label><select id="tempora_' . esc_attr($key) . '" name="tempora_' . esc_attr($key) . '">';
        foreach ($options as $value => $option) {
            echo '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($option) . '</option>';
        }
        echo '</select><p class="tp-help">' . esc_html($help) . '</p></div>';
    }
    echo '</div></div>';

    $advanced = $unknown !== [] || isset($draft['values']['events_json']) || isset($draft['values']['bindings_json']);
    echo '<details class="tp-box tp-advanced"' . ($advanced ? ' open' : '') . '><summary>' . esc_html__('Para desarrolladores: eventos y enlaces en JSON', 'tempora') . '</summary>';
    echo '<div class="tp-field"><label for="tempora_events">' . esc_html__('Eventos propios', 'tempora') . '</label><textarea id="tempora_events" name="tempora_events" rows="4">' . esc_textarea($field('events_json')) . '</textarea><p class="tp-help"><code>{"aniversario": {"type": "fixed", "month": 6, "day": 24}}</code></p></div>';
    echo '<div class="tp-field"><label for="tempora_bindings">' . esc_html__('Enlaces evento -> acción', 'tempora') . '</label><textarea id="tempora_bindings" name="tempora_bindings" rows="4">' . esc_textarea($field('bindings_json')) . '</textarea><p class="tp-help"><code>[{"event_id": "aniversario", "action": "effect.snow", "mode": "persistent", "duration_ms": 0}]</code></p></div>';
    if ($names !== []) {
        echo '<p class="tp-label">event_id</p><p class="tp-ids">';
        foreach ($names as $eventId => $text) {
            echo '<code title="' . esc_attr($text) . '">' . esc_html((string) $eventId) . '</code> ';
        }
        echo '</p>';
    }
    echo '</details></section>';

    echo '<div class="tp-save"><button class="button button-primary button-hero">' . esc_html__('Guardar', 'tempora') . '</button></div><input type="hidden" name="tempora_end" value="1" /></form>';
    tempora_render_foot();
    echo '</div>';
}

/** @return array<string, string> */
function tempora_limit_names(): array
{
    return ['max' => __('Límite de compras', 'tempora'), 'each' => __('Límite por cliente', 'tempora')];
}

/** Firma del plugin, al pie de sus pantallas. En la web del cliente no sale. */
function tempora_render_foot(): void
{
    echo '<p class="tp-sign">Tempora <span aria-hidden="true">SOLΞ</span><span class="screen-reader-text">SOLE</span> ' . esc_html(TEMPORA_VERSION) . ' · Made in Menorca. · <a href="https://www.gnu.org/licenses/gpl-2.0.html" target="_blank" rel="noopener">' . esc_html__('Código abierto (GPL)', 'tempora') . '</a></p>';
}

/** País informado o, si falta, el del idioma del sitio. Solo sugiere: no marca casillas. */
function tempora_suggested_pack(array $settings): string
{
    $country = (string) ($settings['country'] ?? '');
    if ($country === '') {
        $country = substr(get_locale(), 3, 2);
    }

    return ['ES' => 'civic-es', 'MX' => 'civic-mx', 'FR' => 'civic-fr', 'DE' => 'civic-de', 'US' => 'civic-us', 'CN' => 'civic-cn', 'JP' => 'civic-jp'][$country] ?? '';
}

/** @param array{code:string,item:string} $error */
function tempora_error_text(array $error): string
{
    return match ($error['code']) {
        'timezone_invalid' => __('La zona horaria no existe. Ejemplo: Europe/Madrid. No se ha cambiado.', 'tempora'),
        'json_invalid' => __('El texto no es JSON válido: revisa comas, comillas y llaves. No se ha guardado.', 'tempora'),
        /* translators: %s: event name */
        'event_invalid' => sprintf(__('El evento «%s» no tiene una fecha posible. No se han guardado los eventos propios.', 'tempora'), $error['item']),
        /* translators: %s: link position */
        'binding_invalid' => sprintf(__('El enlace «%s» está incompleto: necesita event_id, action, mode y duration_ms. No se han guardado los enlaces.', 'tempora'), $error['item']),
        'agenda_dates' => __('Pon una fecha «desde» y otra «hasta», o elige una fecha del calendario.', 'tempora'),
        'agenda_order' => __('La fecha «hasta» es anterior a «desde».', 'tempora'),
        'agenda_long' => __('No puede durar un año o más.', 'tempora'),
        'agenda_text' => __('Escribe el texto del aviso.', 'tempora'),
        'agenda_amount' => __('Escribe cuánto se descuenta: un número mayor que 0 y, en porcentaje, hasta 90.', 'tempora'),
        'agenda_tag' => __('Escribe el texto de la etiqueta.', 'tempora'),
        'agenda_products' => __('Elige en qué productos o categorías.', 'tempora'),
        'agenda_code' => __('El código del cupón lleva de 3 a 30 letras, números o guiones, sin espacios.', 'tempora'),
        'hours_empty' => __('Pon las horas de algún día antes de enseñarlo en la web.', 'tempora'),
        'hours_half' => __('Falta una hora: pon a qué hora abres y a qué hora cierras.', 'tempora'),
        'hours_overlap' => __('El segundo turno tiene que empezar cuando ya ha acabado el primero, y el primero no puede pasar de medianoche.', 'tempora'),
        'hours_date' => __('Pon el día de ese horario.', 'tempora'),
        'hours_whatsapp' => __('Escribe el número con el prefijo del país. Ejemplo: +34 600 000 000.', 'tempora'),
        'hours_mail' => __('Ese correo no parece correcto.', 'tempora'),
        'hours_url' => __('La dirección debe empezar por https:// o por /.', 'tempora'),
        'campaign_name' => __('Ponle un nombre a la campaña.', 'tempora'),
        'agenda_tokens' => __('El texto usa algo entre llaves que esta campaña no tiene. {descuento} necesita un descuento o un cupón; {codigo}, un cupón; {compras} y {quedan}, uno con límite de compras.', 'tempora'),
        'agenda_code_used' => __('Ya tienes en WooCommerce un cupón con ese código. Usa otro.', 'tempora'),
        'agenda_page' => __('Elige la página que se abre y se cierra.', 'tempora'),
        'agenda_page_fixed' => __('Esa página no se puede cerrar: es la portada, la del blog, la de privacidad o una de la tienda. Elige otra.', 'tempora'),
        'agenda_goto' => __('Escribe a qué dirección llevar a quien entre antes o después. Empieza por https:// o por /.', 'tempora'),
        'agenda_goto_same' => __('No puedes llevar a la gente a la misma página que está cerrada. Pon otra dirección.', 'tempora'),
        'agenda_url' => __('El enlace debe empezar por https:// o por /.', 'tempora'),
        default => __('Hay un dato que no se ha podido guardar.', 'tempora'),
    };
}

/** PHP corta en silencio los formularios con demasiados campos: si falta el último, no se guarda nada. */
function tempora_require_whole_form(): void
{
    if (!isset($_POST['tempora_end'])) {
        wp_safe_redirect(admin_url('admin.php?page=tempora&cut=1'));
        exit;
    }
}

add_action('admin_post_tempora_save_settings', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Sin permiso.', 'tempora'));
    }

    check_admin_referer('tempora_save_settings', 'tempora_nonce');
    tempora_require_whole_form();

    $post = static fn (string $key): string => is_string($_POST[$key] ?? null)
        ? sanitize_textarea_field(wp_unslash($_POST[$key]))
        : '';

    $settings = tempora_get_settings();
    $settings['hemisphere'] = in_array($post('tempora_hemisphere'), ['north', 'south'], true) ? $post('tempora_hemisphere') : '';
    $settings['country'] = isset(tempora_countries()[$post('tempora_country')]) ? $post('tempora_country') : '';
    $settings['packs'] = array_values(array_intersect(
        tempora_packs()->available(),
        array_filter((array) wp_unslash($_POST['tempora_packs'] ?? []), 'is_string')
    ));

    $timezone = trim($post('tempora_timezone'));
    $timezoneOk = $timezone === '' || tempora_valid_timezone($timezone);
    $checks = [
        'timezone' => [$timezone, $timezoneOk ? [] : [['code' => 'timezone_invalid', 'item' => '']]],
        'events_json' => [$post('tempora_events'), \Tempora\Adapters\WordPress\SettingsValidator::events($post('tempora_events'))],
        'bindings_json' => [$post('tempora_bindings'), \Tempora\Adapters\WordPress\SettingsValidator::bindings($post('tempora_bindings'))],
    ];

    $campaigns = [];
    $campErrors = [];
    $gone = [];
    foreach ((array) wp_unslash($_POST['tempora_campaigns'] ?? []) as $raw) {
        if (!is_array($raw)) {
            continue;
        }
        $campaign = \Tempora\Adapters\WordPress\Agenda::campaign(array_map(static fn (mixed $v): string => is_string($v) ? sanitize_text_field($v) : '', $raw));
        if (!empty($raw['delete'])) {
            $gone[] = $campaign['id'];
        } elseif ($campaign['name'] . $campaign['when'] . $campaign['from'] . $campaign['to'] !== '') {
            $campaign['name'] = wp_html_excerpt($campaign['name'], 60);
            $campaigns[$campaign['id']] = $campaign;
            $errors = [...($campaign['name'] === '' ? ['campaign_name'] : []), ...\Tempora\Adapters\WordPress\Agenda::dateErrors($campaign)];
            if ($errors !== []) {
                $campErrors[$campaign['id']] = $errors;
            }
        }
    }

    $rows = [];
    $rowErrors = [];
    foreach ((array) wp_unslash($_POST['tempora_agenda'] ?? []) as $raw) {
        // Sin «what» es el hueco para añadir a una campaña, sin usar.
        if (!is_array($raw) || !empty($raw['delete']) || !isset($raw['what']) || in_array($raw['camp'] ?? '', $gone, true)) {
            continue;
        }
        $row = \Tempora\Adapters\WordPress\Agenda::normalize(array_map(
            static fn (mixed $v): string|array => is_string($v) ? sanitize_text_field($v) : (is_array($v) ? array_map('absint', array_filter($v, 'is_scalar')) : ''),
            $raw
        ));
        // sanitize_text_field borraría los «%20» de una dirección.
        $row['url'] = is_string($raw['url'] ?? null) ? trim(wp_strip_all_tags($raw['url'])) : '';
        $row['goto'] = is_string($raw['goto'] ?? null) ? trim(wp_strip_all_tags($raw['goto'])) : '';
        if (!isset($campaigns[$row['camp']])) {
            $row['camp'] = '';
        } else {
            // Al entrar en una campaña toma sus fechas; si sale, se queda con ellas.
            $row['own'] = $row['own'] && $row['camp'] === ($raw['was'] ?? '');
            $row = \Tempora\Adapters\WordPress\Agenda::follow($row, $campaigns[$row['camp']]);
        }
        if ($row['camp'] === '' && \Tempora\Adapters\WordPress\Agenda::isBlank($row)) {
            continue;
        }
        $row['text'] = wp_html_excerpt($row['text'], 200);
        $row['link'] = wp_html_excerpt($row['link'], 40);
        $row['detail'] = wp_html_excerpt($row['detail'], 400);
        $row['tag'] = wp_html_excerpt($row['tag'], 20);
        $row['soon'] = wp_html_excerpt($row['soon'], 200);
        $row['ended'] = wp_html_excerpt($row['ended'], 200);
        // Si la campaña no tiene fechas, se dice una vez, en la campaña.
        $errors = array_values(array_diff(tempora_row_errors($row), $row['own'] ? [] : ($campErrors[$row['camp']] ?? [])));
        if ($errors !== []) {
            $rowErrors[count($rows)] = $errors;
        }
        $rows[] = $row;
    }

    foreach (tempora_token_errors($rows) as $i) {
        $rowErrors[$i][] = 'agenda_tokens';
    }

    // Lo que falla conserva el valor anterior; lo demás se guarda.
    $draft = ['errors' => [], 'values' => []];
    foreach ($checks as $key => [$value, $errors]) {
        if ($errors === []) {
            $settings[$key] = $value;
        } else {
            array_push($draft['errors'], ...$errors);
            $draft['values'][$key] = $value;
        }
    }

    $hours = tempora_hours_from_post();
    $hoursErrors = \Tempora\Adapters\WordPress\Hours::errors($hours);
    if ($hoursErrors === []) {
        $settings['hours'] = $hours;
    } else {
        $draft['hours'] = $hours;
        $draft['hours_errors'] = $hoursErrors;
    }

    if ($rowErrors === [] && $campErrors === []) {
        $saved = ['agenda' => $rows, 'campaigns' => array_values($campaigns)];
        // Una página que deja de estar en la agenda vuelve a verse: se avisa.
        $pages = static fn (array $list): array => array_column(array_filter($list, static fn (array $row): bool => $row['on'] && \Tempora\Adapters\WordPress\Agenda::isPage($row)), 'page');
        $freed = array_filter(
            array_unique(array_diff($pages(\Tempora\Adapters\WordPress\Agenda::rows($settings)), $pages(\Tempora\Adapters\WordPress\Agenda::rows($saved)))),
            static fn (int $page): bool => get_post_status($page) === 'publish'
        );
        if ($freed !== []) {
            set_transient('tempora_freed_' . get_current_user_id(), array_values($freed), 5 * MINUTE_IN_SECONDS);
        }
        $settings = $saved + $settings;
    } else {
        $draft['agenda'] = $rows;
        $draft['campaigns'] = array_values($campaigns);
        $draft['camp_errors'] = $campErrors;
        $draft['agenda_errors'] = $rowErrors;
    }

    update_option('tempora_settings', $settings);
    tempora_purge_page_cache();
    if ($draft['errors'] !== [] || $rowErrors !== [] || $campErrors !== [] || $hoursErrors !== []) {
        set_transient('tempora_draft_' . get_current_user_id(), $draft, 5 * MINUTE_IN_SECONDS);
    }

    wp_safe_redirect(admin_url('admin.php?page=tempora&saved=1'));
    exit;
});
