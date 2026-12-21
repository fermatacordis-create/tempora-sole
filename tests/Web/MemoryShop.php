<?php

declare(strict_types=1);

namespace Tempora\Tests\Web;

use Tempora\Web\Shop;

/** El mismo sistema de mentira, con una tienda de un solo producto. */
final class MemoryShop extends MemoryHost implements Shop
{
    public function products(array $ids): array
    {
        return array_intersect_key([7 => 'Taza roja'], array_flip($ids));
    }

    public function findProducts(string $text): array
    {
        return stripos('Taza roja', $text) === false ? [] : [7 => 'Taza roja'];
    }

    public function categories(): array
    {
        return [3 => 'Menaje'];
    }

    public function productUrl(int $id): string
    {
        return 'https://ejemplo.test/taza';
    }
}
