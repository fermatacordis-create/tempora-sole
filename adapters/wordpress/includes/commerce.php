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

    $uri = rawurldecode((string) ($_SERVER['REQUEST_URI'] ?? ''));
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
 * @return array{discount:list<array<string, mixed>>,coupon:list<array<string, mixed>>}
 */
function tempora_commerce_now(): array
{
    static $active = null;
    if ($active !== null) {
        return $active;
    }

    $active = ['discount' => [], 'coupon' => []];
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
        tempora_runtime()->run($settings, $timezone, new \DateTimeImmutable('now', new \DateTimeZone($timezone)), $bus);

        $found = ['discount' => [], 'coupon' => []];
        foreach ($consumer->messages('commerce') as $message) {
            if (isset($rows[$message->eventId])) {
                $found[$rows[$message->eventId]['what']][] = $rows[$message->eventId];
            }
        }
        $active = $found;
    } catch (\Throwable) {
        // Ante la duda, la tienda cobra su precio normal.
    }

    return $active;
}

/** Precio rebajado de un producto, o null si se queda como está. */
function tempora_sale_price(\WC_Product $product, string $current): ?string
{
    $rows = tempora_commerce_now()['discount'];
    $regular = (string) $product->get_regular_price();
    if ($rows === [] || $current === '' || $regular === '') {
        return null;
    }

    // Una suscripción guarda el precio para siempre. Un precio puesto a mano en el carrito (extras,
    // personalización) ya viene calculado: volver a calcularlo borraría el extra.
    if (str_contains($product->get_type(), 'subscription') || array_key_exists('price', $product->get_changes())) {
        return null;
    }

    static $categories = [];
    $id = $product->get_parent_id() ?: $product->get_id();
    $categories[$id] ??= array_map('intval', wc_get_product_cat_ids($id));
    $best = Discounts::best((float) $regular, (float) $current, Discounts::percents($rows, $categories[$id]), wc_get_price_decimals());

    return $best === null ? null : (string) wc_format_decimal($best, wc_get_price_decimals());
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
    $hash['tempora'] = array_map(static fn (array $row): array => [$row['amount'], $row['cats']], tempora_commerce_now()['discount']);

    return $hash;
}, 20);

add_filter('woocommerce_get_shop_coupon_data', static function (mixed $data, mixed $code): mixed {
    if ($data !== false || !is_string($code) || $code === '') {
        return $data;
    }
    foreach (tempora_commerce_now()['coupon'] as $row) {
        if (wc_format_coupon_code($row['code']) === wc_format_coupon_code($code)) {
            return [
                'discount_type' => $row['unit'] === 'fixed' ? 'fixed_cart' : 'percent',
                'amount' => $row['amount'],
                'minimum_amount' => $row['min'],
                'product_categories' => $row['cats'],
                'exclude_sale_items' => $row['nosale'],
            ];
        }
    }

    return $data;
}, 20, 2);

/** Fuera de su fecha, el cupón explica por qué no vale en lugar de «no existe». */
add_filter('woocommerce_coupon_error', static function (mixed $error, mixed $errorCode, mixed $coupon): mixed {
    if (!$coupon instanceof \WC_Coupon || !in_array((int) $errorCode, [\WC_Coupon::E_WC_COUPON_NOT_EXIST, \WC_Coupon::E_WC_COUPON_INVALID_REMOVED], true)) {
        return $error;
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
        $starts !== null => esc_html(sprintf(__('Este cupón vale a partir del %s.', 'tempora'), wp_date('j \d\e F', $starts->getTimestamp(), $starts->getTimezone()))),
        default => esc_html__('Este cupón ya ha terminado.', 'tempora'),
    };
}, 20, 3);

/**
 * Las páginas guardadas en caché llevan el precio escrito: se vacían al empezar y al acabar cada descuento.
 * El carrito y el pago nunca dependen de esto.
 */
function tempora_schedule_price_change(): void
{
    wp_clear_scheduled_hook('tempora_price_change');
    if (!tempora_has_shop()) {
        return;
    }

    $settings = tempora_get_settings();
    $timezone = tempora_resolve_timezone($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $changes = [];
    foreach (Agenda::rows($settings) as $row) {
        $rule = $row['on'] && $row['what'] === 'discount' ? Agenda::rule($row, $registry) : null;
        $next = $rule === null ? null : $runtime->next($rule, $timezone, $now);
        if ($next !== null) {
            $changes[] = $next->start > $now ? $next->start->getTimestamp() : $next->end->getTimestamp() + 1;
        }
    }
    if ($changes !== []) {
        wp_schedule_single_event(min($changes), 'tempora_price_change');
    }
}
add_action('tempora_settings_saved', 'tempora_schedule_price_change');
add_action('tempora_price_change', 'tempora_purge_page_cache');
