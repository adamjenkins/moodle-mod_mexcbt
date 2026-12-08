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
 * Builds the OIDC third-party login initiation sent to MEXCBT, and records the launch state.
 *
 * Unlike mod_lti (lti_build_login_request() hard-codes lti_deployment_id = type id), the
 * lti_deployment_id sent here is the same value the id_token claim will carry (LTI 1.3 Core §4.1.2:
 * lti_deployment_id, when sent, equals the deployment_id claim of the coming launch).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class login_request {
    /** @var int Seconds a resource link launch state stays valid. */
    public const TTL = 600;

    /** @var int Seconds a Deep Linking launch state stays valid (the teacher browses MEXCBT meanwhile). */
    public const DL_TTL = 3600;

    /**
     * Record a resource link launch (test or review) and build the login initiation.
     *
     * @param \stdClass $mexcbt the activity record
     * @param int $cmid
     * @param int $userid the launching user
     * @param string $deploymentid resolved deployment_id
     * @param int|null $examineeid the examinee for a review launch, null for a test launch
     * @return array{url: string, params: array, launch: \stdClass}
     */
    public static function create_resource_link(
        \stdClass $mexcbt,
        int $cmid,
        int $userid,
        string $deploymentid,
        ?int $examineeid = null
    ): array {
        $launch = self::insert_launch([
            'userid' => $userid,
            'courseid' => (int) $mexcbt->course,
            'cmid' => $cmid,
            'messagetype' => util::MSG_RESOURCELINK,
            'examineeid' => $examineeid,
            'deploymentid' => $deploymentid,
            'dldata' => null,
            'timeexpires' => time() + self::TTL,
        ]);
        $target = $examineeid ? (string) $mexcbt->reviewurl : (string) $mexcbt->targetlinkuri;
        return self::result($launch, $target);
    }

    /**
     * Record a Deep Linking launch and build the login initiation.
     *
     * @param int $courseid
     * @param int $userid
     * @param string $deploymentid
     * @return array{url: string, params: array, launch: \stdClass}
     */
    public static function create_deep_linking(int $courseid, int $userid, string $deploymentid): array {
        $launch = self::insert_launch([
            'userid' => $userid,
            'courseid' => $courseid,
            'cmid' => null,
            'messagetype' => util::MSG_DEEPLINKING,
            'examineeid' => null,
            'deploymentid' => $deploymentid,
            'dldata' => util::random_token(),
            'timeexpires' => time() + self::DL_TTL,
        ]);
        return self::result($launch, self::get_deep_link_url());
    }

    /**
     * The target_link_uri for Deep Linking requests (setting deeplinkurl).
     *
     * @return string
     */
    public static function get_deep_link_url(): string {
        return trim((string) get_config('mod_mexcbt', 'deeplinkurl'));
    }

    /**
     * The login initiation parameters (1EdTech Security Framework 1.0 §5.1.1, LTI 1.3 Core §4.1).
     *
     * @param \stdClass $launch the mexcbt_launch record
     * @param string $targetlinkuri
     * @return array
     */
    public static function build_params(\stdClass $launch, string $targetlinkuri): array {
        return [
            'iss' => platform::get_issuer(),
            'login_hint' => $launch->loginhint,
            'target_link_uri' => $targetlinkuri,
            'lti_message_hint' => $launch->token,
            'lti_deployment_id' => $launch->deploymentid,
            'client_id' => platform::get_client_id(),
        ];
    }

    /**
     * Insert a launch row with fresh random token and login hint.
     *
     * @param array $fields
     * @return \stdClass
     */
    private static function insert_launch(array $fields): \stdClass {
        global $DB;
        $launch = (object) array_merge($fields, [
            'token' => util::random_token(),
            'loginhint' => util::random_token(),
            'nonce' => null,
        ]);
        $launch->id = $DB->insert_record('mexcbt_launch', $launch);
        return $launch;
    }

    /**
     * Assemble the result array.
     *
     * @param \stdClass $launch
     * @param string $target
     * @return array
     */
    private static function result(\stdClass $launch, string $target): array {
        return [
            'url' => trim((string) get_config('mod_mexcbt', 'loginurl')),
            'params' => self::build_params($launch, $target),
            'launch' => $launch,
        ];
    }
}
