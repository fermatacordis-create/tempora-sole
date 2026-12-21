<?php

/**
 * El carrito de la tienda, con los descuentos de Tempora ya aplicados. Todo lo demás lo hace el que había:
 * los totales, los impuestos y el pedido salen de getProducts().
 *
 * @license GPL-2.0-or-later
 */
class TemporaCart extends TemporaParentCart
{
    private mixed $temporaBefore = null;
    private array $temporaAfter = [];

    public function getProducts(): array
    {
        $lines = parent::getProducts();
        // Se pide muchas veces en cada página: las cuentas se hacen una.
        if ($lines !== $this->temporaBefore) {
            $this->temporaBefore = $lines;
            $this->temporaAfter = TemporaPrices::cart($lines);
        }

        return $this->temporaAfter;
    }
}
