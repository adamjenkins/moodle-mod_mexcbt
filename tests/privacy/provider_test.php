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

namespace mod_mexcbt\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Privacy provider tests (generator-backed).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /** @var \stdClass */
    private \stdClass $mexcbt;
    /** @var \context */
    private \context $context;
    /** @var \stdClass */
    private \stdClass $student1;
    /** @var \stdClass */
    private \stdClass $student2;
    /** @var \stdClass */
    private \stdClass $teacher;

    /**
     * Two students with results, a teacher with a review launch.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $this->mexcbt = $gen->create_module('mexcbt', ['course' => $course->id]);
        $this->context = \core\context\module::instance($this->mexcbt->cmid);
        $this->student1 = $gen->create_user();
        $this->student2 = $gen->create_user();
        $this->teacher = $gen->create_user();
        $gen->enrol_user($this->student1->id, $course->id, 'student');
        $gen->enrol_user($this->student2->id, $course->id, 'student');
        $gen->enrol_user($this->teacher->id, $course->id, 'editingteacher');
        $mgen = $gen->get_plugin_generator('mod_mexcbt');
        $mgen->create_score((int) $this->mexcbt->id, (int) $this->student1->id, ['comment' => 'Well done']);
        $mgen->create_score((int) $this->mexcbt->id, (int) $this->student2->id, []);
        $DB->insert_record('mexcbt_launch', (object) ['token' => str_repeat('c', 64), 'loginhint' => str_repeat('d', 64),
            'userid' => $this->teacher->id, 'courseid' => $course->id, 'cmid' => $this->mexcbt->cmid,
            'messagetype' => 'LtiResourceLinkRequest', 'examineeid' => $this->student1->id, 'deploymentid' => 'S_X',
            'timeexpires' => time() + 600]);
    }

    public function test_get_metadata(): void {
        $items = provider::get_metadata(new \core_privacy\local\metadata\collection('mod_mexcbt'))->get_collection();
        $names = array_map(fn($i) => $i->get_name(), $items);
        foreach (['mexcbt_grade', 'mexcbt_score', 'mexcbt_launch', 'core_grades', 'mexcbt'] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_get_contexts_for_userid(): void {
        foreach ([$this->student1, $this->teacher] as $user) {
            $contexts = provider::get_contexts_for_userid((int) $user->id)->get_contextids();
            $this->assertEquals([$this->context->id], array_values(array_unique($contexts)));
        }
        $nobody = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid((int) $nobody->id)->get_contextids());
    }

    public function test_get_users_in_context(): void {
        $userlist = new userlist($this->context, 'mod_mexcbt');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing(
            [$this->student1->id, $this->student2->id, $this->teacher->id],
            array_values(array_unique($userlist->get_userids()))
        );
    }

    public function test_export_user_data(): void {
        $this->export_context_data_for_user((int) $this->student1->id, $this->context, 'mod_mexcbt');
        $data = writer::with_context($this->context)->get_data([]);
        $this->assertSame('Completed', $data->result['activityprogress']);
        $this->assertSame('Well done', $data->scores[0]['comment']);
        $this->assertCount(1, $data->launches);
    }

    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context($this->context);
        $this->assertEquals(0, $DB->count_records('mexcbt_grade', ['mexcbtid' => $this->mexcbt->id]));
        $this->assertEquals(0, $DB->count_records('mexcbt_score', ['mexcbtid' => $this->mexcbt->id]));
        $this->assertEquals(0, $DB->count_records('mexcbt_launch', ['cmid' => $this->mexcbt->cmid]));
    }

    public function test_delete_data_for_user(): void {
        global $DB;
        provider::delete_data_for_user(new approved_contextlist($this->student1, 'mod_mexcbt', [$this->context->id]));
        $this->assertFalse($DB->record_exists('mexcbt_grade', ['userid' => $this->student1->id]));
        $this->assertFalse($DB->record_exists('mexcbt_score', ['userid' => $this->student1->id]));
        // The launch naming student1 as examinee is gone too.
        $this->assertFalse($DB->record_exists('mexcbt_launch', ['examineeid' => $this->student1->id]));
        $this->assertTrue($DB->record_exists('mexcbt_grade', ['userid' => $this->student2->id]));
    }

    public function test_delete_data_for_users(): void {
        global $DB;
        provider::delete_data_for_users(new approved_userlist(
            $this->context,
            'mod_mexcbt',
            [$this->student2->id, $this->teacher->id]
        ));
        $this->assertFalse($DB->record_exists('mexcbt_grade', ['userid' => $this->student2->id]));
        $this->assertFalse($DB->record_exists('mexcbt_launch', ['userid' => $this->teacher->id]));
        $this->assertTrue($DB->record_exists('mexcbt_grade', ['userid' => $this->student1->id]));
        $this->assertTrue($DB->record_exists('mexcbt_score', ['userid' => $this->student1->id]));
    }
}
