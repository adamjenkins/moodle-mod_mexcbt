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

use mod_mexcbt\local\token_service;
use mod_mexcbt\tests\test_helper;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/mexcbt/tests/fixtures/test_helper.php');

/**
 * AGS token endpoint: client assertion checks, jti replay, scopes (RELATIONS.md section 4.2).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(token_service::class)]
final class token_service_test extends \advanced_testcase {
    /** @var test_helper */
    private test_helper $tool;

    /**
     * Registration and tool key.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        test_helper::configure();
        $this->tool = new test_helper();
    }

    /**
     * A token request.
     *
     * @param array $claims overrides
     * @param string $scope
     * @return array
     */
    private function request(array $claims = [], string $scope = token_service::SCOPE_SCORE): array {
        $now = time();
        $assertion = $this->tool->sign(array_merge([
            'iss' => test_helper::CLIENT_ID,
            'sub' => test_helper::CLIENT_ID,
            'aud' => platform::get_token_url(),
            'iat' => $now,
            'exp' => $now + 300,
            'jti' => 'jti-' . random_int(1, PHP_INT_MAX),
        ], $claims));
        return [
            'grant_type' => 'client_credentials',
            'client_assertion_type' => token_service::ASSERTION_TYPE,
            'client_assertion' => $assertion,
            'scope' => $scope,
        ];
    }

    /**
     * Issue with the stub JWKS.
     *
     * @param array $post
     * @return array
     */
    private function issue(array $post): array {
        return (new token_service($this->tool->jwt_helper()))->issue($post);
    }

    public function test_valid_assertion_issues_token(): void {
        [$status, $body] = $this->issue($this->request());
        $this->assertSame(200, $status);
        $this->assertSame('bearer', $body['token_type']);
        $this->assertSame(3600, $body['expires_in']);
        $this->assertSame(token_service::SCOPE_SCORE, $body['scope']);
        $this->assertTrue(token_service::check_bearer('Bearer ' . $body['access_token'], [token_service::SCOPE_SCORE]));
        $this->assertFalse(token_service::check_bearer(
            'Bearer ' . $body['access_token'],
            [token_service::SCOPE_RESULT_READONLY]
        ));
        $this->assertFalse(token_service::check_bearer('Bearer nonsense', [token_service::SCOPE_SCORE]));
    }

    public function test_jti_replay_rejected(): void {
        $post = $this->request();
        $this->assertSame(200, $this->issue($post)[0]);
        [$status, $body] = $this->issue($post);
        $this->assertSame(401, $status);
        $this->assertSame('invalid_client', $body['error']);
    }

    public function test_wrong_audience_rejected(): void {
        $this->assertSame(401, $this->issue($this->request(['aud' => 'https://other.example/token']))[0]);
    }

    public function test_wrong_issuer_rejected(): void {
        $this->assertSame(401, $this->issue($this->request(['iss' => 'x', 'sub' => 'x']))[0]);
        $this->assertSame(401, $this->issue($this->request(['sub' => 'x']))[0]);
    }

    public function test_expired_assertion_rejected(): void {
        $this->assertSame(401, $this->issue($this->request(['iat' => time() - 1000, 'exp' => time() - 600]))[0]);
    }

    public function test_missing_jti_rejected(): void {
        $post = $this->request();
        $now = time();
        $post['client_assertion'] = $this->tool->sign(['iss' => test_helper::CLIENT_ID, 'sub' => test_helper::CLIENT_ID,
            'aud' => platform::get_token_url(), 'iat' => $now, 'exp' => $now + 300]);
        $this->assertSame(401, $this->issue($post)[0]);
    }

    public function test_bad_grant_and_missing_fields(): void {
        $post = $this->request();
        $post['grant_type'] = 'authorization_code';
        $this->assertSame([400, ['error' => 'unsupported_grant_type']], $this->issue($post));
        $post = $this->request();
        unset($post['client_assertion']);
        $this->assertSame([400, ['error' => 'invalid_request']], $this->issue($post));
    }

    public function test_scopes_are_intersected(): void {
        [$status, $body] = $this->issue($this->request([], token_service::SCOPE_SCORE . ' https://example/other ' .
            token_service::SCOPE_RESULT_READONLY));
        $this->assertSame(200, $status);
        $this->assertSame(token_service::SCOPE_SCORE . ' ' . token_service::SCOPE_RESULT_READONLY, $body['scope']);
        $this->assertSame([400, ['error' => 'invalid_scope']], $this->issue($this->request([], 'https://example/other')));
    }

    public function test_expired_token_rejected(): void {
        global $DB;
        [, $body] = $this->issue($this->request());
        $DB->set_field('mexcbt_token', 'timeexpires', time() - 1, ['tokenhash' => hash('sha256', $body['access_token'])]);
        $this->assertFalse(token_service::check_bearer('Bearer ' . $body['access_token'], [token_service::SCOPE_SCORE]));
    }

    public function test_refused_when_module_disabled(): void {
        global $DB;
        \core\plugininfo\mod::enable_plugin('mexcbt', 0);
        [$status, $body] = $this->issue($this->request());
        $this->assertSame(403, $status);
        $this->assertSame('access_denied', $body['error']);
        $this->assertSame(0, $DB->count_records('mexcbt_token'));
    }
}
