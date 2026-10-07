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

namespace mod_mexcbt\local;

/**
 * Computes gradebook grades from the stored AGS scores.
 *
 * Rules (dev-docs/gakushu-e-portal/RELATIONS.md section 4.7): only FullyGraded scores with a
 * scoreGiven count; the grade is scoreGiven / scoreMaximum * activity grade; with the policy
 * "highest" a lower score never lowers the grade, with "latest" the last accepted score wins.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grade_writer {
    /** @var string Policy: last accepted score. */
    public const POLICY_LATEST = 'latest';
    /** @var string Policy: best score. */
    public const POLICY_HIGHEST = 'highest';

    /**
     * Grades for the gradebook.
     *
     * @param \stdClass $mexcbt
     * @param int $userid 0 = every user with a score
     * @return array [userid => stdClass{userid, rawgrade, dategraded, datesubmitted}]
     */
    public static function get_user_grades(\stdClass $mexcbt, int $userid = 0): array {
        global $DB;
        $params = ['mexcbtid' => $mexcbt->id, 'gp' => 'FullyGraded'];
        $usersql = '';
        if ($userid) {
            $usersql = ' AND userid = :userid';
            $params['userid'] = $userid;
        }
        $rs = $DB->get_recordset_select(
            'mexcbt_score',
            "mexcbtid = :mexcbtid AND gradingprogress = :gp AND scoregiven IS NOT NULL" . $usersql,
            $params,
            'userid ASC, id ASC',
            'id, userid, scoregiven, scoremaximum, timecreated'
        );
        $grades = [];
        foreach ($rs as $row) {
            $value = self::scale(
                $mexcbt,
                (float) $row->scoregiven,
                $row->scoremaximum === null ? null : (float) $row->scoremaximum
            );
            $uid = (int) $row->userid;
            $current = $grades[$uid] ?? null;
            if ($current === null || $mexcbt->gradepolicy !== self::POLICY_HIGHEST || $value > $current->rawgrade) {
                $grades[$uid] = (object) [
                    'userid' => $uid,
                    'rawgrade' => $value,
                    'dategraded' => (int) $row->timecreated,
                    'datesubmitted' => (int) $row->timecreated,
                ];
            }
        }
        $rs->close();
        return $grades;
    }

    /**
     * The user's computed grade, or null.
     *
     * @param \stdClass $mexcbt
     * @param int $userid
     * @return float|null
     */
    public static function compute(\stdClass $mexcbt, int $userid): ?float {
        $grades = self::get_user_grades($mexcbt, $userid);
        return isset($grades[$userid]) ? (float) $grades[$userid]->rawgrade : null;
    }

    /**
     * Scale a score to the activity's maximum grade.
     *
     * @param \stdClass $mexcbt
     * @param float $scoregiven
     * @param float|null $scoremaximum
     * @return float
     */
    public static function scale(\stdClass $mexcbt, float $scoregiven, ?float $scoremaximum): float {
        $grade = (float) $mexcbt->grade;
        if ($scoremaximum === null || $scoremaximum <= 0) {
            return min($scoregiven, $grade);
        }
        return $scoregiven / $scoremaximum * $grade;
    }

    /**
     * Push one user's grade to the gradebook.
     *
     * @param \stdClass $mexcbt the activity record (needs cmidnumber for grade_update, optional)
     * @param int $userid
     * @return void
     */
    public static function update_user(\stdClass $mexcbt, int $userid): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/mexcbt/lib.php');
        mexcbt_update_grades($mexcbt, $userid);
    }
}
