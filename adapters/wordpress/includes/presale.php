<?php

declare(strict_types=1);

use Automattic\WooCommerce\Utilities\OrderUtil;
use Tempora\Site\Discounts;

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Preventa: se paga todo al reservar y el producto sale el día siguiente al último de las fechas.
 * El cliente ve ese día antes de pagar y queda escrito en su pedido: cambiar la agenda no cambia lo prometido.
 */

/** Preventa en curso de un producto: su línea de la agenda y el día de salida. @return array{row:array<string, mixed>,release:\DateTimeImmutable}|null */
function tempora_presale(\WC_Product $product): ?array
{
    // Una suscripción se cobra cada mes y un producto externo se paga en otra web.
    if (str_contains($product->get_type(), 'subscription') || in_array($product->get_type(), ['external', 'grouped'], true)) {
        return null;
    }
    foreach (tempora_commerce_now()['presale'] as $row) {
        if (Discounts::covers($row, $product->get_parent_id() ?: $product->get_id(), tempora_product_categories($product))) {
            return ['row' => $row, 'release' => $row['end']->modify('+1 day')];
        }
    }

    return null;
}

/** Igual, solo si se puede reservar: uno agotado sigue diciendo que está agotado. */
function tempora_presale_open(\WC_Product $product): ?array
{
    return $product->is_purchasable() && $product->is_in_stock() ? tempora_presale($product) : null;
}

function tempora_release_text(\DateTimeImmutable $release): string
{
    return (string) wp_date(tempora_format('date'), $release->getTimestamp(), $release->getTimezone());
}

function tempora_presale_html(\WC_Product $product): string
{
    $presale = tempora_presale_open($product);

    return $presale === null ? '' : '<p class="tempora-presale">' . wp_kses(sprintf(
        /* translators: %s: release date */
        __('Pre-order. <strong>Available on %s.</strong> You pay the full amount when you order.', 'tempora-sole'),
        esc_html(tempora_release_text($presale['release']))
    ), ['strong' => []]) . '</p>';
}

add_filter('woocommerce_product_single_add_to_cart_text', static fn (mixed $text, mixed $product): mixed => $product instanceof \WC_Product && tempora_presale_open($product) !== null
    ? _x('Pre-order', 'button', 'tempora-sole')
    : $text, 20, 2);

// En el listado, un producto con variantes sigue diciendo «Seleccionar opciones».
add_filter('woocommerce_product_add_to_cart_text', static fn (mixed $text, mixed $product): mixed => $product instanceof \WC_Product && !$product->is_type('variable') && tempora_presale_open($product) !== null
    ? _x('Pre-order', 'button', 'tempora-sole')
    : $text, 20, 2);
add_filter('woocommerce_product_add_to_cart_description', static fn (mixed $text, mixed $product): mixed => $product instanceof \WC_Product && !$product->is_type('variable') && tempora_presale_open($product) !== null
    /* translators: %s: product name */
    ? sprintf(__('Pre-order: %s', 'tempora-sole'), $product->get_name())
    : $text, 20, 2);

/** En el carrito y al pagar, debajo del nombre. */
add_filter('woocommerce_get_item_data', static function (mixed $data, mixed $item): mixed {
    $presale = is_array($data) && ($item['data'] ?? null) instanceof \WC_Product ? tempora_presale($item['data']) : null;
    if ($presale !== null) {
        $data[] = ['key' => __('Available on', 'tempora-sole'), 'value' => tempora_release_text($presale['release'])];
    }

    return $data;
}, 20, 2);

/** En el pedido: lo lee el cliente en su correo y la tienda en el escritorio. */
add_action('woocommerce_checkout_create_order_line_item', static function (mixed $item, mixed $key, mixed $values): void {
    $presale = $item instanceof \WC_Order_Item_Product && ($values['data'] ?? null) instanceof \WC_Product ? tempora_presale($values['data']) : null;
    if ($presale !== null) {
        $item->update_meta_data(__('Available on', 'tempora-sole'), tempora_release_text($presale['release']));
        $item->update_meta_data('_tempora_release', $presale['release']->format('Y-m-d'));
        $item->update_meta_data('_tempora_presale', $presale['row']['key']);
        tempora_schedule_release($presale['release']->format('Y-m-d'));
    }
}, 20, 3);

add_filter('woocommerce_hidden_order_itemmeta', static fn (mixed $keys): array => [...(array) $keys, '_tempora_release', '_tempora_presale', '_tempora_told']);

/** Unidades reservadas en una preventa. Los pedidos sin pagar, cancelados o devueltos no cuentan. */
function tempora_reserved(string $key): int
{
    global $wpdb;

    [$orders, $id, $status] = OrderUtil::custom_orders_table_usage_is_enabled() ? [$wpdb->prefix . 'wc_orders', 'id', 'status'] : [$wpdb->posts, 'ID', 'post_status'];
    $items = $wpdb->prefix . 'woocommerce_order_items';
    $meta = $wpdb->prefix . 'woocommerce_order_itemmeta';

    $sql = "SELECT SUM(q.meta_value) FROM $meta p
        JOIN $meta q ON q.order_item_id = p.order_item_id AND q.meta_key = '_qty'
        JOIN $items i ON i.order_item_id = p.order_item_id
        JOIN $orders o ON o.$id = i.order_id
        WHERE p.meta_key = '_tempora_presale' AND p.meta_value = %s
            AND o.$status NOT IN ('wc-cancelled', 'wc-failed', 'wc-pending', 'wc-refunded', 'wc-checkout-draft', 'trash', 'auto-draft')";

    // phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table and column names come from the list above; the value goes through prepare().
    return (int) $wpdb->get_var($wpdb->prepare($sql, $key));
}

/*
 * Descargas: se pueden reservar, pero no bajar antes del día prometido.
 * Completar el pedido a mano las entrega antes.
 */

function tempora_is_held(mixed $item, mixed $order): bool
{
    if (!$item instanceof \WC_Order_Item_Product || !$order instanceof \WC_Order || $order->has_status('completed')) {
        return false;
    }
    $release = (string) $item->get_meta('_tempora_release');

    return $release !== '' && $release > (new \DateTimeImmutable('now', new \DateTimeZone(tempora_resolve_timezone(tempora_get_settings()))))->format('Y-m-d');
}

/** Línea de un pedido con ese producto que aún no se puede entregar. */
function tempora_held_item(int $orderId, int $productId): ?\WC_Order_Item_Product
{
    $order = wc_get_order($orderId);
    foreach ($order instanceof \WC_Order ? $order->get_items() : [] as $item) {
        if ($item instanceof \WC_Order_Item_Product && in_array($productId, [$item->get_product_id(), $item->get_variation_id()], true) && tempora_is_held($item, $order)) {
            return $item;
        }
    }

    return null;
}

add_filter('woocommerce_get_item_downloads', static fn (mixed $files, mixed $item, mixed $order): mixed => tempora_is_held($item, $order) ? [] : $files, 20, 3);

add_filter('woocommerce_customer_get_downloadable_products', static fn (mixed $downloads): mixed => is_array($downloads)
    ? array_values(array_filter($downloads, static fn (mixed $file): bool => tempora_held_item((int) ($file['order_id'] ?? 0), (int) ($file['product_id'] ?? 0)) === null))
    : $downloads, 20);

// Quien tenga la dirección del archivo tampoco puede adelantarse.
add_action('woocommerce_download_product', static function (mixed $email, mixed $key, mixed $productId, mixed $user, mixed $download, mixed $orderId): void {
    $item = tempora_held_item((int) $orderId, (int) $productId);
    if ($item !== null) {
        $release = new \DateTimeImmutable((string) $item->get_meta('_tempora_release'), new \DateTimeZone(tempora_resolve_timezone(tempora_get_settings())));
        /* translators: %s: release date */
        wp_die(esc_html(sprintf(__('You can download it from %s.', 'tempora-sole'), tempora_release_text($release))), '', ['response' => 403]);
    }
}, 1, 6);

/** WooCommerce da por completado un pedido de descargas en cuanto se paga: con una preventa, todavía no. */
add_filter('woocommerce_order_item_needs_processing', static fn (mixed $needs, mixed $product, mixed $orderId): bool => (bool) $needs
    || ($product instanceof \WC_Product && tempora_held_item((int) $orderId, $product->get_id()) !== null), 20, 3);

/** Para los buscadores: se puede reservar, y desde cuándo está disponible. */
add_filter('woocommerce_structured_data_product_offer', static function (mixed $offer, mixed $product): mixed {
    $presale = is_array($offer) && $product instanceof \WC_Product ? tempora_presale_open($product) : null;

    return $presale === null ? $offer : ['availability' => 'https://schema.org/PreOrder', 'availabilityStarts' => $presale['release']->format('Y-m-d')] + $offer;
}, 20, 2);
