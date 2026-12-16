<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tempora\Resolver\Resolver;
use Tempora\Rules\RuleFactory;

final class PeriodAndOnceTest extends TestCase
{
    private function dates(array $data, int $year): array
    {
        $rule = RuleFactory::fromArray($data);
        $this->assertNotNull($rule);

        return array_map(
            static fn ($o): array => [$o->start->format('c'), $o->end->format('c')],
            (new Resolver())->resolve($rule, $year, 'Europe/Madrid')
        );
    }

    private static function fixed(int $month, int $day): array
    {
        return ['type' => 'fixed', 'month' => $month, 'day' => $day];
    }

    public function test_period(): void
    {
        $this->assertSame(
            [['2026-09-20T00:00:00+02:00', '2026-10-31T23:59:59+01:00']],
            $this->dates(['type' => 'period', 'from' => self::fixed(9, 20), 'to' => self::fixed(10, 31)], 2026)
        );
    }

    public function test_period_crossing_the_year(): void
    {
        $this->assertSame(
            [['2026-12-20T00:00:00+01:00', '2027-01-06T23:59:59+01:00']],
            $this->dates(['type' => 'period', 'from' => self::fixed(12, 20), 'to' => self::fixed(1, 6)], 2026)
        );
    }

    public function test_once_has_time_and_does_not_repeat(): void
    {
        $exam = ['type' => 'once', 'start' => '2027-01-14 10:00', 'end' => '2027-01-14 12:00'];

        $this->assertSame([['2027-01-14T10:00:00+01:00', '2027-01-14T12:00:00+01:00']], $this->dates($exam, 2027));
        $this->assertSame([], $this->dates($exam, 2028));
    }

    public function test_impossible_dates_are_rejected(): void
    {
        foreach ([
            ['type' => 'once', 'start' => '2027-02-30 10:00', 'end' => '2027-03-01 10:00'],
            ['type' => 'once', 'start' => '2027-01-14 25:00', 'end' => '2027-01-15 10:00'],
            ['type' => 'once', 'start' => '2027-01-14 12:00', 'end' => '2027-01-14 10:00'],
            ['type' => 'once', 'start' => '2027-01-14 12:00', 'end' => '2029-01-14 10:00'],
            ['type' => 'once', 'start' => '2027-01-14'],
            ['type' => 'period', 'from' => self::fixed(13, 1), 'to' => self::fixed(1, 6)],
            ['type' => 'period', 'from' => self::fixed(1, 1)],
        ] as $data) {
            $this->assertNull(RuleFactory::fromArray($data), json_encode($data));
        }
    }
}
