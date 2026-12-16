<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Recupera los avisos de un examen copiado.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_tempora_plugin extends restore_local_plugin {
    /**
     * Qué se lee de la copia.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        return [new restore_path_element('local_tempora_exam', $this->get_pathfor('/tempora_exam'))];
    }

    /**
     * Guarda los avisos en la actividad nueva.
     *
     * @param array $data
     */
    public function process_local_tempora_exam($data): void {
        global $DB;
        $cmid = $this->task->get_moduleid();
        if (!$DB->record_exists('local_tempora_exam', ['cmid' => $cmid])) {
            $DB->insert_record('local_tempora_exam', (object) [
                'cmid' => $cmid,
                'reminders' => implode(',', \local_tempora\schedule::clean(explode(',', (string) $data['reminders']))),
                'banner' => (int) !empty($data['banner']),
            ]);
        }
    }
}
