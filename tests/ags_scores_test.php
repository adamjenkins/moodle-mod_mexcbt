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

use mod_mexcbt\local\ags\router;
use mod_mexcbt\local\token_service;
use mod_mexcbt\tests\test_helper;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/mexcbt/tests/fixtures/test_helper.php');
require_once($CFG->libdir . '/gradelib.php');

/**
 * AGS endpoints: scores (UUID to user, enrolment, timestamps, grading policy), line item and results.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(router::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_mexcbt\local\ags\scores::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_mexcbt\local\grade_writer::class)]
final class ags_scores_test extends \advanced_testcase {
    /** @var string Student UUID. */
    private const UUID = 'b331f313-3f8f-11eb-9630-6eb233e8f309';

    /** @var test_helper */
    private test_helper $tool;
    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $mexcbt;
    /** @var \stdClass */
    private \stdClass $student;

    /**
     * Course, activity (grade 100), enrolled identity student.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        test_helper::configure();
        $this->tool = new test_helper();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        $this->mexcbt = $gen->create_module('mexcbt', ['course' => $this->course->id, 'grade' => 100]);
        $this->student = test_helper::create_identity_user($gen, self::UUID);
        $gen->enrol_user($this->student->id, $this->course->id, 'student');
    }

    /**
     * A bearer header for the given scopes.
     *
     * @param string $scope
     * @return string
     */
    private function bearer(string $scope = token_service::SCOPE_SCORE): string {
        $now = time();
        $assertion = $this->tool->sign([
            'iss' => test_helper::CLIENT_ID, 'sub' => test_helper::CLIENT_ID, 'aud' => platform::get_token_url(),
            'iat' => $now, 'exp' => $now + 300, 'jti' => 'j' . random_int(1, PHP_INT_MAX),
        ]);
        [$status, $body] = (new token_service($this->tool->jwt_helper()))->issue([
            'grant_type' => 'client_credentials', 'client_assertion_type' => token_service::ASSERTION_TYPE,
            'client_assertion' => $assertion, 'scope' => $scope,
        ]);
        $this->assertSame(200, $status);
        return 'Bearer ' . $body['access_token'];
    }

    /**
     * POST a score.
     *
     * @param array $score overrides
     * @param string|null $auth
     * @param \stdClass|null $mexcbt
     * @return \mod_mexcbt\local\ags\response
     */
    private function post(array $score, ?string $auth = null, ?\stdClass $mexcbt = null) {
        $mexcbt = $mexcbt ?? $this->mexcbt;
        $body = array_merge([
            'userId' => self::UUID,
            'timestamp' => '2026-10-07T09:00:00.100+09:00',
            'activityProgress' => 'Completed',
            'gradingProgress' => 'FullyGraded',
            'scoreGiven' => 15,
            'scoreMaximum' => 20,
        ], $score);
        return router::handle(
            'POST',
            '/' . $mexcbt->course . '/lineitems/' . $mexcbt->lineitemid . '/scores',
            $auth ?? $this->bearer(),
            json_encode($body),
            'application/vnd.ims.lis.v1.score+json'
        );
    }

    /**
     * The student's gradebook grade.
     *
     * @return float|null
     */
    private function gradebook(): ?float {
        $info = grade_get_grades($this->course->id, 'mod', 'mexcbt', $this->mexcbt->id, $this->student->id);
        $grade = $info->items[0]->grades[$this->student->id]->grade ?? null;
        return $grade === null ? null : (float) $grade;
    }

    public function test_fully_graded_score_written_and_scaled(): void {
        global $DB;
        $sink = $this->redirectEvents();
        $response = $this->post([]);
        $this->assertSame(204, $response->status);
        $this->assertEqualsWithDelta(75.0, $this->gradebook(), 0.001);
        $grade = $DB->get_record('mexcbt_grade', ['mexcbtid' => $this->mexcbt->id, 'userid' => $this->student->id]);
        $this->assertSame('Completed', $grade->activityprogress);
        $this->assertEquals(1, $DB->count_records('mexcbt_score', ['mexcbtid' => $this->mexcbt->id]));
        $events = array_filter($sink->get_events(), fn($e) => $e instanceof event\score_received);
        $this->assertCount(1, $events);
        $this->assertEquals($this->student->id, reset($events)->relateduserid);
    }

    public function test_uuid_resolution_and_enrolment(): void {
        $this->assertSame(400, $this->post(['userId' => '11111111-2222-4333-8444-555555555555'])->status);
        $this->assertSame(400, $this->post(['userId' => 'not-a-uuid'])->status);
        $outsider = test_helper::create_identity_user($this->getDataGenerator(), 'c0ffee00-1111-4222-8333-444455556666');
        $this->assertSame(403, $this->post(['userId' => 'c0ffee00-1111-4222-8333-444455556666'])->status);
        $this->assertNotEmpty($outsider->id);
    }

    public function test_older_or_equal_timestamp_conflicts(): void {
        $this->assertSame(204, $this->post(['timestamp' => '2026-10-07T00:00:00.500Z'])->status);
        $this->assertSame(409, $this->post(['timestamp' => '2026-10-07T00:00:00.500Z', 'scoreGiven' => 1])->status);
        $this->assertSame(409, $this->post(['timestamp' => '2026-10-07T00:00:00.499Z', 'scoreGiven' => 1])->status);
        $this->assertSame(204, $this->post(['timestamp' => '2026-10-07T00:00:00.501Z', 'scoreGiven' => 1])->status);
        $this->assertEqualsWithDelta(5.0, $this->gradebook(), 0.001);
    }

    public function test_highest_policy(): void {
        global $DB;
        $DB->set_field('mexcbt', 'gradepolicy', 'highest', ['id' => $this->mexcbt->id]);
        $this->mexcbt->gradepolicy = 'highest';
        $this->post(['timestamp' => '2026-10-07T00:00:01.000Z', 'scoreGiven' => 18]);
        $this->post(['timestamp' => '2026-10-07T00:00:02.000Z', 'scoreGiven' => 10]);
        $this->assertEqualsWithDelta(90.0, $this->gradebook(), 0.001);
    }

    public function test_latest_policy(): void {
        $this->post(['timestamp' => '2026-10-07T00:00:01.000Z', 'scoreGiven' => 18]);
        $this->post(['timestamp' => '2026-10-07T00:00:02.000Z', 'scoreGiven' => 10]);
        $this->assertEqualsWithDelta(50.0, $this->gradebook(), 0.001);
    }

    public function test_pending_score_not_written(): void {
        $this->post(['gradingProgress' => 'Pending']);
        $this->assertNull($this->gradebook());
    }

    public function test_auth_and_routing(): void {
        $this->assertSame(401, $this->post([], 'Bearer nope')->status);
        $this->assertSame(401, $this->post([], $this->bearer(token_service::SCOPE_RESULT_READONLY))->status);
        $wrongcourse = clone($this->mexcbt);
        $wrongcourse->course = $this->course->id + 1000;
        $this->assertSame(404, $this->post([], null, $wrongcourse)->status);
        $this->assertSame(405, router::handle(
            'DELETE',
            '/' . $this->course->id . '/lineitems/' . $this->mexcbt->lineitemid,
            $this->bearer(),
            '',
            ''
        )->status);
        $this->assertSame(400, $this->post(['activityProgress' => 'Nonsense'])->status);
        $this->assertSame(400, $this->post(['scoreMaximum' => null])->status);
    }

    public function test_lineitem_and_results(): void {
        $this->post([]);
        $base = '/' . $this->course->id . '/lineitems/' . $this->mexcbt->lineitemid;
        $lineitem = router::handle('GET', $base, $this->bearer(token_service::SCOPE_LINEITEM_READONLY), '', '');
        $this->assertSame(200, $lineitem->status);
        $item = json_decode($lineitem->body, true);
        $this->assertEquals(100, $item['scoreMaximum']);
        $this->assertSame($this->mexcbt->resourcelinkid, $item['resourceLinkId']);
        $this->assertStringEndsWith($base, $item['id']);

        $results = router::handle('GET', $base . '/results', $this->bearer(token_service::SCOPE_RESULT_READONLY), '', '');
        $this->assertSame(200, $results->status);
        $rows = json_decode($results->body, true);
        $this->assertCount(1, $rows);
        $this->assertSame(self::UUID, $rows[0]['userId']);
        $this->assertEquals(15, $rows[0]['resultScore']);
    }

    public function test_scores_refused_when_module_disabled(): void {
        global $DB;
        $auth = $this->bearer();
        \core\plugininfo\mod::enable_plugin('mexcbt', 0);
        $response = $this->post([], $auth);
        $this->assertSame(403, $response->status);
        $this->assertFalse($DB->record_exists('mexcbt_grade', ['mexcbtid' => $this->mexcbt->id]));
        $this->assertSame(0, $DB->count_records('mexcbt_score', ['mexcbtid' => $this->mexcbt->id]));
    }
}
