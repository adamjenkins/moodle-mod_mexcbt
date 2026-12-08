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

use mod_mexcbt\local\content_item;
use mod_mexcbt\local\deeplink_response;
use mod_mexcbt\local\login_request;
use mod_mexcbt\tests\test_helper;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/mexcbt/tests/fixtures/test_helper.php');

/**
 * Deep Linking response verification (Deep Linking 2.0 §4.5, 1EdTech Security Framework 1.0 §5.2.2).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(deeplink_response::class)]
final class deeplink_response_test extends \advanced_testcase {
    /** @var test_helper */
    private test_helper $tool;
    /** @var \stdClass */
    private \stdClass $teacher;
    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $launch;

    /**
     * Registration, a course, a teacher and a pending Deep Linking launch.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        test_helper::configure();
        $this->tool = new test_helper();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        $this->teacher = $gen->create_user();
        $gen->enrol_user($this->teacher->id, $this->course->id, 'editingteacher');
        $this->launch = login_request::create_deep_linking(
            (int) $this->course->id,
            (int) $this->teacher->id,
            'S_' . test_helper::SCHOOL_CODE
        )['launch'];
    }

    /**
     * A valid response payload, with overrides.
     *
     * @param array $overrides
     * @return array
     */
    private function payload(array $overrides = []): array {
        $now = time();
        $payload = [
            'iss' => test_helper::CLIENT_ID,
            'aud' => 'https://portal.example',
            'iat' => $now,
            'exp' => $now + 300,
            'nonce' => 'n-' . random_int(1, PHP_INT_MAX),
            'https://purl.imsglobal.org/spec/lti/claim/message_type' => 'LtiDeepLinkingResponse',
            'https://purl.imsglobal.org/spec/lti/claim/version' => '1.3.0',
            'https://purl.imsglobal.org/spec/lti/claim/deployment_id' => 'S_' . test_helper::SCHOOL_CODE,
            'https://purl.imsglobal.org/spec/lti-dl/claim/data' => $this->launch->dldata,
            'https://purl.imsglobal.org/spec/lti-dl/claim/content_items' => [
                [
                    'type' => 'ltiResourceLink',
                    'title' => 'Test 1',
                    'url' => 'https://cbt.example/ltiDeliveryProvider/DeliveryTool/launch1p3?delivery=' .
                        rawurlencode('http://cbt.mock.local/tao.rdf#i0001'),
                    'lineItem' => ['scoreMaximum' => 20],
                    'custom' => [content_item::METADATA_KEY => ['testReview' => null, 'maxAttempts' => 1]],
                ],
                ['type' => 'link', 'url' => 'https://ignored.example'],
            ],
        ];
        return array_merge($payload, $overrides);
    }

    /**
     * Assert that processing fails on a check.
     *
     * @param string $jwt
     * @param string $check
     * @param int|null $userid
     * @return void
     */
    private function assert_rejected(string $jwt, string $check, ?int $userid = null): void {
        try {
            (new deeplink_response($this->tool->jwt_helper()))->process($jwt, $userid ?? (int) $this->teacher->id);
            $this->fail('Expected rejection: ' . $check);
        } catch (\moodle_exception $e) {
            $this->assertSame($check, $e->a, $e->getMessage());
        }
    }

    public function test_valid_response(): void {
        $result = (new deeplink_response($this->tool->jwt_helper()))->process(
            $this->tool->sign($this->payload()),
            (int) $this->teacher->id
        );
        $this->assertEquals($this->launch->id, $result['launch']->id);
        $this->assertCount(1, $result['items']);
        $this->assertSame('Test 1', $result['items'][0]['title']);
    }

    public function test_bad_signature(): void {
        $other = new test_helper();
        $other->kid = $this->tool->kid;
        try {
            (new deeplink_response($this->tool->jwt_helper()))->process($other->sign($this->payload()), (int) $this->teacher->id);
            $this->fail('A JWT signed with another key was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:invalidjwt', $e->errorcode);
        }
    }

    public function test_wrong_aud(): void {
        $this->assert_rejected($this->tool->sign($this->payload(['aud' => 'https://other.example'])), 'aud');
    }

    public function test_wrong_iss(): void {
        $this->assert_rejected($this->tool->sign($this->payload(['iss' => 'someone-else'])), 'iss');
    }

    public function test_replayed_nonce(): void {
        $jwt = $this->tool->sign($this->payload());
        (new deeplink_response($this->tool->jwt_helper()))->process($jwt, (int) $this->teacher->id);
        $this->assert_rejected($jwt, 'nonce');
    }

    public function test_wrong_data(): void {
        $this->assert_rejected($this->tool->sign($this->payload([
            'https://purl.imsglobal.org/spec/lti-dl/claim/data' => 'not-the-token',
        ])), 'data');
    }

    public function test_wrong_deployment(): void {
        $this->assert_rejected($this->tool->sign($this->payload([
            'https://purl.imsglobal.org/spec/lti/claim/deployment_id' => 'S_OTHER',
        ])), 'deployment_id');
    }

    public function test_wrong_message_type(): void {
        $this->assert_rejected($this->tool->sign($this->payload([
            'https://purl.imsglobal.org/spec/lti/claim/message_type' => 'LtiResourceLinkRequest',
        ])), 'message_type');
    }

    public function test_other_user_cannot_use_the_launch(): void {
        $other = $this->getDataGenerator()->create_user();
        $this->assert_rejected($this->tool->sign($this->payload()), 'data', (int) $other->id);
    }

    public function test_create_activities(): void {
        global $DB;
        $this->setAdminUser();
        $result = (new deeplink_response($this->tool->jwt_helper()))->process(
            $this->tool->sign($this->payload()),
            (int) $this->teacher->id
        );
        $cmids = deeplink_response::create_activities($this->course, 0, $result['items']);
        $this->assertCount(1, $cmids);
        $cm = get_coursemodule_from_id('mexcbt', $cmids[0], 0, false, MUST_EXIST);
        $mexcbt = $DB->get_record('mexcbt', ['id' => $cm->instance], '*', MUST_EXIST);
        $this->assertSame('http://cbt.mock.local/tao.rdf#i0001', $mexcbt->deliveryid);
        $this->assertSame(sha1('http://cbt.mock.local/tao.rdf#i0001'), $mexcbt->deliveryidhash);
        $this->assertEquals(20, $mexcbt->grade);
        $this->assertEquals(0, $mexcbt->reviewable);
        $this->assertEquals(1, $mexcbt->maxattempts);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $mexcbt->resourcelinkid);
        $this->assertSame([(int) $mexcbt->id], api::find_by_deliveryid('http://cbt.mock.local/tao.rdf#i0001'));
    }

    public function test_create_activities_refused_when_module_disabled(): void {
        global $DB;
        $this->setAdminUser();
        $result = (new deeplink_response($this->tool->jwt_helper()))->process(
            $this->tool->sign($this->payload()),
            (int) $this->teacher->id
        );
        \core\plugininfo\mod::enable_plugin('mexcbt', 0);
        try {
            deeplink_response::create_activities($this->course, 0, $result['items']);
            $this->fail('Activities were created while the module is disabled');
        } catch (\moodle_exception $e) {
            $this->assertSame('moduledisable', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records('mexcbt', ['course' => $this->course->id]));
    }
}
