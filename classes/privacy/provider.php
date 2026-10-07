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

namespace mod_mexcbt\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for mod_mexcbt.
 *
 * Stores: mexcbt_grade (latest AGS state), mexcbt_score (score history), mexcbt_launch (short-lived
 * launch state). Sends to MEXCBT: the UUID (sub), roles, deployment_id, course id/title, resource link,
 * and for reviews the examinee's UUID and roles (for_user_id/for_roles). Never names, e-mail or
 * Moodle ids (students are children: data minimisation, V6 p.48-55).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the stored and transmitted data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('mexcbt_grade', [
            'userid' => 'privacy:metadata:mexcbt_grade:userid',
            'activityprogress' => 'privacy:metadata:mexcbt_grade:activityprogress',
            'gradingprogress' => 'privacy:metadata:mexcbt_grade:gradingprogress',
            'scoregiven' => 'privacy:metadata:mexcbt_grade:scoregiven',
            'scoremaximum' => 'privacy:metadata:mexcbt_grade:scoremaximum',
            'scoretimestamp' => 'privacy:metadata:mexcbt_grade:scoretimestamp',
            'timemodified' => 'privacy:metadata:mexcbt_grade:timemodified',
        ], 'privacy:metadata:mexcbt_grade');
        $collection->add_database_table('mexcbt_score', [
            'userid' => 'privacy:metadata:mexcbt_score:userid',
            'activityprogress' => 'privacy:metadata:mexcbt_score:activityprogress',
            'gradingprogress' => 'privacy:metadata:mexcbt_score:gradingprogress',
            'scoregiven' => 'privacy:metadata:mexcbt_score:scoregiven',
            'scoremaximum' => 'privacy:metadata:mexcbt_score:scoremaximum',
            'scoretimestamp' => 'privacy:metadata:mexcbt_score:scoretimestamp',
            'comment' => 'privacy:metadata:mexcbt_score:comment',
            'timecreated' => 'privacy:metadata:mexcbt_score:timecreated',
        ], 'privacy:metadata:mexcbt_score');
        $collection->add_database_table('mexcbt_launch', [
            'userid' => 'privacy:metadata:mexcbt_launch:userid',
            'examineeid' => 'privacy:metadata:mexcbt_launch:examineeid',
            'courseid' => 'privacy:metadata:mexcbt_launch:courseid',
            'deploymentid' => 'privacy:metadata:mexcbt_launch:deploymentid',
            'timeexpires' => 'privacy:metadata:mexcbt_launch:timeexpires',
        ], 'privacy:metadata:mexcbt_launch');
        $collection->add_subsystem_link('core_grades', [], 'privacy:metadata:core_grades');
        $collection->add_external_location_link('mexcbt', [
            'sub' => 'privacy:metadata:mexcbt:sub',
            'roles' => 'privacy:metadata:mexcbt:roles',
            'deploymentid' => 'privacy:metadata:mexcbt:deploymentid',
            'contextid' => 'privacy:metadata:mexcbt:contextid',
            'contexttitle' => 'privacy:metadata:mexcbt:contexttitle',
            'resourcelink' => 'privacy:metadata:mexcbt:resourcelink',
            'foruserid' => 'privacy:metadata:mexcbt:foruserid',
        ], 'privacy:metadata:mexcbt');
        return $collection;
    }

    /**
     * Module contexts holding data about the user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $base = "SELECT ctx.id
                   FROM {context} ctx
                   JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :ctxlevel
                   JOIN {modules} md ON md.id = cm.module AND md.name = 'mexcbt'";
        $params = ['ctxlevel' => CONTEXT_MODULE, 'userid' => $userid];
        foreach (['mexcbt_grade', 'mexcbt_score'] as $table) {
            $contextlist->add_from_sql(
                $base . " JOIN {{$table}} t ON t.mexcbtid = cm.instance WHERE t.userid = :userid",
                $params
            );
        }
        $contextlist->add_from_sql($base . " JOIN {mexcbt_launch} l ON l.cmid = cm.id
                WHERE l.userid = :userid OR l.examineeid = :userid2", $params + ['userid2' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \core\context\module) {
            return;
        }
        $params = ['cmid' => $context->instanceid, 'modname' => 'mexcbt'];
        $join = "JOIN {course_modules} cm ON cm.id = :cmid
                 JOIN {modules} md ON md.id = cm.module AND md.name = :modname";
        foreach (['mexcbt_grade', 'mexcbt_score'] as $table) {
            $userlist->add_from_sql(
                'userid',
                "SELECT t.userid FROM {{$table}} t $join WHERE t.mexcbtid = cm.instance",
                $params
            );
        }
        $userlist->add_from_sql(
            'userid',
            "SELECT userid FROM {mexcbt_launch} WHERE cmid = :cmid",
            ['cmid' => $context->instanceid]
        );
        $userlist->add_from_sql(
            'examineeid',
            "SELECT examineeid FROM {mexcbt_launch} WHERE cmid = :cmid AND examineeid IS NOT NULL",
            ['cmid' => $context->instanceid]
        );
    }

    /**
     * Export the user's data.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $instance = self::get_instance($context);
            if (!$instance) {
                continue;
            }
            $grade = $DB->get_record('mexcbt_grade', ['mexcbtid' => $instance->id, 'userid' => $userid]);
            $scores = $DB->get_records('mexcbt_score', ['mexcbtid' => $instance->id, 'userid' => $userid], 'id ASC');
            $launches = $DB->get_records_select(
                'mexcbt_launch',
                'cmid = :cmid AND (userid = :u1 OR examineeid = :u2)',
                ['cmid' => $context->instanceid, 'u1' => $userid, 'u2' => $userid]
            );
            if (!$grade && !$scores && !$launches) {
                continue;
            }
            $data = helper::get_context_data($context, $contextlist->get_user());
            if ($grade) {
                $data->result = [
                    'activityprogress' => $grade->activityprogress,
                    'gradingprogress' => $grade->gradingprogress,
                    'scoregiven' => $grade->scoregiven,
                    'scoremaximum' => $grade->scoremaximum,
                    'scoretimestamp' => $grade->scoretimestamp,
                    'timemodified' => transform::datetime($grade->timemodified),
                ];
            }
            $data->scores = array_values(array_map(fn($s) => [
                'activityprogress' => $s->activityprogress,
                'gradingprogress' => $s->gradingprogress,
                'scoregiven' => $s->scoregiven,
                'scoremaximum' => $s->scoremaximum,
                'scoretimestamp' => $s->scoretimestamp,
                'comment' => $s->comment,
                'timecreated' => transform::datetime($s->timecreated),
            ], $scores));
            $data->launches = array_values(array_map(fn($l) => [
                'messagetype' => $l->messagetype,
                'isreviewer' => transform::yesno((int) $l->userid === $userid && !empty($l->examineeid)),
                'deploymentid' => $l->deploymentid,
                'timeexpires' => transform::datetime($l->timeexpires),
            ], $launches));
            writer::with_context($context)->export_data([], $data);
            helper::export_context_files($context, $contextlist->get_user());
        }
    }

    /**
     * Delete every user's data in a context.
     *
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $instance = self::get_instance($context);
        if (!$instance) {
            return;
        }
        $DB->delete_records('mexcbt_score', ['mexcbtid' => $instance->id]);
        $DB->delete_records('mexcbt_grade', ['mexcbtid' => $instance->id]);
        $DB->delete_records('mexcbt_launch', ['cmid' => $context->instanceid]);
    }

    /**
     * Delete one user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $instance = self::get_instance($context);
            if (!$instance) {
                continue;
            }
            self::delete_users($instance->id, (int) $context->instanceid, [$userid]);
        }
        // Deep Linking launch state has no module context; it is transient, delete it too.
        $DB->delete_records_select('mexcbt_launch', 'cmid IS NULL AND userid = :userid', ['userid' => $userid]);
    }

    /**
     * Delete several users' data in one context.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        $instance = self::get_instance($context);
        if (!$instance || !$userlist->get_userids()) {
            return;
        }
        self::delete_users($instance->id, (int) $context->instanceid, $userlist->get_userids());
    }

    /**
     * Delete rows of the given users.
     *
     * @param int $mexcbtid
     * @param int $cmid
     * @param int[] $userids
     * @return void
     */
    private static function delete_users(int $mexcbtid, int $cmid, array $userids): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('mexcbt_score', "mexcbtid = :mexcbtid AND userid $insql", $params + ['mexcbtid' => $mexcbtid]);
        $DB->delete_records_select('mexcbt_grade', "mexcbtid = :mexcbtid AND userid $insql", $params + ['mexcbtid' => $mexcbtid]);
        [$insql2, $params2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'ex');
        $DB->delete_records_select(
            'mexcbt_launch',
            "cmid = :cmid AND (userid $insql OR examineeid $insql2)",
            $params + $params2 + ['cmid' => $cmid]
        );
    }

    /**
     * The mexcbt record of a module context, or null.
     *
     * @param \context $context
     * @return \stdClass|null
     */
    private static function get_instance(\context $context): ?\stdClass {
        global $DB;
        if (!$context instanceof \core\context\module) {
            return null;
        }
        $cm = get_coursemodule_from_id('mexcbt', $context->instanceid);
        if (!$cm) {
            return null;
        }
        return $DB->get_record('mexcbt', ['id' => $cm->instance]) ?: null;
    }
}
