<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Los exámenes y las entregas con avisos, y a quién le tocan.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exams {
    /**
     * Actividades visibles con una fecha que aún importa.
     *
     * @param int $now
     * @param string $column 'reminders' o 'banner': qué tienen que tener encendido
     * @param int[]|null $courseids null para todo el campus
     * @return \stdClass[] fila de la actividad + type, cmid, reminders y banner
     */
    public static function upcoming(int $now, string $column, ?array $courseids = null): array {
        global $DB;

        if ($courseids === []) {
            return [];
        }
        [$in, $params] = $courseids === null ? ['IS NOT NULL', []] : $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        // Un día de margen: la cuenta atrás sigue mientras un examen está recién abierto.
        foreach (['t1', 't2', 't3', 't4'] as $key) {
            $params[$key] = $now - DAYSECS;
        }
        $on = $column === 'banner' ? 'e.banner = 1' : $DB->sql_isnotempty('local_tempora_exam', 'e.reminders', false, false);

        $found = [];
        foreach (activity::all() as $type => $activity) {
            $columns = implode(', a.', $activity->columns());
            $found[] = $DB->get_records_sql("
                SELECT e.cmid, e.reminders, e.banner, m.name AS type, a.id, a.course, a.name, a.$columns
                  FROM {local_tempora_exam} e
                  JOIN {course_modules} cm ON cm.id = e.cmid AND cm.visible = 1 AND cm.deletioninprogress = 0
                  JOIN {modules} m ON m.id = cm.module AND m.name = :type AND m.visible = 1
                  JOIN {{$type}} a ON a.id = cm.instance
                  JOIN {course} c ON c.id = cm.course AND c.visible = 1
                 WHERE $on AND c.id $in AND ({$activity->pending()})
              ORDER BY e.cmid", $params + ['type' => $type]);
        }
        return array_merge(...$found);
    }

    /**
     * Quita a quien no la ve en el curso o ya la ha hecho.
     *
     * @param \stdClass $row
     * @param int $userid
     * @return bool
     */
    public static function concerns(\stdClass $row, int $userid): bool {
        if (activity::of($row->type)->done($row, $userid)) {
            return false;
        }
        $cm = get_fast_modinfo($row->course, $userid)->cms[$row->cmid] ?? null;
        return $cm !== null && ($cm->uservisible || $cm->is_visible_on_course_page());
    }

    /**
     * El motor, con la hora del campus.
     *
     * @return schedule
     */
    public static function schedule(): schedule {
        return new schedule(\core_date::get_server_timezone());
    }

    /**
     * Borra lo guardado de una actividad.
     *
     * @param int $cmid
     */
    public static function forget(int $cmid): void {
        global $DB;
        $DB->delete_records('local_tempora_exam', ['cmid' => $cmid]);
        $DB->delete_records('local_tempora_sent', ['cmid' => $cmid]);
    }
}
