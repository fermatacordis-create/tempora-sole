<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Envía los recordatorios que tocan.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reminders {
    /** Días que se recuerda lo enviado después del examen. */
    private const KEEP_DAYS = 90;

    /** @var array<string, array> grupos de alumnos a la espera, por identificador de evento */
    private array $waiting = [];

    private int $sent = 0;

    /**
     * @param int $now
     */
    public function __construct(private int $now) {
    }

    /**
     * Repasa todos los exámenes y entregas.
     *
     * @return int avisos enviados
     */
    public function run(): int {
        global $DB;

        $schedule = exams::schedule();
        // El motor dice que toca; enviarlo es cosa de Moodle.
        $schedule->subscribe(function ($message): void {
            if ($message->action === 'notify.exam') {
                $this->send($message->eventId);
            }
        });

        foreach (exams::upcoming($this->now, 'reminders') as $row) {
            try {
                foreach ($this->group($row, $schedule) as $eventid => $group) {
                    $this->waiting[$eventid] = $group;
                    $schedule->announce($eventid);
                }
            } catch (\Throwable $e) {
                // Una actividad con problemas no deja sin aviso a los demás.
                mtrace('Tempora, cm ' . $row->cmid . ': ' . $e->getMessage());
            }
        }

        $DB->delete_records_select('local_tempora_sent', 'examtime < ?', [$this->now - self::KEEP_DAYS * DAYSECS]);
        return $this->sent;
    }

    /**
     * Alumnos a los que les toca aviso ahora, juntos los que tienen la misma fecha.
     *
     * @param \stdClass $row
     * @param schedule $schedule
     * @return array<string, array>
     */
    private function group(\stdClass $row, schedule $schedule): array {
        global $DB;

        $activity = activity::of($row->type);
        $keys = explode(',', $row->reminders);
        $context = \context_module::instance($row->cmid);
        $users = array_filter(
            get_enrolled_users($context, $activity->capability(), 0, 'u.*', null, 0, 0, true),
            static fn($user): bool => !$user->suspended && $user->auth !== 'nologin'
        );
        if ($users === []) {
            return [];
        }

        $already = [];
        foreach ($DB->get_recordset('local_tempora_sent', ['cmid' => $row->cmid], '', 'id, userid, reminder, examtime') as $sent) {
            $already[$sent->userid . '/' . $sent->reminder . '/' . $sent->examtime] = true;
        }

        $due = [];
        $groups = [];
        foreach ($activity->dates($row, array_keys($users)) as $userid => $date) {
            $time = $date['time'];
            $due[$time] ??= $schedule->due($time, $keys, $this->now) ?? '';
            if ($due[$time] === '' || isset($already["$userid/{$due[$time]}/$time"])) {
                continue;
            }
            $eventid = "exam-{$row->cmid}-{$date['kind']}-$time-{$date['close']}";
            $groups[$eventid] ??= ['row' => $row, 'date' => $date, 'reminder' => $due[$time], 'users' => []];
            $groups[$eventid]['users'][$userid] = $users[$userid];
        }

        // Grupos y restricciones de acceso del curso, de una vez.
        $info = $groups === [] ? null : new \core_availability\info_module(get_fast_modinfo($row->course)->get_cm($row->cmid));
        foreach ($groups as $eventid => $group) {
            $groups[$eventid]['users'] = $info->filter_user_list($group['users']);
        }
        return array_filter($groups, static fn(array $group): bool => $group['users'] !== []);
    }

    /**
     * Consumidor del Action Bus.
     *
     * @param string $eventid
     */
    private function send(string $eventid): void {
        global $DB;

        $group = $this->waiting[$eventid] ?? null;
        unset($this->waiting[$eventid]);
        foreach ($group['users'] ?? [] as $user) {
            if (!exams::concerns($group['row'], (int) $user->id)) {
                continue;
            }
            // Se apunta antes de enviar: ante un corte, mejor que falte uno a que llegue repetido.
            $DB->insert_record('local_tempora_sent', (object) [
                'cmid' => $group['row']->cmid,
                'userid' => $user->id,
                'reminder' => $group['reminder'],
                'examtime' => $group['date']['time'],
                'timesent' => $this->now,
            ]);
            message_send($this->message($group['row'], $group['date'], $user));
            $this->sent++;
        }
    }

    /**
     * El aviso, en el idioma y la hora del alumno.
     *
     * @param \stdClass $row
     * @param array $date
     * @param \stdClass $user
     * @return \core\message\message
     */
    private function message(\stdClass $row, array $date, \stdClass $user): \core\message\message {
        $previous = force_current_language($user->lang);
        try {
            $plain = ['context' => \context_module::instance($row->cmid), 'escape' => false];
            $timezone = \core_date::get_user_timezone($user);
            $url = new \moodle_url("/mod/{$row->type}/view.php", ['id' => $row->cmid]);
            $when = wording::when($date, $this->now, $timezone);
            $a = [
                'firstname' => $user->firstname,
                'exam' => format_string($row->name, true, $plain),
                'course' => format_string(get_course($row->course)->fullname, true, $plain),
                'whenfull' => $when,
                'when' => \core_text::strtolower(\core_text::substr($when, 0, 1)) . \core_text::substr($when, 1),
            ];
            $lines = [
                get_string('message_hello', 'local_tempora', $a),
                get_string(empty($row->nosubmissions) ? 'message_body_' . $row->type : 'message_body_offline', 'local_tempora', $a),
            ];
            if ($date['kind'] === 'opens' && $date['close'] > 0) {
                $lines[] = wording::when(['time' => $date['close'], 'kind' => 'closes', 'close' => 0], $this->now, $timezone) . '.';
            }

            $message = new \core\message\message();
            $message->component = 'local_tempora';
            $message->name = 'exam';
            $message->courseid = $row->course;
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = get_string('message_subject', 'local_tempora', $a);
            $message->fullmessage = implode("\n\n", [...$lines, $url->out(false)]);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = implode('', array_map(static fn($line): string => \html_writer::tag('p', s($line)), $lines))
                . \html_writer::tag('p', \html_writer::link($url, get_string('see_' . $row->type, 'local_tempora')));
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = $a['exam'];
            return $message;
        } finally {
            force_current_language($previous);
        }
    }
}
