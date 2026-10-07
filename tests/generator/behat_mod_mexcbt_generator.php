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
 * Behat data generator for mod_mexcbt.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_mexcbt_generator extends behat_generator_base {
    /**
     * Entities: "the following "mod_mexcbt > scores" exist:" with columns mexcbt, user, activityprogress,
     * gradingprogress, scoregiven, scoremaximum.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'scores' => [
                'singular' => 'score',
                'datagenerator' => 'behat_score',
                'required' => ['mexcbt', 'user'],
                'switchids' => ['mexcbt' => 'mexcbtid', 'user' => 'userid'],
            ],
        ];
    }

    /**
     * The mexcbt id from an activity name or idnumber.
     *
     * @param string $identifier
     * @return int
     */
    protected function get_mexcbt_id(string $identifier): int {
        global $DB;
        $cm = $this->get_cm_by_activity_name('mexcbt', $identifier);
        return (int) $DB->get_field('mexcbt', 'id', ['id' => $cm->instance], MUST_EXIST);
    }
}
