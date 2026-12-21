<?php

declare(strict_types=1);

namespace Tempora\Web;

use Tempora\Site\Agenda;
use Tempora\Site\Discounts;

/** Los descuentos que están en curso, según el Action Bus. Cada tienda los aplica a su manera; aquí no hay precios. */
final class Offers
{
    /** @var list<array<string, mixed>>|null */
    private static ?array $now = null;

    /** @return list<array<string, mixed>> */
    public static function now(): array
    {
        if (self::$now !== null) {
            return self::$now;
        }
        self::$now = [];
        try {
            $settings = tempora_get_settings();
            $rows = [];
            foreach (Agenda::rows($settings) as $row) {
                // Una línea mal guardada no puede poner un precio. Con límite de compras tampoco: aquí no se cuentan.
                if ($row['on'] && $row['what'] === 'discount' && $row['unit'] === 'percent' && $row['max'] . $row['each'] === '' && !$row['launch'] && Agenda::errors($row) === []) {
                    $rows[Agenda::eventId($row)] = $row;
                }
            }
            if ($rows === []) {
                return [];
            }
            $zone = tempora_resolve_timezone($settings);
            $bus = new \Tempora\Actions\ActionBus();
            $bus->subscribe($consumer = new \Tempora\Site\ActionConsumer());
            tempora_runtime()->run($settings, $zone, new \DateTimeImmutable('now', new \DateTimeZone($zone)), $bus);
            foreach ($consumer->messages('commerce') as $message) {
                if (isset($rows[$message->eventId])) {
                    self::$now[] = $rows[$message->eventId];
                }
            }
        } catch (\Throwable) {
            // Ante la duda, la tienda cobra su precio normal.
            self::$now = [];
        }

        return self::$now;
    }

    /**
     * Parte del precio normal que se descuenta a un producto: 0.2 es un 20 %. Cero si no le toca nada.
     *
     * @param callable(): list<int> $categories las del producto y las que las contienen; solo se piden si hacen falta
     */
    public static function share(int $product, callable $categories): float
    {
        $rows = self::now();
        if ($rows === []) {
            return 0.0;
        }
        $row = Discounts::pick($rows, $product, array_filter(array_column($rows, 'cats')) === [] ? [] : $categories());

        return $row === null ? 0.0 : (float) $row['amount'] / 100;
    }

    /** Cambia cuando cambian los descuentos en curso: lo guardado con los precios de antes ya no vale. Vacío, si no hay. */
    public static function mark(): string
    {
        $rows = array_map(static fn (array $row): array => [$row['id'], $row['amount'], $row['cats'], $row['products']], self::now());

        return $rows === [] ? '' : md5((string) json_encode($rows));
    }

    /** Para las pruebas, y para quien cambie la agenda y siga en la misma petición. */
    public static function forget(): void
    {
        self::$now = null;
    }
}
