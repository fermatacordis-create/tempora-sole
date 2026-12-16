<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tempora\Adapters\WordPress\Agenda;
use Tempora\Adapters\WordPress\PackLoader;
use Tempora\Adapters\WordPress\SiteRuntime;
use Tempora\Adapters\WordPress\Templates;
use Tempora\Authority\AuthorityProviders;
use Tempora\Resolver\Resolver;
use Tempora\Rules\RuleEngine;

/** Asistente: de la plantilla elegida a la agenda. */
final class WordPressTemplatesTest extends TestCase
{
    private const TZ = 'Europe/Madrid';

    protected function setUp(): void
    {
        require_once __DIR__ . '/../wordpress-stubs.php';
        require_once dirname(__DIR__, 2) . '/adapters/wordpress/includes/templates.php';
    }

    private static function day(\DateTimeImmutable $d): string
    {
        return $d->format('j/n');
    }

    public function test_every_template_gives_valid_items_with_a_date(): void
    {
        $root = dirname(__DIR__, 2);
        $now = new \DateTimeImmutable('2026-12-16 12:00', new \DateTimeZone(self::TZ));
        $runtime = new SiteRuntime(new PackLoader("$root/packs"), new Resolver(new RuleEngine(), AuthorityProviders::fromDirectory("$root/data/authority")));

        foreach (['', 'ES', 'MX', 'FR', 'DE', 'US', 'CN', 'JP'] as $country) {
            foreach (['north', 'south'] as $hemisphere) {
                foreach (tempora_templates($country, $hemisphere, $now, true) as $id => $template) {
                    $this->assertArrayHasKey($template['group'], tempora_template_groups());
                    $input = (($template['dates'][0] ?? null) === '' ? ['from' => '2027-08-01', 'to' => '2027-08-31'] : []) + (empty($template['products']) ? [] : ['products' => ['5']]);
                    $registry = $runtime->registry(['packs' => $template['packs']]);
                    $rows = Templates::rows($id, $template, $input, true, self::day(...));
                    $this->assertCount(count(array_filter($template['pieces'], static fn (array $p): bool => empty($p['off']))), $rows);
                    foreach ($rows as $row) {
                        $label = "$country $hemisphere {$row['tpl']}";
                        // La página la elige el administrador: sin ella, no se puede guardar.
                        $this->assertSame(Agenda::isPage($row) ? ['agenda_page'] : [], Agenda::errors($row), $label);
                        $this->assertStringStartsWith("$id:", $row['tpl'], $label);
                        $this->assertStringNotContainsString('{', $row['text'] . $row['detail'], $label);
                        $rule = Agenda::rule($row, $registry);
                        $this->assertNotNull($rule, $label);
                        $this->assertNotNull($runtime->next($rule, self::TZ, $now), $label);
                    }
                }
            }
        }
    }

    public function test_seasons_follow_the_hemisphere(): void
    {
        $when = static fn (string $hemisphere): string => tempora_templates('ES', $hemisphere, new \DateTimeImmutable('2026-12-16'))['summer']['pieces']['notice']['when'];
        $this->assertSame('solstice-june', $when('north'));
        $this->assertSame('solstice-december', $when('south'));
    }

    public function test_holidays_say_when_you_are_back_and_respect_choices(): void
    {
        $template = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'))['holidays'];
        $rows = Templates::rows('holidays', $template, [
            'from' => '2027-08-01', 'to' => '2027-08-31', 'url' => '/contacto/', 'color' => '#123456',
            'p' => ['window' => ['on' => '1', 'text' => 'Hasta pronto', 'detail' => 'Abrimos el {vuelta}'], 'notice' => ['text' => 'No']],
        ], false, self::day(...));

        $this->assertCount(1, $rows);
        $this->assertSame(
            ['Hasta pronto', 'Abrimos el 1/9', '/contacto/', '#123456', false],
            [$rows[0]['text'], $rows[0]['detail'], $rows[0]['url'], $rows[0]['color'], $rows[0]['on']]
        );
        $this->assertSame(['holidays'], Templates::used($rows));
        $this->assertContains('agenda_dates', Agenda::errors(Templates::rows('holidays', $template, [], true, self::day(...))[0]));
    }

    public function test_discounts_need_a_shop_and_come_unticked(): void
    {
        $now = new \DateTimeImmutable('2026-12-16');
        foreach (tempora_templates('ES', 'north', $now) as $id => $template) {
            $this->assertSame([], array_filter($template['pieces'], static fn (array $p): bool => isset($p['amount'])), $id);
        }

        $friday = tempora_templates('ES', 'north', $now, true)['black-friday'];
        $kinds = static fn (array $input): array => array_column(Templates::rows('black-friday', $friday, $input, true, self::day(...)), 'what');
        $this->assertNotContains('discount', $kinds([]));
        $this->assertSame(['discount'], $kinds(['p' => ['price' => ['on' => '1', 'amount' => '30']]]));
    }

    public function test_coupon_notice_says_its_code(): void
    {
        $template = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'), true)['own-coupon'];
        $rows = Templates::rows('own-coupon', $template, [
            'from' => '2027-03-01', 'to' => '2027-03-08',
            'p' => ['coupon' => ['on' => '1', 'code' => 'MARZO', 'amount' => '12,5', 'max' => '100', 'each' => '1'], 'notice' => ['on' => '1', 'text' => '{codigo}: {descuento}']],
        ], true, self::day(...));

        $this->assertSame(['MARZO', '12.5', true], [$rows[0]['code'], $rows[0]['amount'], $rows[0]['nosale']]);
        $this->assertSame(['100', '1'], [$rows[0]['max'], $rows[0]['each']]);
        $this->assertSame('MARZO: 12,5 %', $rows[1]['text']);
    }

    public function test_page_with_dates(): void
    {
        $template = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'))['own-page'];
        $rows = Templates::rows('own-page', $template, [
            'from' => '2027-03-01', 'to' => '2027-03-08', 'color' => '#112233',
            'p' => ['page' => ['on' => '1', 'page' => '42'], 'notice' => ['on' => '1', 'text' => 'Entra']],
        ], true, self::day(...));

        $this->assertSame(['page', 42, '#112233', 'message'], [$rows[0]['what'], $rows[0]['page'], $rows[0]['outcolor'], $rows[0]['out']]);
        $this->assertSame([], Agenda::errors($rows[0]));
        $this->assertSame('page.open', Agenda::message($rows[0])->action);
    }

    public function test_closed_in_christmas_starts_with_the_current_season(): void
    {
        $dates = static fn (string $now): array => tempora_templates('ES', 'north', new \DateTimeImmutable($now))['closed-christmas']['dates'];
        $this->assertSame(['2026-12-24', '2027-01-06'], $dates('2026-12-16'));
        $this->assertSame(['2026-12-24', '2027-01-06'], $dates('2027-01-03'));
        $this->assertSame(['2027-12-24', '2028-01-06'], $dates('2027-01-07'));
    }
}
