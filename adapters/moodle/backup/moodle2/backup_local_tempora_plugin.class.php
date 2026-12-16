<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Al copiar un curso o un examen, sus avisos van con él.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_tempora_plugin extends backup_local_plugin {
    /**
     * Qué se copia.
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $exam = new backup_nested_element('tempora_exam', null, ['reminders', 'banner']);
        $plugin->add_child($wrapper);
        $wrapper->add_child($exam);
        $exam->set_source_table('local_tempora_exam', ['cmid' => backup::VAR_MODID]);
        return $plugin;
    }
}
