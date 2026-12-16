<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * «Mañana a las 10:00», en la hora y el idioma de quien lo lee.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class wording {
    /**
     * Cuándo empieza, termina o se entrega.
     *
     * @param array $date de activity::date()
     * @param int $now
     * @param string $timezone
     * @return string
     */
    public static function when(array $date, int $now, string $timezone): string {
        $time = self::shown($date, $timezone);
        $days = self::days($now, $time, $timezone);
        $key = match (true) {
            $days <= 0 => 'today',
            $days === 1 => 'tomorrow',
            default => 'day',
        };
        return get_string($date['kind'] . '_' . $key, 'local_tempora', self::parts($time, $timezone));
    }

    /**
     * La hora que se escribe. Un plazo que acaba a las 00:00 se dice «a las 23:59» del día anterior, para que nadie lo lea un día tarde.
     *
     * @param array $date
     * @param string $timezone
     * @return int
     */
    public static function shown(array $date, string $timezone): int {
        $midnight = $date['kind'] !== 'opens' && usergetmidnight($date['time'], $timezone) === $date['time'];
        return $midnight ? $date['time'] - 1 : $date['time'];
    }

    /**
     * Día y hora por escrito. Los nombres salen de los textos del plugin: no todos los servidores tienen todos los idiomas.
     *
     * @param int $time
     * @param string $timezone
     * @return \stdClass day, time, number y month (tres letras)
     */
    public static function parts(int $time, string $timezone): \stdClass {
        $date = (new \DateTimeImmutable('@' . $time))->setTimezone(new \DateTimeZone($timezone));
        $month = explode(',', get_string('date_months', 'local_tempora'))[(int) $date->format('n') - 1];
        return (object) [
            'day' => get_string('date_day', 'local_tempora', [
                'weekday' => explode(',', get_string('date_weekdays', 'local_tempora'))[(int) $date->format('N') - 1],
                'day' => $date->format('j'),
                'month' => $month,
            ]),
            'time' => $date->format('H:i'),
            'number' => $date->format('j'),
            'month' => \core_text::substr($month, 0, 3),
        ];
    }

    /**
     * Lo que falta, en grande: «6 días» o «1 h 45 min».
     *
     * @param int $seconds
     * @return string
     */
    public static function left(int $seconds): string {
        $minutes = max(1, intdiv($seconds + 59, 60));
        [$days, $hours, $minutes] = [intdiv($minutes, 1440), intdiv($minutes % 1440, 60), $minutes % 60];
        return match (true) {
            $days > 0 => get_string('left_days', 'local_tempora', ['d' => $days, 'h' => $hours]),
            $hours > 0 => get_string('left_hours', 'local_tempora', ['h' => $hours, 'm' => $minutes]),
            default => get_string('left_minutes', 'local_tempora', ['m' => $minutes]),
        };
    }

    /**
     * Días de calendario entre dos momentos.
     *
     * @param int $from
     * @param int $to
     * @param string $timezone
     * @return int
     */
    private static function days(int $from, int $to, string $timezone): int {
        $day = static fn(int $time): \DateTimeImmutable => new \DateTimeImmutable(
            (new \DateTimeImmutable('@' . $time))->setTimezone(new \DateTimeZone($timezone))->format('Y-m-d'),
            new \DateTimeZone('UTC')
        );
        return (int) $day($from)->diff($day($to))->format('%r%a');
    }
}
