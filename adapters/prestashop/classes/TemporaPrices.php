<?php
/**
 * Los descuentos de Tempora, dichos como los dice PrestaShop: un «precio específico» en porcentaje.
 *
 * No se guarda nada en los productos ni en la tabla de precios específicos. PrestaShop calcula cada precio y avisa;
 * si el descuento de Tempora lo mejora, se cambia ahí y se deja apuntado en la memoria de esa página, que es de donde
 * después lo leen la ficha, el carrito, los vales que no valen para lo rebajado y el pedido. Al acabar la fecha, no queda nada.
 *
 * @author    Notorius Vision · OPNV Systems
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use Tempora\Web\Offers;

class TemporaPrices extends SpecificPrice
{
    /** @var bool|null */
    private static $on = null;

    /** @var array<int, list<int>> */
    private static $parents = [];

    /**
     * Solo donde compra el cliente. En el panel, en las API y en las tareas programadas se ven los precios de verdad:
     * si no, un programa de facturación podría copiar el rebajado como bueno.
     */
    public static function isShopping(): bool
    {
        // Los avisos de pago de algunos bancos llegan a un archivo suelto del módulo: tienen que ver el mismo total que el cliente.
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');

        return !defined('_PS_ADMIN_DIR_') && !defined('_PS_API_IN_USE_') && PHP_SAPI !== 'cli'
            && (!defined('_PS_APP_ID_') || _PS_APP_ID_ === 'front')
            && strpos($script, '/webservice/') === false && strpos($script, 'indexer') === false;
    }

    private static function isOn(): bool
    {
        if (self::$on !== null) {
            return self::$on;
        }
        self::$on = false;
        if (!self::isShopping()) {
            return false;
        }
        Tempora\Web\Kit::start(new TemporaHost(Context::getContext()));
        if (Offers::now() === []) {
            return false;
        }
        // Una tienda sin ningún precio específico no llega a mirar si los hay. Solo para esta página: no se guarda.
        Configuration::set('PS_SPECIFIC_PRICE_FEATURE_ACTIVE', 1);
        self::$_hasGlobalProductRules = true;
        // Que PrestaShop averigüe ya qué campos usa: la clave de su memoria depende de eso y no debe cambiar a mitad de página.
        self::computeExtraConditions(1, 1, 1, 1);

        return self::$on = true;
    }

    /** Las piezas de la portada guardadas con los precios de antes ya no valen cuando empieza o acaba un descuento. */
    public static function refresh(): void
    {
        if (!self::isShopping()) {
            return;
        }
        self::isOn();
        $host = Tempora\Web\Kit::host();
        $mark = Offers::mark();
        if ($mark !== (string) $host->get('tempora_prices')) {
            $host->set('tempora_prices', $mark === '' ? null : $mark);
            Tools::clearCache(Context::getContext()->smarty);
            $host->purge();
        }
    }

    /**
     * Lo que manda PrestaShop en «actionProductPriceCalculation». Tres de los datos son referencias: cambiarlos cambia el precio.
     *
     * @param array<string, mixed> $p
     */
    public static function apply(array $p): void
    {
        $own = $p['specific_price'];
        if (!empty($own['tempora']) || !self::isOn()) {
            return;
        }
        $id = (int) $p['id_product'];
        $share = Offers::share($id, static function () use ($id): array {
            return self::categoriesOf($id);
        });
        $group = $p['use_group_reduction'] ? self::groupFactor($id, (int) $p['id_group']) : 1.0;
        if ($share <= 0 || $group <= 0) {
            return;
        }

        // Lo que costaría hoy sin Tempora y sin el descuento de grupo, que se aplica siempre al final.
        $base = (float) $p['price'] / $group + ($p['use_reduc'] ? (float) $p['specific_price_reduction'] : 0.0);
        $today = $base - self::reductionOf($own ?: [], $base, $p);
        $normal = $base + self::fixedGap($own ?: [], $p);
        $sale = $normal * (1 - $share);
        // No se suman: se queda el más bajo.
        if ($normal <= 0 || $sale >= $today - 0.000001) {
            return;
        }

        $offer = [
            'tempora' => true, 'id_specific_price' => 0, 'id_specific_price_rule' => 0, 'id_cart' => 0, 'id_product' => $id, 'id_shop' => 0, 'id_shop_group' => 0,
            'id_currency' => 0, 'id_country' => 0, 'id_group' => 0, 'id_customer' => 0, 'id_product_attribute' => 0, 'price' => '-1.000000', 'from_quantity' => 1,
            'reduction' => (string) $share, 'reduction_tax' => 1, 'reduction_type' => 'percentage', 'from' => '0000-00-00 00:00:00', 'to' => '0000-00-00 00:00:00', 'score' => 0,
        ];
        $p['specific_price'] = $offer;
        $p['specific_price_reduction'] = $p['use_reduc'] || $p['only_reduc'] ? $normal - $sale : 0.0;
        $p['price'] = ($p['use_reduc'] ? $sale : $normal) * $group;
        self::$_specificPriceCache[self::computeKey($id, $p['id_shop'], $p['id_currency'], $p['id_country'], $p['id_group'], $p['quantity'], $p['id_product_attribute'], $p['id_customer'], $p['id_cart'], $p['real_quantity'])] = $offer;
    }

    private static function groupFactor(int $product, int $group): float
    {
        $category = GroupReduction::getValueForProduct($product, $group);

        return 1 - ($category !== false ? (float) $category : (float) Group::getReductionByIdGroup($group) / 100);
    }

    /** Lo que ya rebaja el precio específico que tenga el producto. */
    private static function reductionOf(array $own, float $base, array $p): float
    {
        if ($own === []) {
            return 0.0;
        }
        if ($own['reduction_type'] !== 'amount') {
            return $base * (float) $own['reduction'];
        }
        $amount = (float) ($own['id_currency'] ? $own['reduction'] : Tools::convertPrice((float) $own['reduction'], $p['id_currency']));
        if ((bool) $p['use_tax'] === (bool) $own['reduction_tax']) {
            return $amount;
        }

        return (float) ($p['use_tax'] ? self::taxes($p)->addTaxes($amount) : self::taxes($p)->removeTaxes($amount));
    }

    /** Un precio específico también puede ser un precio fijo: cuánto le falta para ser el normal del producto. */
    private static function fixedGap(array $own, array $p): float
    {
        if ($own === [] || (float) $own['price'] < 0) {
            return 0.0;
        }
        $row = Db::getInstance()->getRow('SELECT ps.`price`, IFNULL(pas.`price`, 0) AS `extra` FROM `' . _DB_PREFIX_ . 'product_shop` ps
            LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute_shop` pas ON pas.`id_product` = ps.`id_product` AND pas.`id_shop` = ps.`id_shop` AND pas.`id_product_attribute` = ' . (int) $p['id_product_attribute'] . '
            WHERE ps.`id_product` = ' . (int) $p['id_product'] . ' AND ps.`id_shop` = ' . (int) $p['id_shop']);
        if (!$row) {
            return 0.0;
        }
        $normal = (float) $row['price'] + ($own['id_product_attribute'] ? (float) $row['extra'] : 0.0);
        $gap = (float) Tools::convertPrice($normal, $p['id_currency']) - (float) $own['price'];

        return $p['use_tax'] ? (float) self::taxes($p)->addTaxes($gap) : $gap;
    }

    private static function taxes(array $p): TaxCalculator
    {
        return TaxManagerFactory::getManager($p['address'], Product::getIdTaxRulesGroupByIdProduct((int) $p['id_product'], $p['context']))->getTaxCalculator();
    }

    /** Las categorías del producto y las que las contienen. @return list<int> */
    private static function categoriesOf(int $product): array
    {
        if (!isset(self::$parents[$product])) {
            $rows = Db::getInstance()->executeS('SELECT DISTINCT a.`id_category` FROM `' . _DB_PREFIX_ . 'category_product` cp
                INNER JOIN `' . _DB_PREFIX_ . 'category` c ON c.`id_category` = cp.`id_category`
                INNER JOIN `' . _DB_PREFIX_ . 'category` a ON a.`nleft` <= c.`nleft` AND a.`nright` >= c.`nright`
                WHERE cp.`id_product` = ' . $product);
            self::$parents[$product] = array_map('intval', array_column($rows ?: [], 'id_category'));
        }

        return self::$parents[$product];
    }

    /**
     * La página «Ofertas» solo mira la tabla de precios específicos: se le añaden los productos rebajados por Tempora.
     *
     * @param PrestaShop\PrestaShop\Core\Product\Search\ProductSearchQuery $query
     * @param PrestaShop\PrestaShop\Core\Product\Search\ProductSearchResult $result
     */
    public static function onSale($query, $result): void
    {
        // Con un filtro puesto manda el buscador de la tienda.
        if ($query->getQueryType() !== 'prices-drop' || $query->getEncodedFacets() || !self::isOn()) {
            return;
        }
        $context = Context::getContext();
        $now = date('Y-m-d H:i:00');
        $address = $context->country->id;
        $ids = array_map('intval', self::getProductIdByDate($context->shop->id, $context->currency->id, $address, $context->customer->id_default_group, $now, $now, $context->customer->id) ?: []);
        $cats = [];
        $all = false;
        foreach (Offers::now() as $row) {
            $all = $all || ($row['products'] === [] && $row['cats'] === []);
            $ids = array_merge($ids, $row['products']);
            $cats = array_merge($cats, $row['cats']);
        }
        $list = static function (array $numbers): string {
            return implode(',', array_unique(array_map('intval', $numbers ?: [0])));
        };
        $where = $all ? '' : ' AND (p.`id_product` IN (' . $list($ids) . ') OR p.`id_product` IN (SELECT cp.`id_product` FROM `' . _DB_PREFIX_ . 'category_product` cp
            INNER JOIN `' . _DB_PREFIX_ . 'category` c ON c.`id_category` = cp.`id_category`
            INNER JOIN `' . _DB_PREFIX_ . 'category` a ON a.`nleft` <= c.`nleft` AND a.`nright` >= c.`nright` WHERE a.`id_category` IN (' . $list($cats) . ')))';
        if (Group::isFeatureActive()) {
            $where .= ' AND EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'category_product` cp INNER JOIN `' . _DB_PREFIX_ . 'category_group` cg ON cg.`id_category` = cp.`id_category`
                WHERE cp.`id_product` = p.`id_product` AND cg.`id_group` IN (' . $list(FrontController::getCurrentCustomerGroups() ?: [(int) Group::getCurrent()->id]) . '))';
        }
        $from = ' FROM `' . _DB_PREFIX_ . 'product` p ' . Shop::addSqlAssociation('product', 'p') . '
            INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $context->language->id . ' AND pl.`id_shop` = ' . (int) $context->shop->id . '
            WHERE product_shop.`active` = 1 AND product_shop.`show_price` = 1 AND product_shop.`visibility` IN ("both", "catalog")' . $where;
        $columns = ['name' => 'pl.`name`', 'price' => 'product_shop.`price`', 'date_add' => 'product_shop.`date_add`', 'date_upd' => 'product_shop.`date_upd`', 'reference' => 'p.`reference`'];
        $order = $query->getSortOrder();
        $column = $columns[$order->toLegacyOrderBy()] ?? $columns['price'];
        $way = strtolower((string) $order->toLegacyOrderWay()) === 'asc' && isset($columns[$order->toLegacyOrderBy()]) ? 'ASC' : 'DESC';
        $size = max(1, (int) $query->getResultsPerPage());

        $products = Db::getInstance()->executeS('SELECT p.`id_product`' . $from . ' ORDER BY ' . $column . ' ' . $way . ', p.`id_product` LIMIT ' . (max(1, (int) $query->getPage()) - 1) * $size . ', ' . $size) ?: [];
        $result->setProducts($products);
        $result->setTotalProductsCount((int) Db::getInstance()->getValue('SELECT COUNT(*)' . $from));
        // Los filtros se habían contado con la otra lista.
        $result->setFacetCollection(new PrestaShop\PrestaShop\Core\Product\Search\FacetCollection());
        $sorts = 'PrestaShop\PrestaShop\Core\Product\Search\SortOrdersCollection';
        if (!$result->getAvailableSortOrders() && class_exists($sorts)) {
            $result->setAvailableSortOrders((new $sorts($context->getTranslator()))->getDefaults());
        }
    }
}
