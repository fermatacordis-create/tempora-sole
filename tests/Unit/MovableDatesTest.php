<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tempora\Authority\AuthorityProviders;
use Tempora\Resolver\Resolver;
use Tempora\Rules\EasterRule;
use Tempora\Rules\MovableDates;
use Tempora\Rules\RuleEngine;
use Tempora\Rules\RuleFactory;
use Tempora\Rules\SpanRule;

final class MovableDatesTest extends TestCase
{
    private function easter(int $year, bool $orthodox): string
    {
        return vsprintf('%04d-%02d-%02d', MovableDates::easter($year, $orthodox));
    }

    public function test_western_easter(): void
    {
        foreach (['1961-04-02', '2000-04-23', '2008-03-23', '2024-03-31', '2025-04-20', '2026-04-05', '2027-03-28', '2028-04-16', '2038-04-25'] as $date) {
            $this->assertSame($date, $this->easter((int) $date, false));
        }
    }

    public function test_orthodox_easter(): void
    {
        foreach (['2021-05-02', '2023-04-16', '2024-05-05', '2025-04-20', '2026-04-12', '2027-05-02', '2028-04-16'] as $date) {
            $this->assertSame($date, $this->easter((int) $date, true));
        }
    }

    public function test_equinoxes_and_solstices(): void
    {
        foreach ([
            [2024, 'march', '2024-03-20 03:06'], [2024, 'june', '2024-06-20 20:51'],
            [2024, 'september', '2024-09-22 12:44'], [2024, 'december', '2024-12-21 09:21'],
            [2025, 'march', '2025-03-20 09:01'], [2025, 'june', '2025-06-21 02:42'],
            [2025, 'september', '2025-09-22 18:19'], [2025, 'december', '2025-12-21 15:03'],
        ] as [$year, $event, $utc]) {
            $at = MovableDates::season($year, $event);
            $this->assertNotNull($at);
            $this->assertEqualsWithDelta((new \DateTimeImmutable($utc . ' UTC'))->getTimestamp(), $at->getTimestamp(), 120, "$year $event");
        }
        $this->assertNull(MovableDates::season(2026, 'mayo'));
    }

    public function test_solstice_day_depends_on_the_timezone(): void
    {
        $rule = RuleFactory::fromArray(['type' => 'astronomical', 'event' => 'june']);
        $this->assertNotNull($rule);
        $day = static fn (string $tz): string => (new Resolver())->resolve($rule, 2024, $tz)[0]->start->format('m-d');

        $this->assertSame('06-20', $day('America/Santiago'));
        $this->assertSame('06-21', $day('Asia/Tokyo'));
    }

    public function test_authority_files(): void
    {
        $providers = AuthorityProviders::fromDirectory(dirname(__DIR__, 2) . '/data/authority');
        $resolver = new Resolver(new RuleEngine(), $providers);
        $dates = static function (string $provider, string $key, int $year) use ($resolver): array {
            $rule = RuleFactory::fromArray(['type' => 'authority', 'provider' => $provider, 'key' => $key]);

            return array_map(static fn ($o): string => $o->start->format('m-d') . '/' . $o->end->format('m-d'), $resolver->resolve($rule, $year, 'Europe/Madrid'));
        };

        $this->assertSame(['02-06/02-06'], $dates('chinese', 'new-year', 2027));
        $this->assertSame(['02-03/02-03'], $dates('chinese', 'new-year', 2030));
        $this->assertSame(['02-18/03-19'], $dates('islamic', 'ramadan', 2026));
        $this->assertSame(['01-05/02-03', '12-26/01-23'], $dates('islamic', 'ramadan', 2030));
        $this->assertSame(['04-02/04-09'], $dates('hebrew', 'passover', 2026));
        $this->assertSame(['09-25/09-25'], $dates('korean', 'chuseok', 2026));
        $this->assertSame(['07-10/07-10'], $dates('matariki', 'matariki', 2026));
        $this->assertSame(2035, $providers->lastYear('matariki'));
        $this->assertNull($providers->lastYear('nada'));
    }

    public function test_span_before_and_after(): void
    {
        $window = static fn (SpanRule $r): string => implode(' ', array_map(
            static fn ($o): string => $o->start->format('Y-m-d H:i:s') . ' ' . $o->end->format('Y-m-d H:i:s'),
            (new Resolver())->resolve($r, 2026, 'Europe/Madrid')
        ));

        $this->assertSame('2026-03-29 00:00:00 2026-04-07 23:59:59', $window(new SpanRule(new EasterRule(), 7, 2, false)));
        $this->assertSame('2026-03-29 00:00:00 2026-04-04 23:59:59', $window(new SpanRule(new EasterRule(), 7, 0, true)));
    }
}
