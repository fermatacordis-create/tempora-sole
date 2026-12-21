<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\Cache\TypeListInterface as Caches;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Tempora\Web\Offers;

/**
 * Los descuentos de Tempora. No se guarda nada en los productos ni en las reglas de precios: Magento pregunta por el
 * precio de dos maneras (la ficha y las listas, a Pricing\Price; el carrito y el pedido, a Observer\FinalPrice) y las
 * dos acaban aquí.
 */
class Prices
{
    /** El precio de estos sale de sus piezas, o el descuento no se puede repartir: se elige lo que llevan dentro. */
    public const WHOLE = ['bundle', 'configurable', 'grouped', 'giftcard'];

    private const MARK = 'tempora_prices';

    /** @var array<int, float> Parte que se descuenta a cada producto. */
    private array $shares = [];
    private int $since = 0;

    public function __construct(
        private readonly MagentoHost $host,
        private readonly ResourceConnection $db,
        private readonly MetadataPool $metadata,
        private readonly PriceCurrencyInterface $currency,
        private readonly Caches $caches,
    ) {}

    /** Precio rebajado, en la moneda base y sin mirar otras rebajas: quien pregunta se queda el más bajo. */
    public function sale(Product $product): ?float
    {
        if (!$this->isOn() || in_array($product->getTypeId(), self::WHOLE, true)) {
            return null;
        }
        $price = (float) $product->getPrice();
        $id = (int) $product->getId();
        if ($price <= 0 || $id === 0) {
            return null;
        }
        $this->load([$id]);
        $share = $this->shares[$id];

        // Redondeado aquí, para que la ficha y el carrito partan del mismo número.
        return $share > 0 ? (float) $this->currency->round($price * (1 - $share)) : null;
    }

    public function isOn(): bool
    {
        // Las tareas largas de Magento viven horas: lo sabido se olvida al minuto.
        if (time() - $this->since > 60) {
            Offers::forget();
            $this->shares = [];
            $this->since = time();
        }
        try {
            $this->host->start(false);

            return Offers::now() !== [];
        } catch (\Throwable) {
            return false;
        }
    }

    /** De una vez para toda una lista. @param list<int> $ids */
    public function load(array $ids): void
    {
        $ids = array_values(array_diff(array_unique(array_map('intval', $ids)), array_keys($this->shares)));
        if ($ids === [] || !$this->isOn()) {
            return;
        }
        $this->shares += array_fill_keys($ids, 0.0);
        $db = $this->db->getConnection();
        // Lo que se elige para un producto con tallas o colores vale para cada una de ellas.
        $link = $this->metadata->getMetadata(ProductInterface::class)->getLinkField();
        $family = array_combine($ids, array_map(static fn (int $id): array => [$id], $ids));
        $rows = $db->fetchAll($db->select()->distinct()->from(['l' => $this->db->getTableName('catalog_product_super_link')], ['child' => 'product_id'])
            ->join(['p' => $this->db->getTableName('catalog_product_entity')], 'p.' . $link . ' = l.parent_id', ['parent' => 'entity_id'])->where('l.product_id IN (?)', $ids));
        foreach ($rows as $row) {
            $family[(int) $row['child']][] = (int) $row['parent'];
        }
        $categories = null;
        foreach ($family as $id => $members) {
            foreach ($members as $member) {
                $of = function () use (&$categories, $family, $member): array {
                    $categories ??= $this->categoriesOf(array_merge(...array_values($family)));

                    return $categories[$member] ?? [];
                };
                $this->shares[$id] = max($this->shares[$id], Offers::share($member, $of));
            }
        }
    }

    /** Las categorías de cada producto y las que las contienen. @param list<int> $products @return array<int, list<int>> */
    private function categoriesOf(array $products): array
    {
        $db = $this->db->getConnection();
        $rows = $db->fetchAll($db->select()->distinct()->from(['c' => $this->db->getTableName('catalog_category_product')], ['product_id'])
            ->join(['e' => $this->db->getTableName('catalog_category_entity')], 'e.entity_id = c.category_id', ['path'])->where('c.product_id IN (?)', array_unique($products)));
        $found = [];
        foreach ($rows as $row) {
            foreach (explode('/', (string) $row['path']) as $category) {
                $found[(int) $row['product_id']][(int) $category] = (int) $category;
            }
        }

        return array_map('array_values', $found);
    }

    /**
     * Cuando empieza, cambia o acaba un descuento: las páginas guardadas con los precios de antes ya no valen, y los
     * carritos a medias se vuelven a sumar la próxima vez que se abran.
     */
    public function refresh(): void
    {
        try {
            $this->host->start(false);
            $this->since = $this->since ?: time();
            $mark = Offers::mark();
            if ($mark === (string) $this->host->get(self::MARK)) {
                return;
            }
            $this->host->set(self::MARK, $mark === '' ? null : $mark);
            $quotes = $this->db->getConnection('checkout');
            $quotes->update($this->db->getTableName('quote', 'checkout'), ['trigger_recollect' => 1, 'updated_at' => new \Zend_Db_Expr('updated_at')], ['is_active = 1', 'items_count > 0']);
            $this->caches->cleanType('block_html');
            $this->caches->cleanType('full_page');
            $this->host->purge();
        } catch (\Throwable) {
            // Lo peor que puede pasar es que una página guardada tarde en ponerse al día. El carrito siempre cobra bien.
        }
    }
}
