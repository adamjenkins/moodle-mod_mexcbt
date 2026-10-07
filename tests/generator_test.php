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

/**
 * Data generator tests.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(api::class)]
final class generator_test extends \advanced_testcase {
    public function test_create_instance_and_score(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $this->assertFalse($DB->record_exists('mexcbt', ['course' => $course->id]));
        $mexcbt = $gen->create_module('mexcbt', ['course' => $course->id]);
        $record = $DB->get_record('mexcbt', ['id' => $mexcbt->id], '*', MUST_EXIST);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $record->resourcelinkid
        );
        $this->assertNotSame($record->resourcelinkid, $record->lineitemid);
        $this->assertNotEmpty($record->deliveryid);
        $this->assertSame(sha1($record->deliveryid), $record->deliveryidhash);

        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');
        $grade = $gen->get_plugin_generator('mod_mexcbt')->create_score(
            (int) $mexcbt->id,
            (int) $user->id,
            ['scoregiven' => 12, 'scoremaximum' => 20]
        );
        $this->assertSame('Completed', $grade->activityprogress);
        $results = api::get_results((int) $mexcbt->id);
        $this->assertSame(12.0, $results[$user->id]->scoregiven);
        $activities = api::get_activities_in_course((int) $course->id);
        $this->assertSame((int) $mexcbt->cmid, $activities[$mexcbt->id]->cmid);
        $this->assertSame([], $activities[$mexcbt->id]->academicstandardcodes);
    }
}
