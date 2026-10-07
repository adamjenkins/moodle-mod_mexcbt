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
 * Restore task for mod_mexcbt.
 *
 * @package    mod_mexcbt
 * @category   backup
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/mexcbt/backup/moodle2/restore_mexcbt_stepslib.php');

/**
 * Restore task: one structure step.
 */
class restore_mexcbt_activity_task extends restore_activity_task {
    /**
     * No specific settings.
     *
     * @return void
     */
    protected function define_my_settings() {
    }

    /**
     * Structure step.
     *
     * @return void
     */
    protected function define_my_steps() {
        $this->add_step(new restore_mexcbt_activity_structure_step('mexcbt_structure', 'mexcbt.xml'));
    }

    /**
     * Contents processed by the link decoder.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('mexcbt', ['intro'], 'mexcbt')];
    }

    /**
     * Link decoding rules.
     *
     * @return restore_decode_rule[]
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('MEXCBTINDEX', '/mod/mexcbt/index.php?id=$1', 'course'),
            new restore_decode_rule('MEXCBTVIEWBYID', '/mod/mexcbt/view.php?id=$1', 'course_module'),
        ];
    }

    /**
     * Log rules (legacy logs).
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules() {
        return [
            new restore_log_rule('mexcbt', 'view', 'view.php?id={course_module}', '{mexcbt}'),
        ];
    }

    /**
     * Course-level log rules.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules_for_course() {
        return [
            new restore_log_rule('mexcbt', 'view all', 'index.php?id={course}', null),
        ];
    }
}
