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

namespace mod_mexcbt;

/**
 * Public read API for sibling plugins (report_eportal, block_eportal_home, tool_eportal_xapi).
 *
 * Contract: dev-docs/gakushu-e-portal/RELATIONS.md section 4.6. Raw data access only: this class does
 * not check capabilities; the caller checks capabilities and context before calling.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class api {
    /**
     * The MEXCBT activities in a course.
     *
     * @param int $courseid
     * @return \stdClass[] stdClass{id, cmid, name, deliveryid, academicstandardcodes: string[], reviewable: bool,
     *     timeopen, timeclose, grade}, keyed by mexcbt id
     */
    public static function get_activities_in_course(int $courseid): array {
        global $DB;
        $sql = "SELECT m.id, cm.id AS cmid, m.name, m.deliveryid, m.academicstandardcodes, m.reviewable,
                       m.timeopen, m.timeclose, m.grade
                  FROM {mexcbt} m
                  JOIN {course_modules} cm ON cm.instance = m.id AND cm.course = m.course
                  JOIN {modules} md ON md.id = cm.module AND md.name = :modname
                 WHERE m.course = :courseid AND cm.deletioninprogress = 0
              ORDER BY cm.id ASC";
        $out = [];
        foreach ($DB->get_records_sql($sql, ['modname' => 'mexcbt', 'courseid' => $courseid]) as $row) {
            $codes = json_decode((string) $row->academicstandardcodes, true);
            $out[$row->id] = (object) [
                'id' => (int) $row->id,
                'cmid' => (int) $row->cmid,
                'name' => $row->name,
                'deliveryid' => $row->deliveryid,
                'academicstandardcodes' => is_array($codes) ? array_values(array_map('strval', $codes)) : [],
                'reviewable' => !empty($row->reviewable),
                'timeopen' => (int) $row->timeopen,
                'timeclose' => (int) $row->timeclose,
                'grade' => (float) $row->grade,
            ];
        }
        return $out;
    }

    /**
     * Latest AGS state per user.
     *
     * @param int $mexcbtid
     * @param int[] $userids [] means all
     * @return \stdClass[] [userid => stdClass{activityprogress, gradingprogress, scoregiven, scoremaximum, timemodified}]
     */
    public static function get_results(int $mexcbtid, array $userids = []): array {
        global $DB;
        $params = ['mexcbtid' => $mexcbtid];
        $where = 'mexcbtid = :mexcbtid';
        if ($userids) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_map('intval', $userids), SQL_PARAMS_NAMED, 'u');
            $where .= ' AND userid ' . $insql;
            $params += $inparams;
        }
        $out = [];
        $fields = 'id, userid, activityprogress, gradingprogress, scoregiven, scoremaximum, timemodified';
        foreach ($DB->get_records_select('mexcbt_grade', $where, $params, 'id ASC', $fields) as $row) {
            $out[(int) $row->userid] = (object) [
                'activityprogress' => $row->activityprogress,
                'gradingprogress' => $row->gradingprogress,
                'scoregiven' => $row->scoregiven === null ? null : (float) $row->scoregiven,
                'scoremaximum' => $row->scoremaximum === null ? null : (float) $row->scoremaximum,
                'timemodified' => (int) $row->timemodified,
            ];
        }
        return $out;
    }

    /**
     * mexcbt ids whose deliveryid equals $deliveryid.
     *
     * @param string $deliveryid
     * @return int[]
     */
    public static function find_by_deliveryid(string $deliveryid): array {
        global $DB;
        $ids = [];
        $rows = $DB->get_records('mexcbt', ['deliveryidhash' => sha1($deliveryid)], 'id ASC', 'id, deliveryid');
        foreach ($rows as $row) {
            // Guard against a hash collision: compare the full value.
            if ((string) $row->deliveryid === $deliveryid) {
                $ids[] = (int) $row->id;
            }
        }
        return $ids;
    }
}
