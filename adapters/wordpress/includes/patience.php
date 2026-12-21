<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/*
 * La escalera de la paciencia: una frase para quien lleva un buen rato mirando un producto. Apagada por defecto.
 * No mete prisa y solo dice cosas ciertas: si habla de existencias, el número lo da la tienda en ese momento.
 */

function tempora_is_patient(): bool
{
    return tempora_has_shop() && !empty(tempora_get_settings()['patience']);
}

/** Las que la tienda ya enseña a cualquiera. Si no las cuenta, las oculta o acepta encargos, nada. */
function tempora_real_stock(\WC_Product $product): ?int
{
    $left = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
    $format = (string) get_option('woocommerce_stock_format', '');
    if ($left < 1 || $product->backorders_allowed() || $format === 'no_amount' || ($format === 'low_amount' && $left > wc_get_low_stock_amount($product))) {
        return null;
    }

    return $left;
}

add_action('wp_enqueue_scripts', static function (): void {
    if (!tempora_is_patient() || !is_product() || tempora_is_excluded_request()) {
        return;
    }
    $product = wc_get_product(get_queried_object_id());
    if (!$product || !$product->is_purchasable() || !$product->is_in_stock() || $product->get_price() === '') {
        return;
    }
    wp_enqueue_script('tempora-aside', tempora_asset('aside.js'), [], TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    wp_add_inline_script('tempora-aside', '(window.TemporaAside=window.TemporaAside||{}).product=' . wp_json_encode([
        'id' => $product->get_id(),
        'stock' => rest_url('tempora/v1/stock'),
        'steps' => [
            ['after' => 45, 'say' => [
                __('You have been looking at the price for 45 seconds. Still the same, right?', 'tempora'),
                __('Staring at the price does not make it drop. We tried.', 'tempora'),
            ]],
            ['after' => 300, 'say' => [
                __('Five minutes. The price is still there. Take your time.', 'tempora'),
                __('Five minutes. You will end up growing fond of this page.', 'tempora'),
            ]],
            ['after' => 2700, 'say' => [
                __('45 minutes together. By now the price knows you by name.', 'tempora'),
            ],
                /* translators: %d: units in stock */
                'left' => __('45 minutes. The price is holding on. In stock: %d.', 'tempora')],
        ],
    ]) . ';', 'before');
});

add_action('rest_api_init', static function (): void {
    register_rest_route('tempora/v1', '/stock', [
        'methods' => 'GET',
        'permission_callback' => '__return_true', // Solo dice lo que la ficha pública ya enseña.
        'args' => ['id' => ['type' => 'integer', 'required' => true, 'minimum' => 1]],
        'callback' => static function (\WP_REST_Request $request): \WP_REST_Response {
            $product = tempora_is_patient() ? wc_get_product((int) $request['id']) : null;
            $public = $product && $product->get_status() === 'publish' && $product->is_visible() && !post_password_required($product->get_id());
            $response = new \WP_REST_Response(['left' => $public ? tempora_real_stock($product) : null]);
            $response->header('Cache-Control', 'no-store');
            do_action('litespeed_control_set_nocache', 'tempora'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Name set by the caching plugins.

            return $response;
        },
    ]);
});

/* Al terminar el pedido, solo gracias. */
add_action('woocommerce_thankyou', static function (mixed $id): void {
    $order = tempora_is_patient() ? wc_get_order($id) : null;
    if ($order instanceof \WC_Order && !$order->has_status(['failed', 'cancelled'])) {
        echo '<p class="tempora-thanks">' . esc_html__('Thank you, truly. One decision less to make. If you like it, tell others; if you do not, tell us.', 'tempora') . '</p>';
    }
}, 5);
