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

namespace mod_mexcbt\local;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;

/**
 * Verifies JWTs signed by MEXCBT against its JWKS (setting tooljwksurl), with a cached key set.
 *
 * Adapts lti_verify_with_keyset() (mod/lti/locallib.php), with one difference: the key set is fetched
 * again only when the JWT names a key id (kid) the cached set does not contain, and at most once per
 * REFETCH_INTERVAL seconds. A JWT whose kid is known but whose signature fails is refused without any
 * outbound request, so a flood of forged assertions cannot become a flood of requests to MEXCBT.
 * Uses the core-bundled Firebase php-jwt library.
 *
 * @package    mod_mexcbt
 * @copyright  2009 Marc Alier, Jordi Piguillem, Nikolas Galanis
 * @copyright  2009 Universitat Politecnica de Catalunya http://www.upc.edu
 * @copyright  2015 Vital Source Technologies http://vitalsource.com
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class jwt_helper {
    /** @var int Allowed clock skew in seconds. */
    public const LEEWAY = 60;

    /** @var int Minimum seconds between two fetches of the key set. */
    public const REFETCH_INTERVAL = 60;

    /** @var string */
    protected string $jwksurl;

    /**
     * Constructor.
     *
     * @param string|null $jwksurl null = the tooljwksurl setting
     */
    public function __construct(?string $jwksurl = null) {
        $this->jwksurl = $jwksurl ?? trim((string) get_config('mod_mexcbt', 'tooljwksurl'));
    }

    /**
     * Decode and verify a tool-signed JWT (signature, exp, nbf, iat).
     *
     * @param string $jwt
     * @return \stdClass the payload
     * @throws \moodle_exception error:mexcbtunavailable when the JWKS cannot be fetched, error:invalidjwt otherwise
     */
    public function decode(string $jwt): \stdClass {
        if ($this->jwksurl === '') {
            throw new \moodle_exception('error:noregistration', 'mod_mexcbt');
        }
        if (count(explode('.', $jwt)) !== 3) {
            throw new \moodle_exception('error:invalidjwt', 'mod_mexcbt', '', 'format');
        }
        $kid = self::peek_kid($jwt);
        if ($kid === null) {
            // A key set holds several keys, so php-jwt needs the kid to choose one.
            throw new \moodle_exception('error:invalidjwt', 'mod_mexcbt', '', 'kid');
        }
        $cache = \cache::make('mod_mexcbt', 'jwks');
        $cachekey = sha1($this->jwksurl);
        $cached = $cache->get($cachekey);
        $hascached = is_string($cached) && $cached !== '';
        if ($hascached && self::jwks_has_kid($cached, $kid)) {
            return $this->verify($jwt, $cached);
        }

        // Unknown kid (the key may have rotated) or nothing cached: fetch, but not more than once a minute.
        $lastfetch = (int) $cache->get($cachekey . '_lastfetch');
        if ($lastfetch > time() - self::REFETCH_INTERVAL) {
            if ($hascached) {
                throw new \moodle_exception('error:invalidjwt', 'mod_mexcbt', '', 'kid');
            }
            throw new \moodle_exception('error:mexcbtunavailable', 'mod_mexcbt');
        }
        $cache->set($cachekey . '_lastfetch', time());
        $fresh = $this->fetch_jwks();
        $cache->set($cachekey, $fresh);
        return $this->verify($jwt, $fresh);
    }

    /**
     * Verify with a key set, turning every failure into error:invalidjwt.
     *
     * @param string $jwt
     * @param string $jwksjson
     * @return \stdClass
     * @throws \moodle_exception error:invalidjwt
     */
    protected function verify(string $jwt, string $jwksjson): \stdClass {
        try {
            return $this->decode_with($jwt, $jwksjson);
        } catch (\Throwable $e) {
            throw new \moodle_exception('error:invalidjwt', 'mod_mexcbt', '', $e->getMessage());
        }
    }

    /**
     * Whether a JWKS JSON string holds a key with this kid.
     *
     * @param string $jwksjson
     * @param string $kid
     * @return bool
     */
    protected static function jwks_has_kid(string $jwksjson, string $kid): bool {
        $jwks = json_decode($jwksjson, true);
        if (!is_array($jwks) || empty($jwks['keys']) || !is_array($jwks['keys'])) {
            return false;
        }
        foreach ($jwks['keys'] as $key) {
            if (is_array($key) && isset($key['kid']) && (string) $key['kid'] === $kid) {
                return true;
            }
        }
        return false;
    }

    /**
     * The kid of a JWT header, read WITHOUT verifying it (only to choose the key).
     *
     * @param string $jwt
     * @return string|null
     */
    public static function peek_kid(string $jwt): ?string {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }
        try {
            $header = json_decode(JWT::urlsafeB64Decode($parts[0]), true);
        } catch (\Throwable $e) {
            return null;
        }
        if (!is_array($header) || !isset($header['kid']) || !is_scalar($header['kid']) || (string) $header['kid'] === '') {
            return null;
        }
        return (string) $header['kid'];
    }

    /**
     * Decode with a given JWKS JSON string.
     *
     * @param string $jwt
     * @param string $jwksjson
     * @return \stdClass
     */
    protected function decode_with(string $jwt, string $jwksjson): \stdClass {
        $jwks = json_decode($jwksjson, true);
        if (!is_array($jwks) || empty($jwks['keys']) || !is_array($jwks['keys'])) {
            throw new \UnexpectedValueException('invalid JWKS');
        }
        // Keys without alg are read as RS256, the only algorithm MEXCBT uses [V6 p.60-61].
        $keys = JWK::parseKeySet($jwks, 'RS256');
        $oldleeway = JWT::$leeway;
        JWT::$leeway = self::LEEWAY;
        try {
            return JWT::decode($jwt, $keys);
        } finally {
            JWT::$leeway = $oldleeway;
        }
    }

    /**
     * Download the JWKS.
     *
     * @return string JSON
     * @throws \moodle_exception error:mexcbtunavailable
     */
    protected function fetch_jwks(): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setopt(['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 10]);
        $body = $curl->get($this->jwksurl);
        $info = $curl->get_info();
        $status = (int) ($info['http_code'] ?? 0);
        if (
            $curl->get_errno() || ($status !== 0 && $status !== 200) || !is_string($body) ||
                !is_array(json_decode($body, true))
        ) {
            debugging('mod_mexcbt: JWKS fetch failed: ' . $curl->error . ' HTTP ' . $status, DEBUG_DEVELOPER);
            throw new \moodle_exception('error:mexcbtunavailable', 'mod_mexcbt');
        }
        return $body;
    }

    /**
     * Read a JWT payload WITHOUT verifying it (only to choose how to verify it).
     *
     * @param string $jwt
     * @return array|null
     */
    public static function peek_payload(string $jwt): ?array {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }
        $json = JWT::urlsafeB64Decode($parts[1]);
        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }
}
