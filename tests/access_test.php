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

use mod_mexcbt\local\access;
use mod_mexcbt\output\results_table;

/**
 * Module enabled state, separate groups in the results list and the review examinee check.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(results_table::class)]
final class access_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $mexcbt;
    /** @var \context_module */
    private \context_module $context;
    /** @var \stdClass Student in group A. */
    private \stdClass $studenta;
    /** @var \stdClass Student in group B. */
    private \stdClass $studentb;
    /** @var \stdClass Non-editing teacher in group A. */
    private \stdClass $teachera;
    /** @var \stdClass Editing teacher (all groups). */
    private \stdClass $editor;

    /**
     * A separate-groups course with two groups.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['groupmode' => SEPARATEGROUPS, 'summary' => '']);
        $this->mexcbt = $gen->create_module('mexcbt', ['course' => $this->course->id]);
        $this->context = \context_module::instance($this->mexcbt->cmid);
        $groupa = $gen->create_group(['courseid' => $this->course->id]);
        $groupb = $gen->create_group(['courseid' => $this->course->id]);
        $this->studenta = $gen->create_user(['firstname' => 'Hanako', 'lastname' => 'Sato']);
        $this->studentb = $gen->create_user(['firstname' => 'Jiro', 'lastname' => 'Tanaka']);
        $this->teachera = $gen->create_user();
        $this->editor = $gen->create_user();
        $gen->enrol_user($this->studenta->id, $this->course->id, 'student');
        $gen->enrol_user($this->studentb->id, $this->course->id, 'student');
        $gen->enrol_user($this->teachera->id, $this->course->id, 'teacher');
        $gen->enrol_user($this->editor->id, $this->course->id, 'editingteacher');
        $gen->create_group_member(['groupid' => $groupa->id, 'userid' => $this->studenta->id]);
        $gen->create_group_member(['groupid' => $groupa->id, 'userid' => $this->teachera->id]);
        $gen->create_group_member(['groupid' => $groupb->id, 'userid' => $this->studentb->id]);
    }

    /**
     * The user ids the results table lists for a viewer.
     *
     * @param \stdClass $viewer
     * @return int[]
     */
    private function listed(\stdClass $viewer): array {
        $this->setUser($viewer);
        $cm = get_coursemodule_from_id('mexcbt', $this->mexcbt->cmid, 0, false, MUST_EXIST);
        $table = new results_table($this->mexcbt, $cm, $this->course, $this->context, (int) $viewer->id, true);
        $table->define_baseurl(new \moodle_url('/mod/mexcbt/view.php', ['id' => $cm->id]));
        $table->setup();
        $table->query_db(0, false);
        $ids = array_map('intval', array_column($table->rawdata, 'id'));
        sort($ids);
        return $ids;
    }

    public function test_module_enabled_state(): void {
        $this->assertTrue(access::is_enabled());
        \core\plugininfo\mod::enable_plugin('mexcbt', 0);
        $this->assertFalse(access::is_enabled());
        $this->expectException(\moodle_exception::class);
        access::require_enabled();
    }

    public function test_group_teacher_lists_only_own_group(): void {
        $this->assertSame([(int) $this->studenta->id], $this->listed($this->teachera));
    }

    public function test_all_groups_teacher_lists_everyone(): void {
        $expected = [(int) $this->studenta->id, (int) $this->studentb->id];
        sort($expected);
        $this->assertSame($expected, $this->listed($this->editor));
    }

    public function test_teacher_without_group_lists_nobody(): void {
        $loner = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($loner->id, $this->course->id, 'teacher');
        $this->assertSame([], $this->listed($loner));
    }

    public function test_review_examinee_checks(): void {
        $cansee = fn(\stdClass $viewer, \stdClass $examinee): bool =>
            access::can_see_examinee($this->course, $this->context, (int) $viewer->id, (int) $examinee->id);
        $this->assertTrue($cansee($this->teachera, $this->studenta));
        $this->assertFalse($cansee($this->teachera, $this->studentb));
        $this->assertTrue($cansee($this->editor, $this->studentb));
        // A student of another course is never reviewable from this activity.
        $othercourse = $this->getDataGenerator()->create_course(['summary' => '']);
        $outsider = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($outsider->id, $othercourse->id, 'student');
        $this->assertFalse($cansee($this->editor, $outsider));
    }

    public function test_results_table_renders_without_missing_strings(): void {
        $this->setUser($this->editor);
        $this->getDataGenerator()->get_plugin_generator('mod_mexcbt')->create_score(
            (int) $this->mexcbt->id,
            (int) $this->studenta->id,
            []
        );
        $cm = get_coursemodule_from_id('mexcbt', $this->mexcbt->cmid, 0, false, MUST_EXIST);
        $table = new results_table($this->mexcbt, $cm, $this->course, $this->context, (int) $this->editor->id, true);
        $table->define_baseurl(new \moodle_url('/mod/mexcbt/view.php', ['id' => $cm->id]));
        ob_start();
        $table->out(50, false);
        $html = ob_get_clean();
        $this->assertStringContainsString('Hanako Sato', $html);
        $this->assertStringContainsString('10.00 / 20.00', $html);
        $this->assertStringNotContainsString('[[', $html);
    }
}
