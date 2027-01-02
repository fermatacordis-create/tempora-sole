<?php

declare(strict_types=1);

namespace Tempora\Rules;

use Tempora\Resolver\Occurrence;

final class RuleEngine
{
    /** @return list<Occurrence> */
    public function resolve(Rule $rule, int $year, string $timezone): array
    {
        if ($rule instanceof FixedRule && $rule->julian) {
            // El año juliano empieza trece días después: su 25 de diciembre cae en enero del año siguiente.
            $out = [];
            foreach ([$year - 1, $year] as $julianYear) {
                // En el juliano, todo año divisible por 4 es bisiesto.
                if ($rule->month === 2 && $rule->day === 29 && $julianYear % 4 !== 0) {
                    continue;
                }
                [$y, $m, $d] = MovableDates::julianToGregorian($julianYear, $rule->month, $rule->day);
                if ($y === $year) {
                    $out[] = $this->window($y, $m, $d, $timezone, 'computed');
                }
            }

            return $out;
        }

        if ($rule instanceof FixedRule) {
            // Una fecha que no existe ese año (29 de febrero, mes 13) no ocurre.
            if (!checkdate($rule->month, $rule->day, $year)) {
                return [];
            }

            return [$this->window($year, $rule->month, $rule->day, $timezone, 'computed')];
        }

        if ($rule instanceof NthWeekdayRule) {
            return $this->resolveNthWeekday($rule, $year, $timezone);
        }

        if ($rule instanceof OffsetDaysRule) {
            return $this->resolveOffsetDays($rule, $year, $timezone);
        }

        if ($rule instanceof EasterRule) {
            [$y, $m, $d] = MovableDates::easter($year, $rule->orthodox);

            return [$this->window($y, $m, $d, $timezone, 'computed')];
        }

        if ($rule instanceof AstronomicalRule) {
            $at = MovableDates::season($year, $rule->event)?->setTimezone(new \DateTimeZone($timezone));

            return $at === null ? [] : [$this->window((int) $at->format('Y'), (int) $at->format('n'), (int) $at->format('j'), $timezone, 'computed')];
        }

        if ($rule instanceof PeriodRule) {
            return $this->resolvePeriod($rule, $year, $timezone);
        }

        if ($rule instanceof OnceRule) {
            $tz = new \DateTimeZone($timezone);
            $start = new \DateTimeImmutable($rule->start, $tz);

            return (int) $start->format('Y') === $year
                ? [new Occurrence($start, new \DateTimeImmutable($rule->end, $tz), $timezone, 'computed')]
                : [];
        }

        return [];
    }

    /** @return list<Occurrence> */
    private function resolvePeriod(PeriodRule $rule, int $year, string $timezone): array
    {
        $from = $this->resolve($rule->from, $year, $timezone)[0] ?? null;
        if ($from === null) {
            return [];
        }

        foreach ([$year, $year + 1] as $endYear) {
            $to = $this->resolve($rule->to, $endYear, $timezone)[0] ?? null;
            if ($to !== null && $to->end >= $from->start) {
                return [new Occurrence($from->start, $to->end, $timezone, 'computed')];
            }
        }

        return [];
    }

    /** @return list<Occurrence> */
    private function resolveNthWeekday(NthWeekdayRule $rule, int $year, string $timezone): array
    {
        if ($rule->month < 1 || $rule->month > 12
            || $rule->weekday < 1 || $rule->weekday > 7
            || $rule->nth < -1 || $rule->nth === 0) {
            return [];
        }

        $tz = new \DateTimeZone($timezone);
        $first = new \DateTimeImmutable(
            sprintf('%04d-%02d-01 00:00:00', $year, $rule->month),
            $tz
        );

        $daysInMonth = (int) $first->format('t');
        $firstDow = (int) $first->format('N');

        if ($rule->nth === -1) {
            $lastDow = (int) $first->modify('last day of this month')->format('N');
            $day = $daysInMonth - (($lastDow - $rule->weekday + 7) % 7);
        } else {
            $day = 1 + (($rule->weekday - $firstDow + 7) % 7) + ($rule->nth - 1) * 7;
            if ($day > $daysInMonth) {
                return [];
            }
        }

        $start = $first->setDate($year, $rule->month, $day);

        if ($rule->offsetDays !== 0) {
            $start = $start->modify(sprintf('%+d days', $rule->offsetDays));
        }

        return [new Occurrence($start, $start->setTime(23, 59, 59), $timezone, 'computed')];
    }

    /** @return list<Occurrence> */
    private function resolveOffsetDays(OffsetDaysRule $rule, int $year, string $timezone): array
    {
        $occurrences = [];

        foreach ($this->resolve($rule->base, $year, $timezone) as $base) {
            $shifted = $base->start->modify(sprintf('%+d days', $rule->offsetDays));

            $occurrences[] = $this->window(
                (int) $shifted->format('Y'),
                (int) $shifted->format('n'),
                (int) $shifted->format('j'),
                $timezone,
                'computed'
            );
        }

        return $occurrences;
    }

    private function window(int $year, int $month, int $day, string $timezone, string $source): Occurrence
    {
        $tz = new \DateTimeZone($timezone);
        $start = new \DateTimeImmutable(
            sprintf('%04d-%02d-%02d 00:00:00', $year, $month, $day),
            $tz
        );
        $end = $start->setTime(23, 59, 59);

        return new Occurrence($start, $end, $timezone, $source);
    }
}
