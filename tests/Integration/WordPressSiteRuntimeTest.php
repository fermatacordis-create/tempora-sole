<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tempora\Actions\ActionBus;
use Tempora\Actions\ActionMessage;
use Tempora\Adapters\WordPress\PackLoader;
use Tempora\Adapters\WordPress\SettingsValidator;
use Tempora\Adapters\WordPress\SiteRuntime;
use Tempora\Adapters\WordPress\SnowConsumer;

/** Recorrido completo: ajustes del sitio -> núcleo -> Action Bus -> consumidor. */
final class WordPressSiteRuntimeTest extends TestCase
{
    private const SNOW = ['action' => 'effect.snow', 'mode' => 'persistent', 'duration_ms' => 0];

    private function packs(): PackLoader
    {
        return new PackLoader(dirname(__DIR__, 2) . '/packs');
    }

    /** @return array{0:bool,1:list<array>} si nieva y qué mensajes pasaron por el bus */
    private function visit(array $settings, string $now, string $timezone = 'Europe/Madrid'): array
    {
        $snow = new SnowConsumer();
        $seen = [];
        $bus = new ActionBus();
        $bus->subscribe($snow);
        $bus->subscribe(static function (ActionMessage $m) use (&$seen): void {
            $seen[] = $m->toArray();
        });

        (new SiteRuntime($this->packs()))->run($settings, $timezone, new \DateTimeImmutable($now, new \DateTimeZone($timezone)), $bus);

        return [$snow->isRequested(), $seen];
    }

    private function settings(string $eventId, array $action = self::SNOW, array $packs = ['civic-es'], string $events = ''): array
    {
        return [
            'packs' => $packs,
            'events_json' => $events,
            'bindings_json' => json_encode([['event_id' => $eventId] + $action]),
        ];
    }

    public function test_snow_arrives_through_the_bus(): void
    {
        [$snow, $seen] = $this->visit($this->settings('es-christmas'), '2026-12-25 12:00:00');

        $this->assertTrue($snow);
        $this->assertSame([[
            'event_id' => 'es-christmas', 'action' => 'effect.snow', 'mode' => 'persistent', 'duration_ms' => 0, 'context' => [],
        ]], $seen);
    }

    public function test_day_limits(): void
    {
        $settings = $this->settings('es-christmas');

        $this->assertFalse($this->visit($settings, '2026-12-24 23:59:59')[0]);
        $this->assertTrue($this->visit($settings, '2026-12-25 00:00:00')[0]);
        $this->assertTrue($this->visit($settings, '2026-12-25 23:59:59.900')[0]);
        $this->assertFalse($this->visit($settings, '2026-12-26 00:00:00')[0]);
    }

    public function test_pack_without_binding_emits_nothing(): void
    {
        $this->assertSame([false, []], $this->visit(['packs' => ['civic-es'], 'bindings_json' => ''], '2026-12-25 12:00:00'));
    }

    public function test_unchecked_pack_emits_nothing(): void
    {
        $this->assertSame([false, []], $this->visit($this->settings('es-christmas', packs: []), '2026-12-25 12:00:00'));
    }

    public function test_other_action_reaches_the_bus_but_does_not_snow(): void
    {
        $banner = ['action' => 'content.banner', 'mode' => 'persistent', 'duration_ms' => 0];
        [$snow, $seen] = $this->visit($this->settings('es-christmas', $banner), '2026-12-25 12:00:00');

        $this->assertFalse($snow);
        $this->assertCount(1, $seen);
    }

    public function test_bad_settings_do_not_break_the_page(): void
    {
        $this->assertSame([false, []], $this->visit($this->settings('x', events: '{"x":{"type":"fixed","month":13,"day":1}}'), '2026-12-25 12:00:00'));
        $this->assertSame([false, []], $this->visit(['events_json' => '{roto', 'bindings_json' => '{roto'], '2026-12-25 12:00:00'));
        $this->assertSame([false, []], $this->visit(['bindings_json' => '["a", {"event_id": ["b"]}]'], '2026-12-25 12:00:00'));
    }

    public function test_offset_crossing_the_year(): void
    {
        $events = '{"x":{"type":"relative","relative":"offset_days","offset_days":5,"base":{"type":"fixed","month":12,"day":28}}}';

        $this->assertTrue($this->visit($this->settings('x', events: $events), '2027-01-02 12:00:00')[0]);
    }

    public function test_offset_timezone(): void
    {
        $this->assertTrue($this->visit($this->settings('es-christmas'), '2026-12-25 12:00:00', '+02:00')[0]);
    }

    public function test_seasons_follow_the_hemisphere(): void
    {
        $packs = $this->packs();

        $this->assertSame('Invierno', $packs->eventTitles('seasonal-hemisphere', 'north')['season-december']);
        $this->assertSame('Verano', $packs->eventTitles('seasonal-hemisphere', 'south')['season-december']);
        $this->assertSame('Inicio de estación (diciembre)', $packs->eventTitles('seasonal-hemisphere')['season-december']);
    }

    public function test_packs_are_found_and_named(): void
    {
        $packs = $this->packs();

        $this->assertSame(['civic-es', 'civic-mx', 'seasonal-hemisphere'], $packs->available());
        $this->assertSame('Festivos nacionales de España', $packs->title('civic-es', 'es_ES'));
        $this->assertSame('Spain national holidays', $packs->title('civic-es', 'fr_FR'));
        $this->assertSame([], $packs->load('../packs/civic-es'));
    }

    public function test_every_pack_rule_is_valid(): void
    {
        foreach ($this->packs()->available() as $pack) {
            $this->assertCount(count($this->packs()->eventTitles($pack)), $this->packs()->load($pack), $pack);
        }
    }

    public function test_validator(): void
    {
        $this->assertSame([], SettingsValidator::events(''));
        $this->assertSame([], SettingsValidator::events('{"a":{"type":"fixed","month":6,"day":24}}'));
        $this->assertSame([['code' => 'json_invalid', 'item' => '']], SettingsValidator::events('{roto'));
        $this->assertSame([['code' => 'event_invalid', 'item' => 'a']], SettingsValidator::events('{"a":{"type":"fixed","month":13,"day":1}}'));
        $this->assertSame([['code' => 'binding_invalid', 'item' => '1']], SettingsValidator::bindings('[{"event_id":"a"}]'));

        $bindings = $this->settings('a')['bindings_json'];
        $this->assertSame([], SettingsValidator::bindings($bindings));
        $this->assertSame(['a'], SettingsValidator::unknownEvents($bindings, ['b']));
    }
}
