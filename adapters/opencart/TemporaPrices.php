<?php

/**
 * Los descuentos de Tempora en OpenCart, dichos como los dice OpenCart: una «oferta» (special) por producto.
 *
 * No se guarda nada en los productos. Cuando la tienda pide un producto o una lista, se le pone la oferta al vuelo;
 * y el carrito, que hace sus propias cuentas, se cambia por uno que hace las mismas y después aplica lo de aquí.
 * El mismo archivo sirve para la 3 y la 4.
 *
 * @license GPL-2.0-or-later
 */

use Tempora\Web\Offers;

final class TemporaPrices
{
    private const ONE = ['getProduct'];
    private const LISTS = ['getProducts', 'getRelated', 'getProductRelated', 'getLatest', 'getLatestProducts', 'getBestSellers', 'getBestSellerProducts', 'getPopularProducts'];
    private const SALES = ['getSpecials', 'getProductSpecials'];
    private const TOTALS = ['getTotalSpecials', 'getTotalProductSpecials'];

    private static ?object $registry = null;
    private static bool $on = false;

    /** @var array<int, array{price: float, share: float}> */
    private static array $known = [];

    /** Al empezar cada página de la tienda, antes de que nadie mire un precio. */
    public static function start(object $registry, Tempora\Web\Host $host): void
    {
        if (self::$registry !== null) {
            return;
        }
        self::$registry = $registry;
        try {
            Tempora\Web\Kit::start($host);
            $cart = $registry->get('cart');
            if (!is_object($cart) || Offers::now() === []) {
                return;
            }
            // Se amplía el carrito que haya, sea el de OpenCart o el de otra extensión. Si no se puede, no hay descuento en
            // ningún sitio: la ficha nunca promete un precio que el carrito no cobra.
            class_alias(get_class($cart), 'TemporaParentCart');
            require_once __DIR__ . '/TemporaCart.php';
            self::$on = true;
            $registry->set('cart', new TemporaCart($registry));
        } catch (Throwable) {
            self::$on = false;
        }
    }

    /** Lo que acaba de devolver un modelo de la tienda. */
    public static function model(string $route, array $args, mixed &$output): void
    {
        if (!self::$on) {
            return;
        }
        $method = (string) preg_replace('~^.*[/.]~', '', $route);
        if (in_array($method, self::ONE, true) && is_array($output)) {
            $output = self::products([$output])[0];
        } elseif (in_array($method, self::LISTS, true) && is_array($output)) {
            $output = self::products($output);
        } elseif (in_array($method, self::SALES, true)) {
            $output = self::sales((array) ($args[0] ?? []));
        } elseif (in_array($method, self::TOTALS, true)) {
            $output = (int) self::db()->query('SELECT COUNT(*) AS `total`' . self::onSale())->row['total'];
        }
    }

    /** @param array<int|string, mixed> $products filas de producto, como las da el modelo */
    private static function products(array $products): array
    {
        self::load(array_map(static fn (mixed $row): int => (int) (is_array($row) ? $row['product_id'] ?? 0 : 0), $products));
        foreach ($products as &$row) {
            if (!is_array($row) || !isset($row['product_id'], $row['price'])) {
                continue;
            }
            // Una oferta a cero en la 3 es «gratis».
            $today = is_numeric($row['special'] ?? null) ? $row['special'] : (($row['discount'] ?? 0) ?: $row['price']);
            $sale = self::sale((int) $row['product_id'], (float) $today);
            if ($sale !== null) {
                $row['special'] = $sale;
            }
        }

        return $products;
    }

    /**
     * Las líneas del carrito. El precio de las opciones no se rebaja, igual que en las ofertas de OpenCart.
     *
     * @param array<int|string, array<string, mixed>> $lines
     */
    public static function cart(array $lines): array
    {
        if (!self::$on || $lines === []) {
            return $lines;
        }
        self::load(array_map(static fn (array $line): int => (int) $line['product_id'], $lines));
        $fixed = self::fixed(array_map(static fn (array $line): int => (int) $line['cart_id'], $lines));
        foreach ($lines as &$line) {
            if (!empty($line['subscription']) || !empty($line['recurring']) || isset($fixed[(int) $line['cart_id']])) {
                continue;
            }
            $options = 0.0;
            foreach ($line['option'] as $option) {
                $options += (float) ($option['price'] ?? 0) * (['+' => 1, '-' => -1][$option['price_prefix'] ?? ''] ?? 0);
            }
            $sale = self::sale((int) $line['product_id'], (float) $line['price'] - $options);
            if ($sale !== null) {
                $line['price'] = $sale + $options;
                $line['total'] = $line['price'] * $line['quantity'];
            }
        }

        return $lines;
    }

    /** Líneas con el precio puesto a mano: pedidos que se corrigen desde el panel de la 4. @return array<int, true> */
    private static function fixed(array $ids): array
    {
        $fixed = [];
        if (self::is4()) {
            foreach (self::db()->query('SELECT `cart_id`, `override` FROM `' . DB_PREFIX . 'cart` WHERE `cart_id` IN (' . self::list($ids) . ')')->rows as $row) {
                if (isset(((array) json_decode((string) $row['override'], true))['price'])) {
                    $fixed[(int) $row['cart_id']] = true;
                }
            }
        }

        return $fixed;
    }

    /** Precio con el descuento, o null si no mejora el de hoy: no se suman, se queda el más bajo. */
    private static function sale(int $id, float $today): ?float
    {
        self::load([$id]);
        ['price' => $price, 'share' => $share] = self::$known[$id];
        // Con cuatro decimales, que son los que guarda el pedido.
        $sale = round($price * (1 - $share), 4);

        return $share > 0 && $price > 0 && $sale < $today - 0.00001 ? $sale : null;
    }

    /** Precio normal y descuento de cada producto, de una vez para toda la lista. */
    private static function load(array $ids): void
    {
        $ids = array_diff(array_unique($ids), array_keys(self::$known), [0]);
        if ($ids === []) {
            return;
        }
        self::$known += array_fill_keys($ids, ['price' => 0.0, 'share' => 0.0]);
        $rows = self::db()->query('SELECT p.`product_id`, p.`price`, ' . (self::is4() ? 'p.`master_id`' : '0') . ' AS `master` FROM `' . DB_PREFIX . 'product` p WHERE p.`product_id` IN (' . self::list($ids) . ')' . self::notSubscribed())->rows;
        foreach ($rows as $row) {
            $share = 0.0;
            // Lo que se elige para un producto vale también para sus variantes.
            foreach (array_filter([(int) $row['product_id'], (int) $row['master']]) as $id) {
                $share = max($share, Offers::share($id, static fn (): array => self::categoriesOf($id)));
            }
            self::$known[(int) $row['product_id']] = ['price' => (float) $row['price'], 'share' => $share];
        }
    }

    /** Las categorías del producto y las que las contienen. @return list<int> */
    private static function categoriesOf(int $product): array
    {
        return array_map('intval', array_column(self::db()->query('SELECT DISTINCT cp.`path_id` FROM `' . DB_PREFIX . 'product_to_category` pc
            INNER JOIN `' . DB_PREFIX . 'category_path` cp ON cp.`category_id` = pc.`category_id` WHERE pc.`product_id` = ' . $product)->rows, 'path_id'));
    }

    /** Lo que se cobra por plazos tiene su propio precio: no se toca. */
    private static function notSubscribed(): string
    {
        return ' AND NOT EXISTS (SELECT 1 FROM `' . DB_PREFIX . (self::is4() ? 'product_subscription' : 'product_recurring') . '` pr WHERE pr.`product_id` = p.`product_id`)';
    }

    /* La página «Ofertas» solo mira las ofertas guardadas: se le añaden los productos de Tempora. */

    private static function sales(array $data): array
    {
        $sorts = ['pd.name' => 'LCASE(pd.`name`)', 'p.model' => 'LCASE(p.`model`)', 'p.sort_order' => 'p.`sort_order`', 'ps.price' => self::saleSql(), 'p.price' => self::saleSql(),
            'rating' => self::is4() ? 'p.`rating`' : '(SELECT AVG(r.`rating`) FROM `' . DB_PREFIX . 'review` r WHERE r.`product_id` = p.`product_id` AND r.`status` = 1)'];
        $way = ($data['order'] ?? '') === 'DESC' ? ' DESC' : ' ASC';
        $limit = isset($data['start']) || isset($data['limit']) ? ' LIMIT ' . max(0, (int) ($data['start'] ?? 0)) . ',' . ((int) ($data['limit'] ?? 20) ?: 20) : '';
        $rows = self::db()->query('SELECT p.`product_id`' . self::onSale() . ' ORDER BY ' . ($sorts[(string) ($data['sort'] ?? '')] ?? 'p.`sort_order`') . $way . ', LCASE(pd.`name`)' . $way . ', p.`product_id`' . $limit)->rows;
        $products = [];
        foreach ($rows as $row) {
            $product = self::$registry->get('model_catalog_product')->getProduct((int) $row['product_id']);
            if ($product) {
                $products[(int) $row['product_id']] = $product;
            }
        }

        return $products;
    }

    private static function onSale(): string
    {
        $config = self::$registry->get('config');

        return ' FROM `' . DB_PREFIX . 'product` p
            INNER JOIN `' . DB_PREFIX . 'product_to_store` p2s ON p2s.`product_id` = p.`product_id` AND p2s.`store_id` = ' . (int) $config->get('config_store_id') . '
            INNER JOIN `' . DB_PREFIX . 'product_description` pd ON pd.`product_id` = p.`product_id` AND pd.`language_id` = ' . (int) $config->get('config_language_id') . '
            WHERE p.`status` = 1 AND p.`date_available` <= NOW() AND (' . self::ownSql() . ' IS NOT NULL OR (p.`price` > 0 AND (' . implode(' OR ', array_map([self::class, 'covers'], Offers::now())) . ')' . self::notSubscribed() . '))';
    }

    /** ¿Le toca esta línea? Lo mismo que Discounts::covers(), en la base de datos. */
    private static function covers(array $row): string
    {
        if ($row['products'] === [] && $row['cats'] === []) {
            return '1=1';
        }
        $products = self::list($row['products']);
        $parts = ['p.`product_id` IN (' . $products . ')'];
        $mine = 'pc.`product_id` = p.`product_id`';
        if (self::is4()) {
            $parts[] = '(p.`master_id` > 0 AND p.`master_id` IN (' . $products . '))';
            $mine = 'pc.`product_id` IN (p.`product_id`, p.`master_id`)';
        }
        if ($row['cats'] !== []) {
            $parts[] = 'EXISTS (SELECT 1 FROM `' . DB_PREFIX . 'product_to_category` pc INNER JOIN `' . DB_PREFIX . 'category_path` cp ON cp.`category_id` = pc.`category_id` WHERE ' . $mine . ' AND cp.`path_id` IN (' . self::list($row['cats']) . '))';
        }

        return '(' . implode(' OR ', $parts) . ')';
    }

    /** La oferta que ya tenga el producto en OpenCart. */
    private static function ownSql(): string
    {
        $price = self::is4() ? "CASE s.`type` WHEN 'P' THEN p.`price` * (1 - s.`price` / 100) WHEN 'S' THEN p.`price` - s.`price` ELSE s.`price` END" : 's.`price`';

        return '(SELECT ' . $price . ' FROM `' . DB_PREFIX . (self::is4() ? 'product_discount` s WHERE s.`quantity` = 1 AND s.`special` = 1 AND' : 'product_special` s WHERE') . ' s.`product_id` = p.`product_id`
            AND s.`customer_group_id` = ' . (int) self::$registry->get('config')->get('config_customer_group_id') . "
            AND (s.`date_start` = '0000-00-00' OR s.`date_start` < NOW()) AND (s.`date_end` = '0000-00-00' OR s.`date_end` > NOW()) ORDER BY s.`priority`, s.`price` LIMIT 1)";
    }

    /** Lo que cuesta hoy, para ordenar. */
    private static function saleSql(): string
    {
        $rows = Offers::now();
        usort($rows, static fn (array $a, array $b): int => (float) $b['amount'] <=> (float) $a['amount']);
        $case = '';
        foreach ($rows as $row) {
            $case .= ' WHEN ' . self::covers($row) . ' THEN ' . sprintf('%.6F', 1 - (float) $row['amount'] / 100);
        }

        return 'LEAST(IFNULL(' . self::ownSql() . ', p.`price`), p.`price` * CASE' . $case . ' ELSE 1 END)';
    }

    private static function db(): object
    {
        return self::$registry->get('db');
    }

    private static function is4(): bool
    {
        return version_compare(VERSION, '4.0', '>=');
    }

    private static function list(array $ids): string
    {
        return implode(',', array_map('intval', $ids ?: [0]));
    }
}
