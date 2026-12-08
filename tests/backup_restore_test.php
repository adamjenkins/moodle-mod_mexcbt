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
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/backup/moodle2/backup_stepslib.php');
require_once($CFG->dirroot . '/backup/moodle2/restore_stepslib.php');
require_once($CFG->dirroot . '/mod/mexcbt/backup/moodle2/backup_mexcbt_stepslib.php');
require_once($CFG->dirroot . '/mod/mexcbt/backup/moodle2/restore_mexcbt_stepslib.php');

/**
 * Backup and restore: ids regenerated, metadata and (with user data) results kept.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_mexcbt_activity_structure_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_mexcbt_activity_structure_step::class)]
final class backup_restore_test extends \advanced_testcase {
    public function test_backup_restore_regenerates_ids(): void {
        global $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $mexcbt = $gen->create_module('mexcbt', [
            'course' => $course->id,
            'reviewable' => 1,
            'reviewurl' => 'https://cbt.example/review',
            'reviewstatuses' => 'Completed',
            'academicstandardcodes' => json_encode(['8260263111100000']),
            'timeopen' => 1790000000,
        ]);
        $student = $gen->create_user();
        $gen->enrol_user($student->id, $course->id, 'student');
        $gen->get_plugin_generator('mod_mexcbt')->create_score((int) $mexcbt->id, (int) $student->id, []);
        $original = $DB->get_record('mexcbt', ['id' => $mexcbt->id]);

        // Back up the course with user data.
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        // Restore into a new course.
        $newcourseid = \restore_dbops::create_new_course('Restored', 'R1', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restored = $DB->get_record('mexcbt', ['course' => $newcourseid], '*', MUST_EXIST);
        $this->assertNotSame($original->resourcelinkid, $restored->resourcelinkid);
        $this->assertNotSame($original->lineitemid, $restored->lineitemid);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $restored->resourcelinkid);
        $this->assertSame($original->targetlinkuri, $restored->targetlinkuri);
        $this->assertSame($original->deliveryid, $restored->deliveryid);
        $this->assertSame($original->deliveryidhash, $restored->deliveryidhash);
        $this->assertSame($original->academicstandardcodes, $restored->academicstandardcodes);
        $this->assertSame($original->reviewstatuses, $restored->reviewstatuses);
        $this->assertEquals(1, $restored->reviewable);
        $this->assertTrue($DB->record_exists('mexcbt_grade', ['mexcbtid' => $restored->id, 'userid' => $student->id]));
        $this->assertEquals(1, $DB->count_records('mexcbt_score', ['mexcbtid' => $restored->id]));
        // Both copies are found by the study-log join key.
        $this->assertCount(2, api::find_by_deliveryid($original->deliveryid));
    }

    public function test_duplicate_regenerates_ids(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $mexcbt = $gen->create_module('mexcbt', ['course' => $course->id]);
        $cm = get_coursemodule_from_id('mexcbt', $mexcbt->cmid, 0, false, MUST_EXIST);
        $newcm = \core_courseformat\formatactions::cm($course->id)->duplicate($cm->id);
        $this->assertNotEmpty($newcm);
        $copies = $DB->get_records('mexcbt', ['course' => $course->id], 'id ASC');
        $this->assertCount(2, $copies);
        [$a, $b] = array_values($copies);
        $this->assertNotSame($a->resourcelinkid, $b->resourcelinkid);
        $this->assertNotSame($a->lineitemid, $b->lineitemid);
    }

    public function test_restore_sanitises_tampered_backup(): void {
        global $CFG, $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $mexcbt = $gen->create_module('mexcbt', [
            'course' => $course->id,
            'reviewable' => 1,
            'reviewurl' => 'https://cbt.example/review',
            'reviewstatuses' => 'Completed',
            'reviewcustom' => '{"custom_show_score":true}',
        ]);
        $student = $gen->create_user();
        $gen->enrol_user($student->id, $course->id, 'student');
        $gen->get_plugin_generator('mod_mexcbt')->create_score((int) $mexcbt->id, (int) $student->id, []);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        // Tamper with the activity XML as a crafted .mbz could.
        $files = glob($CFG->backuptempdir . '/' . $backupid . '/activities/mexcbt_*/mexcbt.xml');
        $this->assertCount(1, $files);
        $dom = new \DOMDocument();
        $this->assertTrue($dom->load($files[0]));
        $xpath = new \DOMXPath($dom);
        $tamper = [
            '/activity/mexcbt/targetlinkuri' => 'javascript:alert(1)',
            '/activity/mexcbt/deliveryid' => 'spoofed-delivery',
            '/activity/mexcbt/deliveryidhash' => sha1('spoofed-delivery'),
            '/activity/mexcbt/reviewurl' => 'file:///etc/passwd',
            '/activity/mexcbt/reviewcustom' => '"not an object"',
            '/activity/mexcbt/grade' => '-5',
            '/activity/mexcbt/gradepolicy' => 'bogus',
            '/activity/mexcbt/grades/grade/activityprogress' => 'Hacked',
            '/activity/mexcbt/scores/score/gradingprogress' => 'Hacked',
        ];
        foreach ($tamper as $path => $value) {
            $nodes = $xpath->query($path);
            $this->assertGreaterThan(0, $nodes->length, $path);
            foreach ($nodes as $node) {
                $node->textContent = $value;
            }
        }
        $this->assertNotFalse($dom->save($files[0]));

        $newcourseid = \restore_dbops::create_new_course('Restored', 'R2', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restored = $DB->get_record('mexcbt', ['course' => $newcourseid], '*', MUST_EXIST);
        // A launch URL that is not http(s) is dropped, and the delivery id follows the URL, not the backup.
        $this->assertSame('', $restored->targetlinkuri);
        $this->assertNull($restored->deliveryid);
        $this->assertNull($restored->deliveryidhash);
        // A review URL that is not http(s) turns the review off.
        $this->assertEquals(0, $restored->reviewable);
        $this->assertNull($restored->reviewurl);
        $this->assertNull($restored->reviewcustom);
        // Grade and policy are normalised as on add and update.
        $this->assertEquals(100, $restored->grade);
        $this->assertSame('latest', $restored->gradepolicy);
        // Results with unknown progress values are skipped.
        $this->assertFalse($DB->record_exists('mexcbt_grade', ['mexcbtid' => $restored->id]));
        $this->assertSame(0, $DB->count_records('mexcbt_score', ['mexcbtid' => $restored->id]));
    }
}
