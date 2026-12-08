<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_mexcbt;

use Firebase\JWT\JWT;

/**
 * Public platform API: MEXCBT registration values and the platform key.
 *
 * A stable API for the sibling plugins of the suite. The key pair is mod_mexcbt's own (separate from
 * mod_lti's); tool_eportal_xapi signs study-log client assertions through sign_client_assertion() so
 * the same key pair serves LTI and study logs, as the standard model requires (V6 p.60-61).
 *
 * Key generation adapts mod_lti_verify_private_key() (mod/lti/upgradelib.php) and get_jwks() adapts
 * \mod_lti\local\ltiopenid\jwks_helper::get_jwks().
 *
 * This class does not check capabilities; callers do.
 *
 * @package    mod_mexcbt
 * @copyright  2019 Damyon Wiese
 * @copyright  2020 Claude Vervoort (Cengage)
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class platform {
    /** @var string LTI claim prefix. */
    public const CLAIM_PREFIX = 'https://purl.imsglobal.org/spec/lti';

    /**
     * The issuer (iss) of id_tokens and study-log client assertions.
     *
     * @return string
     */
    public static function get_issuer(): string {
        global $CFG;
        $issuer = trim((string) get_config('mod_mexcbt', 'issuer'));
        return $issuer !== '' ? $issuer : $CFG->wwwroot;
    }

    /**
     * The 学習eポータル identifier MEXCBT issued to this portal.
     *
     * @return string
     */
    public static function get_portal_id(): string {
        return trim((string) get_config('mod_mexcbt', 'portalid'));
    }

    /**
     * The client id MEXCBT issued to this portal (aud of id_tokens).
     *
     * @return string
     */
    public static function get_client_id(): string {
        return trim((string) get_config('mod_mexcbt', 'clientid'));
    }

    /**
     * Whether the registration has every value a launch needs.
     *
     * @return bool
     */
    public static function is_configured(): bool {
        foreach (['clientid', 'loginurl', 'redirecturis'] as $name) {
            if (trim((string) get_config('mod_mexcbt', $name)) === '') {
                return false;
            }
        }
        return self::has_key();
    }

    /**
     * The allowed redirect_uri values.
     *
     * @return string[]
     */
    public static function get_redirect_uris(): array {
        $lines = preg_split('/\R/', (string) get_config('mod_mexcbt', 'redirecturis'));
        return array_values(array_filter(array_map('trim', $lines), fn($l) => $l !== ''));
    }

    /**
     * Whether a platform key exists.
     *
     * @return bool
     */
    public static function has_key(): bool {
        return !empty(get_config('mod_mexcbt', 'privatekey')) && !empty(get_config('mod_mexcbt', 'kid'));
    }

    /**
     * Generate the RSA 2048 key pair if none exists yet.
     *
     * @return void
     * @throws \moodle_exception when OpenSSL cannot create a key
     */
    public static function ensure_key(): void {
        if (self::has_key()) {
            return;
        }
        $res = openssl_pkey_new([
            'digest_alg' => 'sha256',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $privatekey = '';
        if ($res === false || !openssl_pkey_export($res, $privatekey) || empty($privatekey)) {
            throw new \moodle_exception('error:opensslkey', 'mod_mexcbt');
        }
        set_config('kid', bin2hex(random_bytes(16)), 'mod_mexcbt');
        set_config('privatekey', $privatekey, 'mod_mexcbt');
    }

    /**
     * The private key and its kid.
     *
     * @return array{key: string, kid: string}
     */
    private static function get_private_key(): array {
        self::ensure_key();
        return [
            'key' => (string) get_config('mod_mexcbt', 'privatekey'),
            'kid' => (string) get_config('mod_mexcbt', 'kid'),
        ];
    }

    /**
     * JWKS array as served by certs.php.
     *
     * @return array
     */
    public static function get_jwks(): array {
        $private = self::get_private_key();
        $res = openssl_pkey_get_private($private['key']);
        $details = $res ? openssl_pkey_get_details($res) : false;
        if (!$details || !isset($details['rsa']['e']) || !isset($details['rsa']['n'])) {
            throw new \moodle_exception('error:opensslkey', 'mod_mexcbt');
        }
        return [
            'keys' => [
                [
                    'kty' => 'RSA',
                    'alg' => 'RS256',
                    'kid' => $private['kid'],
                    'use' => 'sig',
                    'e' => self::b64url($details['rsa']['e']),
                    'n' => self::b64url($details['rsa']['n']),
                ],
            ],
        ];
    }

    /**
     * Sign a payload with the platform key (RS256, header kid).
     *
     * @param array $payload
     * @return string the compact JWT
     */
    public static function sign(array $payload): string {
        $private = self::get_private_key();
        return JWT::encode($payload, $private['key'], 'RS256', $private['kid']);
    }

    /**
     * RS256 client assertion for MEXCBT services (V6 p.61, p.64):
     * iss = sub = get_issuer(), aud = $audience, iat, exp = iat + $lifetime, jti = random; header kid.
     *
     * @param string $audience the MEXCBT token endpoint URL
     * @param int $lifetime seconds
     * @return string
     */
    public static function sign_client_assertion(string $audience, int $lifetime = 300): string {
        $now = time();
        $issuer = self::get_issuer();
        return self::sign([
            'iss' => $issuer,
            'sub' => $issuer,
            'aud' => $audience,
            'iat' => $now,
            'exp' => $now + max(1, $lifetime),
            'jti' => bin2hex(random_bytes(16)),
        ]);
    }

    /**
     * URL of this platform's OIDC authorization endpoint.
     *
     * @return string
     */
    public static function get_auth_url(): string {
        return (new \moodle_url('/mod/mexcbt/auth.php'))->out(false);
    }

    /**
     * URL of this platform's JWKS.
     *
     * @return string
     */
    public static function get_jwks_url(): string {
        return (new \moodle_url('/mod/mexcbt/certs.php'))->out(false);
    }

    /**
     * URL of this platform's AGS token endpoint.
     *
     * @return string
     */
    public static function get_token_url(): string {
        return (new \moodle_url('/mod/mexcbt/token.php'))->out(false);
    }

    /**
     * Base URL of the AGS endpoints (ags.php).
     *
     * @return string
     */
    public static function get_ags_base_url(): string {
        return (new \moodle_url('/mod/mexcbt/ags.php'))->out(false);
    }

    /**
     * The AGS line item URL: base/{contextId}/lineitems/{lineItemId} (V6 p.54).
     *
     * @param int $courseid
     * @param string $lineitemid
     * @return string
     */
    public static function get_lineitem_url(int $courseid, string $lineitemid): string {
        return self::get_ags_base_url() . '/' . $courseid . '/lineitems/' . $lineitemid;
    }

    /**
     * Base64url without padding.
     *
     * @param string $data
     * @return string
     */
    private static function b64url(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
