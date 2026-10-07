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

use mod_mexcbt\local\review;

/**
 * Review availability vs reviewstatuses [SPEC DL-4; V6 p.53].
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(review::class)]
final class review_test extends \advanced_testcase {
    /**
     * Cases.
     *
     * @return array
     */
    public static function availability_provider(): array {
        return [
            'completed allowed' => [1, 'https://r', 'Submitted,Completed', 'Completed', true],
            'submitted allowed' => [1, 'https://r', 'Submitted,Completed', 'Submitted', true],
            'only completed' => [1, 'https://r', 'Completed', 'Submitted', false],
            'in progress' => [1, 'https://r', 'Submitted,Completed', 'InProgress', false],
            'not reviewable' => [0, 'https://r', 'Submitted,Completed', 'Completed', false],
            'no url' => [1, '', 'Submitted,Completed', 'Completed', false],
            'no result' => [1, 'https://r', 'Submitted,Completed', null, false],
        ];
    }

    /**
     * Availability.
     *
     * @param int $reviewable
     * @param string $url
     * @param string $statuses
     * @param string|null $progress
     * @param bool $expected
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('availability_provider')]
    public function test_is_available(int $reviewable, string $url, string $statuses, ?string $progress, bool $expected): void {
        $mexcbt = (object) ['reviewable' => $reviewable, 'reviewurl' => $url, 'reviewstatuses' => $statuses];
        $grade = $progress === null ? null : (object) ['activityprogress' => $progress];
        $this->assertSame($expected, review::is_available($mexcbt, $grade));
    }

    public function test_generated_scores_drive_availability(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $mexcbt = $gen->create_module('mexcbt', ['course' => $course->id, 'reviewable' => 1,
            'reviewurl' => 'https://cbt.example/review', 'reviewstatuses' => 'Completed']);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');
        $mgen = $gen->get_plugin_generator('mod_mexcbt');
        $grade = $mgen->create_score(
            (int) $mexcbt->id,
            (int) $user->id,
            ['activityprogress' => 'Submitted', 'gradingprogress' => 'Pending', 'scoregiven' => null]
        );
        $record = $DB->get_record('mexcbt', ['id' => $mexcbt->id]);
        $this->assertFalse(review::is_available($record, $grade));
        $grade = $mgen->create_score((int) $mexcbt->id, (int) $user->id, ['activityprogress' => 'Completed']);
        $this->assertTrue(review::is_available($record, $grade));
    }
}
