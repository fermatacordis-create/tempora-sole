<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

/**
 * La agenda de Tempora: avisos, campañas, efectos y horario del campus. Las pantallas son las de los demás sistemas.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_tempora_agenda');

\local_tempora\kit_host::start(true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        redirect(\Tempora\Web\Kit::post());
    } catch (\Tempora\Web\Denied $e) {
        throw new \moodle_exception('nopermissions', 'error', '', 'Tempora');
    }
}

$PAGE->set_title(get_string('agenda', 'local_tempora'));
$PAGE->set_heading(get_string('agenda', 'local_tempora'));
$html = \Tempora\Web\Kit::admin();
echo $OUTPUT->header();
// Cada dato va ya escapado: las pantallas son las mismas que en los demás sistemas.
echo $html;
echo $OUTPUT->footer();
