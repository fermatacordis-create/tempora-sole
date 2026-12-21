<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use NotoriusVision\Tempora\Model\Prices;

/** Una lista recién leída: se averigua de una vez qué descuento tiene cada producto, y no de uno en uno. */
class ProductList implements ObserverInterface
{
    public function __construct(private readonly Prices $prices) {}

    public function execute(Observer $observer): void
    {
        if ($this->prices->isOn()) {
            $this->prices->load(array_keys($observer->getEvent()->getData('collection')->getItems()));
        }
    }
}
