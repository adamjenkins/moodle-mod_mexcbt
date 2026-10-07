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

use mod_mexcbt\local\id_token_builder;
use mod_mexcbt\local\login_request;
use mod_mexcbt\tests\test_helper;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/mexcbt/tests/fixtures/test_helper.php');

/**
 * Login initiation: lti_deployment_id equals the id_token claim (RELATIONS.md sections 2.3, 4.2).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(login_request::class)]
final class login_request_test extends \advanced_testcase {
    public function test_deployment_id_equals_claim(): void {
        global $DB;
        $this->resetAfterTest();
        test_helper::configure();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $mexcbt = $gen->create_module('mexcbt', ['course' => $course->id]);
        $student = test_helper::create_identity_user($gen, '0b2c6e1a-5d7f-4c3e-9a1b-2c3d4e5f6a7b', 'student');
        $gen->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);

        $context = \core\context\module::instance($mexcbt->cmid);
        $deploymentid = \ltisource_eportal\deployment::get_deployment_id((int) $student->id, $context);
        $this->assertSame('S_' . test_helper::SCHOOL_CODE, $deploymentid);

        $request = login_request::create_resource_link($mexcbt, (int) $mexcbt->cmid, (int) $student->id, $deploymentid);
        $params = $request['params'];
        $this->assertSame('https://mexcbt.example/lti/login', $request['url']);
        $this->assertSame(
            ['iss', 'login_hint', 'target_link_uri', 'lti_message_hint', 'lti_deployment_id', 'client_id'],
            array_keys($params)
        );
        $this->assertSame('https://portal.example', $params['iss']);
        $this->assertSame(test_helper::CLIENT_ID, $params['client_id']);
        $this->assertSame($mexcbt->targetlinkuri, $params['target_link_uri']);
        // The login hint is opaque: never the Moodle user id.
        $this->assertNotEquals((string) $student->id, $params['login_hint']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $params['login_hint']);

        $launch = $DB->get_record('mexcbt_launch', ['token' => $params['lti_message_hint']], '*', MUST_EXIST);
        $claims = id_token_builder::build_for_launch($launch, 'n');
        $this->assertSame($params['lti_deployment_id'], $claims['https://purl.imsglobal.org/spec/lti/claim/deployment_id']);
        $this->assertSame($params['target_link_uri'], $claims['https://purl.imsglobal.org/spec/lti/claim/target_link_uri']);
    }

    public function test_review_target_is_review_url(): void {
        $this->resetAfterTest();
        test_helper::configure();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $mexcbt = $gen->create_module('mexcbt', ['course' => $course->id, 'reviewable' => 1,
            'reviewurl' => 'https://cbt.example/review?delivery=1', 'reviewstatuses' => 'Completed']);
        $request = login_request::create_resource_link($mexcbt, (int) $mexcbt->cmid, 2, 'S_X', 3);
        $this->assertSame('https://cbt.example/review?delivery=1', $request['params']['target_link_uri']);
        $this->assertEquals(3, $request['launch']->examineeid);
    }

    public function test_deep_linking_launch_state(): void {
        $this->resetAfterTest();
        test_helper::configure();
        $request = login_request::create_deep_linking(5, 2, 'S_X');
        $this->assertSame('https://lti.mexcbt.mext.go.jp/deep-linking-launch', $request['params']['target_link_uri']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $request['launch']->dldata);
        $this->assertNull($request['launch']->cmid);
        $this->assertGreaterThan(time() + login_request::TTL, (int) $request['launch']->timeexpires);
    }
}
