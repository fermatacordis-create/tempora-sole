<?php

declare(strict_types=1);

namespace Tempora\Web;

/** Lo pone el Host de un sistema con tienda que sabe aplicar los descuentos de Offers. */
interface Shop
{
    /**
     * Nombres de estos productos. Los que ya no existen, no salen.
     *
     * @param list<int> $ids
     * @return array<int, string>
     */
    public function products(array $ids): array;

    /** Productos cuyo nombre o referencia contiene el texto: unos veinte. @return array<int, string> */
    public function findProducts(string $text): array;

    /** @return array<int, string> */
    public function categories(): array;

    /** Dirección del producto en la web. */
    public function productUrl(int $id): string;
}
