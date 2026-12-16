<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Los avisos, dentro del propio formulario del cuestionario o de la tarea.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exam_form {
    /**
     * Añade los campos.
     *
     * @param \MoodleQuickForm $mform
     * @param string $type quiz o assign
     * @param int $cmid 0 si es nueva
     */
    public static function add(\MoodleQuickForm $mform, string $type, int $cmid): void {
        global $DB;

        $saved = $cmid > 0 ? $DB->get_record('local_tempora_exam', ['cmid' => $cmid]) : false;
        $chosen = $saved ? explode(',', $saved->reminders) : schedule::DEFAULTS;

        $mform->addElement('header', 'local_tempora_header', get_string('form_header_' . $type, 'local_tempora'));
        $mform->addElement('advcheckbox', 'local_tempora_on', get_string('form_on_' . $type, 'local_tempora'), get_string('form_on_label_' . $type, 'local_tempora'));
        $mform->setDefault('local_tempora_on', $saved ? 1 : 0);
        $mform->addHelpButton('local_tempora_on', 'form_on_' . $type, 'local_tempora');

        $boxes = [];
        foreach (array_keys(schedule::REMINDERS) as $key) {
            $boxes[] = $mform->createElement('advcheckbox', 'local_tempora_' . $key, '', get_string('reminder_' . $key, 'local_tempora'));
            $mform->setDefault('local_tempora_' . $key, in_array($key, $chosen, true) ? 1 : 0);
        }
        $mform->addGroup($boxes, 'local_tempora_reminders', get_string('form_reminders', 'local_tempora'), '<span class="px-2"></span>', false);
        $mform->hideIf('local_tempora_reminders', 'local_tempora_on', 'notchecked');

        $mform->addElement('advcheckbox', 'local_tempora_banner', get_string('form_banner', 'local_tempora'), get_string('form_banner_label_' . $type, 'local_tempora'));
        $mform->setDefault('local_tempora_banner', $saved ? (int) $saved->banner : 1);
        $mform->hideIf('local_tempora_banner', 'local_tempora_on', 'notchecked');

        $status = $saved ? self::status($type, $cmid, $chosen) : '';
        if ($status !== '') {
            $mform->addElement('static', 'local_tempora_status', get_string('form_status', 'local_tempora'), $status);
            $mform->hideIf('local_tempora_status', 'local_tempora_on', 'notchecked');
        }
    }

    /**
     * Comprueba que hay fecha y algo que hacer.
     *
     * @param array $data
     * @return array
     */
    public static function validate(array $data): array {
        if (empty($data['local_tempora_on'])) {
            return [];
        }
        if (activity::of($data['modulename'])->date((object) $data) === null) {
            return ['local_tempora_on' => get_string('error_nodate_' . $data['modulename'], 'local_tempora')];
        }
        if (empty($data['local_tempora_banner']) && self::chosen($data) === []) {
            return ['local_tempora_reminders' => get_string('error_nothing', 'local_tempora')];
        }
        return [];
    }

    /**
     * Guarda o borra.
     *
     * @param \stdClass $data
     */
    public static function save(\stdClass $data): void {
        global $DB;

        // Una actividad creada por otra vía no trae estos campos: no se toca.
        if (!isset($data->local_tempora_on) || empty($data->coursemodule)) {
            return;
        }
        $id = $DB->get_field('local_tempora_exam', 'id', ['cmid' => $data->coursemodule]);
        if (!$data->local_tempora_on) {
            // Lo enviado se conserva: si se vuelve a encender, nadie lo recibe dos veces.
            $DB->delete_records('local_tempora_exam', ['cmid' => $data->coursemodule]);
            return;
        }
        $row = (object) [
            'cmid' => $data->coursemodule,
            'reminders' => implode(',', self::chosen((array) $data)),
            'banner' => empty($data->local_tempora_banner) ? 0 : 1,
        ];
        if ($id) {
            $DB->update_record('local_tempora_exam', (object) (['id' => $id] + (array) $row));
        } else {
            $DB->insert_record('local_tempora_exam', $row);
        }
    }

    /**
     * Recordatorios marcados.
     *
     * @param array $data
     * @return string[]
     */
    private static function chosen(array $data): array {
        return schedule::clean(array_filter(
            array_keys(schedule::REMINDERS),
            static fn(string $key): bool => !empty($data['local_tempora_' . $key])
        ));
    }

    /**
     * Cuándo sale cada recordatorio y a cuántos ha llegado.
     *
     * @param string $type
     * @param int $cmid
     * @param string[] $keys
     * @return string
     */
    private static function status(string $type, int $cmid, array $keys): string {
        global $DB;

        $activity = activity::of($type);
        $row = $DB->get_record_sql("SELECT a.* FROM {{$type}} a JOIN {course_modules} cm ON cm.instance = a.id WHERE cm.id = ?", [$cmid]);
        $date = $row ? $activity->date($row) : null;
        if ($date === null) {
            return '';
        }

        $now = time();
        $sent = $DB->get_records_sql_menu(
            'SELECT reminder, COUNT(*) FROM {local_tempora_sent} WHERE cmid = ? AND examtime = ? GROUP BY reminder',
            [$cmid, $date['time']]
        );
        $triggers = exams::schedule()->triggers($date['time'], $keys);
        $due = exams::schedule()->due($date['time'], $keys, $now);
        $timezone = \core_date::get_user_timezone();
        $lines = [];
        foreach ($triggers as $key => $time) {
            $state = match (true) {
                isset($sent[$key]) => get_string('status_sent', 'local_tempora', $sent[$key]),
                $time > $now => get_string('status_waiting', 'local_tempora'),
                $key === $due => get_string('status_now', 'local_tempora'),
                default => get_string('status_late', 'local_tempora'),
            };
            $lines[] = \html_writer::tag('li', s(get_string('status_line', 'local_tempora', wording::parts($time, $timezone))) . ' · ' . $state);
        }
        $students = count_enrolled_users(\context_module::instance($cmid), $activity->capability(), 0, true);
        return \html_writer::tag('ul', implode('', $lines), ['class' => 'list-unstyled mb-1'])
            . \html_writer::tag('small', get_string('status_students_' . $type, 'local_tempora', $students), ['class' => 'text-muted']);
    }
}
