<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Tareas: se avisa de hasta cuándo se entregan, con excepciones y prórrogas.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class activity_assign extends activity {
    /** @var array<int, \assign> por actividad */
    private array $assigns = [];

    public function capability(): string {
        return 'mod/assign:submit';
    }

    public function columns(): array {
        return ['duedate', 'teamsubmission', 'nosubmissions'];
    }

    public function pending(): string {
        return 'a.duedate > :t1
            OR EXISTS (SELECT 1 FROM {assign_overrides} o WHERE o.assignid = a.id AND (o.duedate > :t2 OR o.duedate > :t3))
            OR EXISTS (SELECT 1 FROM {assign_user_flags} f WHERE f.assignment = a.id AND f.extensionduedate > :t4)';
    }

    public function date(\stdClass $row): ?array {
        $due = (int) ($row->duedate ?? 0);
        return $due > 0 ? ['time' => $due, 'kind' => 'due', 'close' => $due] : null;
    }

    public function done(\stdClass $row, int $userid): bool {
        global $DB;
        // Un borrador o una entrega reabierta siguen pendientes.
        $submitted = $DB->record_exists('assign_submission', [
            'assignment' => $row->id,
            'userid' => $userid,
            'latest' => 1,
            'status' => 'submitted',
        ]);
        if ($submitted || !$row->teamsubmission) {
            return $submitted;
        }
        $team = $this->assign($row)->get_group_submission($userid, 0, false);
        return $team && $team->status === 'submitted';
    }

    protected function special(\stdClass $row): array {
        global $DB;
        return self::people($DB->get_records('assign_overrides', ['assignid' => $row->id], '', 'id, userid, groupid'))
            + $DB->get_records_select_menu(
                'assign_user_flags',
                'assignment = ? AND extensionduedate > 0',
                [$row->id],
                '',
                'userid, extensionduedate'
            );
    }

    protected function own(\stdClass $row, int $userid): \stdClass {
        $own = clone $row;
        $override = $this->assign($row)->override_exists($userid);
        $own->duedate = $override->duedate ?? $row->duedate;
        // La prórroga personal manda sobre todo lo demás.
        $flags = $this->assign($row)->get_user_flags($userid, false);
        if ($flags && $flags->extensionduedate > 0) {
            $own->duedate = $flags->extensionduedate;
        }
        return $own;
    }

    /**
     * La tarea, con las reglas de Moodle.
     *
     * @param \stdClass $row
     * @return \assign
     */
    private function assign(\stdClass $row): \assign {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        return $this->assigns[$row->cmid] ??= new \assign(\context_module::instance($row->cmid), null, null);
    }
}
