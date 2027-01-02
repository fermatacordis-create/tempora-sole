<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Convierte datos en reglas. Si los datos no describen una fecha posible, devuelve null. */
final class RuleFactory
{
    private const MAX_OFFSET_DAYS = 366;

    public static function fromArray(array $data): ?Rule
    {
        return match ($data['type'] ?? null) {
            'fixed' => self::fixed($data),
            'relative' => self::relative($data),
            'easter' => new EasterRule(($data['rite'] ?? 'western') === 'orthodox'),
            'astronomical' => in_array($data['event'] ?? null, ['march', 'june', 'september', 'december'], true)
                ? new AstronomicalRule($data['event'])
                : null,
            'period' => self::period($data),
            'once' => self::once($data),
            'authority' => self::authority($data),
            default => null,
        };
    }

    private static function fixed(array $data): ?Rule
    {
        $month = self::int($data['month'] ?? null, 1, 12);
        $day = self::int($data['day'] ?? null, 1, 31);

        // 2024 es bisiesto: el 29 de febrero es una regla válida.
        if ($month === null || $day === null || !checkdate($month, $day, 2024)) {
            return null;
        }

        return new FixedRule($month, $day, ($data['calendar'] ?? null) === 'julian');
    }

    private static function relative(array $data): ?Rule
    {
        $relative = $data['relative'] ?? null;

        if ($relative === 'nth_weekday') {
            $month = self::int($data['month'] ?? null, 1, 12);
            $weekday = self::int($data['weekday'] ?? null, 1, 7);
            $nth = self::int($data['nth'] ?? null, -1, 5);

            if ($month === null || $weekday === null || $nth === null || $nth === 0) {
                return null;
            }

            $rule = new NthWeekdayRule($month, $weekday, $nth);

            return isset($data['offset_days']) ? self::offset($rule, $data['offset_days']) : $rule;
        }

        if ($relative === 'offset_days' && is_array($data['base'] ?? null)) {
            $base = self::fromArray($data['base']);

            return $base === null || in_array($base->type(), ['authority', 'period', 'once'], true) ? null : self::offset($base, $data['offset_days'] ?? null);
        }

        return null;
    }

    private static function authority(array $data): ?Rule
    {
        $provider = $data['provider'] ?? null;
        $key = $data['key'] ?? null;

        if (!is_string($provider) || $provider === '' || !is_string($key) || $key === '') {
            return null;
        }

        return new AuthorityRule($provider, $key);
    }

    private static function period(array $data): ?Rule
    {
        $ends = [];

        foreach (['from', 'to'] as $key) {
            $rule = is_array($data[$key] ?? null) ? self::fromArray($data[$key]) : null;
            if ($rule === null || in_array($rule->type(), ['authority', 'period', 'once'], true)) {
                return null;
            }
            $ends[] = $rule;
        }

        return new PeriodRule(...$ends);
    }

    private static function once(array $data): ?Rule
    {
        $start = self::dateTime($data['start'] ?? null);
        $end = self::dateTime($data['end'] ?? null);

        if ($start === null || $end === null || $end < $start
            || $start->diff($end)->days > self::MAX_OFFSET_DAYS) {
            return null;
        }

        return new OnceRule($start->format(OnceRule::FORMAT), $end->format(OnceRule::FORMAT));
    }

    /** «2027-01-14 10:00», con segundos opcionales. */
    private static function dateTime(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }

        $value = strlen($value) === 16 ? $value . ':00' : $value;
        $date = \DateTimeImmutable::createFromFormat('!' . OnceRule::FORMAT, $value, new \DateTimeZone('UTC'));

        // Ida y vuelta: descarta el 30 de febrero y las 25:00, que PHP corregiría en silencio.
        return $date !== false && $date->format(OnceRule::FORMAT) === $value ? $date : null;
    }

    private static function offset(Rule $base, mixed $days): ?Rule
    {
        $days = self::int($days, -self::MAX_OFFSET_DAYS, self::MAX_OFFSET_DAYS);

        return $days === null ? null : new OffsetDaysRule($base, $days);
    }

    private static function int(mixed $value, int $min, int $max): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);

        return $int === false ? null : $int;
    }
}
