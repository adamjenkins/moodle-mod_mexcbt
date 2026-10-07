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

namespace mod_mexcbt\event;

/**
 * A MEXCBT launch was refused.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class launch_refused extends \core\event\base {
    /**
     * Init method.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:launch_refused', 'mod_mexcbt');
    }

    /**
     * Event description (not translated).
     *
     * @return string
     */
    public function get_description() {
        return "A MEXCBT launch by the user with id '$this->userid' was refused (reason '{$this->other['reason']}').";
    }

    /**
     * Related URL.
     *
     * @return \moodle_url
     */
    public function get_url() {
        if ($this->contextlevel == CONTEXT_MODULE) {
            return new \moodle_url('/mod/mexcbt/view.php', ['id' => $this->contextinstanceid]);
        }
        return new \moodle_url('/course/view.php', ['id' => $this->courseid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['reason'])) {
            throw new \coding_exception('The reason value must be set in other.');
        }
    }

    /**
     * The values in other need no mapping on restore (plain strings and counts).
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
