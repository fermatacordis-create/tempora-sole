<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Pricing\Price;

use Magento\Catalog\Model\Product;
use Magento\Framework\Pricing\Adjustment\CalculatorInterface;
use Magento\Framework\Pricing\Price\AbstractPrice;
use Magento\Framework\Pricing\Price\BasePriceProviderInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use NotoriusVision\Tempora\Model\Prices;

/** Un precio más de los que Magento compara en la ficha y en las listas. Se queda el más bajo. */
class TemporaPrice extends AbstractPrice implements BasePriceProviderInterface
{
    public const PRICE_CODE = 'tempora_price';

    public function __construct(Product $saleableItem, $quantity, CalculatorInterface $calculator, PriceCurrencyInterface $priceCurrency, private readonly Prices $prices)
    {
        parent::__construct($saleableItem, $quantity, $calculator, $priceCurrency);
    }

    /** @return float|false */
    public function getValue()
    {
        if ($this->value === null) {
            $sale = $this->prices->sale($this->product);
            $this->value = $sale === null ? false : (float) $this->priceCurrency->convertAndRound($sale);
        }

        return $this->value;
    }
}
