<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Los exámenes con avisos y a quién le tocan.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exams {
    /**
     * Exámenes visibles que aún no han terminado.
     *
     * @param int $now
     * @param string $column 'reminders' o 'banner': qué tienen que tener encendido
     * @param int[]|null $courseids null para todo el campus
     * @return \stdClass[] quiz + cmid, reminders y banner
     */
    public static function upcoming(int $now, string $column, ?array $courseids = null): array {
        global $DB;

        if ($courseids === []) {
            return [];
        }
        [$in, $params] = $courseids === null ? ['IS NOT NULL', []] : $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        // Un día de margen: la barra sigue mientras el examen está recién abierto.
        foreach (['t1', 't2', 't3', 't4'] as $key) {
            $params[$key] = $now - DAYSECS;
        }
        $on = $column === 'banner' ? 'e.banner = 1' : $DB->sql_isnotempty('local_tempora_exam', 'e.reminders', false, false);

        return $DB->get_records_sql("
            SELECT e.cmid, e.reminders, e.banner, q.id, q.course, q.name, q.timeopen, q.timeclose,
                   q.timelimit, q.attempts, q.password
              FROM {local_tempora_exam} e
              JOIN {course_modules} cm ON cm.id = e.cmid AND cm.visible = 1 AND cm.deletioninprogress = 0
              JOIN {quiz} q ON q.id = cm.instance
              JOIN {course} c ON c.id = cm.course AND c.visible = 1
             WHERE $on AND c.id $in
               AND (q.timeopen > :t1 OR q.timeclose > :t2 OR EXISTS (
                    SELECT 1 FROM {quiz_overrides} o WHERE o.quiz = q.id AND (o.timeopen > :t3 OR o.timeclose > :t4)))
          ORDER BY q.timeopen, e.cmid", $params);
    }

    /**
     * La fecha de cada alumno, con sus excepciones. Los que no tienen fecha no salen.
     *
     * @param \stdClass $quiz
     * @param int[] $userids
     * @return array<int, array{time:int, kind:string, close:int}>
     */
    public static function dates(\stdClass $quiz, array $userids): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/lib.php');

        $special = [];
        foreach ($DB->get_records('quiz_overrides', ['quiz' => $quiz->id], '', 'id, userid, groupid') as $override) {
            $special += $override->groupid
                ? $DB->get_records_menu('groups_members', ['groupid' => $override->groupid], '', 'userid, id')
                : [$override->userid => true];
        }

        $dates = [];
        foreach ($userids as $userid) {
            $own = isset($special[$userid]) ? quiz_update_effective_access(clone $quiz, $userid) : $quiz;
            $date = self::date((int) $own->timeopen, (int) $own->timeclose);
            if ($date !== null) {
                $dates[$userid] = $date;
            }
        }
        return $dates;
    }

    /**
     * Se avisa de cuándo empieza. Si solo tiene fecha de cierre, de cuándo termina.
     *
     * @param int $open
     * @param int $close
     * @return array{time:int, kind:string, close:int}|null
     */
    public static function date(int $open, int $close): ?array {
        return match (true) {
            $open > 0 => ['time' => $open, 'kind' => 'opens', 'close' => $close],
            $close > 0 => ['time' => $close, 'kind' => 'closes', 'close' => $close],
            default => null,
        };
    }

    /**
     * Quita a quien no ve el examen en el curso o ya lo ha empezado.
     *
     * @param \stdClass $quiz
     * @param int $userid
     * @return bool
     */
    public static function concerns(\stdClass $quiz, int $userid): bool {
        global $DB;

        if ($DB->record_exists('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $userid, 'preview' => 0])) {
            return false;
        }
        $cm = get_fast_modinfo($quiz->course, $userid)->cms[$quiz->cmid] ?? null;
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
