<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

use Tempora\Actions\ActionBus;
use Tempora\Actions\ActionMessage;
use Tempora\Resolver\Occurrence;
use Tempora\Resolver\Resolver;
use Tempora\Rules\RuleFactory;
use Tempora\Scheduler\Phase;
use Tempora\Scheduler\Scheduler;

/**
 * Cuándo toca cada recordatorio. Lo calcula el motor de Tempora; aquí no se usa nada de Moodle.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class schedule {
    /** Recordatorios posibles, del más lejano al más cercano: clave => [unidad, cantidad]. */
    public const REMINDERS = [
        '14d' => ['days', 14],
        '7d' => ['days', 7],
        '3d' => ['days', 3],
        '1d' => ['days', 1],
        '2h' => ['hours', 2],
        '1h' => ['hours', 1],
    ];

    /** Los que salen marcados al activar un examen. */
    public const DEFAULTS = ['7d', '1d', '2h'];

    /** Si no hay recordatorios, la cuenta atrás empieza con esta antelación. */
    private const BANNER = '7d';

    private ActionBus $bus;
    private Scheduler $scheduler;
    private Resolver $resolver;

    /**
     * @param string $timezone zona horaria del campus: «un día antes» es a la misma hora de allí
     */
    public function __construct(private string $timezone) {
        self::load_engine();
        $this->bus = new ActionBus();
        $this->scheduler = new Scheduler($this->bus);
        $this->resolver = new Resolver();
    }

    /**
     * Deja solo claves conocidas, en orden.
     *
     * @param array $keys
     * @return string[]
     */
    public static function clean(array $keys): array {
        return array_values(array_intersect(array_map('strval', array_keys(self::REMINDERS)), $keys));
    }

    /**
     * Momento de cada recordatorio.
     *
     * @param int $examtime
     * @param string[] $keys
     * @return array<string, int>
     */
    public function triggers(int $examtime, array $keys): array {
        $occurrence = $this->occurrence($examtime);
        $triggers = [];
        foreach ($occurrence === null ? [] : self::clean($keys) as $key) {
            [$unit, $amount] = self::REMINDERS[$key];
            $phase = $unit === 'days' ? Phase::OffsetDays : Phase::OffsetHours;
            $triggers[$key] = $this->scheduler->triggerAt($occurrence, $phase, -$amount)->getTimestamp();
        }
        return $triggers;
    }

    /**
     * El recordatorio que toca ahora: solo el último que ha llegado, para no mandar varios juntos.
     *
     * @param int $examtime
     * @param string[] $keys
     * @param int $now
     * @return string|null
     */
    public function due(int $examtime, array $keys, int $now): ?string {
        $due = null;
        foreach ($now < $examtime ? $this->triggers($examtime, $keys) : [] as $key => $time) {
            $due = $time <= $now ? $key : $due;
        }
        return $due;
    }

    /**
     * Desde cuándo se ve la cuenta atrás: desde el primer recordatorio.
     *
     * @param int $examtime
     * @param string[] $keys
     * @return int
     */
    public function banner_from(int $examtime, array $keys): int {
        $triggers = $this->triggers($examtime, self::clean($keys) ?: [self::BANNER]);
        return $triggers === [] ? $examtime : min($triggers);
    }

    /**
     * Quién ejecuta los avisos.
     *
     * @param callable $consumer
     */
    public function subscribe(callable $consumer): void {
        $this->bus->subscribe($consumer);
    }

    /**
     * Anuncia que a un examen le toca un recordatorio.
     *
     * @param string $eventid
     */
    public function announce(string $eventid): void {
        $this->scheduler->emit(new ActionMessage($eventid, 'notify.exam', 'micro', 0));
    }

    /**
     * El examen, como fecha del motor.
     *
     * @param int $examtime
     * @return Occurrence|null
     */
    private function occurrence(int $examtime): ?Occurrence {
        $local = (new \DateTimeImmutable('@' . $examtime))->setTimezone(new \DateTimeZone($this->timezone));
        $text = $local->format('Y-m-d H:i:s');
        $rule = RuleFactory::fromArray(['type' => 'once', 'start' => $text, 'end' => $text]);
        return $rule === null ? null : ($this->resolver->resolve($rule, (int) $local->format('Y'), $this->timezone)[0] ?? null);
    }

    /** Carga el motor que viaja dentro del plugin. */
    private static function load_engine(): void {
        if (class_exists(Scheduler::class)) {
            return;
        }
        spl_autoload_register(static function (string $class): void {
            $file = __DIR__ . '/../engine/' . str_replace('\\', '/', substr($class, 8)) . '.php';
            if (str_starts_with($class, 'Tempora\\') && is_file($file)) {
                require_once($file);
            }
        });
    }
}
