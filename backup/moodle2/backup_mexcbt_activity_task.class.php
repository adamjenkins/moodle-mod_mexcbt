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
 * Backup task for mod_mexcbt.
 *
 * @package    mod_mexcbt
 * @category   backup
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/mexcbt/backup/moodle2/backup_mexcbt_stepslib.php');

/**
 * Backup task: one structure step.
 */
class backup_mexcbt_activity_task extends backup_activity_task {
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
        $this->add_step(new backup_mexcbt_activity_structure_step('mexcbt_structure', 'mexcbt.xml'));
    }

    /**
     * Encode links to index.php and view.php.
     *
     * @param string $content
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot . '/mod/mexcbt', '#');
        $content = preg_replace('#(' . $base . '/index\.php\?id=)([0-9]+)#', '$@MEXCBTINDEX*$2@$', $content);
        $content = preg_replace('#(' . $base . '/view\.php\?id=)([0-9]+)#', '$@MEXCBTVIEWBYID*$2@$', $content);
        return $content;
    }
}
