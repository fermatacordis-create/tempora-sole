<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Cálculo puro de fechas móviles. Sin red, sin extensiones de PHP. */
final class MovableDates
{
    /** @return array{int,int,int} año, mes y día civil (gregoriano) */
    public static function easter(int $year, bool $orthodox): array
    {
        if (!$orthodox) {
            // Meeus, Jones y Butcher.
            $a = $year % 19;
            $b = intdiv($year, 100);
            $c = $year % 100;
            $d = intdiv($b, 4);
            $e = $b % 4;
            $g = intdiv(8 * $b + 13, 25);
            $h = (19 * $a + $b - $d - $g + 15) % 30;
            $i = intdiv($c, 4);
            $k = $c % 4;
            $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
            $m = intdiv($a + 11 * $h + 22 * $l, 451);
            $n = $h + $l - 7 * $m + 114;

            return [$year, intdiv($n, 31), $n % 31 + 1];
        }

        // Meeus, calendario juliano, pasado después al gregoriano.
        $d = (19 * ($year % 19) + 15) % 30;
        $e = (2 * ($year % 4) + 4 * ($year % 7) - $d + 34) % 7;
        $n = $d + $e + 114;
        $gap = intdiv($year, 100) - intdiv($year, 400) - 2;
        $date = (new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, intdiv($n, 31), $n % 31 + 1), new \DateTimeZone('UTC')))
            ->modify("+$gap days");

        return [(int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j')];
    }

    /**
     * Día del calendario juliano («estilo antiguo») en el civil: 25 de diciembre juliano = 7 de enero.
     * Pasa por el número de día juliano, sin la extensión calendar de PHP.
     *
     * @return array{int,int,int} año, mes y día civil (gregoriano)
     */
    public static function julianToGregorian(int $year, int $month, int $day): array
    {
        $a = intdiv(14 - $month, 12);
        $y = $year + 4800 - $a;
        $m = $month + 12 * $a - 3;
        $jdn = $day + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - 32083;

        $a = $jdn + 32044;
        $b = intdiv(4 * $a + 3, 146097);
        $c = $a - intdiv(146097 * $b, 4);
        $d = intdiv(4 * $c + 3, 1461);
        $e = $c - intdiv(1461 * $d, 4);
        $m = intdiv(5 * $e + 2, 153);

        return [100 * $b + $d - 4800 + intdiv($m, 10), $m + 3 - 12 * intdiv($m, 10), $e - intdiv(153 * $m + 2, 5) + 1];
    }

    /** Instante del equinoccio o solsticio (Meeus, cap. 27). */
    public static function season(int $year, string $event): ?\DateTimeImmutable
    {
        $y = ($year - 2000) / 1000;
        $jde = match ($event) {
            'march' => 2451623.80984 + 365242.37404 * $y + 0.05169 * $y ** 2 - 0.00411 * $y ** 3 - 0.00057 * $y ** 4,
            'june' => 2451716.56767 + 365241.62603 * $y + 0.00325 * $y ** 2 + 0.00888 * $y ** 3 - 0.0003 * $y ** 4,
            'september' => 2451810.21715 + 365242.01767 * $y - 0.11575 * $y ** 2 + 0.00337 * $y ** 3 + 0.00078 * $y ** 4,
            'december' => 2451900.05952 + 365242.74049 * $y - 0.06223 * $y ** 2 - 0.00823 * $y ** 3 + 0.00032 * $y ** 4,
            default => null,
        };
        if ($jde === null) {
            return null;
        }

        $t = ($jde - 2451545) / 36525;
        $w = deg2rad(35999.373 * $t - 2.47);
        $lambda = 1 + 0.0334 * cos($w) + 0.0007 * cos(2 * $w);
        $sum = 0.0;
        foreach ([
            [485, 324.96, 1934.136], [203, 337.23, 32964.467], [199, 342.08, 20.186], [182, 27.85, 445267.112],
            [156, 73.14, 45036.886], [136, 171.52, 22518.443], [77, 222.54, 65928.934], [74, 296.72, 3034.906],
            [70, 243.58, 9037.513], [58, 119.81, 33718.147], [52, 297.17, 150.678], [50, 21.02, 2281.226],
            [45, 247.54, 29929.562], [44, 325.15, 31555.956], [29, 60.93, 4443.417], [18, 155.12, 67555.328],
            [17, 288.79, 4562.452], [16, 198.04, 62894.029], [14, 199.76, 31436.921], [12, 95.39, 14577.848],
            [12, 287.11, 31931.756], [12, 320.81, 34777.259], [9, 227.73, 1222.114], [8, 15.45, 16859.074],
        ] as [$a, $b, $c]) {
            $sum += $a * cos(deg2rad($b + $c * $t));
        }

        // 72 s: diferencia aproximada entre tiempo dinámico y UTC.
        $unix = (int) round(($jde + 0.00001 * $sum / $lambda - 2440587.5) * 86400 - 72);

        return new \DateTimeImmutable('@' . $unix);
    }
}
