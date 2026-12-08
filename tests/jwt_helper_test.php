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

use mod_mexcbt\local\jwt_helper;
use mod_mexcbt\tests\test_helper;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/mexcbt/tests/fixtures/test_helper.php');

/**
 * JWT verification against MEXCBT's key set: forged JWTs must not make the site fetch the key set again
 * and again (an unauthenticated request flood would otherwise become a flood of outbound requests).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(jwt_helper::class)]
final class jwt_helper_test extends \advanced_testcase {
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
     * A short-lived payload.
     *
     * @return array
     */
    private function payload(): array {
        $now = time();
        return ['iss' => test_helper::CLIENT_ID, 'iat' => $now, 'exp' => $now + 300];
    }

    /**
     * Decode and expect error:invalidjwt.
     *
     * @param jwt_helper $helper
     * @param string $jwt
     * @return void
     */
    private function assert_invalid(jwt_helper $helper, string $jwt): void {
        try {
            $helper->decode($jwt);
            $this->fail('A forged JWT was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:invalidjwt', $e->errorcode);
        }
    }

    public function test_valid_jwt_is_verified_with_one_fetch(): void {
        $helper = $this->tool->jwt_helper();
        $this->assertSame(test_helper::CLIENT_ID, $helper->decode($this->tool->sign($this->payload()))->iss);
        $this->assertSame(test_helper::CLIENT_ID, $helper->decode($this->tool->sign($this->payload()))->iss);
        $this->assertSame(1, $helper->fetches);
    }

    public function test_known_kid_with_bad_signature_does_not_refetch(): void {
        $helper = $this->tool->jwt_helper();
        $helper->decode($this->tool->sign($this->payload()));
        $this->assertSame(1, $helper->fetches);

        $forger = new test_helper();
        $forger->kid = $this->tool->kid;
        for ($i = 0; $i < 3; $i++) {
            $this->assert_invalid($helper, $forger->sign($this->payload()));
        }
        $this->assertSame(1, $helper->fetches);
    }

    public function test_unknown_kid_refetch_is_rate_limited(): void {
        $helper = $this->tool->jwt_helper();
        $helper->decode($this->tool->sign($this->payload()));
        $this->assertSame(1, $helper->fetches);

        $forger = new test_helper();
        $forger->kid = 'unknown-key-id';
        for ($i = 0; $i < 3; $i++) {
            $this->assert_invalid($helper, $forger->sign($this->payload()));
        }
        // The cached set is refreshed at most once a minute, however many forged JWTs arrive.
        $this->assertLessThanOrEqual(2, $helper->fetches);
    }
}
