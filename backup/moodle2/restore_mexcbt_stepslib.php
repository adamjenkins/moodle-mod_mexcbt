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
 * resource link id MUST change when the link is copied [INTL 2.2], and MEXCBT posts scores by
 * line item, so a copy must never share the original's line item.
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
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->timeopen = $this->apply_date_offset($data->timeopen);
        $data->timeclose = $this->apply_date_offset($data->timeclose);
        $data->resourcelinkid = \mod_mexcbt\local\util::uuid4();
        $data->lineitemid = \mod_mexcbt\local\util::uuid4();
        if (!isset($data->completionsubmit)) {
            $data->completionsubmit = 0;
        }
        $newid = $DB->insert_record('mexcbt', $data);
        $this->apply_activity_instance($newid);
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
        $data->mexcbtid = $this->get_new_parentid('mexcbt');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        $DB->insert_record('mexcbt_score', $data);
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
