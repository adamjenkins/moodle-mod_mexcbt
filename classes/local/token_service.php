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
 * OAuth 2.0 client-credentials token endpoint for MEXCBT's AGS calls (RFC 7523 client assertion).
 *
 * Adapts the request checks of mod/lti/token.php, but verifies the assertion against MEXCBT's JWKS
 * (setting tooljwksurl) instead of an lti_types row, and adds aud, exp and jti replay checks
 * (RFC 7523 §3; 1EdTech Security Framework 1.0 §4.1.1).
 *
 * @package    mod_mexcbt
 * @copyright  1999 onwards Martin Dougiamas  {@link http://moodle.com}
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class token_service {
    /** @var string Score scope. */
    public const SCOPE_SCORE = 'https://purl.imsglobal.org/spec/lti-ags/scope/score';
    /** @var string Read-only line item scope. */
    public const SCOPE_LINEITEM_READONLY = 'https://purl.imsglobal.org/spec/lti-ags/scope/lineitem.readonly';
    /** @var string Read-only result scope. */
    public const SCOPE_RESULT_READONLY = 'https://purl.imsglobal.org/spec/lti-ags/scope/result.readonly';
    /** @var string[] Scopes this platform grants. */
    public const SCOPES = [self::SCOPE_SCORE, self::SCOPE_LINEITEM_READONLY, self::SCOPE_RESULT_READONLY];
    /** @var int Token lifetime in seconds. */
    public const LIFETIME = 3600;
    /** @var string The only accepted assertion type. */
    public const ASSERTION_TYPE = 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer';

    /** @var jwt_helper */
    private jwt_helper $helper;

    /**
     * Constructor.
     *
     * @param jwt_helper|null $helper
     */
    public function __construct(?jwt_helper $helper = null) {
        $this->helper = $helper ?? new jwt_helper();
    }

    /**
     * Handle a token request.
     *
     * @param array $post the form fields
     * @return array{0: int, 1: array} HTTP status and JSON body
     */
    public function issue(array $post): array {
        global $DB;
        if (!access::is_enabled()) {
            return [403, ['error' => 'access_denied']];
        }
        $assertion = (string) ($post['client_assertion'] ?? '');
        $type = (string) ($post['client_assertion_type'] ?? '');
        $grant = (string) ($post['grant_type'] ?? '');
        $scope = trim((string) ($post['scope'] ?? ''));
        if ($assertion === '' || $type === '' || $grant === '' || $scope === '') {
            return [400, ['error' => 'invalid_request']];
        }
        if ($grant !== 'client_credentials' || $type !== self::ASSERTION_TYPE) {
            return [400, ['error' => 'unsupported_grant_type']];
        }
        $clientid = platform::get_client_id();
        $peek = jwt_helper::peek_payload($assertion);
        if ($clientid === '' || !$peek || ($peek['iss'] ?? null) !== $clientid || ($peek['sub'] ?? null) !== $clientid) {
            return [401, ['error' => 'invalid_client']];
        }
        try {
            $claims = json_decode(json_encode($this->helper->decode($assertion)), true);
        } catch (\moodle_exception $e) {
            if ($e->errorcode === 'error:mexcbtunavailable') {
                return [503, ['error' => 'temporarily_unavailable']];
            }
            return [401, ['error' => 'invalid_client']];
        }
        if (!util::audience_contains($claims['aud'] ?? null, platform::get_token_url())) {
            return [401, ['error' => 'invalid_client']];
        }
        if (empty($claims['exp']) || !is_numeric($claims['exp'])) {
            return [401, ['error' => 'invalid_client']];
        }
        $jti = $claims['jti'] ?? null;
        if (!is_string($jti) || $jti === '' || !util::use_once('jti', $clientid . '|' . $jti, (int) $claims['exp'])) {
            return [401, ['error' => 'invalid_client']];
        }

        $requested = array_values(array_filter(preg_split('/\s+/', $scope)));
        $granted = array_values(array_intersect($requested, self::SCOPES));
        if (!$granted) {
            return [400, ['error' => 'invalid_scope']];
        }

        $token = util::random_token();
        $now = time();
        $DB->insert_record('mexcbt_token', (object) [
            'tokenhash' => hash('sha256', $token),
            'scope' => implode(' ', $granted),
            'timeexpires' => $now + self::LIFETIME,
            'timecreated' => $now,
            'lastaccess' => 0,
        ]);
        return [200, [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => self::LIFETIME,
            'scope' => implode(' ', $granted),
        ]];
    }

    /**
     * Check an Authorization header for a valid, unexpired token carrying one of the scopes.
     *
     * @param string $authorization the header value
     * @param string[] $scopes any of these is enough
     * @return bool
     */
    public static function check_bearer(string $authorization, array $scopes): bool {
        global $DB;
        if (!preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $m)) {
            return false;
        }
        $record = $DB->get_record('mexcbt_token', ['tokenhash' => hash('sha256', $m[1])]);
        if (!$record || (int) $record->timeexpires < time()) {
            return false;
        }
        $granted = preg_split('/\s+/', (string) $record->scope);
        if (!array_intersect($scopes, $granted)) {
            return false;
        }
        $DB->set_field('mexcbt_token', 'lastaccess', time(), ['id' => $record->id]);
        return true;
    }

    /**
     * The Authorization request header, from whichever server variable carries it.
     *
     * @return string
     */
    public static function get_authorization_header(): string {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
            if (!empty($_SERVER[$key])) {
                return (string) $_SERVER[$key];
            }
        }
        if (function_exists('getallheaders')) {
            foreach ((array) getallheaders() as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    return (string) $value;
                }
            }
        }
        return '';
    }
}
