<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_aicourseindex\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of AI Course Index.
 *
 * Personal data: the audit log of the AI course plugins (the teacher behind each decision or tried question, and
 * the text sent to the AI, which may quote students with their names replaced) and the teacher who last changed a
 * course's notes. The index of the materials holds no personal data. The plugins that use this one remove the
 * log texts about their own items (e.g. a student's question) through audit::forget_items().
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the personal data stored and sent elsewhere.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_aicourseindex_log', [
            'userid' => 'privacy:metadata:log:userid',
            'action' => 'privacy:metadata:log:action',
            'prompt' => 'privacy:metadata:log:prompt',
            'response' => 'privacy:metadata:log:response',
            'timecreated' => 'privacy:metadata:log:timecreated',
        ], 'privacy:metadata:log');
        $collection->add_database_table('local_aicourseindex_course', [
            'usermodified' => 'privacy:metadata:course:usermodified',
        ], 'privacy:metadata:course');
        $collection->add_external_location_link('ai_provider', [
            'prompt' => 'privacy:metadata:ai_provider:prompt',
        ], 'privacy:metadata:ai_provider');
        return $collection;
    }

    /**
     * Course contexts where the user has data.
     *
     * @param int $userid The user.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $params = ['level' => CONTEXT_COURSE, 'userid' => $userid];
        $contextlist->add_from_sql(
            "SELECT ctx.id FROM {context} ctx
               JOIN {local_aicourseindex_log} l ON l.courseid = ctx.instanceid AND ctx.contextlevel = :level
              WHERE l.userid = :userid",
            $params
        );
        $contextlist->add_from_sql(
            "SELECT ctx.id FROM {context} ctx
               JOIN {local_aicourseindex_course} c ON c.courseid = ctx.instanceid AND ctx.contextlevel = :level
              WHERE c.usermodified = :userid",
            $params
        );
        return $contextlist;
    }

    /**
     * Users with data in a course context.
     *
     * @param userlist $userlist The list to fill.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }
        $params = ['courseid' => $context->instanceid];
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_aicourseindex_log} WHERE courseid = :courseid', $params);
        $userlist->add_from_sql(
            'usermodified',
            'SELECT usermodified FROM {local_aicourseindex_course} WHERE courseid = :courseid',
            $params
        );
    }

    /**
     * Export the user's data in the approved course contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }
            $entries = $DB->get_records(
                'local_aicourseindex_log',
                ['courseid' => $context->instanceid, 'userid' => $userid],
                'timecreated, id',
                'id, component, action, prompt, response, timecreated'
            );
            $course = $DB->get_record('local_aicourseindex_course', [
                'courseid' => $context->instanceid, 'usermodified' => $userid,
            ]);
            if (!$entries && !$course) {
                continue;
            }
            writer::with_context($context)->export_data([get_string('pluginname', 'local_aicourseindex')], (object) [
                'log' => array_values(array_map(fn($entry) => (object) [
                    'plugin' => $entry->component,
                    'action' => $entry->action,
                    'prompt' => $entry->prompt,
                    'response' => $entry->response,
                    'time' => transform::datetime($entry->timecreated),
                ], $entries)),
                'notes' => $course ? (object) [
                    'text' => $course->notes,
                    'timemodified' => transform::datetime($course->timemodified),
                ] : null,
            ]);
        }
    }

    /**
     * Delete everything about people in a course: its log. The index and the notes are about the course.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if (!$context instanceof \context_course) {
            return;
        }
        $DB->delete_records('local_aicourseindex_log', ['courseid' => $context->instanceid]);
        $DB->set_field('local_aicourseindex_course', 'usermodified', 0, ['courseid' => $context->instanceid]);
    }

    /**
     * Delete one user's data in the approved course contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_course) {
                self::delete_users_in_course((int) $context->instanceid, [$userid]);
            }
        }
    }

    /**
     * Delete some users' data in a course context.
     *
     * @param approved_userlist $userlist Approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context instanceof \context_course) {
            self::delete_users_in_course((int) $context->instanceid, $userlist->get_userids());
        }
    }

    /**
     * The users' log entries keep what happened, without them and without the texts they sent (a teacher's tried
     * question); their changes to the notes are anonymised.
     *
     * @param int $courseid Course.
     * @param int[] $userids Users.
     */
    private static function delete_users_in_course(int $courseid, array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $courseid;
        $theirs = "courseid = :courseid AND userid $insql";
        $DB->set_field_select('local_aicourseindex_log', 'prompt', null, $theirs, $params);
        $DB->set_field_select('local_aicourseindex_log', 'response', null, $theirs, $params);
        $DB->set_field_select('local_aicourseindex_log', 'userid', 0, $theirs, $params);
        $changed = "courseid = :courseid AND usermodified $insql";
        $DB->set_field_select('local_aicourseindex_course', 'usermodified', 0, $changed, $params);
    }
}
