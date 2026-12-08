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

use ltisource_eportal\claim_builder;
use ltisource_eportal\tool_policy;
use mod_mexcbt\platform;

/**
 * Builds the id_token payloads mod_mexcbt sends: test launch (資料5), review launch (資料6) and
 * Deep Linking request (資料7).
 *
 * Claims follow V6 p.52-55 and 資料5-7 (V6 p.143-146). Identity claims (sub, roles) come from
 * \ltisource_eportal\claim_builder with tool_policy::for_mexcbt(); deployment_id is the value stored at
 * login initiation, so the login parameter and the claim always agree.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class id_token_builder {
    /** @var int Lifetime of an id_token in seconds. */
    public const LIFETIME = 300;

    /** @var string AGS score scope. */
    public const SCOPE_SCORE = 'https://purl.imsglobal.org/spec/lti-ags/scope/score';

    /**
     * Build the full payload for a recorded launch.
     *
     * @param \stdClass $launch the mexcbt_launch record
     * @param string $nonce the nonce of the authentication request
     * @return array
     * @throws \moodle_exception
     */
    public static function build_for_launch(\stdClass $launch, string $nonce): array {
        global $DB;
        $course = $DB->get_record('course', ['id' => $launch->courseid], '*', MUST_EXIST);
        $now = time();
        $issuer = platform::get_issuer();
        $clientid = platform::get_client_id();

        if ($launch->messagetype === util::MSG_DEEPLINKING) {
            $context = \core\context\course::instance($course->id);
            $identity = (new claim_builder((int) $launch->userid, $context, true, tool_policy::for_mexcbt()))
                ->get_claims(true);
            return self::deep_linking_claims(
                $identity,
                $issuer,
                $clientid,
                (string) $launch->deploymentid,
                login_request::get_deep_link_url(),
                $course,
                self::get_deep_link_return_url(),
                (string) $launch->dldata,
                $nonce,
                $now
            );
        }

        $cm = get_coursemodule_from_id('mexcbt', $launch->cmid, $course->id, false, MUST_EXIST);
        $mexcbt = $DB->get_record('mexcbt', ['id' => $cm->instance], '*', MUST_EXIST);
        $context = \core\context\module::instance($cm->id);
        $isreview = !empty($launch->examineeid);
        $instructor = $isreview || has_capability('mod/mexcbt:review', $context, (int) $launch->userid);
        $identity = (new claim_builder((int) $launch->userid, $context, $instructor, tool_policy::for_mexcbt()))
            ->get_claims(true);

        $custom = [];
        $target = (string) $mexcbt->targetlinkuri;
        if ($isreview) {
            $target = (string) $mexcbt->reviewurl;
            $stored = json_decode((string) $mexcbt->reviewcustom, true);
            $custom = array_merge(
                is_array($stored) ? $stored : [],
                claim_builder::get_review_custom((int) $launch->examineeid, $context)
            );
        }
        $encoding = (string) (get_config('mod_mexcbt', 'customencoding') ?: 'json');
        return self::resource_link_claims(
            $identity,
            $issuer,
            $clientid,
            (string) $launch->deploymentid,
            $target,
            $course,
            $mexcbt,
            self::encode_custom($custom, $encoding),
            $nonce,
            $now
        );
    }

    /**
     * Payload of a resource link launch (test or review).
     *
     * @param array $identity claim_builder::get_claims() output
     * @param string $issuer
     * @param string $clientid
     * @param string $deploymentid
     * @param string $targetlinkuri
     * @param \stdClass $course
     * @param \stdClass $mexcbt
     * @param array|\stdClass $custom already encoded custom claim
     * @param string $nonce
     * @param int $now
     * @return array
     */
    public static function resource_link_claims(
        array $identity,
        string $issuer,
        string $clientid,
        string $deploymentid,
        string $targetlinkuri,
        \stdClass $course,
        \stdClass $mexcbt,
        $custom,
        string $nonce,
        int $now
    ): array {
        $p = platform::CLAIM_PREFIX;
        $claims = self::common_claims(
            $identity,
            $issuer,
            $clientid,
            $deploymentid,
            $targetlinkuri,
            $course,
            util::MSG_RESOURCELINK,
            $nonce,
            $now
        );
        $claims[$p . '/claim/resource_link'] = [
            'id' => (string) $mexcbt->resourcelinkid,
            'title' => self::plain((string) $mexcbt->name, \core\context\course::instance($course->id)),
        ];
        $claims['https://purl.imsglobal.org/spec/lti-ags/claim/endpoint'] = [
            'scope' => [self::SCOPE_SCORE],
            'lineitem' => platform::get_lineitem_url((int) $course->id, (string) $mexcbt->lineitemid),
        ];
        // Always an object: 資料5's [] is a PHP-serialiser quirk (spec-samples README).
        $claims[$p . '/claim/custom'] = (is_array($custom) && empty($custom)) ? new \stdClass() : (object) $custom;
        return $claims;
    }

    /**
     * Payload of a Deep Linking request (資料7; V6 p.52).
     *
     * @param array $identity
     * @param string $issuer
     * @param string $clientid
     * @param string $deploymentid
     * @param string $targetlinkuri
     * @param \stdClass $course
     * @param string $returnurl
     * @param string $data
     * @param string $nonce
     * @param int $now
     * @return array
     */
    public static function deep_linking_claims(
        array $identity,
        string $issuer,
        string $clientid,
        string $deploymentid,
        string $targetlinkuri,
        \stdClass $course,
        string $returnurl,
        string $data,
        string $nonce,
        int $now
    ): array {
        $claims = self::common_claims(
            $identity,
            $issuer,
            $clientid,
            $deploymentid,
            $targetlinkuri,
            $course,
            util::MSG_DEEPLINKING,
            $nonce,
            $now
        );
        $claims['https://purl.imsglobal.org/spec/lti-dl/claim/deep_linking_settings'] = [
            'deep_link_return_url' => $returnurl,
            'accept_types' => ['ltiResourceLink'],
            'accept_presentation_document_targets' => ['window'],
            'data' => $data,
        ];
        return $claims;
    }

    /**
     * The Deep Linking return URL.
     *
     * @return string
     */
    public static function get_deep_link_return_url(): string {
        return (new \moodle_url('/mod/mexcbt/deeplinkreturn.php'))->out(false);
    }

    /**
     * Encode a custom map per the customencoding setting.
     *
     * 'json' keeps booleans and arrays as in 資料6; 'string' sends LTI-Core string values
     * (booleans as "true"/"false", arrays comma-joined). LTI 1.3 Core §5.4.6 expects strings, while the
     * standard model sample sends JSON values, so which one MEXCBT accepts is still open.
     *
     * @param array $custom
     * @param string $encoding json|string
     * @return array
     */
    public static function encode_custom(array $custom, string $encoding): array {
        if ($encoding !== 'string') {
            return $custom;
        }
        $out = [];
        foreach ($custom as $key => $value) {
            if (is_bool($value)) {
                $out[$key] = $value ? 'true' : 'false';
            } else if (is_array($value)) {
                $out[$key] = implode(',', array_map('strval', $value));
            } else if ($value === null) {
                $out[$key] = '';
            } else {
                $out[$key] = (string) $value;
            }
        }
        return $out;
    }

    /**
     * Claims shared by every message.
     *
     * @param array $identity
     * @param string $issuer
     * @param string $clientid
     * @param string $deploymentid
     * @param string $targetlinkuri
     * @param \stdClass $course
     * @param string $messagetype
     * @param string $nonce
     * @param int $now
     * @return array
     */
    private static function common_claims(
        array $identity,
        string $issuer,
        string $clientid,
        string $deploymentid,
        string $targetlinkuri,
        \stdClass $course,
        string $messagetype,
        string $nonce,
        int $now
    ): array {
        $p = platform::CLAIM_PREFIX;
        $roles = $identity[$p . '/claim/roles'] ?? [];
        return [
            'iss' => $issuer,
            'sub' => (string) ($identity['sub'] ?? ''),
            'aud' => [$clientid],
            'exp' => $now + self::LIFETIME,
            'iat' => $now,
            'nonce' => $nonce,
            $p . '/claim/message_type' => $messagetype,
            $p . '/claim/version' => '1.3.0',
            $p . '/claim/deployment_id' => $deploymentid,
            $p . '/claim/target_link_uri' => $targetlinkuri,
            $p . '/claim/roles' => array_values((array) $roles),
            $p . '/claim/context' => [
                'id' => (string) $course->id,
                'title' => self::plain((string) $course->fullname, \core\context\course::instance($course->id)),
            ],
        ];
    }

    /**
     * A plain-text, filtered string for a claim value.
     *
     * @param string $text
     * @param \context $context
     * @return string
     */
    private static function plain(string $text, \context $context): string {
        return html_entity_decode(format_string($text, true, ['context' => $context]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
