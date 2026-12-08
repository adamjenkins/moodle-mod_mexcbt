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

use mod_mexcbt\local\auth_request;
use mod_mexcbt\local\login_request;
use mod_mexcbt\tests\test_helper;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/mexcbt/tests/fixtures/test_helper.php');

/**
 * OIDC authorization endpoint launch-state checks: owner, expiry, login_hint and single use.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(auth_request::class)]
final class auth_request_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $teacher;
    /** @var \stdClass */
    private \stdClass $launch;

    /**
     * Registration, a course, a teacher and a pending launch.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        test_helper::configure();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $this->teacher = $gen->create_user();
        $gen->enrol_user($this->teacher->id, $course->id, 'editingteacher');
        $this->launch = login_request::create_deep_linking(
            (int) $course->id,
            (int) $this->teacher->id,
            'S_' . test_helper::SCHOOL_CODE
        )['launch'];
    }

    public function test_owner_with_matching_hints_finds_the_launch(): void {
        $found = auth_request::find_launch($this->launch->token, $this->launch->loginhint, (int) $this->teacher->id);
        $this->assertNotNull($found);
        $this->assertEquals($this->launch->id, $found->id);
    }

    public function test_other_user_is_refused(): void {
        $other = $this->getDataGenerator()->create_user();
        $this->assertNull(auth_request::find_launch($this->launch->token, $this->launch->loginhint, (int) $other->id));
    }

    public function test_wrong_login_hint_is_refused(): void {
        $this->assertNull(auth_request::find_launch($this->launch->token, 'wronghint', (int) $this->teacher->id));
        $this->assertNull(auth_request::find_launch($this->launch->token, '', (int) $this->teacher->id));
    }

    public function test_expired_launch_is_refused(): void {
        $later = (int) $this->launch->timeexpires + 1;
        $this->assertNull(auth_request::find_launch(
            $this->launch->token,
            $this->launch->loginhint,
            (int) $this->teacher->id,
            $later
        ));
    }

    public function test_replay_is_refused(): void {
        $found = auth_request::find_launch($this->launch->token, $this->launch->loginhint, (int) $this->teacher->id);
        $this->assertTrue(auth_request::claim($found, 'nonce-1'));
        // A second claim of the same row loses, and the used launch can no longer be found.
        $this->assertFalse(auth_request::claim($found, 'nonce-2'));
        $this->assertNull(auth_request::find_launch($this->launch->token, $this->launch->loginhint, (int) $this->teacher->id));
    }
}
