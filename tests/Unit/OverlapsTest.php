<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tempora\Site\Overlaps;

/** Avisos que salen a la vez: la Navidad completa y el saludo de Año Nuevo, o Pascua y Ramadán. */
final class OverlapsTest extends TestCase
{
    private const DAY = 86400;

    private static function at(string $day): int
    {
        return (new \DateTimeImmutable($day . ' 00:00:00', new \DateTimeZone('Europe/Madrid')))->getTimestamp();
    }

    /** @param list<array{0:string,1:string}> $spans días, ambos incluidos */
    private static function item(string $id, string $kind, array $spans, string $pack = '', string $class = ''): array
    {
        return ['id' => $id, 'title' => $id, 'kind' => $kind, 'pack' => $pack, 'class' => $class,
            'spans' => array_map(static fn (array $s): array => [self::at($s[0]), self::at($s[1]) + self::DAY - 1], $spans)];
    }

    public function testTheSameGreetingTwiceIsReportedAsRepeated(): void
    {
        $found = Overlaps::find([
            self::item('campaign-new-year', 'show', [['2026-12-31', '2027-01-01']]),
            self::item('greeting-new-year', 'show', [['2027-01-01', '2027-01-01']]),
        ]);

        self::assertCount(1, $found);
        self::assertTrue($found[0]['same']);
        self::assertSame(self::at('2027-01-01'), $found[0]['start']);
    }

    public function testNoticesOnDifferentDaysDoNotCoincide(): void
    {
        self::assertSame([], Overlaps::find([
            self::item('christmas', 'show', [['2027-12-25', '2027-12-25']]),
            self::item('epiphany', 'show', [['2028-01-06', '2028-01-06']]),
        ]));
    }

    public function testANoticeAndAnEffectAreDifferentThings(): void
    {
        self::assertSame([], Overlaps::find([
            self::item('greeting', 'show', [['2027-12-31', '2027-12-31']]),
            self::item('fireworks', 'effect:fireworks', [['2027-12-31', '2027-12-31']]),
        ]));
    }

    public function testTwoEqualEffectsCoincide(): void
    {
        $found = Overlaps::find([
            self::item('fireworks-a', 'effect:fireworks', [['2027-12-31', '2028-01-01']]),
            self::item('fireworks-b', 'effect:fireworks', [['2027-12-31', '2028-01-01']]),
            self::item('snow', 'effect:snow', [['2027-12-31', '2028-01-01']]),
        ]);

        self::assertCount(1, $found);
        self::assertSame(['fireworks-a', 'fireworks-b'], [$found[0]['a'], $found[0]['b']]);
    }

    public function testDifferentTraditionsAreMarkedButNotAsRepeated(): void
    {
        // Ramadán de 2027 (8 feb – 9 mar) y la Cuaresma (10 feb – 25 mar): muchos días juntos, empiezan en días distintos.
        $found = Overlaps::find([
            self::item('lent', 'show', [['2027-02-10', '2027-03-25']], 'religious-christian', 'religious'),
            self::item('ramadan', 'show', [['2027-02-08', '2027-03-09']], 'religious-islam', 'religious'),
        ]);

        self::assertCount(1, $found);
        self::assertTrue($found[0]['traditions']);
        self::assertSame(self::at('2027-02-10'), $found[0]['start']);
    }

    public function testTheSameCalendarIsNotTwoTraditions(): void
    {
        $found = Overlaps::find([
            self::item('holy-week', 'show', [['2027-03-21', '2027-03-28']], 'religious-christian', 'religious'),
            self::item('easter', 'show', [['2027-03-28', '2027-03-28']], 'religious-christian', 'religious'),
        ]);

        self::assertCount(1, $found);
        self::assertFalse($found[0]['traditions']);
        self::assertFalse($found[0]['same']);
    }

    public function testEachPairIsReportedOnceEvenIfItRepeatsEveryYear(): void
    {
        $found = Overlaps::find([
            self::item('a', 'show', [['2027-01-01', '2027-01-01'], ['2028-01-01', '2028-01-01']]),
            self::item('b', 'show', [['2027-01-01', '2027-01-01'], ['2028-01-01', '2028-01-01']]),
        ]);

        self::assertCount(1, $found);
    }
}
