<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Datos personales: solo qué recordatorio se envió a quién y cuándo.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Qué se guarda.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        return $collection->add_database_table('local_tempora_sent', [
            'cmid' => 'privacy:cmid',
            'userid' => 'privacy:userid',
            'reminder' => 'privacy:reminder',
            'examtime' => 'privacy:examtime',
            'timesent' => 'privacy:timesent',
        ], 'privacy:sent')->add_subsystem_link('core_message', [], 'privacy:message');
    }

    /**
     * Dónde hay datos de una persona.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql(
            'SELECT ctx.id FROM {context} ctx JOIN {local_tempora_sent} s ON s.cmid = ctx.instanceid
              WHERE ctx.contextlevel = :level AND s.userid = :userid',
            ['level' => CONTEXT_MODULE, 'userid' => $userid]
        );
        return $list;
    }

    /**
     * De quién hay datos en un examen.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context() instanceof \context_module) {
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {local_tempora_sent} WHERE cmid = :cmid',
                ['cmid' => $userlist->get_context()->instanceid]
            );
        }
    }

    /**
     * Copia para la persona.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            $rows = $context instanceof \context_module
                ? $DB->get_records('local_tempora_sent', ['cmid' => $context->instanceid, 'userid' => $contextlist->get_user()->id], 'timesent')
                : [];
            if ($rows !== []) {
                writer::with_context($context)->export_data([get_string('pluginname', 'local_tempora')], (object) [
                    'reminders' => array_values(array_map(static fn($row): array => [
                        'reminder' => get_string('reminder_' . $row->reminder, 'local_tempora'),
                        'exam' => transform::datetime($row->examtime),
                        'sent' => transform::datetime($row->timesent),
                    ], $rows)),
                ]);
            }
        }
    }

    /**
     * Borra lo de un examen.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \context_module) {
            $DB->delete_records('local_tempora_sent', ['cmid' => $context->instanceid]);
        }
    }

    /**
     * Borra lo de una persona.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module) {
                $DB->delete_records('local_tempora_sent', ['cmid' => $context->instanceid, 'userid' => $contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Borra lo de varias personas.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if ($userlist->get_context() instanceof \context_module && $userlist->get_userids() !== []) {
            [$in, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
            $params['cmid'] = $userlist->get_context()->instanceid;
            $DB->delete_records_select('local_tempora_sent', "cmid = :cmid AND userid $in", $params);
        }
    }
}
