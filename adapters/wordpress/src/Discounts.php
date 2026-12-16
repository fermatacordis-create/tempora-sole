<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

/** Cuentas de los descuentos. No conoce WooCommerce. */
final class Discounts
{
    /**
     * Precio con el mejor descuento, o null si no mejora el que ya tiene.
     * Se calcula sobre el precio normal: no se suma a otra rebaja, gana la más baja.
     *
     * @param list<float> $percents
     */
    public static function best(float $regular, float $current, array $percents, int $decimals): ?float
    {
        if ($regular <= 0 || $percents === []) {
            return null;
        }

        $price = round($regular * (100 - max($percents)) / 100, $decimals);

        return $price < $current ? $price : null;
    }

    /**
     * Porcentajes que tocan a un producto. Una línea sin categorías vale para toda la tienda.
     *
     * @param list<array<string, mixed>> $rows líneas de la agenda
     * @param list<int> $categories las del producto y las que las contienen
     * @return list<float>
     */
    public static function percents(array $rows, array $categories): array
    {
        $rows = array_filter($rows, static fn (array $row): bool => $row['cats'] === [] || array_intersect($row['cats'], $categories) !== []);

        return array_values(array_map(static fn (array $row): float => (float) $row['amount'], $rows));
    }
}
