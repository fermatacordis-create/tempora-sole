<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora\task;

/**
 * Cada cinco minutos mira si toca algún recordatorio.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_reminders extends \core\task\scheduled_task {
    public function get_name(): string {
        return get_string('task', 'local_tempora');
    }

    public function execute(): void {
        mtrace('Tempora: ' . (new \local_tempora\reminders(time()))->run());
    }
}
