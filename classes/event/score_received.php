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
 * MEXCBT sent a score (AGS) for a user.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class score_received extends \core\event\base {
    /**
     * Init method.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'mexcbt';
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:score_received', 'mod_mexcbt');
    }

    /**
     * Event description (not translated).
     *
     * @return string
     */
    public function get_description() {
        return "MEXCBT sent a score for the user with id '$this->relateduserid' in the course module with id " .
            "'$this->contextinstanceid' (activityProgress '{$this->other['activityprogress']}', " .
            "gradingProgress '{$this->other['gradingprogress']}').";
    }

    /**
     * Related URL.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/mexcbt/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel != CONTEXT_MODULE) {
            throw new \coding_exception('Context level must be CONTEXT_MODULE.');
        }
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The relateduserid must be set.');
        }
        if (!isset($this->other['activityprogress']) || !isset($this->other['gradingprogress'])) {
            throw new \coding_exception('The activityprogress and gradingprogress values must be set in other.');
        }
    }

    /**
     * Object id mapping for restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'mexcbt', 'restore' => 'mexcbt'];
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
