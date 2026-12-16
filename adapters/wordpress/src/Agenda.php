<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Actions\ActionMessage;
use Tempora\Rules\Rule;
use Tempora\Rules\RuleFactory;
use Tempora\Rules\SpanRule;

/**
 * Lo que el administrador programa sin JSON: qué pasa, desde cuándo y hasta cuándo.
 * Los textos viven aquí, en el adaptador; al bus solo llega el event_id.
 */
final class Agenda
{
    public const MICRO_MS = 3000;
    private const MAX_DAYS = 365;
    private const MAX_MARGIN = 90;

    /** @return list<array<string, mixed>> */
    public static function rows(array $settings): array
    {
        $rows = is_array($settings['agenda'] ?? null) ? $settings['agenda'] : [];

        return array_map(self::normalize(...), array_values(array_filter($rows, 'is_array')));
    }

    public static function normalize(array $row): array
    {
        $text = static fn (string $key): string => is_scalar($row[$key] ?? null) ? trim((string) $row[$key]) : '';
        $days = static fn (string $key): int => max(0, min(self::MAX_MARGIN, (int) $text($key)));
        $what = $text('what');

        return [
            'id' => preg_match('/^[a-f0-9]{8}$/D', $text('id')) === 1 ? $text('id') : bin2hex(random_bytes(4)),
            'on' => !empty($row['on']),
            // Plantilla y pieza del asistente de la que salió.
            'tpl' => preg_match('/^[a-z0-9-]+:[a-z0-9-]+$/D', $text('tpl')) === 1 ? $text('tpl') : '',
            'what' => in_array($what, [...ActionConsumer::CONTENT, ...ActionConsumer::EFFECTS], true) ? $what : 'banner',
            'when' => $text('when'),
            'from' => $text('from'),
            'to' => $text('to'),
            'yearly' => !empty($row['yearly']),
            'before' => $days('before'),
            'after' => $days('after'),
            'mode' => $text('mode') === 'micro' ? 'micro' : 'persistent',
            'text' => $text('text'),
            'detail' => $text('detail'),
            'url' => $text('url'),
            'link' => $text('link'),
            'look' => $text('look') === 'card' ? 'card' : 'bar',
            'color' => preg_match('/^#[0-9a-f]{6}$/iD', $text('color')) === 1 ? strtolower($text('color')) : '#14213d',
        ];
    }

    public static function isEffect(array $row): bool
    {
        return in_array($row['what'], ActionConsumer::EFFECTS, true);
    }

    public static function isBlank(array $row): bool
    {
        return $row['when'] . $row['from'] . $row['to'] . $row['text'] . $row['detail'] . $row['url'] === '';
    }

    /** @return list<string> códigos de error; vacío si se puede guardar */
    public static function errors(array $row): array
    {
        $errors = [];

        if ($row['when'] === '') {
            $from = self::date($row['from']);
            $to = self::date($row['to']);

            if ($from === null || $to === null) {
                $errors[] = 'agenda_dates';
            } elseif ($to < $from) {
                $errors[] = 'agenda_order';
            } elseif ($from->diff($to)->days >= self::MAX_DAYS) {
                $errors[] = 'agenda_long';
            }
        }

        if (!self::isEffect($row)) {
            if ($row['text'] === '') {
                $errors[] = 'agenda_text';
            }
            if ($row['url'] !== '' && preg_match('#^(https?://[^\s/]|/(?!/))\S*$#iD', $row['url']) !== 1) {
                $errors[] = 'agenda_url';
            }
        }

        return $errors;
    }

    public static function eventId(array $row): string
    {
        return 'agenda-' . $row['id'];
    }

    public static function message(array $row): ActionMessage
    {
        $micro = self::isEffect($row) && $row['mode'] === 'micro';

        return new ActionMessage(
            self::eventId($row),
            (self::isEffect($row) ? 'effect.' : 'content.') . $row['what'],
            $micro ? 'micro' : 'persistent',
            $micro ? self::MICRO_MS : 0,
            []
        );
    }

    /** @param array<string, Rule> $registry eventos de los calendarios marcados */
    public static function rule(array $row, array $registry): ?Rule
    {
        if ($row['when'] !== '') {
            $event = $registry[$row['when']] ?? null;

            return match (true) {
                $event === null => null,
                // La cuenta atrás acaba cuando empieza el evento.
                $row['what'] === 'countdown' => new SpanRule($event, max(1, $row['before']), 0, true),
                $row['before'] + $row['after'] > 0 => new SpanRule($event, $row['before'], $row['after'], false),
                default => $event,
            };
        }

        $from = self::date($row['from']);
        $to = self::date($row['to']);
        if ($from === null || $to === null || $to < $from) {
            return null;
        }

        return RuleFactory::fromArray($row['yearly']
            ? ['type' => 'period', 'from' => self::yearly($from, 1), 'to' => self::yearly($to, -1)]
            : ['type' => 'once', 'start' => $row['from'] . ' 00:00:00', 'end' => $row['to'] . ' 23:59:59']);
    }

    /** El 29 de febrero no existe todos los años: se empieza el 1 de marzo o se acaba el último de febrero. */
    private static function yearly(\DateTimeImmutable $date, int $side): array
    {
        if ($date->format('m-d') !== '02-29') {
            return ['type' => 'fixed', 'month' => (int) $date->format('n'), 'day' => (int) $date->format('j')];
        }

        return [
            'type' => 'relative', 'relative' => 'offset_days', 'offset_days' => $side,
            'base' => $side > 0 ? ['type' => 'fixed', 'month' => 2, 'day' => 28] : ['type' => 'fixed', 'month' => 3, 'day' => 1],
        ];
    }

    private static function date(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
