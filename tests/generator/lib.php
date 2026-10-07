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
 * Data generator for mod_mexcbt (RELATIONS.md section 10).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_mexcbt\local\util;

/**
 * Generator for MEXCBT activities and scores.
 */
class mod_mexcbt_generator extends testing_module_generator {
    /**
     * Create an activity.
     *
     * @param array|stdClass|null $record
     * @param array|null $options
     * @return stdClass
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) (array) $record;
        $n = $this->instancecount + 1;
        $defaults = [
            'name' => 'MEXCBT test ' . $n,
            'targetlinkuri' => 'http://127.0.0.1:8301/ltiDeliveryProvider/DeliveryTool/launch1p3?delivery=' .
                rawurlencode('http://cbt.mock.local/tao.rdf#i000' . $n),
            'grade' => 20,
            'gradepolicy' => 'latest',
            'allowretake' => 1,
            'timeopen' => 0,
            'timeclose' => 0,
            'reviewable' => 0,
            'reviewurl' => null,
            'reviewstatuses' => null,
            'reviewcustom' => null,
            'maxattempts' => null,
            'academicstandardcodes' => '[]',
            'completionsubmit' => 0,
        ];
        foreach ($defaults as $key => $value) {
            if (!property_exists($record, $key)) {
                $record->$key = $value;
            }
        }
        return parent::create_instance($record, (array) $options);
    }

    /**
     * Store a score as if MEXCBT had posted it (no HTTP), and update the gradebook.
     *
     * @param int $mexcbtid
     * @param int $userid
     * @param array $score keys: activityprogress, gradingprogress, scoregiven, scoremaximum, timestamp, comment
     * @return stdClass the mexcbt_grade row
     */
    public function create_score(int $mexcbtid, int $userid, array $score): stdClass {
        global $DB;
        $timestamp = $score['timestamp'] ?? gmdate('Y-m-d\TH:i:s') . '.' . sprintf('%03d', random_int(0, 999)) . 'Z';
        $row = (object) [
            'mexcbtid' => $mexcbtid,
            'userid' => $userid,
            'activityprogress' => $score['activityprogress'] ?? 'Completed',
            'gradingprogress' => $score['gradingprogress'] ?? 'FullyGraded',
            'scoregiven' => array_key_exists('scoregiven', $score) ? $score['scoregiven'] : 10,
            'scoremaximum' => array_key_exists('scoremaximum', $score) ? $score['scoremaximum'] : 20,
            'scoretimestamp' => $timestamp,
            'scoretimeus' => (int) util::timestamp_to_us($timestamp),
            'timemodified' => time(),
        ];
        if ($existing = $DB->get_record('mexcbt_grade', ['mexcbtid' => $mexcbtid, 'userid' => $userid])) {
            $row->id = $existing->id;
            $DB->update_record('mexcbt_grade', $row);
        } else {
            $row->id = $DB->insert_record('mexcbt_grade', $row);
        }
        $DB->insert_record('mexcbt_score', (object) [
            'mexcbtid' => $mexcbtid,
            'userid' => $userid,
            'activityprogress' => $row->activityprogress,
            'gradingprogress' => $row->gradingprogress,
            'scoregiven' => $row->scoregiven,
            'scoremaximum' => $row->scoremaximum,
            'scoretimestamp' => $timestamp,
            'comment' => $score['comment'] ?? null,
            'timecreated' => time(),
        ]);
        if ($row->gradingprogress === 'FullyGraded' && $row->scoregiven !== null) {
            $mexcbt = $DB->get_record('mexcbt', ['id' => $mexcbtid], '*', MUST_EXIST);
            \mod_mexcbt\local\grade_writer::update_user($mexcbt, $userid);
        }
        return $DB->get_record('mexcbt_grade', ['id' => $row->id]);
    }

    /**
     * Behat entry point for "mod_mexcbt > scores".
     *
     * @param array $data mexcbtid, userid and optional score fields
     * @return stdClass
     */
    public function create_behat_score(array $data): stdClass {
        $score = [];
        foreach (['activityprogress', 'gradingprogress', 'scoregiven', 'scoremaximum', 'timestamp', 'comment'] as $key) {
            if (array_key_exists($key, $data)) {
                $score[$key] = $data[$key];
            }
        }
        return $this->create_score((int) $data['mexcbtid'], (int) $data['userid'], $score);
    }
}
