<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempora\Adapters\WordPress\Agenda;
use Tempora\Adapters\WordPress\Discounts;

final class DiscountsTest extends TestCase
{
    #[DataProvider('prices')]
    public function test_best(?float $expected, float $regular, float $current, array $percents, int $decimals = 2): void
    {
        $this->assertSame($expected, Discounts::best($regular, $current, $percents, $decimals));
    }

    public static function prices(): iterable
    {
        yield 'sencillo' => [80.0, 100.0, 100.0, [20.0]];
        yield 'no se suman, gana el mayor' => [70.0, 100.0, 100.0, [20.0, 30.0]];
        yield 'ya rebajado a menos' => [null, 100.0, 60.0, [20.0]];
        yield 'ya rebajado a más' => [80.0, 100.0, 90.0, [20.0]];
        yield 'mismo precio' => [null, 100.0, 80.0, [20.0]];
        yield 'redondeo' => [17.99, 19.99, 19.99, [10.0]];
        yield 'moneda sin decimales' => [1349.0, 1499.0, 1499.0, [10.0], 0];
        yield 'gratis' => [null, 0.0, 0.0, [20.0]];
        yield 'sin descuentos' => [null, 100.0, 100.0, []];
    }

    public function test_pick(): void
    {
        $row = static fn (array $change): array => Agenda::normalize($change + ['what' => 'discount', 'when' => 'x']);
        $rows = [$row(['amount' => '10']), $row(['amount' => '25', 'cats' => [7, 8]]), $row(['amount' => '40', 'products' => ['99']]), $row(['amount' => '40', 'products' => [99], 'max' => '50'])];
        $pick = static fn (int $product, array $cats): ?string => Discounts::pick($rows, $product, $cats)['amount'] ?? null;
        $this->assertSame(['10', '25', '40', '40'], [$pick(1, [3]), $pick(1, [3, 7]), $pick(99, [3]), $pick(99, [7])]);
        $this->assertSame('', Discounts::pick(array_reverse($rows), 99, [])['max'], 'a igualdad, el que no tiene límite');
        $this->assertNull(Discounts::pick([$rows[2]], 1, [7]));
        $this->assertTrue(Discounts::covers($row(['products' => [1], 'cats' => [7]]), 5, [7]), 'en la lista o en la categoría');
    }

    public function test_launch_price_wins_a_tie(): void
    {
        $row = static fn (string $id, string $amount, string $launch = ''): array => Agenda::normalize(['id' => $id, 'what' => 'discount', 'amount' => $amount, 'launch' => $launch, 'max' => $launch === '' ? '' : '50']);
        $this->assertSame('bbbbbbbb', Discounts::pick([$row('aaaaaaaa', '20'), $row('bbbbbbbb', '20', '1')], 5, [])['id']);
        $this->assertSame('aaaaaaaa', Discounts::pick([$row('aaaaaaaa', '30'), $row('bbbbbbbb', '20', '1')], 5, [])['id']);
    }

    #[DataProvider('rows')]
    public function test_row_errors(array $expected, array $row): void
    {
        $this->assertSame($expected, Agenda::errors(Agenda::normalize($row + ['when' => 'x'])));
    }

    public static function rows(): iterable
    {
        yield 'descuento' => [[], ['what' => 'discount', 'amount' => '12,5']];
        yield 'sin importe' => [['agenda_amount'], ['what' => 'discount']];
        yield 'texto' => [['agenda_amount'], ['what' => 'discount', 'amount' => 'mucho']];
        yield 'negativo' => [['agenda_amount'], ['what' => 'discount', 'amount' => '-5']];
        yield 'casi gratis' => [['agenda_amount'], ['what' => 'discount', 'amount' => '100']];
        yield 'un descuento nunca es fijo' => [['agenda_amount'], ['what' => 'discount', 'amount' => '95', 'unit' => 'fixed']];
        yield 'etiqueta' => [[], ['what' => 'label', 'tag' => 'Novedad', 'products' => ['5']]];
        yield 'etiqueta vacía' => [['agenda_tag', 'agenda_products'], ['what' => 'label']];
        yield 'preventa' => [[], ['what' => 'presale', 'products' => ['5']]];
        yield 'preventa de una categoría' => [[], ['what' => 'presale', 'cats' => ['7']]];
        yield 'preventa de toda la tienda' => [['agenda_products'], ['what' => 'presale']];
        yield 'cupón fijo' => [[], ['what' => 'coupon', 'amount' => '95', 'unit' => 'fixed', 'code' => 'ADIÓS-95']];
        yield 'cupón sin código' => [['agenda_code'], ['what' => 'coupon', 'amount' => '10']];
        yield 'código con espacio' => [['agenda_code'], ['what' => 'coupon', 'amount' => '10', 'code' => 'DOS PALABRAS']];
    }
}
