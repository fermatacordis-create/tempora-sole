<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Cuestionarios: se avisa de cuándo empieza. Si solo tiene fecha de cierre, de cuándo termina.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class activity_quiz extends activity {
    public function capability(): string {
        return 'mod/quiz:attempt';
    }

    public function columns(): array {
        return ['timeopen', 'timeclose', 'timelimit', 'attempts', 'password'];
    }

    public function pending(): string {
        return 'a.timeopen > :t1 OR a.timeclose > :t2 OR EXISTS (
            SELECT 1 FROM {quiz_overrides} o WHERE o.quiz = a.id AND (o.timeopen > :t3 OR o.timeclose > :t4))';
    }

    public function date(\stdClass $row): ?array {
        $open = (int) ($row->timeopen ?? 0);
        $close = (int) ($row->timeclose ?? 0);
        return match (true) {
            $open > 0 => ['time' => $open, 'kind' => 'opens', 'close' => $close],
            $close > 0 => ['time' => $close, 'kind' => 'closes', 'close' => $close],
            default => null,
        };
    }

    public function done(\stdClass $row, int $userid): bool {
        global $DB;
        return $DB->record_exists('quiz_attempts', ['quiz' => $row->id, 'userid' => $userid, 'preview' => 0]);
    }

    protected function special(\stdClass $row): array {
        global $DB;
        return self::people($DB->get_records('quiz_overrides', ['quiz' => $row->id], '', 'id, userid, groupid'));
    }

    protected function own(\stdClass $row, int $userid): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/lib.php');
        return quiz_update_effective_access(clone $row, $userid);
    }
}
