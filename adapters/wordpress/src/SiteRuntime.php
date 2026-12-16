<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Actions\ActionBus;
use Tempora\Actions\ActionMessage;
use Tempora\Resolver\Occurrence;
use Tempora\Resolver\Resolver;
use Tempora\Rules\Rule;
use Tempora\Rules\RuleFactory;
use Tempora\Scheduler\Scheduler;

/**
 * Lleva los ajustes del sitio al núcleo: evento -> Resolver -> Scheduler -> Action Bus.
 * No ejecuta acciones; eso es de quien esté suscrito al bus.
 */
final class SiteRuntime
{
    public function __construct(
        private PackLoader $packs,
        private Resolver $resolver = new Resolver(),
    ) {}

    /** @return array<string, Rule> */
    public function registry(array $settings): array
    {
        $rules = [];

        foreach (is_array($settings['packs'] ?? null) ? $settings['packs'] : [] as $packId) {
            $rules = array_merge($rules, $this->packs->load((string) $packId));
        }

        foreach (self::decode($settings['events_json'] ?? '') as $eventId => $ruleData) {
            $rule = is_array($ruleData) ? RuleFactory::fromArray($ruleData) : null;
            if ($rule !== null) {
                $rules[(string) $eventId] = $rule;
            }
        }

        return $rules;
    }

    /** Emite en el bus los enlaces cuyo evento está en curso. Devuelve cuántos. */
    public function run(array $settings, string $timezone, \DateTimeImmutable $now, ActionBus $bus): int
    {
        $bindings = self::decode($settings['bindings_json'] ?? '');
        if ($bindings === []) {
            return 0;
        }

        $registry = $this->registry($settings);
        $scheduler = new Scheduler($bus);
        $emitted = 0;

        foreach ($bindings as $binding) {
            $message = self::message($binding);
            $rule = $message === null ? null : ($registry[$message->eventId] ?? null);
            if ($rule === null) {
                continue;
            }

            foreach ($this->around($rule, $timezone, $now) as $occurrence) {
                if ($scheduler->emitDuring($occurrence, $now, $message)) {
                    $emitted++;
                    break;
                }
            }
        }

        return $emitted;
    }

    /** Próxima vez que ocurre, o la que está en curso. */
    public function next(Rule $rule, string $timezone, \DateTimeImmutable $now): ?Occurrence
    {
        $pending = array_filter(
            $this->around($rule, $timezone, $now),
            static fn (Occurrence $o): bool => $o->end->getTimestamp() >= $now->getTimestamp()
        );
        usort($pending, static fn (Occurrence $a, Occurrence $b): int => $a->start <=> $b->start);

        return $pending[0] ?? null;
    }

    /** Enlace evento -> acción como mensaje del contrato, o null si no lo cumple. */
    public static function message(mixed $binding): ?ActionMessage
    {
        if (!is_array($binding)) {
            return null;
        }

        $eventId = $binding['event_id'] ?? null;
        $action = $binding['action'] ?? null;
        $mode = $binding['mode'] ?? null;
        $duration = $binding['duration_ms'] ?? null;

        if (!is_string($eventId) || $eventId === ''
            || !is_string($action) || $action === ''
            || !in_array($mode, ['persistent', 'micro'], true)
            || !is_int($duration) || $duration < 0) {
            return null;
        }

        return new ActionMessage($eventId, $action, $mode, $duration, []);
    }

    /** @return array<array-key, mixed> */
    private static function decode(mixed $json): array
    {
        $data = is_string($json) ? json_decode($json, true) : null;

        return is_array($data) ? $data : [];
    }

    /**
     * Mira también el año anterior y el siguiente: «5 días después del 28 de diciembre» cae en enero.
     *
     * @return list<Occurrence>
     */
    private function around(Rule $rule, string $timezone, \DateTimeImmutable $now): array
    {
        $year = (int) $now->setTimezone(new \DateTimeZone($timezone))->format('Y');
        $occurrences = [];

        foreach ([$year - 1, $year, $year + 1] as $y) {
            array_push($occurrences, ...$this->resolver->resolve($rule, $y, $timezone));
        }

        return $occurrences;
    }
}
