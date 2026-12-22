<?php

declare(strict_types=1);

use Automattic\WooCommerce\Utilities\OrderUtil;
use Tempora\Site\Agenda;

if (!defined('ABSPATH')) {
    exit;
}

/*
 * El día de salida de una preventa: se avisa a la tienda de lo que toca entregar y, si ella quiere, a quien reservó.
 * Manda el día escrito en cada pedido. Si la tienda ha alargado la preventa, al cliente se le escribe cuando salga de verdad.
 */

/** Hora a la que se escribe: las descargas ya están abiertas y no se despierta a nadie. */
const TEMPORA_RELEASE_HOUR = 8;

/** Cuántos pedidos se atienden de una vez. */
const TEMPORA_RELEASE_BATCH = 50;

function tempora_release_zone(): \DateTimeZone
{
    return new \DateTimeZone(tempora_resolve_timezone(tempora_get_settings()));
}

function tempora_schedule_release(string $day): void
{
    if (!wp_next_scheduled('tempora_release', [$day])) {
        $at = (new \DateTimeImmutable($day, tempora_release_zone()))->setTime(TEMPORA_RELEASE_HOUR, 0)->getTimestamp();
        wp_schedule_single_event(max(time(), $at), 'tempora_release', [$day]);
    }
}

/** Vuelve a programar lo pendiente: al guardar la agenda, al cambiar la zona horaria y al activar el plugin. */
function tempora_schedule_releases(): void
{
    wp_unschedule_hook('tempora_release');
    if (!tempora_has_shop()) {
        return;
    }
    $days = [];
    foreach (tempora_release_rows() as $row) {
        $days[tempora_new_release($row['key']) ?? $row['release']] = true;
    }
    array_map('tempora_schedule_release', array_map('strval', array_keys($days)));
}
add_action('tempora_settings_saved', 'tempora_schedule_releases');

/** Estados de un pedido pagado que aún hay que entregar. @return list<string> */
function tempora_deliver_statuses(): array
{
    return array_values(array_diff(wc_get_is_paid_statuses(), ['completed']));
}

/**
 * Líneas de pedido reservadas.
 *
 * @param string|null $due null: las que están sin avisar; un día: las que ya han salido ese día y siguen por entregar
 * @return list<array{item:int,order:int,name:string,qty:int,key:string,release:string,status:string}>
 */
function tempora_release_rows(?string $due = null): array
{
    global $wpdb;

    [$orders, $id, $status] = OrderUtil::custom_orders_table_usage_is_enabled() ? [$wpdb->prefix . 'wc_orders', 'id', 'status'] : [$wpdb->posts, 'ID', 'post_status'];
    $items = $wpdb->prefix . 'woocommerce_order_items';
    $meta = $wpdb->prefix . 'woocommerce_order_itemmeta';
    $sql = "SELECT i.order_item_id AS item, i.order_id AS `order`, i.order_item_name AS name, q.meta_value AS qty, k.meta_value AS `key`, r.meta_value AS `release`, o.$status AS status
        FROM $meta r
        JOIN $meta k ON k.order_item_id = r.order_item_id AND k.meta_key = '_tempora_presale'
        JOIN $meta q ON q.order_item_id = r.order_item_id AND q.meta_key = '_qty'
        JOIN $items i ON i.order_item_id = r.order_item_id
        JOIN $orders o ON o.$id = i.order_id";
    if ($due === null) {
        $sql .= " LEFT JOIN $meta t ON t.order_item_id = r.order_item_id AND t.meta_key = '_tempora_told' WHERE r.meta_key = %s AND t.meta_id IS NULL ORDER BY i.order_id";
        $values = ['_tempora_release'];
    } else {
        $statuses = array_map(static fn (string $name): string => 'wc-' . $name, tempora_deliver_statuses()) ?: [''];
        $sql .= " WHERE r.meta_key = %s AND r.meta_value <= %s AND o.$status IN (" . implode(',', array_fill(0, count($statuses), '%s')) . ') ORDER BY i.order_id';
        $values = ['_tempora_release', $due, ...$statuses];
    }

    // phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table and column names come from the list above; every value goes through prepare(). It must be right now, so no cache.
    $found = (array) $wpdb->get_results($wpdb->prepare($sql, $values), ARRAY_A);

    return array_map(static fn (array $row): array => [
        'item' => (int) $row['item'], 'order' => (int) $row['order'], 'name' => (string) $row['name'], 'qty' => (int) $row['qty'],
        'key' => (string) $row['key'], 'release' => (string) $row['release'], 'status' => preg_replace('/^wc-/', '', (string) $row['status']),
    ], $found);
}

/** Si la preventa sigue abierta, el día en que saldrá ahora; null si ya ha acabado o se ha quitado. */
function tempora_new_release(string $key): ?string
{
    static $open = null;
    if ($open === null || doing_action('tempora_settings_saved')) {
        $open = [];
        $settings = tempora_get_settings();
        $now = new \DateTimeImmutable('now', tempora_release_zone());
        $runtime = tempora_runtime();
        $registry = $runtime->registry($settings);
        foreach (Agenda::rows($settings) as $row) {
            $rule = $row['on'] && $row['what'] === 'presale' ? Agenda::rule($row, $registry) : null;
            $next = $rule === null ? null : $runtime->next($rule, $now->getTimezone()->getName(), $now);
            if ($next !== null && $next->contains($now)) {
                $open[Agenda::useKey($row, $next->start)] = $next->end->modify('+1 day')->format('Y-m-d');
            }
        }
    }

    return $open[$key] ?? null;
}

/** Pedidos que toca entregar hoy. @return list<int> */
function tempora_due_orders(): array
{
    $rows = tempora_release_rows((new \DateTimeImmutable('now', tempora_release_zone()))->format('Y-m-d'));

    return array_values(array_unique(array_column(array_filter($rows, static fn (array $row): bool => tempora_new_release($row['key']) === null), 'order')));
}

function tempora_due_url(): string
{
    return admin_url(OrderUtil::custom_orders_table_usage_is_enabled() ? 'admin.php?page=wc-orders&tempora_due=1' : 'edit.php?post_type=shop_order&tempora_due=1');
}

/** Los dos correos se apagan, se encienden y se escriben en WooCommerce > Ajustes > Correos electrónicos. */
add_filter('woocommerce_email_classes', static function (mixed $emails): array {
    return (array) $emails + [
        'Tempora_Release_Shop' => new \Tempora\Adapters\WordPress\ReleaseShopEmail(),
        'Tempora_Release_Customer' => new \Tempora\Adapters\WordPress\ReleaseCustomerEmail(),
    ];
});

function tempora_release_email(string $name): ?\Tempora\Adapters\WordPress\ReleaseEmail
{
    $email = WC()->mailer()->get_emails()[$name] ?? null;

    return $email instanceof \Tempora\Adapters\WordPress\ReleaseEmail ? $email : null;
}

add_action('tempora_release', static function (mixed $day): void {
    if (!tempora_has_shop()) {
        return;
    }
    $today = (new \DateTimeImmutable('now', tempora_release_zone()))->format('Y-m-d');
    $out = [];
    $late = [];
    foreach (tempora_release_rows() as $row) {
        $new = tempora_new_release($row['key']);
        if ($new !== null) {
            tempora_schedule_release($new);
        }
        if ($row['release'] > $today) {
            continue;
        }
        if ($new === null) {
            $out[$row['order']][] = $row;
        } elseif ($row['release'] === $today && in_array($row['status'], tempora_deliver_statuses(), true)) {
            $late[] = $row + ['new' => $new];
        }
    }

    $paid = array_filter($out, static fn (array $rows): bool => in_array($rows[0]['status'], tempora_deliver_statuses(), true));
    $customer = tempora_release_email('Tempora_Release_Customer');
    $writes = $customer !== null && $customer->is_enabled();
    if ($day !== 'more' && ($paid !== [] || $late !== [])) {
        tempora_release_email('Tempora_Release_Shop')?->send_summary(array_merge(...array_values($paid)), $late, $writes);
    }

    foreach (array_slice($out, 0, TEMPORA_RELEASE_BATCH, true) as $orderId => $rows) {
        // Se apunta antes de escribir: si algo falla a medias, nadie recibe dos correos.
        foreach ($rows as $row) {
            wc_update_order_item_meta($row['item'], '_tempora_told', $today);
        }
        $order = isset($paid[$orderId]) && $writes ? wc_get_order($orderId) : null;
        if ($order instanceof \WC_Order) {
            $customer->send_order($order, array_column($rows, 'name'));
        }
    }
    if (count($out) > TEMPORA_RELEASE_BATCH) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, 'tempora_release', ['more']);
    }
});

/** En el escritorio, en los pedidos y en Tempora, mientras quede algo por entregar. */
add_action('admin_notices', static function (): void {
    $screen = get_current_screen();
    if ($screen === null || !tempora_has_shop() || !current_user_can('edit_shop_orders') // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce capability.
        || !in_array($screen->id, ['dashboard', 'toplevel_page_tempora', 'woocommerce_page_wc-orders', 'edit-shop_order'], true)) {
        return;
    }
    $count = count(tempora_due_orders());
    if ($count === 0) {
        return;
    }
    echo '<div class="notice notice-info tempora-due"><p><strong>' . esc_html(sprintf(
        /* translators: %s: number of orders */
        _n('%s pre-order to deliver', '%s pre-orders to deliver', $count, 'tempora-sole'),
        number_format_i18n($count)
    )) . '</strong><br />' . esc_html__('The product is already out. When you complete each order, it leaves this notice.', 'tempora-sole')
        . '</p><p><a class="button" href="' . esc_url(tempora_due_url()) . '">' . esc_html__('See the orders', 'tempora-sole') . '</a></p></div>';
});

/** «Ver los pedidos»: la lista de WooCommerce, solo con esos. */
function tempora_is_due_list(): bool
{
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A link that filters a list; it changes nothing.
    return is_admin() && isset($_GET['tempora_due']);
}
add_filter('woocommerce_order_list_table_prepare_items_query_args', static fn (mixed $args): mixed => is_array($args) && tempora_is_due_list() ? ['id' => tempora_due_orders() ?: [0]] + $args : $args);
add_filter('request', static fn (mixed $vars): mixed => is_array($vars) && ($vars['post_type'] ?? '') === 'shop_order' && tempora_is_due_list() ? ['post__in' => tempora_due_orders() ?: [0]] + $vars : $vars);
