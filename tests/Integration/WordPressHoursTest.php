<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tempora\Adapters\WordPress\Agenda;
use Tempora\Adapters\WordPress\Hours;

/** Horario del comercio: cuándo abre y cuándo cierra. */
final class WordPressHoursTest extends TestCase
{
    private static function at(string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable($time, new \DateTimeZone('Europe/Madrid'));
    }

    /** @param array<int, list<array{string,string}>> $week */
    private static function opens(array $week, string $now, array $closed = [], array $special = []): array
    {
        return array_map(
            static fn (array $o): string => $o['start']->format('Y-m-d H:i') . ' > ' . $o['end']->format('Y-m-d H:i'),
            Hours::opens(Hours::normalize(['week' => $week, 'special' => $special]), array_fill_keys($closed, true), self::at($now))
        );
    }

    public function test_split_shift_and_closed_days(): void
    {
        $week = array_fill(1, 5, [['09:30', '14:00'], ['17:00', '20:00']]);
        $opens = self::opens($week, '2026-12-16 15:00', ['2026-12-25']);
        $this->assertContains('2026-12-16 17:00 > 2026-12-16 20:00', $opens);
        $this->assertNotContains('2026-12-19 09:30 > 2026-12-19 14:00', $opens, 'sábado');
        $this->assertNotContains('2026-12-25 09:30 > 2026-12-25 14:00', $opens, 'festivo');
    }

    public function test_written_day_wins_over_closed_agenda(): void
    {
        $opens = self::opens([4 => [['09:00', '20:00']]], '2026-12-23 10:00', ['2026-12-24'], [['from' => '2026-12-24', 'to' => '', 'slots' => [['10:00', '14:00']]]]);
        $this->assertSame('2026-12-24 10:00 > 2026-12-24 14:00', $opens[0]);
    }

    public function test_night_shift_and_all_day(): void
    {
        $this->assertSame('2026-12-15 20:00 > 2026-12-16 02:00', self::opens([2 => [['20:00', '02:00']]], '2026-12-16 01:00')[0]);
        $this->assertCount(1, self::opens(array_fill(1, 7, [['00:00', '00:00']]), '2026-12-16 01:00'), 'siempre abierto es un solo rato');
    }

    public function test_long_holidays_still_find_the_next_opening(): void
    {
        $closed = [];
        for ($d = self::at('2026-08-01'); $d < self::at('2026-09-01'); $d = $d->modify('+1 day')) {
            $closed[] = $d->format('Y-m-d');
        }
        $week = array_fill(1, 5, [['09:00', '14:00']]);
        $this->assertContains('2026-09-01 09:00 > 2026-09-01 14:00', self::opens($week, '2026-08-02 10:00', $closed));
        $changes = Hours::changes(Hours::normalize(['week' => $week]), array_fill_keys($closed, true), self::at('2026-08-02 10:00'));
        $this->assertSame([['2026-08-03', '2026-08-31']], array_map(static fn (array $c): array => [$c['from']->format('Y-m-d'), $c['to']->format('Y-m-d')], $changes), 'los domingos no parten las vacaciones');
    }

    public function test_a_stored_page_knows_the_opening_after_the_holidays(): void
    {
        $closed = [];
        for ($d = self::at('2026-12-24'); $d < self::at('2027-01-07'); $d = $d->modify('+1 day')) {
            $closed[] = $d->format('Y-m-d');
        }
        // Guardada el 16: el 28 de diciembre tiene que saber que se abre el 7 de enero.
        $this->assertContains('2027-01-07 09:00 > 2027-01-07 14:00', self::opens(array_fill(1, 5, [['09:00', '14:00']]), '2026-12-16 10:00', $closed));
    }

    public function test_clock_change_keeps_the_hour(): void
    {
        $this->assertSame('2027-03-28 01:00 > 2027-03-28 05:00', self::opens([7 => [['01:00', '05:00']]], '2027-03-27 12:00')[0]);
    }

    public function test_errors(): void
    {
        $codes = static fn (array $data): array => array_column(Hours::errors(Hours::normalize($data)), 'code');
        $this->assertSame([], $codes([]));
        $this->assertSame(['hours_empty'], $codes(['on' => '1']));
        $this->assertSame(['hours_half'], $codes(['week' => [1 => [['09:00', '']]]]));
        $this->assertSame(['hours_overlap'], $codes(['week' => [1 => [['09:00', '14:00'], ['13:00', '20:00']]]]));
        $this->assertSame(['hours_overlap'], $codes(['week' => [1 => [['20:00', '02:00'], ['21:00', '22:00']]]]));
        $this->assertSame(['hours_date'], $codes(['special' => [['from' => '', 'slots' => [['09:00', '14:00']]]]]));
        $this->assertSame(['agenda_order'], $codes(['special' => [['from' => '2026-12-24', 'to' => '2026-12-20']]]));
        $this->assertSame(['hours_whatsapp'], $codes(['via' => 'whatsapp', 'to' => '600 000 000']), 'falta el prefijo');
        $this->assertSame([], $codes(['via' => 'whatsapp', 'to' => '0034 600-000-000']));
        $this->assertSame(['hours_mail'], $codes(['via' => 'mail', 'to' => 'hola']));
        $this->assertSame(['hours_url'], $codes(['via' => 'url', 'to' => 'javascript:alert(1)']));
    }

    public function test_link(): void
    {
        $this->assertSame('https://wa.me/34600000000?text=Hola%2C%20%C2%BFabr%C3%ADs%3F', Hours::link(Hours::normalize(['via' => 'whatsapp', 'to' => '+34 600 000 000', 'message' => 'Hola, ¿abrís?'])));
        $this->assertSame('', Hours::link(Hours::normalize(['to' => 'x'])));
    }

    public function test_assistant_closures_count_as_closed(): void
    {
        $this->assertTrue(Agenda::normalize(['tpl' => 'closed-christmas:window'])['shut'], 'las de antes de esta versión también');
        $this->assertFalse(Agenda::normalize(['tpl' => 'closed-christmas:window', 'shut' => '0'])['shut']);
        $this->assertFalse(Agenda::normalize(['tpl' => 'special-hours:notice'])['shut']);
        $this->assertFalse(Agenda::normalize([])['shut']);
    }
}
