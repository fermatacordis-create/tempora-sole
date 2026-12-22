<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

/**
 * Tempora: avisos de exámenes y entregas, y la agenda del campus.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_tempora';
$plugin->version = 2026122200;
$plugin->requires = 2024100700; // Moodle 4.5.
$plugin->supported = [405, 503];
$plugin->maturity = MATURITY_BETA;
$plugin->release = '0.3.0';
$plugin->dependencies = ['mod_quiz' => 2024100700, 'mod_assign' => 2024100700];
