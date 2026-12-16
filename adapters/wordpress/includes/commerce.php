<?php

declare(strict_types=1);

use Tempora\Adapters\WordPress\Agenda;
use Tempora\Adapters\WordPress\Discounts;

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
 * @return array{discount:list<array<string, mixed>>,coupon:list<array<string, mixed>>,label:list<array<string, mixed>>}
 */
function tempora_commerce_now(): array
{
    static $active = null;
    if ($active !== null) {
        return $active;
    }

    $active = ['discount' => [], 'coupon' => [], 'label' => []];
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
        $bus->subscribe($consumer = new \Tempora\Adapters\WordPress\ActionConsumer());
        $windows = tempora_runtime()->run($settings, $timezone, new \DateTimeImmutable('now', new \DateTimeZone($timezone)), $bus);

        $found = ['discount' => [], 'coupon' => [], 'label' => []];
        foreach ($consumer->messages('commerce') as $message) {
            if (isset($rows[$message->eventId])) {
                $row = $rows[$message->eventId];
                $found[$row['what']][] = $row + ['key' => Agenda::useKey($row, $windows[$message->eventId]->start)];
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

/**
 * Descuento que le toca a un producto, o null si se queda como está.
 *
 * @return array{price:string,row:array<string, mixed>}|null
 */
function tempora_offer(\WC_Product $product, string $current): ?array
{
    $regular = (string) $product->get_regular_price();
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
    return $product instanceof \WC_Product ? tempora_sale_price($product, (string) $product->get_price('edit')) ?? $price : $price;
}

add_filter('woocommerce_product_get_price', 'tempora_filter_price', 20, 2);
add_filter('woocommerce_product_variation_get_price', 'tempora_filter_price', 20, 2);
add_filter('woocommerce_variation_prices_price', 'tempora_filter_price', 20, 2);
add_filter('woocommerce_product_get_sale_price', 'tempora_filter_sale_price', 20, 2);
add_filter('woocommerce_product_variation_get_sale_price', 'tempora_filter_sale_price', 20, 2);
add_filter('woocommerce_variation_prices_sale_price', 'tempora_filter_sale_price', 20, 2);

add_filter('woocommerce_product_is_on_sale', static fn (mixed $on, mixed $product): bool => (bool) $on
    || ($product instanceof \WC_Product && tempora_sale_price($product, (string) $product->get_price('edit')) !== null), 20, 2);

// WooCommerce guarda los precios de las variaciones: cada combinación de descuentos tiene los suyos.
add_filter('woocommerce_get_variation_prices_hash', static function (mixed $hash): mixed {
    $hash = (array) $hash;
    $hash['tempora'] = array_map(static fn (array $row): array => [$row['amount'], $row['cats'], $row['products'], $row['key']], tempora_offers());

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
        $starts !== null => esc_html(sprintf(__('This coupon is valid from %s.', 'tempora'), wp_date(tempora_format('day'), $starts->getTimestamp(), $starts->getTimezone()))),
        default => esc_html__('This coupon has ended.', 'tempora'),
    };
}, 20, 3);
