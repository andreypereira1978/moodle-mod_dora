<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Privacy API implementation.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_dora\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Personal data kept in Moodle and sent to the Dora service.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Describes the data.
     *
     * @param collection $collection Collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('dora_attempts', [
            'userid' => 'privacy:metadata:dora_attempts:userid',
            'sessionid' => 'privacy:metadata:dora_attempts:sessionid',
            'completed' => 'privacy:metadata:dora_attempts:completed',
            'timecreated' => 'privacy:metadata:dora_attempts:timecreated',
            'timecompleted' => 'privacy:metadata:dora_attempts:timecompleted',
        ], 'privacy:metadata:dora_attempts');
        $collection->add_external_location_link('doraservice', [
            'learnerid' => 'privacy:metadata:doraservice:learnerid',
            'firstname' => 'privacy:metadata:doraservice:firstname',
            'voice' => 'privacy:metadata:doraservice:voice',
            'questions' => 'privacy:metadata:doraservice:questions',
            'usage' => 'privacy:metadata:doraservice:usage',
        ], 'privacy:metadata:doraservice');
        return $collection;
    }

    /**
     * Contexts with data of a user.
     *
     * @param int $userid User.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {dora_attempts} a ON a.doraid = cm.instance
                 WHERE a.userid = :userid";
        $list = new contextlist();
        $list->add_from_sql($sql, ['level' => CONTEXT_MODULE, 'modname' => 'dora', 'userid' => $userid]);
        return $list;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist List to fill.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $sql = "SELECT a.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {dora_attempts} a ON a.doraid = cm.instance
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, ['modname' => 'dora', 'cmid' => $context->instanceid]);
    }

    /**
     * Exports a user's data.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            $cm = $context instanceof \context_module ? get_coursemodule_from_id('dora', $context->instanceid) : null;
            if (!$cm) {
                continue;
            }
            $rows = [];
            foreach ($DB->get_records('dora_attempts', ['doraid' => $cm->instance, 'userid' => $user->id]) as $a) {
                $rows[] = (object) [
                    'sessionid' => $a->sessionid,
                    'completed' => transform::yesno($a->completed),
                    'timecreated' => transform::datetime($a->timecreated),
                    'timecompleted' => $a->timecompleted ? transform::datetime($a->timecompleted) : null,
                ];
            }
            $data = helper::get_context_data($context, $user);
            $data->attempts = $rows;
            writer::with_context($context)->export_data([], $data);
        }
    }

    /**
     * Deletes everybody's data in a context.
     *
     * @param \context $context Context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        $cm = $context instanceof \context_module ? get_coursemodule_from_id('dora', $context->instanceid) : null;
        if ($cm) {
            $DB->delete_records('dora_attempts', ['doraid' => $cm->instance]);
        }
    }

    /**
     * Deletes one user's data.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $cm = $context instanceof \context_module ? get_coursemodule_from_id('dora', $context->instanceid) : null;
            if ($cm) {
                $DB->delete_records('dora_attempts', ['doraid' => $cm->instance, 'userid' => $userid]);
            }
        }
    }

    /**
     * Deletes the data of several users in a context.
     *
     * @param approved_userlist $userlist Approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        $cm = $context instanceof \context_module ? get_coursemodule_from_id('dora', $context->instanceid) : null;
        if (!$cm || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $params['doraid'] = $cm->instance;
        $DB->delete_records_select('dora_attempts', "doraid = :doraid AND userid {$insql}", $params);
    }
}
