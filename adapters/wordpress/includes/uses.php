<?php

declare(strict_types=1);

use Automattic\WooCommerce\Utilities\OrderUtil;
use Tempora\Adapters\WordPress\Agenda;

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Límites de cupones y descuentos: compras en total y por cliente.
 * No hay contador: cada pedido lleva apuntado lo que ha usado y se cuentan los pedidos. Si uno se cancela, su uso queda libre.
 */

const TEMPORA_USE_META = '_tempora_use';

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
 * Pedidos que han usado una línea. Se lee siempre de la base de datos: otro cliente puede estar pagando a la vez.
 * Un pedido sin pagar guarda su uso el mismo tiempo que WooCommerce guarda las existencias.
 *
 * @param array{user:int,emails:list<string>}|null $customer solo los de este cliente
 * @param list<int> $except pedidos sin pagar que no cuentan (el que se está haciendo)
 */
function tempora_uses(string $key, ?array $customer = null, array $except = []): int
{
    global $wpdb;

    $hpos = OrderUtil::custom_orders_table_usage_is_enabled();
    [$orders, $meta, $of, $id, $status, $changed] = $hpos
        ? [$wpdb->prefix . 'wc_orders', $wpdb->prefix . 'wc_orders_meta', 'order_id', 'id', 'status', 'date_updated_gmt']
        : [$wpdb->posts, $wpdb->postmeta, 'post_id', 'ID', 'post_status', 'post_modified_gmt'];
    $minutes = (int) get_option('woocommerce_hold_stock_minutes') ?: 60;
    $except = implode(',', array_map('intval', [0, ...$except]));

    $sql = "SELECT COUNT(DISTINCT o.$id) FROM $orders o JOIN $meta m ON m.$of = o.$id AND m.meta_key = %s AND m.meta_value = %s
        WHERE (o.$status NOT IN ('wc-cancelled', 'wc-failed', 'wc-pending', 'wc-checkout-draft', 'trash', 'auto-draft')
            OR (o.$status = 'wc-pending' AND o.$changed > %s AND o.$id NOT IN ($except)))";
    $values = [TEMPORA_USE_META, $key, gmdate('Y-m-d H:i:s', time() - $minutes * MINUTE_IN_SECONDS)];
    if ($customer !== null) {
        $emails = $customer['emails'] ?: [''];
        $in = implode(',', array_fill(0, count($emails), '%s'));
        // Sin identificar a nadie no hay nada que contar.
        $sql .= $hpos
            ? " AND ((o.customer_id > 0 AND o.customer_id = %d) OR (o.billing_email <> '' AND o.billing_email IN ($in)))"
            : " AND EXISTS (SELECT 1 FROM $meta c WHERE c.$of = o.$id AND c.meta_value NOT IN ('', '0')
                    AND ((c.meta_key = '_customer_user' AND c.meta_value = %s) OR (c.meta_key = '_billing_email' AND c.meta_value IN ($in))))";
        array_push($values, $customer['user'], ...$emails);
    }

    // phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table and column names come from the list above; every value goes through prepare(). It must be the count right now, so no cache.
    return (int) $wpdb->get_var($wpdb->prepare($sql, $values));
}

/** El cliente, con su cuenta y sus correos, también si compra sin entrar en ella. @return array{user:int,emails:list<string>} */
function tempora_customer(int $user, string $email): array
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
function tempora_use_problem(array $row, array $customer, array $except = []): string
{
    $coupon = $row['what'] === 'coupon';

    return match (true) {
        $row['max'] !== '' && tempora_uses($row['key'], null, $except) >= (int) $row['max'] => $coupon
            ? __('This coupon has run out.', 'tempora')
            : __('The offer in your cart has run out.', 'tempora'),
        $row['each'] !== '' && tempora_uses($row['key'], $customer, $except) >= (int) $row['each'] => $coupon
            ? __('You have already used this coupon.', 'tempora')
            : __('You have already used the offer in your cart.', 'tempora'),
        default => '',
    };
}

/** Por qué no lo puede usar quien tiene este carrito, o vacío si puede. Se recuerda durante la visita; con null, se olvida. */
function tempora_cart_problem(?array $row): string
{
    static $problems = [];
    if ($row === null) {
        $problems = [];

        return '';
    }
    if ($row['max'] . $row['each'] === '') {
        return '';
    }
    $email = WC()->customer instanceof \WC_Customer ? (string) WC()->customer->get_billing_email() : '';
    // Su propio pedido a medio pagar no le quita la oferta.
    $own = WC()->session === null ? [] : [(int) WC()->session->get('order_awaiting_payment'), (int) WC()->session->get('store_api_draft_order')];

    return $problems[$row['key'] . '|' . $email . '|' . implode(',', $own)] ??= tempora_use_problem($row, tempora_customer(get_current_user_id(), $email), $own);
}

/** En el carrito: se dice cuanto antes. Lo que manda es la comprobación al hacer el pedido. */
add_filter('woocommerce_coupon_is_valid', static function (mixed $valid, mixed $coupon, mixed $discounts = null): mixed {
    $row = $valid && $coupon instanceof \WC_Coupon && $coupon->get_id() === 0 ? tempora_coupon_now($coupon->get_code()) : null;
    if ($row === null || ($discounts instanceof \WC_Discounts && $discounts->get_object() instanceof \WC_Order)) {
        return $valid;
    }

    $problem = tempora_cart_problem($row);
    if ($problem !== '') {
        throw new \Exception(esc_html($problem), \WC_Coupon::E_WC_COUPON_INVALID_FILTERED); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The other argument is a number.
    }

    return $valid;
}, 20, 3);

/** Descuentos que bajan ahora el precio de algo del carrito. @return array<string, array<string, mixed>> por clave */
function tempora_cart_offers(): array
{
    $offers = [];
    foreach (WC()->cart === null ? [] : WC()->cart->get_cart() as $item) {
        $offer = $item['data'] instanceof \WC_Product ? tempora_offer($item['data'], (string) $item['data']->get_price('edit')) : null;
        if ($offer !== null) {
            $offers[$offer['row']['key']] = $offer['row'];
        }
    }

    return $offers;
}

/** ¿Está pagando? Entonces lo que vale es lo último que vio, no lo que se calcule ahora. */
function tempora_is_paying(): bool
{
    $method = sanitize_key(wp_unslash((string) ($_SERVER['REQUEST_METHOD'] ?? '')));
    $uri = rawurldecode(esc_url_raw(wp_unslash((string) ($_SERVER['REQUEST_URI'] ?? ''))));

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks it; here we only need to know that it is there.
    return isset($_POST['woocommerce-process-checkout-nonce'])
        || ($method === 'post' && preg_match('#wc/store(/v\d+)?/checkout#', $uri) === 1);
}

add_action('woocommerce_after_calculate_totals', static function (): void {
    if (WC()->session !== null && !tempora_is_paying()) {
        $offers = array_keys(tempora_cart_offers());
        if ($offers !== [] || WC()->session->get('tempora_offers')) {
            WC()->session->set('tempora_offers', $offers);
        }
    }
}, 99);

/** Dos clientes que pagan a la vez el último uso pasan de uno en uno. Sin argumento, deja pasar al siguiente. */
function tempora_use_turn(array $keys = []): void
{
    global $wpdb;
    static $held = [];

    foreach ($held as $name) {
        $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $name)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A lock cannot be cached.
    }
    $held = [];
    sort($keys);
    foreach ($keys as $key) {
        $name = 'tempora_' . md5(DB_NAME . $wpdb->prefix . $key);
        if ($wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', $name)) === '0') { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A lock cannot be cached.
            tempora_use_turn();
            throw new \Exception(esc_html__('A lot of people are buying right now. Please try again.', 'tempora'));
        }
        $held[] = $name;
    }
}

/** No deja pagar: actualiza el carrito y explica qué ha cambiado. */
function tempora_stop_order(string $problem, ?string $coupon = null): never
{
    tempora_use_turn();
    tempora_cart_problem(null);
    if ($coupon !== null) {
        WC()->cart->remove_coupon($coupon);
    }
    WC()->cart->calculate_totals();
    WC()->session->set('tempora_offers', array_keys(tempora_cart_offers()));
    WC()->session->set('refresh_totals', true);

    throw new \Exception(esc_html($problem . ' ' . ($coupon !== null
        ? __('We have removed it from the cart: check the total before paying.', 'tempora')
        : __('The price is back to normal: check the total before paying.', 'tempora'))));
}

/** Apunta en el pedido los cupones y descuentos que usa. Si alguno ya no se puede usar, no deja seguir. */
function tempora_take_uses(\WC_Order $order): void
{
    $order->delete_meta_data(TEMPORA_USE_META);
    $offers = tempora_cart_offers();

    // El precio no puede subir sin avisar entre lo que vio y lo que paga.
    foreach (array_diff((array) (WC()->session?->get('tempora_offers') ?: []), array_keys($offers)) as $lost) {
        $row = array_values(array_filter(tempora_commerce_now()['discount'], static fn (array $row): bool => $row['key'] === $lost))[0] ?? null;
        tempora_stop_order(($row === null ? '' : tempora_cart_problem($row)) ?: __('The offer in your cart has ended.', 'tempora'));
    }

    $rows = [...array_filter(array_map('tempora_coupon_now', array_values($order->get_coupon_codes()))), ...array_values($offers)];
    if ($rows === []) {
        return;
    }

    tempora_use_turn(array_column(array_filter($rows, static fn (array $row): bool => $row['max'] . $row['each'] !== ''), 'key'));
    $customer = tempora_customer((int) $order->get_customer_id(), (string) $order->get_billing_email());
    foreach ($rows as $row) {
        $problem = tempora_use_problem($row, $customer, [(int) $order->get_id()]);
        if ($problem !== '') {
            tempora_stop_order($problem, $row['what'] === 'coupon' ? $row['code'] : null);
        }
        $order->add_meta_data(TEMPORA_USE_META, $row['key']);
    }
}

// Pago clásico: el pedido se guarda entre estos dos avisos.
add_action('woocommerce_checkout_create_order', 'tempora_take_uses', 99);
foreach (['woocommerce_checkout_order_created', 'woocommerce_checkout_order_exception'] as $tempora_hook) {
    add_action($tempora_hook, static function (): void {
        tempora_use_turn();
    }, 1);
}
unset($tempora_hook);

// Pago con bloques: el pedido ya existe como borrador.
add_action('woocommerce_store_api_checkout_order_processed', static function (\WC_Order $order): void {
    try {
        tempora_take_uses($order);
        if ($order->get_meta(TEMPORA_USE_META) !== '' && $order->has_status('checkout-draft')) {
            // Un borrador no cuenta como uso: pasa a pendiente antes de dejar sitio al siguiente.
            $order->set_status('pending');
        }
        $order->save();
        tempora_use_turn();
    } catch (\Exception $e) {
        tempora_use_turn();
        throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('tempora_offer', esc_html($e->getMessage()), 409);
    }
}, 1);

/**
 * Descuentos y cupones con límite que están en curso, en cualquier tipo de petición.
 *
 * @return array<string, int> id de la línea => compras que quedan
 */
function tempora_offers_left(bool $shown = false): array
{
    $settings = tempora_get_settings();
    $timezone = tempora_resolve_timezone($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $left = [];
    $rows = Agenda::rows($settings);
    // Campañas con un texto que dice cuántas quedan.
    $told = array_column(array_filter($rows, static fn (array $row): bool => $row['camp'] !== '' && str_contains(\Tempora\Adapters\WordPress\Templates::canon($row['text'] . $row['detail']), \Tempora\Adapters\WordPress\Templates::LEFT)), 'camp');
    foreach ($rows as $row) {
        if (!$row['on'] || !in_array($row['what'], ['discount', 'coupon'], true) || $row['max'] === ''
            || ($shown && !($row['what'] === 'discount' && $row['show']) && !in_array($row['camp'], $told, true))) {
            continue;
        }
        $rule = Agenda::rule($row, $registry);
        $next = $rule === null ? null : $runtime->next($rule, $timezone, $now);
        if ($next !== null && $next->contains($now)) {
            $left[$row['id']] = max(0, (int) $row['max'] - tempora_uses(Agenda::useKey($row, $next->start)));
        }
    }

    return $left;
}

/** Las páginas guardadas en caché llevan el precio escrito: se vacían cuando una oferta se agota o vuelve a tener sitio. */
function tempora_refresh_soldout(): void
{
    $out = array_keys(array_filter(tempora_offers_left(), static fn (int $left): bool => $left === 0));
    if ($out !== (array) get_option('tempora_soldout', [])) {
        update_option('tempora_soldout', $out, false);
        tempora_purge_page_cache();
    }
}
add_action('woocommerce_order_status_changed', static function (mixed $id, mixed $from, mixed $to, mixed $order): void {
    if ($order instanceof \WC_Order && $order->get_meta(TEMPORA_USE_META) !== '') {
        tempora_refresh_soldout();
    }
}, 99, 4);
add_action('woocommerce_trash_order', 'tempora_refresh_soldout', 99);

/** Cuántas quedan, sin caché: la página puede estar guardada, el número no. Solo de las ofertas que lo enseñan. */
add_action('rest_api_init', static function (): void {
    register_rest_route('tempora/v1', '/left', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => static function (): \WP_REST_Response {
            $response = new \WP_REST_Response((object) (tempora_has_shop() ? tempora_offers_left(true) : []));
            $response->header('Cache-Control', 'no-store');
            do_action('litespeed_control_set_nocache', 'tempora'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Name set by the caching plugins.

            return $response;
        },
    ]);
});
