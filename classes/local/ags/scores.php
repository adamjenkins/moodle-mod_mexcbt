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

namespace mod_mexcbt\local\ags;

use ltisource_eportal\identity;
use mod_mexcbt\event\score_received;
use mod_mexcbt\local\grade_writer;
use mod_mexcbt\local\util;

/**
 * AGS score service (POST {lineitem}/scores) (AGS 2.0 §3.4; V6 p.54).
 *
 * userId is the examinee's UUID (the id_token sub), resolved through
 * \ltisource_eportal\identity::find_userid_by_uuid(). The gradable-user test adapts
 * gradebookservices::is_user_gradable_in_course() from ltiservice_gradebookservices.
 *
 * @package    mod_mexcbt
 * @copyright  2017 Cengage Learning http://www.cengage.com
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scores {
    /** @var string Media type (note v1). */
    public const CONTENT_TYPE = 'application/vnd.ims.lis.v1.score+json';

    /**
     * POST handler.
     *
     * @param \stdClass $mexcbt
     * @param \stdClass $cm
     * @param string $body
     * @return response
     */
    public static function post(\stdClass $mexcbt, \stdClass $cm, string $body): response {
        global $CFG, $DB;
        $score = json_decode($body, true);
        if (!is_array($score)) {
            return response::error(400, 'invalid_json');
        }
        $uuid = $score['userId'] ?? null;
        $timestamp = $score['timestamp'] ?? null;
        $activity = $score['activityProgress'] ?? null;
        $grading = $score['gradingProgress'] ?? null;
        if (
            !is_string($uuid) || !is_string($timestamp) || !in_array($activity, util::ACTIVITY_PROGRESS, true)
                || !in_array($grading, util::GRADING_PROGRESS, true)
        ) {
            return response::error(400, 'invalid_score');
        }
        $timeus = util::timestamp_to_us($timestamp);
        if ($timeus === null || strlen($timestamp) > 40) {
            return response::error(400, 'invalid_timestamp');
        }
        $scoregiven = null;
        $scoremaximum = null;
        if (isset($score['scoreGiven'])) {
            if (!is_numeric($score['scoreGiven']) || (float) $score['scoreGiven'] < 0) {
                return response::error(400, 'invalid_scoregiven');
            }
            if (!isset($score['scoreMaximum']) || !is_numeric($score['scoreMaximum']) || (float) $score['scoreMaximum'] <= 0) {
                return response::error(400, 'invalid_scoremaximum');
            }
            $scoregiven = (float) $score['scoreGiven'];
            $scoremaximum = (float) $score['scoreMaximum'];
        } else if (isset($score['scoreMaximum']) && is_numeric($score['scoreMaximum'])) {
            $scoremaximum = (float) $score['scoreMaximum'];
        }
        $comment = (isset($score['comment']) && is_string($score['comment'])) ? $score['comment'] : null;

        $userid = identity::is_valid_uuid($uuid) ? identity::find_userid_by_uuid(strtolower($uuid)) : null;
        if (!$userid) {
            return response::error(400, 'unknown_user');
        }
        if (!self::is_user_gradable_in_course((int) $mexcbt->course, $userid)) {
            return response::error(403, 'user_not_gradable');
        }

        $now = time();
        $existing = $DB->get_record('mexcbt_grade', ['mexcbtid' => $mexcbt->id, 'userid' => $userid]);
        if ($existing && $timeus <= (int) $existing->scoretimeus) {
            // The platform MUST NOT apply an update older than the stored one (AGS 2.0 §3.4.9).
            return response::error(409, 'stale_timestamp');
        }

        $grade = (object) [
            'mexcbtid' => $mexcbt->id,
            'userid' => $userid,
            'activityprogress' => $activity,
            'gradingprogress' => $grading,
            'scoregiven' => $scoregiven,
            'scoremaximum' => $scoremaximum,
            'scoretimestamp' => $timestamp,
            'scoretimeus' => $timeus,
            'timemodified' => $now,
        ];
        $transaction = $DB->start_delegated_transaction();
        try {
            if ($existing) {
                $grade->id = $existing->id;
                $DB->update_record('mexcbt_grade', $grade);
            } else {
                $DB->insert_record('mexcbt_grade', $grade);
            }
            $DB->insert_record('mexcbt_score', (object) [
                'mexcbtid' => $mexcbt->id,
                'userid' => $userid,
                'activityprogress' => $activity,
                'gradingprogress' => $grading,
                'scoregiven' => $scoregiven,
                'scoremaximum' => $scoremaximum,
                'scoretimestamp' => $timestamp,
                'comment' => $comment,
                'timecreated' => $now,
            ]);
            $transaction->allow_commit();
        } catch (\dml_write_exception $e) {
            $transaction->rollback($e);
        }

        $context = \core\context\module::instance($cm->id);
        score_received::create([
            'context' => $context,
            'objectid' => $mexcbt->id,
            'relateduserid' => $userid,
            'other' => ['activityprogress' => $activity, 'gradingprogress' => $grading],
        ])->trigger();

        if ($grading === 'FullyGraded' && $scoregiven !== null) {
            $mexcbt->cmidnumber = $cm->idnumber ?? '';
            grade_writer::update_user($mexcbt, $userid);
        }

        if (!empty($mexcbt->completionsubmit) && in_array($activity, ['Submitted', 'Completed'], true)) {
            require_once($CFG->libdir . '/completionlib.php');
            $course = get_course($mexcbt->course);
            $completion = new \completion_info($course);
            if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
                $completion->update_state($cm, COMPLETION_COMPLETE, $userid);
            }
        }
        return new response(204, 'text/plain', '');
    }

    /**
     * Whether a user is enrolled and holds a gradebook role in the course.
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function is_user_gradable_in_course(int $courseid, int $userid): bool {
        global $CFG;
        $context = \core\context\course::instance($courseid);
        if (!is_enrolled($context, $userid, '', true)) {
            return false;
        }
        $gradebookroles = array_map('intval', explode(',', (string) $CFG->gradebookroles));
        foreach (get_user_roles($context, $userid) as $role) {
            if (in_array((int) $role->roleid, $gradebookroles, true)) {
                return true;
            }
        }
        return false;
    }
}
