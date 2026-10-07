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
 * id_token payloads compared with 資料5/6/7 key by key (RELATIONS.md section 4.3).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(id_token_builder::class)]
final class id_token_builder_test extends \advanced_testcase {
    /** @var string Student UUID (資料5 sub). */
    private const STUDENT_UUID = 'b331f313-3f8f-11eb-9630-6eb233e8f309';
    /** @var string Teacher UUID (資料6 sub). */
    private const TEACHER_UUID = 'afa038a9-4717-11eb-ba87-6b492f12c9ba';
    /** @var string Claim prefix. */
    private const P = 'https://purl.imsglobal.org/spec/lti';

    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $mexcbt;
    /** @var \stdClass */
    private \stdClass $student;
    /** @var \stdClass */
    private \stdClass $teacher;

    /**
     * Course, activity and two identity users.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        test_helper::configure();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['fullname' => '6 年 1 組 MEXCBT 練習用']);
        $this->mexcbt = $gen->create_module('mexcbt', [
            'course' => $this->course->id,
            'name' => '全国学力・学習状況調査 令和２年 小６ 算数 大問１',
            'reviewable' => 1,
            'reviewurl' => 'https://cbt.mexcbt.mext.go.jp/ltiTestReview/ReviewTool/launch1p3?delivery=x',
            'reviewstatuses' => 'Submitted,Completed',
            'reviewcustom' => json_encode(['custom_show_score' => true, 'custom_show_correct' => true]),
        ]);
        $this->student = test_helper::create_identity_user($gen, self::STUDENT_UUID, 'student');
        $this->teacher = test_helper::create_identity_user($gen, self::TEACHER_UUID, 'teacher');
        $gen->enrol_user($this->student->id, $this->course->id, 'student');
        $gen->enrol_user($this->teacher->id, $this->course->id, 'editingteacher');
    }

    /**
     * Load a 資料 fixture.
     *
     * @param string $name
     * @return array
     */
    private function fixture(string $name): array {
        global $CFG;
        return json_decode(file_get_contents($CFG->dirroot . '/mod/mexcbt/tests/fixtures/' . $name), true);
    }

    /**
     * Fixture keys, with the 資料6 "resource link" typo normalised.
     *
     * @param array $fixture
     * @return string[]
     */
    private function keys(array $fixture): array {
        $keys = array_keys($fixture);
        $keys = array_map(fn($k) => $k === self::P . '/claim/resource link' ? self::P . '/claim/resource_link' : $k, $keys);
        sort($keys);
        return $keys;
    }

    /**
     * Build a resource link payload for a user.
     *
     * @param \stdClass $user
     * @param int|null $examineeid
     * @return array
     */
    private function build_resource_link(\stdClass $user, ?int $examineeid = null): array {
        $this->setUser($user);
        $request = login_request::create_resource_link(
            $this->mexcbt,
            (int) $this->mexcbt->cmid,
            (int) $user->id,
            'S_' . test_helper::SCHOOL_CODE,
            $examineeid
        );
        return id_token_builder::build_for_launch($request['launch'], 'nonce-1');
    }

    public function test_test_launch_matches_appendix5(): void {
        $claims = $this->build_resource_link($this->student);
        $fixture = $this->fixture('v6-appx5_p143_mexcbt-launch_id-token-payload.json');
        $actual = array_keys($claims);
        sort($actual);
        $this->assertSame($this->keys($fixture), $actual);

        $this->assertSame(self::STUDENT_UUID, $claims['sub']);
        $this->assertSame(['MDAwMDAx'], $claims['aud']);
        $this->assertSame('nonce-1', $claims['nonce']);
        $this->assertSame(300, $claims['exp'] - $claims['iat']);
        $this->assertSame('LtiResourceLinkRequest', $claims[self::P . '/claim/message_type']);
        $this->assertSame('1.3.0', $claims[self::P . '/claim/version']);
        $this->assertSame('S_' . test_helper::SCHOOL_CODE, $claims[self::P . '/claim/deployment_id']);
        $this->assertSame($this->mexcbt->targetlinkuri, $claims[self::P . '/claim/target_link_uri']);
        $this->assertEqualsCanonicalizing($fixture[self::P . '/claim/roles'], $claims[self::P . '/claim/roles']);
        $this->assertSame((string) $this->course->id, $claims[self::P . '/claim/context']['id']);
        $this->assertSame('6 年 1 組 MEXCBT 練習用', $claims[self::P . '/claim/context']['title']);
        $this->assertSame($this->mexcbt->resourcelinkid, $claims[self::P . '/claim/resource_link']['id']);
        $ags = $claims['https://purl.imsglobal.org/spec/lti-ags/claim/endpoint'];
        $this->assertSame(['https://purl.imsglobal.org/spec/lti-ags/scope/score'], $ags['scope']);
        $this->assertSame(platform::get_lineitem_url((int) $this->course->id, $this->mexcbt->lineitemid), $ags['lineitem']);
        $this->assertMatchesRegularExpression('#/mod/mexcbt/ags\.php/\d+/lineitems/[0-9a-f-]{36}$#', $ags['lineitem']);
        // Custom is an object ({}), not 資料5's [].
        $this->assertInstanceOf(\stdClass::class, $claims[self::P . '/claim/custom']);
        $this->assertStringContainsString('"https:\/\/purl.imsglobal.org\/spec\/lti\/claim\/custom":{}', json_encode($claims));
    }

    public function test_review_launch_matches_appendix6(): void {
        $test = $this->build_resource_link($this->student);
        $claims = $this->build_resource_link($this->teacher, (int) $this->student->id);
        $fixture = $this->fixture('v6-appx6_p144-145_mexcbt-review_id-token-payload.json');
        $actual = array_keys($claims);
        sort($actual);
        $this->assertSame($this->keys($fixture), $actual);

        $this->assertSame(self::TEACHER_UUID, $claims['sub']);
        $this->assertEqualsCanonicalizing($fixture[self::P . '/claim/roles'], $claims[self::P . '/claim/roles']);
        $this->assertSame($this->mexcbt->reviewurl, $claims[self::P . '/claim/target_link_uri']);
        // The same lineitem as the test launch [SPEC AGS-2].
        $key = 'https://purl.imsglobal.org/spec/lti-ags/claim/endpoint';
        $this->assertSame($test[$key]['lineitem'], $claims[$key]['lineitem']);
        $custom = (array) $claims[self::P . '/claim/custom'];
        $this->assertSame(self::STUDENT_UUID, $custom['for_user_id']);
        $this->assertEqualsCanonicalizing($fixture[self::P . '/claim/custom']['for_roles'], $custom['for_roles']);
        $this->assertTrue($custom['custom_show_score']);
        $this->assertTrue($custom['custom_show_correct']);
        $this->assertArrayNotHasKey(self::P . '/claim/for_user', $claims);
    }

    public function test_review_custom_string_encoding(): void {
        set_config('customencoding', 'string', 'mod_mexcbt');
        $claims = $this->build_resource_link($this->teacher, (int) $this->student->id);
        $custom = (array) $claims[self::P . '/claim/custom'];
        $this->assertSame('true', $custom['custom_show_score']);
        $this->assertIsString($custom['for_roles']);
        $this->assertSame(self::STUDENT_UUID, $custom['for_user_id']);
    }

    public function test_deep_linking_request_matches_appendix7(): void {
        $this->setUser($this->teacher);
        $request = login_request::create_deep_linking(
            (int) $this->course->id,
            (int) $this->teacher->id,
            'S_' . test_helper::SCHOOL_CODE
        );
        $claims = id_token_builder::build_for_launch($request['launch'], 'nonce-dl');
        $fixture = $this->fixture('v6-appx7_p146_mexcbt-deeplinking-request_id-token-payload.json');
        $actual = array_keys($claims);
        sort($actual);
        $this->assertSame($this->keys($fixture), $actual);

        $this->assertSame('LtiDeepLinkingRequest', $claims[self::P . '/claim/message_type']);
        $this->assertSame('https://lti.mexcbt.mext.go.jp/deep-linking-launch', $claims[self::P . '/claim/target_link_uri']);
        $this->assertEqualsCanonicalizing($fixture[self::P . '/claim/roles'], $claims[self::P . '/claim/roles']);
        $settings = $claims['https://purl.imsglobal.org/spec/lti-dl/claim/deep_linking_settings'];
        $this->assertSame(['ltiResourceLink'], $settings['accept_types']);
        $this->assertSame(['window'], $settings['accept_presentation_document_targets']);
        $this->assertSame($request['launch']->dldata, $settings['data']);
        $this->assertStringEndsWith('/mod/mexcbt/deeplinkreturn.php', $settings['deep_link_return_url']);
        $this->assertArrayNotHasKey(self::P . '/claim/resource_link', $claims);
        $this->assertArrayNotHasKey('https://purl.imsglobal.org/spec/lti-ags/claim/endpoint', $claims);
    }

    public function test_signed_token_verifies_with_jwks(): void {
        $claims = $this->build_resource_link($this->student);
        $jwt = platform::sign($claims);
        $keys = \Firebase\JWT\JWK::parseKeySet(platform::get_jwks());
        $decoded = \Firebase\JWT\JWT::decode($jwt, $keys);
        $this->assertSame(self::STUDENT_UUID, $decoded->sub);
    }
}
