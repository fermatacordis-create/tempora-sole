<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tempora\Actions\ActionBus;
use Tempora\Actions\ActionMessage;
use Tempora\Authority\AuthorityProviders;
use Tempora\Resolver\Resolver;
use Tempora\Rules\AuthorityRule;
use Tempora\Rules\FixedRule;
use Tempora\Rules\NthWeekdayRule;
use Tempora\Rules\OffsetDaysRule;
use Tempora\Rules\RuleEngine;
use Tempora\Scheduler\Phase;
use Tempora\Scheduler\Scheduler;

final class ActionBusContractTest extends TestCase
{
    private function christmasMessage(): ActionMessage
    {
        return new ActionMessage(
            eventId: 'christmas',
            action: 'effect.snow',
            mode: 'persistent',
            durationMs: 0,
            context: [],
        );
    }

    public function test_christmas_emits_expected_message(): void
    {
        $resolver = new Resolver();
        $occurrences = $resolver->resolve(new FixedRule(12, 25), 2026, 'Europe/Madrid');
        $this->assertCount(1, $occurrences);

        $bus = new ActionBus();
        $captured = null;
        $bus->subscribe(static function (ActionMessage $message) use (&$captured): void {
            $captured = $message;
        });

        $scheduler = new Scheduler($bus);
        $trigger = $scheduler->triggerAt($occurrences[0], Phase::During);
        $this->assertSame('2026-12-25T00:00:00+01:00', $trigger->format('c'));
        $this->assertTrue($scheduler->isDue($occurrences[0], Phase::During, $trigger));

        $scheduler->emit($this->christmasMessage());

        $this->assertNotNull($captured);
        $this->assertSame([
            'event_id' => 'christmas',
            'action' => 'effect.snow',
            'mode' => 'persistent',
            'duration_ms' => 0,
            'context' => [],
        ], $captured->toArray());
    }

    public function test_message_contains_required_keys(): void
    {
        $keys = array_keys($this->christmasMessage()->toArray());

        $this->assertSame(
            ['event_id', 'action', 'mode', 'duration_ms', 'context'],
            $keys
        );
        $this->assertCount(5, $keys);
    }

    public function test_context_is_empty_in_m0(): void
    {
        $message = $this->christmasMessage();

        $this->assertSame([], $message->context);
        $this->assertSame([], $message->toArray()['context']);
    }

    public function test_fixed_rule_resolution(): void
    {
        $resolver = new Resolver();
        $occurrences = $resolver->resolve(new FixedRule(12, 25), 2026, 'Europe/Madrid');

        $this->assertCount(1, $occurrences);
        $this->assertSame('2026-12-25T00:00:00+01:00', $occurrences[0]->start->format('c'));
        $this->assertSame('2026-12-25T23:59:59+01:00', $occurrences[0]->end->format('c'));
        $this->assertSame('Europe/Madrid', $occurrences[0]->timezone);
        $this->assertSame('computed', $occurrences[0]->source);
    }

    public function test_relative_rule_first_sunday_of_may(): void
    {
        $resolver = new Resolver();
        $occurrences = $resolver->resolve(new NthWeekdayRule(5, 7, 1), 2026, 'Europe/Madrid');

        $this->assertCount(1, $occurrences);
        $this->assertSame('2026-05-03', $occurrences[0]->start->format('Y-m-d'));
    }

    public function test_relative_rule_black_friday(): void
    {
        // Regla de prueba: no se publica en ningún paquete.
        $rule = new OffsetDaysRule(new NthWeekdayRule(11, 4, 4), 1);

        $resolver = new Resolver();
        $occurrences = $resolver->resolve($rule, 2026, 'Europe/Madrid');

        $this->assertCount(1, $occurrences);
        $this->assertSame('2026-11-27', $occurrences[0]->start->format('Y-m-d'));
    }

    public function test_authority_fixture_resolution(): void
    {
        $providers = new AuthorityProviders();
        $providers->register('fixture', [
            2026 => [
                ['key' => 'fixture-2026', 'month' => 6, 'day' => 24],
            ],
        ]);

        $resolver = new Resolver(new RuleEngine(), $providers);
        $occurrences = $resolver->resolve(
            new AuthorityRule('fixture', 'fixture-2026'),
            2026,
            'Europe/Madrid'
        );

        $this->assertCount(1, $occurrences);
        $this->assertSame('2026-06-24', $occurrences[0]->start->format('Y-m-d'));
        $this->assertSame('authority', $occurrences[0]->source);
        $this->assertSame('Europe/Madrid', $occurrences[0]->timezone);
    }

    public function test_dst_transition_europe_madrid(): void
    {
        $resolver = new Resolver();
        $occurrences = $resolver->resolve(new FixedRule(3, 29), 2026, 'Europe/Madrid');

        $this->assertCount(1, $occurrences);
        $this->assertSame('Europe/Madrid', $occurrences[0]->timezone);
        $this->assertSame('2026-03-29T00:00:00+01:00', $occurrences[0]->start->format('c'));
        $this->assertSame('2026-03-29T23:59:59+02:00', $occurrences[0]->end->format('c'));
    }

    public function test_empty_calendar_yields_zero_occurrences(): void
    {
        $resolver = new Resolver();

        $this->assertSame([], $resolver->resolveCalendar([], 2026, 'Europe/Madrid'));
    }
}
