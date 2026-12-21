<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Observer;

use Magento\Catalog\Model\Product;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use NotoriusVision\Tempora\Model\Prices;

/** El carrito y el pedido. Magento ya ha puesto el mejor de sus precios; si el de Tempora es más bajo, vale ese. */
class FinalPrice implements ObserverInterface
{
    public function __construct(private readonly Prices $prices) {}

    public function execute(Observer $observer): void
    {
        $product = $observer->getEvent()->getData('product');
        if (!$product instanceof Product) {
            return;
        }
        $sale = $this->prices->sale($product);
        if ($sale !== null && $sale < (float) $product->getData('final_price')) {
            $product->setFinalPrice($sale);
        }
    }
}
