<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tempora\Actions\ActionBus;
use Tempora\Site\ActionConsumer;
use Tempora\Site\Agenda;
use Tempora\Site\PackLoader;
use Tempora\Site\SiteRuntime;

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
        $bus->subscribe($consumer = new ActionConsumer());
        $windows = (new SiteRuntime(new PackLoader(dirname(__DIR__, 2) . '/packs')))->run(
            ['agenda' => [$row], 'packs' => $packs],
            $tz,
            new \DateTimeImmutable($now, new \DateTimeZone($tz)),
            $bus,
            $ahead
        );

        return [array_map(static fn ($m): string => $m->eventId, $consumer->messages('content')), $consumer->messages('effect') !== [], $windows];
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

    public function test_a_day_can_fall_some_days_before_its_date(): void
    {
        // Black Friday 2026 es el 27 de noviembre: la oferta del lunes cae el 23.
        $monday = ['when' => 'black-friday', 'shift' => '-4', 'from' => '', 'to' => '', 'text' => 'Oferta del lunes'] + self::SALE;
        $at = fn (string $now): bool => $this->visit($monday, $now, 0, ['commercial'])[0] === ['agenda-aaaaaaaa'];
        $this->assertFalse($at('2026-11-22 23:59:59'));
        $this->assertTrue($at('2026-11-23 10:00:00'));
        $this->assertFalse($at('2026-11-24 00:00:01'));
        $this->assertFalse($at('2026-11-27 10:00:00'));
        // Moverlo y alargarlo a la vez: del lunes al miércoles.
        $this->assertTrue($this->visit(['after' => '2'] + $monday, '2026-11-25 10:00:00', 0, ['commercial'])[0] === ['agenda-aaaaaaaa']);
        $this->assertSame(-90, Agenda::normalize(['shift' => '-400'])['shift']);
    }

    public function test_a_text_left_to_write_never_reaches_the_site(): void
    {
        $blank = ['what' => 'popup', 'text' => 'Oferta de hoy', 'detail' => '[Escribe la oferta del lunes…]'] + self::SALE;
        $this->assertTrue(Agenda::unfinished(Agenda::normalize($blank)));
        $this->assertFalse($this->shows($blank, '2026-10-01 12:00:00'));
        $done = ['detail' => 'Dos por uno en bufandas'] + $blank;
        $this->assertFalse(Agenda::unfinished(Agenda::normalize($done)));
        $this->assertTrue($this->shows($done, '2026-10-01 12:00:00'));
        // Unos corchetes cualquiera no son un hueco.
        $this->assertFalse(Agenda::unfinished(Agenda::normalize(['text' => 'Rebajas [solo online]'] + self::SALE)));
    }

    public function test_languages_are_known_codes_without_repeats(): void
    {
        $this->assertSame([], Agenda::normalize(self::SALE)['langs']);
        $this->assertSame(['zh', 'ko'], Agenda::normalize(['langs' => ['ZH', 'xx', 'ko', 'zh', ['vi']]] + self::SALE)['langs']);
        $this->assertSame(['vi', 'en'], Agenda::normalize(['langs' => 'vi, en <b>'] + self::SALE)['langs']);
        // Elegir idioma no cambia las fechas: lo decide el navegador.
        $this->assertTrue($this->shows(['langs' => ['zh']] + self::SALE, '2026-10-01 12:00:00'));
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

    public function test_campaign_phases_around_an_event(): void
    {
        $row = ['when' => 'black-friday', 'from' => '', 'to' => ''] + self::SALE;
        $on = fn (array $change, string $now): bool => $this->visit($change + $row, $now, 0, ['commercial'])[0] !== [];

        // Black Friday de 2026: 27 de noviembre.
        $this->assertFalse($on(['before' => '7'], '2026-11-19 23:59:59'));
        $this->assertTrue($on(['before' => '7'], '2026-11-20 00:00:00'));
        $this->assertTrue($on(['before' => '7', 'after' => '3'], '2026-11-30 23:59:59'));
        $this->assertFalse($on(['before' => '7', 'after' => '3'], '2026-12-01 00:00:00'));

        $countdown = ['what' => 'countdown', 'before' => '15', 'after' => '3'];
        $this->assertTrue($on($countdown, '2026-11-12 00:00:00'));
        $this->assertTrue($on($countdown, '2026-11-26 23:59:59'));
        $this->assertFalse($on($countdown, '2026-11-27 00:00:00'));
    }

    public function test_short_effect_is_sent_as_micro(): void
    {
        $message = Agenda::message(Agenda::normalize(['what' => 'confetti', 'mode' => 'micro'] + self::SALE));

        $this->assertSame(['agenda-aaaaaaaa', 'effect.confetti', 'micro', 3000], [$message->eventId, $message->action, $message->mode, $message->durationMs]);
    }

    public function test_between_lists_every_occurrence(): void
    {
        $runtime = new SiteRuntime(new PackLoader(dirname(__DIR__, 2) . '/packs'));
        $rule = $runtime->registry(['packs' => ['civic-es']])['es-christmas'];
        $at = static fn (string $d): \DateTimeImmutable => new \DateTimeImmutable($d, new \DateTimeZone('Europe/Madrid'));

        $this->assertCount(1, $runtime->between($rule, 'Europe/Madrid', $at('2026-12-01'), $at('2027-12-01')));
        $this->assertCount(2, $runtime->between($rule, 'Europe/Madrid', $at('2026-12-25'), $at('2027-12-26')));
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

    public function test_coupon_uses(): void
    {
        $coupon = static fn (array $change): array => Agenda::normalize($change + ['what' => 'coupon'] + self::SALE);
        $this->assertSame(['100', '', '', ''], array_map(static fn (string $v): string => $coupon(['max' => $v])['max'], ['100', '0', '-3', 'x']));

        $at = static fn (string $d): \DateTimeImmutable => new \DateTimeImmutable($d);
        $this->assertSame('aaaaaaaa:0', Agenda::useKey($coupon([]), $at('2026-09-20')), 'cambiar las fechas no pone la cuenta a cero');
        $this->assertSame('aaaaaaaa:2026', Agenda::useKey($coupon(['yearly' => '1']), $at('2026-09-20')));
        $this->assertSame('aaaaaaaa:2027', Agenda::useKey($coupon(['when' => 'black-friday']), $at('2027-11-26')));
    }

    public function test_page_opens_and_closes(): void
    {
        $page = ['what' => 'page', 'page' => '7', 'text' => ''] + self::SALE;
        $open = fn (string $now): bool => $this->visit($page, $now)[2] !== [];
        $this->assertSame([false, true, true, false], array_map($open, ['2026-09-19 23:59:59', '2026-09-20 00:00:00', '2026-10-15 23:59:59', '2026-10-16 00:00:00']));
        $this->assertSame([], $this->visit($page, '2026-10-01 12:00')[0], 'no es un aviso');

        $errors = static fn (array $change): array => Agenda::errors(Agenda::normalize($change + $page));
        $this->assertSame([], $errors([]));
        $this->assertSame(['agenda_page'], $errors(['page' => '']));
        $this->assertSame(['agenda_goto'], $errors(['out' => 'url']));
        $this->assertSame(['agenda_goto'], $errors(['out' => 'url', 'goto' => 'javascript:alert(1)']));
        $this->assertSame([], $errors(['out' => 'url', 'goto' => '/ofertas/']));
    }

    public function test_presale_is_paid_until_the_day_before_the_release(): void
    {
        $row = ['on' => '1', 'what' => 'presale', 'products' => ['5'], 'from' => '2026-12-17', 'to' => '2027-01-14'];
        $open = fn (string $now): bool => $this->visit($row, $now)[2] !== [];
        $this->assertSame([false, true, false], array_map($open, ['2026-12-16 23:59', '2027-01-14 23:59', '2027-01-15 00:00']));
        // Elegir productos y olvidar las fechas es un error que se dice, no una línea vacía.
        $forgotten = Agenda::normalize(['what' => 'presale', 'products' => ['5']]);
        $this->assertFalse(Agenda::isBlank($forgotten));
        $this->assertSame(['agenda_dates'], Agenda::errors($forgotten));
    }

    public function test_blank_row_is_recognised(): void
    {
        $this->assertFalse(Agenda::isBlank(Agenda::normalize(['what' => 'page', 'page' => '7'])));
        $this->assertTrue(Agenda::isBlank(Agenda::normalize(['what' => 'banner', 'on' => '1', 'color' => '#000000'])));
        $this->assertFalse(Agenda::isBlank(Agenda::normalize(self::SALE)));
    }

    /** Uno de cada cuarenta códigos es todo cifras. */
    public function test_a_campaign_whose_code_is_all_digits_can_be_switched_off(): void
    {
        foreach (['35721748', '0ba7ec69'] as $id) {
            $settings = ['agenda' => [['camp' => $id] + self::SALE], 'campaigns' => [['id' => $id, 'name' => 'Otoño', 'on' => '', 'from' => '2026-09-20', 'to' => '2026-10-15']]];
            $this->assertSame([false], array_column(Agenda::rows($settings), 'on'), $id);
        }
    }
}
