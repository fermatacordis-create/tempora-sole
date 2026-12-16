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

    public function test_categories(): void
    {
        $rows = [['amount' => '10', 'cats' => []], ['amount' => '25', 'cats' => [7, 8]]];
        $this->assertSame([10.0, 25.0], Discounts::percents($rows, [3, 7]));
        $this->assertSame([10.0], Discounts::percents($rows, [3]));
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
        yield 'cupón fijo' => [[], ['what' => 'coupon', 'amount' => '95', 'unit' => 'fixed', 'code' => 'ADIÓS-95']];
        yield 'cupón sin código' => [['agenda_code'], ['what' => 'coupon', 'amount' => '10']];
        yield 'código con espacio' => [['agenda_code'], ['what' => 'coupon', 'amount' => '10', 'code' => 'DOS PALABRAS']];
    }
}
