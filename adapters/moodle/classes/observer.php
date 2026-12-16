<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Limpia lo que sobra cuando se borra algo en Moodle.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Actividad borrada.
     *
     * @param \core\event\course_module_deleted $event
     */
    public static function module_deleted(\core\event\course_module_deleted $event): void {
        exams::forget((int) $event->objectid);
    }

    /**
     * Alguien ha empezado el examen o ha entregado la tarea.
     *
     * @param \core\event\base $event
     */
    public static function activity_done(\core\event\base $event): void {
        banner::refresh((int) ($event->relateduserid ?: $event->userid));
    }

    /**
     * Curso borrado: Moodle no avisa actividad por actividad.
     *
     * @param \core\event\course_deleted $event
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        foreach (['local_tempora_exam', 'local_tempora_sent'] as $table) {
            $DB->delete_records_select($table, 'cmid NOT IN (SELECT id FROM {course_modules})');
        }
    }

    /**
     * Persona borrada.
     *
     * @param \core\event\user_deleted $event
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->delete_records('local_tempora_sent', ['userid' => $event->objectid]);
    }
}
