<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Añade los avisos al formulario del cuestionario y de la tarea.
 *
 * @param moodleform_mod $formwrapper
 * @param MoodleQuickForm $mform
 */
function local_tempora_coursemodule_standard_elements($formwrapper, $mform): void {
    $type = $formwrapper->get_current()->modulename ?? '';
    if (\local_tempora\activity::of($type) !== null) {
        \local_tempora\exam_form::add($mform, $type, (int) ($formwrapper->get_current()->coursemodule ?? 0));
    }
}

/**
 * Sin fecha no hay de qué avisar.
 *
 * @param moodleform_mod $formwrapper
 * @param array $data
 * @return array
 */
function local_tempora_coursemodule_validation($formwrapper, $data): array {
    return \local_tempora\activity::of($data['modulename'] ?? '') !== null ? \local_tempora\exam_form::validate($data) : [];
}

/**
 * Guarda lo elegido.
 *
 * @param stdClass $data
 * @param stdClass $course
 * @return stdClass
 */
function local_tempora_coursemodule_edit_post_actions($data, $course) {
    if (\local_tempora\activity::of($data->modulename ?? '') !== null) {
        \local_tempora\exam_form::save($data);
    }
    return $data;
}
