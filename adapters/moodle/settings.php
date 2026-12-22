<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_tempora', new lang_string('pluginname', 'local_tempora'));
    $ADMIN->add('localplugins', $settings);
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_tempora_agenda',
        new lang_string('agenda', 'local_tempora'),
        new moodle_url('/local/tempora/agenda.php'),
        'moodle/site:config'
    ));

    $settings->add(new admin_setting_heading(
        'local_tempora/about',
        '',
        new lang_string('settings_about', 'local_tempora')
    ));
    $settings->add(new admin_setting_configselect(
        'local_tempora/where',
        new lang_string('settings_where', 'local_tempora'),
        new lang_string('settings_where_desc', 'local_tempora'),
        'all',
        [
            'all' => new lang_string('settings_where_all', 'local_tempora'),
            'course' => new lang_string('settings_where_course', 'local_tempora'),
            'none' => new lang_string('settings_where_none', 'local_tempora'),
        ]
    ));
    $settings->add(new admin_setting_configcolourpicker(
        'local_tempora/colour',
        new lang_string('settings_colour', 'local_tempora'),
        '',
        '#14213d'
    ));

    if ($ADMIN->fulltree) {
        $release = core_plugin_manager::instance()->get_plugin_info('local_tempora')->release ?? '';
        $settings->add(new admin_setting_description(
            'local_tempora/foot',
            '',
            'Tempora <span aria-hidden="true">SOLΞ</span><span class="sr-only visually-hidden">SOLE</span> ' . s($release) . ' · Made in Menorca. · '
                . html_writer::link('https://www.gnu.org/licenses/gpl-3.0.html', get_string('settings_licence', 'local_tempora'))
        ));
    }
}
