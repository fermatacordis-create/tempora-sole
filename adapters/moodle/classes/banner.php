<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * La cuenta atrás que ve el alumno en el campus.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class banner {
    /**
     * Sus próximos exámenes y entregas, del más cercano al más lejano.
     *
     * @param int $userid
     * @param int $now
     * @return array[]
     */
    public static function exams(int $userid, int $now): array {
        $cache = self::cache();
        $exams = $cache->get('u' . $userid);
        if ($exams === false) {
            $exams = self::find($userid, $now);
            $cache->set('u' . $userid, $exams);
        }
        return array_values(array_filter($exams, static fn(array $exam): bool => $now >= $exam['from'] && $now < $exam['until']));
    }

    /**
     * Vuelve a buscar: quien acaba de entregar no debe seguir viendo el plazo.
     *
     * @param int $userid
     */
    public static function refresh(int $userid): void {
        self::cache()->delete('u' . $userid);
    }

    /**
     * Lo ya buscado en esta sesión.
     *
     * @return \cache
     */
    private static function cache(): \cache {
        return \cache::make('local_tempora', 'banner');
    }

    /**
     * Busca los exámenes de una persona.
     *
     * @param int $userid
     * @param int $now
     * @return array[]
     */
    private static function find(int $userid, int $now): array {
        $courses = array_map('intval', array_keys(enrol_get_users_courses($userid, true, 'id')));
        $schedule = exams::schedule();
        $exams = [];
        foreach (exams::upcoming($now, 'banner', $courses) as $row) {
            $activity = activity::of($row->type);
            $date = $activity->dates($row, [$userid])[$userid] ?? null;
            if ($date === null) {
                continue;
            }
            // Ya abierto, se sigue viendo un día como mucho.
            $until = $date['kind'] === 'opens' ? $date['time'] + DAYSECS : $date['time'];
            $until = $date['close'] > 0 ? min($until, $date['close']) : $until;
            $context = \context_module::instance($row->cmid);
            if ($now >= $until || !has_capability($activity->capability(), $context, $userid, false) || !exams::concerns($row, $userid)) {
                continue;
            }
            $exams[] = $date + [
                'type' => $row->type,
                'cmid' => (int) $row->cmid,
                'courseid' => (int) $row->course,
                'name' => $row->name,
                'from' => $schedule->banner_from($date['time'], explode(',', $row->reminders)),
                'until' => $until,
            ];
        }
        usort($exams, static fn(array $a, array $b): int => $a['time'] <=> $b['time']);
        return $exams;
    }

    /**
     * Blanco o casi negro: el que mejor se lea sobre ese color.
     *
     * @param string $colour
     * @return string
     */
    public static function readable(string $colour): string {
        $light = static function (string $hex): float {
            [$r, $g, $b] = array_map(static function (string $pair): float {
                $value = hexdec($pair) / 255;
                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(substr($hex, 1), 2));
            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $back = $light($colour) + 0.05;
        return 1.05 / $back >= $back / ($light('#1d2125') + 0.05) ? '#ffffff' : '#1d2125';
    }

    /**
     * Datos para la plantilla.
     *
     * @param array[] $exams
     * @param int $now
     * @param int $currentcm la actividad que se está viendo
     * @return array
     */
    public static function context(array $exams, int $now, int $currentcm): array {
        $timezone = \core_date::get_user_timezone();
        $items = [];
        foreach ($exams as $exam) {
            $context = \context_module::instance($exam['cmid']);
            $started = $now >= $exam['time'];
            $open = $exam['close'] > 0
                ? wording::when(['time' => $exam['close'], 'kind' => 'closes', 'close' => 0], max($now, $exam['time']), $timezone)
                : '';
            $shown = wording::shown($exam, $timezone);
            $parts = wording::parts($shown, $timezone);
            $items[] = [
                'id' => $exam['cmid'] . '-' . $exam['time'],
                'name' => format_string($exam['name'], true, ['context' => $context]),
                'course' => format_string(get_course($exam['courseid'])->fullname, true, ['context' => $context]),
                'when' => $started ? $open : wording::when($exam, $now, $timezone),
                'whenopen' => $open,
                'started' => $started,
                'opens' => $exam['kind'] === 'opens',
                'until' => $exam['time'],
                'midnight' => usergetmidnight($shown, $timezone),
                'today' => wording::when($exam, $shown, $timezone),
                'left' => $started ? '' : wording::left($exam['time'] - $now),
                'see' => get_string('see_' . $exam['type'], 'local_tempora'),
                'day' => $parts->number,
                'month' => $parts->month,
                'url' => $exam['cmid'] === $currentcm ? '' : (new \moodle_url("/mod/{$exam['type']}/view.php", ['id' => $exam['cmid']]))->out(false),
            ];
        }
        $colour = (string) get_config('local_tempora', 'colour');
        $colour = preg_match('/^#[0-9a-f]{6}$/i', $colour) ? $colour : '#14213d';
        return [
            'colour' => $colour,
            'text' => self::readable($colour),
            'now' => $now,
            'first' => array_shift($items),
            'more' => $items,
            'hasmore' => $items !== [],
            'morecount' => count($items) === 1
                ? get_string('more_one', 'local_tempora')
                : get_string('more_many', 'local_tempora', count($items)),
        ];
    }
}
