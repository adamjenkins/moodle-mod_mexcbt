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

namespace mod_mexcbt;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/mexcbt/lib.php');
require_once($CFG->libdir . '/gradelib.php');

/**
 * Course reset: results, launch state and grades deleted; dates shifted.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('mexcbt_reset_userdata')]
final class reset_test extends \advanced_testcase {
    public function test_reset_userdata(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $other = $gen->create_course();
        $mexcbt = $gen->create_module('mexcbt', ['course' => $course->id, 'timeopen' => 1790000000, 'timeclose' => 1790086400]);
        $keep = $gen->create_module('mexcbt', ['course' => $other->id]);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');
        $gen->enrol_user($user->id, $other->id, 'student');
        $mgen = $gen->get_plugin_generator('mod_mexcbt');
        $mgen->create_score((int) $mexcbt->id, (int) $user->id, ['scoregiven' => 10, 'scoremaximum' => 20]);
        $mgen->create_score((int) $keep->id, (int) $user->id, []);
        $DB->insert_record('mexcbt_launch', (object) ['token' => str_repeat('a', 64), 'loginhint' => str_repeat('b', 64),
            'userid' => $user->id, 'courseid' => $course->id, 'cmid' => $mexcbt->cmid, 'messagetype' => 'LtiResourceLinkRequest',
            'deploymentid' => 'S_X', 'timeexpires' => time() + 600]);

        $info = grade_get_grades($course->id, 'mod', 'mexcbt', $mexcbt->id, $user->id);
        $this->assertNotNull($info->items[0]->grades[$user->id]->grade);

        $status = mexcbt_reset_userdata((object) [
            'courseid' => $course->id,
            'reset_mexcbt_results' => 1,
            'timeshift' => 86400,
        ]);
        $this->assertCount(2, $status);
        $this->assertFalse($DB->record_exists('mexcbt_grade', ['mexcbtid' => $mexcbt->id]));
        $this->assertFalse($DB->record_exists('mexcbt_score', ['mexcbtid' => $mexcbt->id]));
        $this->assertFalse($DB->record_exists('mexcbt_launch', ['courseid' => $course->id]));
        $this->assertTrue($DB->record_exists('mexcbt_grade', ['mexcbtid' => $keep->id]));
        $info = grade_get_grades($course->id, 'mod', 'mexcbt', $mexcbt->id, $user->id);
        $this->assertNull($info->items[0]->grades[$user->id]->grade);
        $record = $DB->get_record('mexcbt', ['id' => $mexcbt->id]);
        $this->assertEquals(1790086400, $record->timeopen);
        $this->assertEquals(1790172800, $record->timeclose);
    }

    public function test_reset_form_defaults(): void {
        $this->assertSame(['reset_mexcbt_results' => 1], mexcbt_reset_course_form_defaults(new \stdClass()));
    }
}
