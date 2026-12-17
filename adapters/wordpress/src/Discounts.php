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
     * ¿Le toca esta línea al producto? Sin productos ni categorías, vale para toda la tienda.
     *
     * @param list<int> $categories las del producto y las que las contienen
     */
    public static function covers(array $row, int $product, array $categories): bool
    {
        return ($row['products'] === [] && $row['cats'] === [])
            || in_array($product, $row['products'], true)
            || array_intersect($row['cats'], $categories) !== [];
    }

    /**
     * El descuento que se queda un producto: el mayor. A igualdad, el de lanzamiento, que no tacha nada; después, uno sin límite, para no gastar los que lo tienen.
     *
     * @param list<array<string, mixed>> $rows líneas de la agenda
     * @param list<int> $categories
     * @return array<string, mixed>|null
     */
    public static function pick(array $rows, int $product, array $categories): ?array
    {
        $rows = array_values(array_filter($rows, static fn (array $row): bool => self::covers($row, $product, $categories)));
        $rank = static fn (array $row): array => [(float) $row['amount'], empty($row['launch']) ? 0 : 1, $row['max'] . $row['each'] === '' ? 1 : 0];
        usort($rows, static fn (array $a, array $b): int => $rank($b) <=> $rank($a));

        return $rows[0] ?? null;
    }
}
