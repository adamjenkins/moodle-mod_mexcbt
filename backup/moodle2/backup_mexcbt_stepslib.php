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
 * Backup structure for mod_mexcbt.
 *
 * Launch state, tokens and the replay cache are transient and never backed up.
 *
 * @package    mod_mexcbt
 * @category   backup
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure step: the activity, plus results and score history with user data.
 */
class backup_mexcbt_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $mexcbt = new backup_nested_element('mexcbt', ['id'], [
            'name', 'intro', 'introformat', 'timecreated', 'timemodified', 'targetlinkuri', 'deliveryid',
            'deliveryidhash', 'resourcelinkid', 'lineitemid', 'grade', 'gradepolicy', 'maxattempts', 'allowretake',
            'timeopen', 'timeclose', 'reviewable', 'reviewurl', 'reviewstatuses', 'reviewcustom',
            'academicstandardcodes', 'contentitem', 'completionsubmit',
        ]);
        $grades = new backup_nested_element('grades');
        $grade = new backup_nested_element('grade', ['id'], [
            'userid', 'activityprogress', 'gradingprogress', 'scoregiven', 'scoremaximum', 'scoretimestamp',
            'scoretimeus', 'timemodified',
        ]);
        $scores = new backup_nested_element('scores');
        $score = new backup_nested_element('score', ['id'], [
            'userid', 'activityprogress', 'gradingprogress', 'scoregiven', 'scoremaximum', 'scoretimestamp',
            'comment', 'timecreated',
        ]);

        $mexcbt->add_child($grades);
        $grades->add_child($grade);
        $mexcbt->add_child($scores);
        $scores->add_child($score);

        $mexcbt->set_source_table('mexcbt', ['id' => backup::VAR_ACTIVITYID]);
        if ($userinfo) {
            $grade->set_source_table('mexcbt_grade', ['mexcbtid' => backup::VAR_PARENTID], 'id ASC');
            $score->set_source_table('mexcbt_score', ['mexcbtid' => backup::VAR_PARENTID], 'id ASC');
        }
        $grade->annotate_ids('user', 'userid');
        $score->annotate_ids('user', 'userid');

        $mexcbt->annotate_files('mod_mexcbt', 'intro', null);

        return $this->prepare_activity_structure($mexcbt);
    }
}
