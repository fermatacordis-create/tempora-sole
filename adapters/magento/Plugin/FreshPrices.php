<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Plugin;

use Magento\Framework\App\FrontControllerInterface;
use NotoriusVision\Tempora\Model\Prices;

/** Antes de que Magento mire si tiene la página guardada: si ha empezado o acabado un descuento, no vale. */
class FreshPrices
{
    public function __construct(private readonly Prices $prices) {}

    public function beforeDispatch(FrontControllerInterface $subject): void
    {
        $this->prices->refresh();
    }
}
