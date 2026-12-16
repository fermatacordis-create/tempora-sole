<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

$observers = [
    ['eventname' => '\core\event\course_module_deleted', 'callback' => '\local_tempora\observer::module_deleted'],
    ['eventname' => '\core\event\course_deleted', 'callback' => '\local_tempora\observer::course_deleted'],
    ['eventname' => '\core\event\user_deleted', 'callback' => '\local_tempora\observer::user_deleted'],
    ['eventname' => '\mod_quiz\event\attempt_started', 'callback' => '\local_tempora\observer::activity_done'],
    ['eventname' => '\mod_assign\event\assessable_submitted', 'callback' => '\local_tempora\observer::activity_done'],
];
