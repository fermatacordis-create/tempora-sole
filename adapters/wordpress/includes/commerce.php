<?php

declare(strict_types=1);

use Tempora\Site\Agenda;
use Tempora\Site\Discounts;

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Descuentos y cupones de WooCommerce.
 * No se guarda nada en productos ni en cupones: se aplican al mostrar y al cobrar, y al acabar la fecha dejan de aplicarse.
 */

function tempora_has_shop(): bool
{
    return class_exists('WooCommerce');
}

/** Lo que se puede ofrecer con fechas en esta tienda. @return list<string> */
function tempora_commerce_kinds(): array
{
    return tempora_has_shop() ? \Tempora\Site\ActionConsumer::COMMERCE : [];
}

/** ¿Se cuentan las compras? Hace falta para los límites, el precio de lanzamiento y los reservados. */
function tempora_counts_purchases(): bool
{
    return tempora_has_shop();
}

function tempora_currency(): string
{
    return tempora_has_shop() ? html_entity_decode(get_woocommerce_currency_symbol()) : '';
}

/** @return array<int, string> */
function tempora_shop_categories(): array
{
    $terms = tempora_has_shop() ? get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'id=>name']) : [];

    return is_array($terms) ? $terms : [];
}

function tempora_picker_assets(): void
{
    if (tempora_has_shop()) {
        wp_enqueue_style('woocommerce_admin_styles');
        wp_enqueue_script('wc-enhanced-select');
    }
}

/** Buscador de productos. Sin JavaScript se ven los ya elegidos. @param list<int> $chosen */
function tempora_product_picker(string $name, string $id, array $chosen): void
{
    echo '<select multiple class="wc-product-search" style="width:100%" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '[]" data-placeholder="' . esc_attr__('Type the name of a product', 'tempora-sole') . '" data-action="woocommerce_json_search_products">';
    foreach ($chosen as $product) {
        // Con su referencia, como en el buscador: puede haber dos con el mismo nombre.
        $item = tempora_has_shop() ? wc_get_product($product) : null;
        echo '<option value="' . esc_attr((string) $product) . '" selected>' . esc_html($item ? wp_strip_all_tags($item->get_formatted_name()) : '#' . $product) . '</option>';
    }
    echo '</select>';
}

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        foreach (['custom_order_tables', 'cart_checkout_blocks'] as $feature) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility($feature, TEMPORA_PLUGIN_FILE, true);
        }
    }
});

/**
 * Solo donde compra el cliente. En el escritorio, en las tareas programadas y en la API de gestión
 * se ven los precios reales: si no, un programa de facturación podría copiar el rebajado como bueno.
 */
function tempora_is_shopping_request(): bool
{
    if (wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
        return false;
    }

    $uri = rawurldecode(esc_url_raw(wp_unslash((string) ($_SERVER['REQUEST_URI'] ?? ''))));
    if (str_contains($uri, '/' . rest_get_url_prefix() . '/') || str_contains($uri, 'rest_route=')) {
        return str_contains($uri, 'wc/store');
    }
    if (is_admin()) {
        return wp_doing_ajax() && !str_starts_with((string) wp_get_raw_referer(), admin_url());
    }

    return true;
}

/**
 * Lo que está en curso ahora mismo, según el Action Bus.
 *
 * @return array{discount:list<array<string, mixed>>,coupon:list<array<string, mixed>>,label:list<array<string, mixed>>,presale:list<array<string, mixed>>}
 */
function tempora_commerce_now(): array
{
    static $active = null;
    if ($active !== null) {
        return $active;
    }

    $active = ['discount' => [], 'coupon' => [], 'label' => [], 'presale' => []];
    if (!tempora_is_shopping_request()) {
        return $active;
    }

    try {
        $settings = tempora_get_settings();
        $rows = [];
        foreach (Agenda::rows($settings) as $row) {
            // Una línea mal guardada no puede poner un precio.
            if ($row['on'] && Agenda::isCommerce($row) && Agenda::errors($row) === []) {
                $rows[Agenda::eventId($row)] = $row;
            }
        }
        if ($rows === []) {
            return $active;
        }

        $timezone = tempora_resolve_timezone($settings);
        $bus = new \Tempora\Actions\ActionBus();
        $bus->subscribe($consumer = new \Tempora\Site\ActionConsumer());
        $windows = tempora_runtime()->run($settings, $timezone, new \DateTimeImmutable('now', new \DateTimeZone($timezone)), $bus);

        $found = ['discount' => [], 'coupon' => [], 'label' => [], 'presale' => []];
        foreach ($consumer->messages('commerce') as $message) {
            if (isset($rows[$message->eventId])) {
                $row = $rows[$message->eventId];
                $window = $windows[$message->eventId];
                $found[$row['what']][] = $row + ['key' => Agenda::useKey($row, $window->start), 'end' => $window->end];
            }
        }
        $active = $found;
    } catch (\Throwable) {
        // Ante la duda, la tienda cobra su precio normal.
    }

    return $active;
}

/** Categorías de un producto y las que las contienen. @return list<int> */
function tempora_product_categories(\WC_Product $product): array
{
    static $categories = [];
    $id = $product->get_parent_id() ?: $product->get_id();

    return $categories[$id] ??= array_map('intval', wc_get_product_cat_ids($id));
}

/** Descuentos en curso que puede usar quien mira: los agotados y los que ya ha gastado no cuentan. @return list<array<string, mixed>> */
function tempora_offers(): array
{
    return array_values(array_filter(tempora_commerce_now()['discount'], static fn (array $row): bool => tempora_cart_problem($row) === ''));
}

/** Mientras es verdadero, el precio normal se lee sin el de lanzamiento. Devuelve cómo estaba. */
function tempora_raw_prices(?bool $set = null): bool
{
    static $raw = false;
    $was = $raw;
    $raw = $set ?? $raw;

    return $was;
}

/** Precio normal, el que tendrá cuando acabe todo. */
function tempora_regular_price(\WC_Product $product): string
{
    $was = tempora_raw_prices(true);
    $regular = (string) $product->get_regular_price();
    tempora_raw_prices($was);

    return $regular;
}

/**
 * Descuento que le toca a un producto, o null si se queda como está.
 *
 * @return array{price:string,row:array<string, mixed>}|null
 */
function tempora_offer(\WC_Product $product, string $current): ?array
{
    $regular = tempora_regular_price($product);
    if (tempora_commerce_now()['discount'] === [] || $current === '' || $regular === '') {
        return null;
    }

    // Una suscripción guarda el precio para siempre. Un precio puesto a mano en el carrito (extras,
    // personalización) ya viene calculado: volver a calcularlo borraría el extra.
    if (str_contains($product->get_type(), 'subscription') || array_key_exists('price', $product->get_changes())) {
        return null;
    }

    $row = Discounts::pick(tempora_offers(), $product->get_parent_id() ?: $product->get_id(), tempora_product_categories($product));
    $best = $row === null ? null : Discounts::best((float) $regular, (float) $current, [(float) $row['amount']], wc_get_price_decimals());

    return $best === null ? null : ['price' => (string) wc_format_decimal($best, wc_get_price_decimals()), 'row' => $row];
}

/** Precio rebajado de un producto, o null si se queda como está. */
function tempora_sale_price(\WC_Product $product, string $current): ?string
{
    return tempora_offer($product, $current)['price'] ?? null;
}

function tempora_filter_price(mixed $price, mixed $product): mixed
{
    return $product instanceof \WC_Product ? tempora_sale_price($product, (string) $price) ?? $price : $price;
}

function tempora_filter_sale_price(mixed $price, mixed $product): mixed
{
    $offer = $product instanceof \WC_Product ? tempora_offer($product, (string) $product->get_price('edit')) : null;

    return $offer === null ? $price : ($offer['row']['launch'] ? '' : $offer['price']);
}

/** Con un precio de lanzamiento no hay nada que tachar: el normal de estos días es ese. */
function tempora_filter_regular_price(mixed $price, mixed $product): mixed
{
    $offer = $product instanceof \WC_Product && !tempora_raw_prices() ? tempora_offer($product, (string) $product->get_price('edit')) : null;

    return $offer !== null && $offer['row']['launch'] ? $offer['price'] : $price;
}

add_filter('woocommerce_product_get_price', 'tempora_filter_price', 20, 2);
add_filter('woocommerce_product_variation_get_price', 'tempora_filter_price', 20, 2);
add_filter('woocommerce_variation_prices_price', 'tempora_filter_price', 20, 2);
add_filter('woocommerce_product_get_sale_price', 'tempora_filter_sale_price', 20, 2);
add_filter('woocommerce_product_variation_get_sale_price', 'tempora_filter_sale_price', 20, 2);
add_filter('woocommerce_variation_prices_sale_price', 'tempora_filter_sale_price', 20, 2);
add_filter('woocommerce_product_get_regular_price', 'tempora_filter_regular_price', 20, 2);
add_filter('woocommerce_product_variation_get_regular_price', 'tempora_filter_regular_price', 20, 2);
add_filter('woocommerce_variation_prices_regular_price', 'tempora_filter_regular_price', 20, 2);

add_filter('woocommerce_product_is_on_sale', static function (mixed $on, mixed $product): bool {
    $offer = $product instanceof \WC_Product ? tempora_offer($product, (string) $product->get_price('edit')) : null;

    return $offer === null ? (bool) $on : !$offer['row']['launch'];
}, 20, 2);

/** «Precio de lanzamiento: 40 €. Después, 50 €.» */
add_filter('woocommerce_get_price_html', static function (mixed $html, mixed $product): mixed {
    if (!is_string($html) || $html === '' || !$product instanceof \WC_Product || array_filter(tempora_commerce_now()['discount'], static fn (array $row): bool => $row['launch']) === []) {
        return $html;
    }
    $after = [];
    $launch = false;
    foreach ($product->is_type('variable') ? array_filter(array_map('wc_get_product', $product->get_visible_children())) : [$product] as $item) {
        $offer = tempora_offer($item, (string) $item->get_price('edit'));
        $on = $offer !== null && $offer['row']['launch'];
        $launch = $launch || $on;
        $after[$on ? (string) wc_get_price_to_display($item, ['price' => tempora_regular_price($item)]) : ''] = true;
    }
    if (!$launch) {
        return $html;
    }

    // Con variantes de precios distintos, el de después lo dice cada una al elegirla.
    return '<span class="tempora-launch">' . (count($after) === 1
        /* translators: 1: launch price, 2: price afterwards */
        ? sprintf(esc_html__('Launch price: %1$s. Then, %2$s.', 'tempora-sole'), '<strong>' . $html . '</strong>', wc_price((float) array_key_first($after)))
        /* translators: %s: launch price */
        : sprintf(esc_html__('Launch price: %s', 'tempora-sole'), '<strong>' . $html . '</strong>')) . '</span>';
}, 20, 2);

// Un cupón que no vale para productos rebajados tampoco vale sobre un precio de lanzamiento.
add_filter('woocommerce_coupon_is_valid_for_product', static function (mixed $valid, mixed $product, mixed $coupon): mixed {
    if (!$valid || !$product instanceof \WC_Product || !$coupon instanceof \WC_Coupon || !$coupon->get_exclude_sale_items()) {
        return $valid;
    }

    return tempora_offer($product, (string) $product->get_price('edit')) === null;
}, 20, 3);
add_filter('woocommerce_coupon_is_valid', static function (mixed $valid, mixed $coupon, mixed $discounts = null): mixed {
    if (!$valid || !$coupon instanceof \WC_Coupon || !$coupon->get_exclude_sale_items() || WC()->cart === null || ($discounts instanceof \WC_Discounts && $discounts->get_object() instanceof \WC_Order)) {
        return $valid;
    }
    $launch = array_filter(WC()->cart->get_cart(), static fn (array $item): bool => $item['data'] instanceof \WC_Product
        && !empty(tempora_offer($item['data'], (string) $item['data']->get_price('edit'))['row']['launch']));
    // El que descuenta del total no puede apartar un producto; los demás, solo si queda alguno al que aplicarse.
    if ($launch !== [] && ($coupon->is_type('fixed_cart') || count($launch) === count(WC()->cart->get_cart()))) {
        throw new \Exception(esc_html(wp_strip_all_tags((string) $coupon->get_coupon_error(\WC_Coupon::E_WC_COUPON_NOT_VALID_SALE_ITEMS))), \WC_Coupon::E_WC_COUPON_NOT_VALID_SALE_ITEMS); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The other argument is a number.
    }

    return $valid;
}, 19, 3);

// WooCommerce guarda los precios de las variaciones: cada combinación de descuentos tiene los suyos.
add_filter('woocommerce_get_variation_prices_hash', static function (mixed $hash): mixed {
    $hash = (array) $hash;
    $hash['tempora'] = array_map(static fn (array $row): array => [$row['amount'], $row['cats'], $row['products'], $row['key'], $row['launch']], tempora_offers());

    return $hash;
}, 20);

add_filter('woocommerce_get_shop_coupon_data', static function (mixed $data, mixed $code): mixed {
    if ($data !== false || !is_string($code) || $code === '') {
        return $data;
    }
    $row = tempora_coupon_now($code);

    if ($row === null) {
        return $data;
    }
    // WooCommerce pediría un producto de la lista y, además, otro de la categoría: se juntan en una sola lista.
    static $lists = [];
    if ($row['products'] !== [] && $row['cats'] !== []) {
        $lists[$row['id']] ??= array_values(array_unique([...$row['products'], ...array_map('intval', (array) get_objects_in_term(
            array_merge($row['cats'], ...array_map(static fn (int $cat): array => (array) get_term_children($cat, 'product_cat'), $row['cats'])),
            'product_cat'
        ))]));
    }

    return [
        'discount_type' => $row['unit'] === 'fixed' ? 'fixed_cart' : 'percent',
        'amount' => $row['amount'],
        'minimum_amount' => $row['min'],
        'product_ids' => $lists[$row['id']] ?? $row['products'],
        'product_categories' => isset($lists[$row['id']]) ? [] : $row['cats'],
        'exclude_sale_items' => $row['nosale'],
    ];
}, 20, 2);

/** Fuera de su fecha, el cupón explica por qué no vale en lugar de «no existe». */
add_filter('woocommerce_coupon_error', static function (mixed $error, mixed $errorCode, mixed $coupon): mixed {
    if (!$coupon instanceof \WC_Coupon || !in_array((int) $errorCode, [\WC_Coupon::E_WC_COUPON_NOT_EXIST, \WC_Coupon::E_WC_COUPON_INVALID_REMOVED], true)) {
        return $error;
    }
    $row = tempora_coupon_now($coupon->get_code());
    if ($row !== null) {
        return esc_html(tempora_cart_problem($row)) ?: $error;
    }

    $settings = tempora_get_settings();
    $timezone = tempora_resolve_timezone($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
    $starts = null;
    $known = false;
    foreach (Agenda::rows($settings) as $row) {
        if (!$row['on'] || $row['what'] !== 'coupon' || wc_format_coupon_code($row['code']) !== wc_format_coupon_code($coupon->get_code())) {
            continue;
        }
        $known = true;
        $rule = Agenda::rule($row, tempora_runtime()->registry($settings));
        $next = $rule === null ? null : tempora_runtime()->next($rule, $timezone, $now);
        if ($next !== null && $next->start > $now && ($starts === null || $next->start < $starts)) {
            $starts = $next->start;
        }
    }

    return match (true) {
        !$known => $error,
        /* translators: %s: date */
        $starts !== null => esc_html(sprintf(__('This coupon is valid from %s.', 'tempora-sole'), wp_date(tempora_format('day'), $starts->getTimestamp(), $starts->getTimezone()))),
        default => esc_html__('This coupon has ended.', 'tempora-sole'),
    };
}, 20, 3);
