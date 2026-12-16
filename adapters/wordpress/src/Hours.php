<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

/**
 * Horario del comercio: la semana, los días distintos y cómo escribir. Solo calcula; los textos los pone la pantalla.
 */
final class Hours
{
    public const PLACES = ['left', 'right', 'none'];
    public const VIAS = ['none', 'whatsapp', 'mail', 'url'];
    /** Días que se llevan preparados en la página, y hasta dónde se busca la primera apertura después de ellos. */
    private const AHEAD = 14;
    private const FAR = 400;

    public static function normalize(mixed $data): array
    {
        $data = is_array($data) ? $data : [];
        $text = static fn (array $from, string $key): string => is_scalar($from[$key] ?? null) ? trim((string) $from[$key]) : '';
        $week = [];
        foreach (range(1, 7) as $day) {
            $week[$day] = self::slots($data['week'][$day] ?? null);
        }
        $special = [];
        foreach (is_array($data['special'] ?? null) ? $data['special'] : [] as $row) {
            if (!is_array($row) || ($text($row, 'from') . $text($row, 'to') === '' && self::slots($row['slots'] ?? null) === [])) {
                continue;
            }
            $special[] = ['from' => $text($row, 'from'), 'to' => $text($row, 'to') ?: $text($row, 'from'), 'slots' => self::slots($row['slots'] ?? null)];
        }
        $color = $text($data, 'color');

        return [
            'on' => !empty($data['on']),
            'week' => $week,
            'special' => $special,
            'place' => in_array($text($data, 'place'), self::PLACES, true) ? $text($data, 'place') : 'left',
            'via' => in_array($text($data, 'via'), self::VIAS, true) ? $text($data, 'via') : 'none',
            'to' => $text($data, 'to'),
            'message' => $text($data, 'message'),
            'note' => $text($data, 'note'),
            'color' => preg_match('/^#[0-9a-f]{6}$/iD', $color) === 1 ? strtolower($color) : '#14213d',
        ];
    }

    /** @return list<array{code:string,item:string}> «item»: número de día, «s» y número de fila, «to», o vacío */
    public static function errors(array $hours): array
    {
        $errors = [];
        foreach ($hours['week'] as $day => $slots) {
            if (($code = self::slotError($slots)) !== '') {
                $errors[] = ['code' => $code, 'item' => (string) $day];
            }
        }
        foreach ($hours['special'] as $i => $row) {
            $from = self::date($row['from']);
            $to = self::date($row['to']);
            $code = match (true) {
                $from === null || $to === null => 'hours_date',
                $to < $from => 'agenda_order',
                default => self::slotError($row['slots']),
            };
            if ($code !== '') {
                $errors[] = ['code' => $code, 'item' => 's' . $i];
            }
        }
        if ($hours['on'] && array_filter($hours['week']) === [] && array_filter(array_column($hours['special'], 'slots')) === []) {
            $errors[] = ['code' => 'hours_empty', 'item' => ''];
        }
        $bad = match ($hours['via']) {
            'whatsapp' => preg_match('/^\+?[1-9]\d{9,14}$/D', self::phone($hours['to'])) !== 1,
            'mail' => filter_var($hours['to'], FILTER_VALIDATE_EMAIL) === false,
            'url' => preg_match('#^(https?://[^\s/]|/(?!/))\S*$#iD', $hours['to']) !== 1,
            default => false,
        };
        if ($bad) {
            $errors[] = ['code' => 'hours_' . $hours['via'], 'item' => 'to'];
        }

        return $errors;
    }

    /** Dirección del botón para escribir; vacía si no hay. */
    public static function link(array $hours): string
    {
        $text = rawurlencode($hours['message']);

        return match ($hours['via']) {
            'whatsapp' => 'https://wa.me/' . ltrim(self::phone($hours['to']), '+') . ($text === '' ? '' : '?text=' . $text),
            'mail' => 'mailto:' . $hours['to'] . ($text === '' ? '' : '?body=' . $text),
            'url' => $hours['to'],
            default => '',
        };
    }

    /**
     * Lo distinto de un día: sus horas, [] si está cerrado, o null si es un día normal.
     * Un día escrito a mano manda sobre los cierres de la agenda.
     *
     * @param array<string, true> $closed días cerrados, «2026-12-25»
     */
    public static function override(array $hours, array $closed, string $date): ?array
    {
        foreach ($hours['special'] as $row) {
            if ($date >= $row['from'] && $date <= $row['to']) {
                return $row['slots'];
            }
        }

        return isset($closed[$date]) ? [] : null;
    }

    /**
     * Ratos en que está abierto, seguidos y en orden, desde la víspera de $now (por si se cierra de madrugada).
     *
     * @param array<string, true> $closed
     * @return list<array{start:\DateTimeImmutable,end:\DateTimeImmutable,day:int}> «day»: 0 es la víspera de hoy
     */
    public static function opens(array $hours, array $closed, \DateTimeImmutable $now): array
    {
        $first = $now->setTime(0, 0)->modify('-1 day');
        $found = [];
        $next = false;
        for ($i = 0; $i <= self::AHEAD || (!$next && $i <= self::FAR); $i++) {
            $day = $first->modify('+' . $i . ' days');
            $date = $day->format('Y-m-d');
            foreach (self::override($hours, $closed, $date) ?? $hours['week'][(int) $day->format('N')] as [$from, $to]) {
                $start = new \DateTimeImmutable($date . ' ' . $from, $now->getTimezone());
                $end = new \DateTimeImmutable($date . ' ' . $to, $now->getTimezone());
                // Cerrar a una hora anterior o igual a la de abrir es cerrar al día siguiente.
                $end = $to <= $from ? $end->modify('+1 day') : $end;
                $last = array_key_last($found);
                if ($last !== null && $start <= $found[$last]['end']) {
                    $found[$last]['end'] = max($found[$last]['end'], $end);
                } else {
                    $found[] = ['start' => $start, 'end' => $end, 'day' => $i];
                }
                $next = $i > self::AHEAD;
            }
        }

        return $found;
    }

    /**
     * Próximos días distintos de lo normal, juntando los seguidos.
     *
     * @param array<string, true> $closed
     * @return list<array{from:\DateTimeImmutable,to:\DateTimeImmutable,slots:list<array{string,string}>}>
     */
    public static function changes(array $hours, array $closed, \DateTimeImmutable $now, int $days = 30): array
    {
        $found = [];
        $day = $now->setTime(0, 0);
        $streak = false;
        for ($i = 0; $i < $days || ($streak && $i < self::FAR); $i++, $day = $day->modify('+1 day')) {
            $slots = self::override($hours, $closed, $day->format('Y-m-d'));
            $usual = $hours['week'][(int) $day->format('N')];
            $last = array_key_last($found);
            // El domingo que ya se cerraba no es un cambio, pero no parte unas vacaciones.
            if ($slots !== null && $streak && $found[$last]['slots'] === $slots) {
                $found[$last]['to'] = $day;
            } elseif ($streak = $slots !== null && $slots !== $usual && $i < $days) {
                $found[] = ['from' => $day, 'to' => $day, 'slots' => $slots];
            }
        }

        return $found;
    }

    /** @return list<array{string,string}> */
    private static function slots(mixed $list): array
    {
        $slots = [];
        foreach (is_array($list) ? $list : [] as $slot) {
            $slot = is_array($slot) ? array_map(static fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '', array_values($slot)) : [];
            $slot += ['', ''];
            if ($slot[0] . $slot[1] !== '') {
                $slots[] = [$slot[0], $slot[1]];
            }
        }

        return array_slice($slots, 0, 2);
    }

    private static function slotError(array $slots): string
    {
        foreach ($slots as $slot) {
            foreach ($slot as $time) {
                if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $time) !== 1) {
                    return 'hours_half';
                }
            }
        }

        // El primer turno tiene que acabar, ese mismo día, antes de que empiece el segundo.
        return count($slots) === 2 && ($slots[0][1] <= $slots[0][0] || $slots[1][0] < $slots[0][1]) ? 'hours_overlap' : '';
    }

    private static function phone(string $value): string
    {
        return (string) preg_replace(['/[\s().-]+/', '/^00/'], ['', '+'], $value);
    }

    private static function date(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
