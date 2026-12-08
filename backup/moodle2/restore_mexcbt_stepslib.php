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
 * Restore structure for mod_mexcbt.
 *
 * resourcelinkid and lineitemid are regenerated on every restore (and so on duplicate): an LTI
 * resource link id MUST change when the link is copied (LTI 1.3 Core §5.3.5), and MEXCBT posts
 * scores by line item, so a copy must never share the original's line item. Values from the backup
 * are checked as a Deep Linking item is, since a backup file can be edited.
 *
 * @package    mod_mexcbt
 * @category   backup
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure step.
 */
class restore_mexcbt_activity_structure_step extends restore_activity_structure_step {
    /**
     * Paths to process.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        $paths = [new restore_path_element('mexcbt', '/activity/mexcbt')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('mexcbt_grade', '/activity/mexcbt/grades/grade');
            $paths[] = new restore_path_element('mexcbt_score', '/activity/mexcbt/scores/score');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * The activity record.
     *
     * @param array $data
     * @return void
     */
    protected function process_mexcbt($data) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/mexcbt/lib.php');
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->timeopen = $this->apply_date_offset($data->timeopen);
        $data->timeclose = $this->apply_date_offset($data->timeclose);
        $data->resourcelinkid = \mod_mexcbt\local\util::uuid4();
        $data->lineitemid = \mod_mexcbt\local\util::uuid4();
        if (!isset($data->completionsubmit)) {
            $data->completionsubmit = 0;
        }
        self::sanitise_instance($data);
        $newid = $DB->insert_record('mexcbt', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Apply the checks a Deep Linking item passes (content_item::parse()) to a record from a backup,
     * which may have been edited by hand.
     *
     * A launch URL that is not http(s) is dropped (the activity then refuses to launch), a review
     * with a non-http(s) URL or a malformed status list is turned off, the delivery id is read from
     * the launch URL again, and grade, policy and the derived hash are normalised as on add and update.
     *
     * @param stdClass $data the mexcbt record (changed in place)
     * @return void
     */
    public static function sanitise_instance(stdClass $data): void {
        $data->targetlinkuri = trim((string) ($data->targetlinkuri ?? ''));
        if (!preg_match('#^https?://#i', $data->targetlinkuri)) {
            $data->targetlinkuri = '';
        }
        $data->deliveryid = ($data->targetlinkuri === '') ? null
            : \mod_mexcbt\local\content_item::extract_delivery_id($data->targetlinkuri);

        $reviewurl = trim((string) ($data->reviewurl ?? ''));
        $statuses = array_values(array_filter(
            array_map('trim', explode(',', (string) ($data->reviewstatuses ?? ''))),
            fn($status) => $status !== ''
        ));
        $statusesvalid = $statuses && count(preg_grep('/^[A-Za-z]+$/', $statuses)) === count($statuses);
        $custom = json_decode((string) ($data->reviewcustom ?? ''));
        if (!empty($data->reviewable) && preg_match('#^https?://#i', $reviewurl) && $statusesvalid) {
            $data->reviewable = 1;
            $data->reviewurl = $reviewurl;
            $data->reviewstatuses = implode(',', array_unique($statuses));
            $data->reviewcustom = ($custom instanceof stdClass) ? json_encode($custom) : null;
        } else {
            $data->reviewable = 0;
            $data->reviewurl = null;
            $data->reviewstatuses = null;
            $data->reviewcustom = null;
        }

        $codes = json_decode((string) ($data->academicstandardcodes ?? ''), true);
        $data->academicstandardcodes = json_encode(is_array($codes)
            ? array_values(array_map('strval', array_filter($codes, 'is_scalar'))) : []);
        $data->maxattempts = (isset($data->maxattempts) && is_numeric($data->maxattempts) && (int) $data->maxattempts > 0)
            ? (int) $data->maxattempts : null;
        $data->allowretake = empty($data->allowretake) ? 0 : 1;
        $data->completionsubmit = empty($data->completionsubmit) ? 0 : 1;
        mexcbt_prepare_instance($data);
    }

    /**
     * A latest-result row.
     *
     * @param array $data
     * @return void
     */
    protected function process_mexcbt_grade($data) {
        global $DB;
        $data = (object) $data;
        if (!self::valid_progress($data)) {
            return;
        }
        $data->mexcbtid = $this->get_new_parentid('mexcbt');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid || $DB->record_exists('mexcbt_grade', ['mexcbtid' => $data->mexcbtid, 'userid' => $data->userid])) {
            return;
        }
        $DB->insert_record('mexcbt_grade', $data);
    }

    /**
     * A score-history row.
     *
     * @param array $data
     * @return void
     */
    protected function process_mexcbt_score($data) {
        global $DB;
        $data = (object) $data;
        if (!self::valid_progress($data)) {
            return;
        }
        $data->mexcbtid = $this->get_new_parentid('mexcbt');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        $DB->insert_record('mexcbt_score', $data);
    }

    /**
     * Whether a result row carries AGS 2.0 progress values (activityProgress and gradingProgress, AGS 2.0
     * score service): they drive retake blocking, review availability and completion.
     *
     * @param stdClass $data
     * @return bool
     */
    protected static function valid_progress(stdClass $data): bool {
        return in_array((string) ($data->activityprogress ?? ''), \mod_mexcbt\local\util::ACTIVITY_PROGRESS, true)
            && in_array((string) ($data->gradingprogress ?? ''), \mod_mexcbt\local\util::GRADING_PROGRESS, true);
    }

    /**
     * Restore the intro files.
     *
     * @return void
     */
    protected function after_execute() {
        $this->add_related_files('mod_mexcbt', 'intro', null);
    }
}
