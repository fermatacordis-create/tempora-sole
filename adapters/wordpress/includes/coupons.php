<?php

declare(strict_types=1);

use Automattic\WooCommerce\Utilities\OrderUtil;

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Límites de uso de los cupones: en total y por cliente.
 * No hay contador: cada pedido lleva apuntado su cupón y se cuentan los pedidos. Si uno se cancela, su uso queda libre.
 */

const TEMPORA_COUPON_META = '_tempora_coupon';

/** Cupón de Tempora que vale ahora mismo con ese código. @return array<string, mixed>|null */
function tempora_coupon_now(string $code): ?array
{
    foreach (tempora_commerce_now()['coupon'] as $row) {
        if (wc_format_coupon_code($row['code']) === wc_format_coupon_code($code)) {
            return $row;
        }
    }

    return null;
}

/**
 * Pedidos que han usado un cupón. Se lee siempre de la base de datos: otro cliente puede estar pagando a la vez.
 * Un pedido sin pagar guarda su uso el mismo tiempo que WooCommerce guarda las existencias.
 *
 * @param array{user:int,emails:list<string>}|null $customer solo los de este cliente
 * @param list<int> $except pedidos sin pagar que no cuentan (el que se está haciendo)
 */
function tempora_coupon_uses(string $key, ?array $customer = null, array $except = []): int
{
    global $wpdb;

    $hpos = OrderUtil::custom_orders_table_usage_is_enabled();
    [$orders, $meta, $of, $id, $status, $changed] = $hpos
        ? [$wpdb->prefix . 'wc_orders', $wpdb->prefix . 'wc_orders_meta', 'order_id', 'id', 'status', 'date_updated_gmt']
        : [$wpdb->posts, $wpdb->postmeta, 'post_id', 'ID', 'post_status', 'post_modified_gmt'];
    $minutes = (int) get_option('woocommerce_hold_stock_minutes') ?: 60;
    $except = implode(',', array_map('intval', [0, ...$except]));

    $sql = $wpdb->prepare(
        "SELECT COUNT(DISTINCT o.$id) FROM $orders o JOIN $meta m ON m.$of = o.$id AND m.meta_key = %s AND m.meta_value = %s
        WHERE (o.$status NOT IN ('wc-cancelled', 'wc-failed', 'wc-pending', 'wc-checkout-draft', 'trash', 'auto-draft')
            OR (o.$status = 'wc-pending' AND o.$changed > %s AND o.$id NOT IN ($except)))",
        TEMPORA_COUPON_META,
        $key,
        gmdate('Y-m-d H:i:s', time() - $minutes * MINUTE_IN_SECONDS)
    );
    if ($customer !== null) {
        $emails = $customer['emails'] ?: [''];
        $in = implode(',', array_fill(0, count($emails), '%s'));
        // Sin identificar a nadie no hay nada que contar.
        $sql .= $hpos
            ? $wpdb->prepare(" AND ((o.customer_id > 0 AND o.customer_id = %d) OR (o.billing_email <> '' AND o.billing_email IN ($in)))", $customer['user'], ...$emails)
            : $wpdb->prepare(
                " AND EXISTS (SELECT 1 FROM $meta c WHERE c.$of = o.$id AND c.meta_value NOT IN ('', '0')
                    AND ((c.meta_key = '_customer_user' AND c.meta_value = %s) OR (c.meta_key = '_billing_email' AND c.meta_value IN ($in))))",
                (string) $customer['user'],
                ...$emails
            );
    }

    return (int) $wpdb->get_var($sql);
}

/** El cliente, con su cuenta y sus correos, también si compra sin entrar en ella. @return array{user:int,emails:list<string>} */
function tempora_coupon_customer(int $user, string $email): array
{
    $email = strtolower(sanitize_email($email));
    $account = $user > 0 ? get_userdata($user) : ($email !== '' ? get_user_by('email', $email) : false);

    return [
        'user' => $account ? (int) $account->ID : 0,
        'emails' => array_values(array_unique(array_filter([$email, $account ? strtolower($account->user_email) : '']))),
    ];
}

/**
 * Por qué no se puede usar, o vacío si se puede.
 *
 * @param list<int> $except
 */
function tempora_coupon_problem(array $row, array $customer, array $except = []): string
{
    return match (true) {
        $row['max'] !== '' && tempora_coupon_uses($row['key'], null, $except) >= (int) $row['max'] => __('Este cupón ya se ha agotado.', 'tempora'),
        $row['each'] !== '' && tempora_coupon_uses($row['key'], $customer, $except) >= (int) $row['each'] => $row['each'] === '1'
            ? __('Ya has usado este cupón.', 'tempora')
            /* translators: %s: number of uses */
            : sprintf(__('Ya has usado este cupón las %s veces que se puede.', 'tempora'), $row['each']),
        default => '',
    };
}

/** Por qué no lo puede usar quien tiene este carrito, o vacío si puede. */
function tempora_coupon_cart_problem(array $row): string
{
    static $problems = [];
    if ($row['max'] . $row['each'] === '') {
        return '';
    }
    $email = WC()->customer instanceof \WC_Customer ? (string) WC()->customer->get_billing_email() : '';
    // Su propio pedido a medio pagar no le quita el cupón.
    $own = WC()->session === null ? [] : [(int) WC()->session->get('order_awaiting_payment'), (int) WC()->session->get('store_api_draft_order')];

    return $problems[$row['key'] . '|' . $email] ??= tempora_coupon_problem($row, tempora_coupon_customer(get_current_user_id(), $email), $own);
}

/** En el carrito: se dice cuanto antes. Lo que manda es la comprobación al hacer el pedido. */
add_filter('woocommerce_coupon_is_valid', static function (mixed $valid, mixed $coupon, mixed $discounts = null): mixed {
    $row = $valid && $coupon instanceof \WC_Coupon && $coupon->get_id() === 0 ? tempora_coupon_now($coupon->get_code()) : null;
    if ($row === null || ($discounts instanceof \WC_Discounts && $discounts->get_object() instanceof \WC_Order)) {
        return $valid;
    }

    $problem = tempora_coupon_cart_problem($row);
    if ($problem !== '') {
        throw new \Exception(esc_html($problem), \WC_Coupon::E_WC_COUPON_INVALID_FILTERED);
    }

    return $valid;
}, 20, 3);

/** Dos clientes que pagan a la vez el último uso pasan de uno en uno. Sin argumento, deja pasar al siguiente. */
function tempora_coupon_turn(array $keys = []): void
{
    global $wpdb;
    static $held = [];

    foreach ($held as $name) {
        $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $name));
    }
    $held = [];
    sort($keys);
    foreach ($keys as $key) {
        $name = 'tempora_' . md5(DB_NAME . $wpdb->prefix . $key);
        if ($wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', $name)) === '0') {
            tempora_coupon_turn();
            throw new \Exception(esc_html__('Hay mucha gente usando este cupón ahora mismo. Vuelve a intentarlo.', 'tempora'));
        }
        $held[] = $name;
    }
}

/** Apunta en el pedido los cupones que usa. Si alguno ya no se puede usar, lo quita del carrito y no deja seguir. */
function tempora_take_coupons(\WC_Order $order): void
{
    $rows = array_filter(array_map('tempora_coupon_now', $order->get_coupon_codes()));
    $order->delete_meta_data(TEMPORA_COUPON_META);
    if ($rows === []) {
        return;
    }

    tempora_coupon_turn(array_column(array_filter($rows, static fn (array $row): bool => $row['max'] . $row['each'] !== ''), 'key'));
    $customer = tempora_coupon_customer((int) $order->get_customer_id(), (string) $order->get_billing_email());
    foreach ($rows as $row) {
        $problem = tempora_coupon_problem($row, $customer, [(int) $order->get_id()]);
        if ($problem !== '') {
            tempora_coupon_turn();
            WC()->cart->remove_coupon($row['code']);
            WC()->cart->calculate_totals();
            WC()->session->set('refresh_totals', true);
            throw new \Exception(esc_html($problem . ' ' . __('Lo hemos quitado del carrito: revisa el total antes de pagar.', 'tempora')));
        }
        $order->add_meta_data(TEMPORA_COUPON_META, $row['key']);
    }
}

// Pago clásico: el pedido se guarda entre estos dos avisos.
add_action('woocommerce_checkout_create_order', 'tempora_take_coupons', 99);
foreach (['woocommerce_checkout_order_created', 'woocommerce_checkout_order_exception'] as $tempora_hook) {
    add_action($tempora_hook, static function (): void {
        tempora_coupon_turn();
    }, 1);
}
unset($tempora_hook);

// Pago con bloques: el pedido ya existe como borrador.
add_action('woocommerce_store_api_checkout_order_processed', static function (\WC_Order $order): void {
    try {
        tempora_take_coupons($order);
        if ($order->get_meta(TEMPORA_COUPON_META) !== '' && $order->has_status('checkout-draft')) {
            // Un borrador no cuenta como uso: pasa a pendiente antes de dejar sitio al siguiente.
            $order->set_status('pending');
        }
        $order->save();
        tempora_coupon_turn();
    } catch (\Exception $e) {
        tempora_coupon_turn();
        throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('tempora_coupon', $e->getMessage(), 409);
    }
}, 1);
