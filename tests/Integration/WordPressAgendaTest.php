<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tempora\Actions\ActionBus;
use Tempora\Adapters\WordPress\Agenda;
use Tempora\Adapters\WordPress\BannerConsumer;
use Tempora\Adapters\WordPress\PackLoader;
use Tempora\Adapters\WordPress\SiteRuntime;
use Tempora\Adapters\WordPress\SnowConsumer;

/** Rebajas de otoño: de la pantalla al Action Bus. */
final class WordPressAgendaTest extends TestCase
{
    private const SALE = [
        'id' => 'aaaaaaaa', 'on' => '1', 'what' => 'banner', 'when' => '',
        'from' => '2026-09-20', 'to' => '2026-10-15', 'text' => 'Rebajas de otoño',
    ];

    /** @return array{0:list<string>,1:bool,2:array} avisos, nieve y ventanas */
    private function visit(array $row, string $now, int $ahead = 0, array $packs = []): array
    {
        $tz = 'Europe/Madrid';
        $bus = new ActionBus();
        $bus->subscribe($banner = new BannerConsumer());
        $bus->subscribe($snow = new SnowConsumer());
        $windows = (new SiteRuntime(new PackLoader(dirname(__DIR__, 2) . '/packs')))->run(
            ['agenda' => [$row], 'packs' => $packs],
            $tz,
            new \DateTimeImmutable($now, new \DateTimeZone($tz)),
            $bus,
            $ahead
        );

        return [$banner->eventIds(), $snow->isRequested(), $windows];
    }

    private function shows(array $row, string $now): bool
    {
        return $this->visit($row, $now)[0] === ['agenda-aaaaaaaa'];
    }

    public function test_sale_shows_only_between_its_dates(): void
    {
        $this->assertFalse($this->shows(self::SALE, '2026-09-19 23:59:59'));
        $this->assertTrue($this->shows(self::SALE, '2026-09-20 00:00:00'));
        $this->assertTrue($this->shows(self::SALE, '2026-10-15 23:59:59'));
        $this->assertFalse($this->shows(self::SALE, '2026-10-16 00:00:00'));
    }

    public function test_sale_repeats_only_if_asked(): void
    {
        $this->assertFalse($this->shows(self::SALE, '2027-10-01 12:00:00'));
        $this->assertTrue($this->shows(['yearly' => '1'] + self::SALE, '2027-10-01 12:00:00'));
    }

    public function test_yearly_crossing_new_year(): void
    {
        $row = ['from' => '2026-12-20', 'to' => '2027-01-06', 'yearly' => '1'] + self::SALE;

        $this->assertTrue($this->shows($row, '2028-01-06 12:00:00'));
        $this->assertTrue($this->shows($row, '2028-12-20 12:00:00'));
        $this->assertFalse($this->shows($row, '2028-01-07 12:00:00'));
    }

    public function test_yearly_until_29_february(): void
    {
        $row = ['from' => '2028-02-10', 'to' => '2028-02-29', 'yearly' => '1'] + self::SALE;

        $this->assertTrue($this->shows($row, '2028-02-29 12:00:00'));
        $this->assertTrue($this->shows($row, '2027-02-28 12:00:00'));
        $this->assertFalse($this->shows($row, '2027-03-01 12:00:00'));
    }

    public function test_switched_off_does_nothing(): void
    {
        $this->assertFalse($this->shows(['on' => ''] + self::SALE, '2026-10-01 12:00:00'));
    }

    public function test_ahead_gives_the_window_to_cached_pages(): void
    {
        $this->assertSame([], $this->visit(self::SALE, '2026-09-17 23:00:00', 2 * 86400)[0]);

        [$ids, , $windows] = $this->visit(self::SALE, '2026-09-19 12:00:00', 2 * 86400);
        $this->assertSame(['agenda-aaaaaaaa'], $ids);
        $this->assertSame('2026-09-20T00:00:00+02:00', $windows['agenda-aaaaaaaa']->start->format('c'));
        $this->assertSame('2026-10-15T23:59:59+02:00', $windows['agenda-aaaaaaaa']->end->format('c'));
    }

    public function test_calendar_event_needs_its_pack(): void
    {
        $row = ['what' => 'snow', 'when' => 'es-christmas', 'from' => '', 'to' => ''] + self::SALE;

        $this->assertSame([], Agenda::errors(Agenda::normalize($row)));
        $this->assertTrue($this->visit($row, '2026-12-25 12:00:00', 0, ['civic-es'])[1]);
        $this->assertFalse($this->visit($row, '2026-12-25 12:00:00')[1]);
    }

    public function test_errors(): void
    {
        $errors = static fn (array $change): array => Agenda::errors(Agenda::normalize($change + self::SALE));

        $this->assertSame([], $errors([]));
        $this->assertSame([], $errors(['url' => '/rebajas/']));
        $this->assertSame([], $errors(['url' => 'https://tienda.test/rebajas?a=1']));
        $this->assertSame(['agenda_dates'], $errors(['to' => '']));
        $this->assertSame(['agenda_dates'], $errors(['to' => '2026-02-30']));
        $this->assertSame(['agenda_order'], $errors(['to' => '2026-09-01']));
        $this->assertSame(['agenda_long'], $errors(['to' => '2028-09-01']));
        $this->assertSame(['agenda_text'], $errors(['text' => ' ']));
        $this->assertSame(['agenda_url'], $errors(['url' => 'javascript:alert(1)']));
        $this->assertSame(['agenda_url'], $errors(['url' => '//otra.test']));
    }

    public function test_blank_row_is_recognised(): void
    {
        $this->assertTrue(Agenda::isBlank(Agenda::normalize(['what' => 'banner', 'on' => '1', 'color' => '#000000'])));
        $this->assertFalse(Agenda::isBlank(Agenda::normalize(self::SALE)));
    }
}
