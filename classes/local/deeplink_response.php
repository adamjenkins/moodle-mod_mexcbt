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

namespace mod_mexcbt\local;

use mod_mexcbt\platform;

/**
 * Verifies a Deep Linking response from MEXCBT and turns its items into mexcbt activities.
 *
 * Unlike mod_lti's lti_convert_from_jwt() in Moodle 5.3 (which checks neither aud, nonce nor
 * deployment_id), every check of 1EdTech Security Framework 1.0 §5.2.2 and Deep Linking 2.0 §4.5 is
 * applied: signature, iss, aud, exp/iat, message type, data, deployment_id and a single-use nonce.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deeplink_response {
    /** @var jwt_helper */
    private jwt_helper $helper;

    /**
     * Constructor.
     *
     * @param jwt_helper|null $helper verifier for MEXCBT-signed JWTs
     */
    public function __construct(?jwt_helper $helper = null) {
        $this->helper = $helper ?? new jwt_helper();
    }

    /**
     * Verify the response JWT.
     *
     * @param string $jwt the JWT form field
     * @param int $userid the user who must own the Deep Linking launch
     * @return array{launch: \stdClass, items: array[], msg: ?string, errormsg: ?string}
     * @throws \moodle_exception error:dlresponse with the failed check in ->a, or a jwt_helper error
     */
    public function process(string $jwt, int $userid): array {
        global $DB;
        $p = platform::CLAIM_PREFIX;

        $payload = json_decode(json_encode($this->helper->decode($jwt)), true);
        if (!is_array($payload)) {
            self::fail('payload');
        }
        if (($payload['iss'] ?? null) !== platform::get_client_id() || platform::get_client_id() === '') {
            self::fail('iss');
        }
        if (!util::audience_contains($payload['aud'] ?? null, platform::get_issuer())) {
            self::fail('aud');
        }
        if (!isset($payload['exp']) || !is_numeric($payload['exp']) || !isset($payload['iat']) || !is_numeric($payload['iat'])) {
            self::fail('exp');
        }
        if (($payload[$p . '/claim/message_type'] ?? null) !== util::MSG_DEEPLINKINGRESPONSE) {
            self::fail('message_type');
        }
        $data = $payload['https://purl.imsglobal.org/spec/lti-dl/claim/data'] ?? null;
        if (!is_string($data) || $data === '') {
            self::fail('data');
        }
        $launch = $DB->get_record('mexcbt_launch', [
            'dldata' => $data,
            'messagetype' => util::MSG_DEEPLINKING,
            'userid' => $userid,
        ]);
        if (!$launch || (int) $launch->timeexpires < time()) {
            self::fail('data');
        }
        if (($payload[$p . '/claim/deployment_id'] ?? null) !== $launch->deploymentid) {
            self::fail('deployment_id');
        }
        $nonce = $payload['nonce'] ?? null;
        if (!is_string($nonce) || $nonce === '' || !util::use_once('dlnonce', $nonce, (int) $payload['exp'])) {
            self::fail('nonce');
        }

        $items = [];
        $raw = $payload['https://purl.imsglobal.org/spec/lti-dl/claim/content_items'] ?? [];
        foreach ((array) $raw as $item) {
            if (is_array($item) && ($item['type'] ?? '') === 'ltiResourceLink') {
                $items[] = $item;
            }
        }
        $msg = $payload['https://purl.imsglobal.org/spec/lti-dl/claim/msg'] ?? null;
        $errormsg = $payload['https://purl.imsglobal.org/spec/lti-dl/claim/errormsg'] ?? null;
        return [
            'launch' => $launch,
            'items' => $items,
            'msg' => is_string($msg) ? $msg : null,
            'errormsg' => is_string($errormsg) ? $errormsg : null,
        ];
    }

    /**
     * Create one mexcbt activity per item in a course section.
     *
     * The caller has checked mod/mexcbt:addinstance and moodle/course:manageactivities.
     *
     * @param \stdClass $course
     * @param int $sectionnum
     * @param array[] $items
     * @return int[] the new course module ids
     */
    public static function create_activities(\stdClass $course, int $sectionnum, array $items): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/modlib.php');
        $moduleid = (int) $DB->get_field('modules', 'id', ['name' => 'mexcbt'], MUST_EXIST);
        $cmids = [];
        foreach ($items as $item) {
            // Refuses when the module is disabled or not allowed in this course ('moduledisable').
            can_add_moduleinfo($course, 'mexcbt', $sectionnum);
            $data = content_item::parse($item);
            $data->modulename = 'mexcbt';
            $data->module = $moduleid;
            $data->section = $sectionnum;
            $data->visible = 1;
            $data->visibleoncoursepage = 1;
            $data->gradepolicy = 'latest';
            $data->completionsubmit = 0;
            $info = add_moduleinfo($data, $course);
            $cmids[] = (int) $info->coursemodule;
        }
        return $cmids;
    }

    /**
     * Throw the verification error.
     *
     * @param string $check
     * @return never
     * @throws \moodle_exception
     */
    private static function fail(string $check): never {
        throw new \moodle_exception('error:dlresponse', 'mod_mexcbt', '', $check);
    }
}
