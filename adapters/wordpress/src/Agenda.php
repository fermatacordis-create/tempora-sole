<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Actions\ActionMessage;
use Tempora\Rules\Rule;
use Tempora\Rules\RuleFactory;

/**
 * Lo que el administrador programa sin JSON: qué pasa, desde cuándo y hasta cuándo.
 * El texto del aviso vive aquí, en el adaptador; al bus solo llega el event_id.
 */
final class Agenda
{
    public const ACTIONS = ['banner' => 'content.banner', 'snow' => 'effect.snow'];
    private const MAX_DAYS = 365;

    /** @return list<array<string, mixed>> */
    public static function rows(array $settings): array
    {
        $rows = is_array($settings['agenda'] ?? null) ? $settings['agenda'] : [];

        return array_map(self::normalize(...), array_values(array_filter($rows, 'is_array')));
    }

    /** @return array{id:string,on:bool,what:string,when:string,from:string,to:string,yearly:bool,text:string,url:string,link:string,color:string} */
    public static function normalize(array $row): array
    {
        $text = static fn (string $key): string => is_string($row[$key] ?? null) ? trim($row[$key]) : '';

        return [
            'id' => preg_match('/^[a-f0-9]{8}$/D', $text('id')) === 1 ? $text('id') : bin2hex(random_bytes(4)),
            'on' => !empty($row['on']),
            'what' => isset(self::ACTIONS[$text('what')]) ? $text('what') : 'banner',
            'when' => $text('when'),
            'from' => $text('from'),
            'to' => $text('to'),
            'yearly' => !empty($row['yearly']),
            'text' => $text('text'),
            'url' => $text('url'),
            'link' => $text('link'),
            'color' => preg_match('/^#[0-9a-f]{6}$/iD', $text('color')) === 1 ? strtolower($text('color')) : '#1d2327',
        ];
    }

    public static function isBlank(array $row): bool
    {
        return $row['when'] . $row['from'] . $row['to'] . $row['text'] . $row['url'] === '';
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

        if ($row['what'] === 'banner') {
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
        return new ActionMessage(self::eventId($row), self::ACTIONS[$row['what']], 'persistent', 0, []);
    }

    /** @param array<string, Rule> $registry eventos de los calendarios marcados */
    public static function rule(array $row, array $registry): ?Rule
    {
        if ($row['when'] !== '') {
            return $registry[$row['when']] ?? null;
        }

        $from = self::date($row['from']);
        $to = self::date($row['to']);
        if ($from === null || $to === null || $to < $from) {
            return null;
        }

        return RuleFactory::fromArray($row['yearly']
            ? ['type' => 'period', 'from' => self::yearly($from, '+1'), 'to' => self::yearly($to, '-1')]
            : ['type' => 'once', 'start' => $row['from'] . ' 00:00:00', 'end' => $row['to'] . ' 23:59:59']);
    }

    /** El 29 de febrero no existe todos los años: se empieza el 1 de marzo o se acaba el último de febrero. */
    private static function yearly(\DateTimeImmutable $date, string $side): array
    {
        if ($date->format('m-d') !== '02-29') {
            return ['type' => 'fixed', 'month' => (int) $date->format('n'), 'day' => (int) $date->format('j')];
        }

        return $side === '+1'
            ? ['type' => 'relative', 'relative' => 'offset_days', 'offset_days' => 1, 'base' => ['type' => 'fixed', 'month' => 2, 'day' => 28]]
            : ['type' => 'relative', 'relative' => 'offset_days', 'offset_days' => -1, 'base' => ['type' => 'fixed', 'month' => 3, 'day' => 1]];
    }

    private static function date(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
