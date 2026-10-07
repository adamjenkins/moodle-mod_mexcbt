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

/**
 * Shared helpers for the mod_mexcbt PHPUnit tests (not autoloaded; require_once it).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_mexcbt\tests;

use Firebase\JWT\JWT;

/**
 * A jwt_helper whose JWKS comes from the test instead of HTTP.
 */
class stub_jwt_helper extends \mod_mexcbt\local\jwt_helper {
    /** @var string JWKS JSON. */
    private string $jwks;

    /**
     * Constructor.
     *
     * @param string $jwks JWKS JSON
     */
    public function __construct(string $jwks) {
        parent::__construct('https://mexcbt.example/.well-known/jwks.json');
        $this->jwks = $jwks;
    }

    /**
     * Return the stub JWKS.
     *
     * @return string
     */
    protected function fetch_jwks(): string {
        return $this->jwks;
    }
}

/**
 * Helpers: a fake MEXCBT tool key, the registration, identity users.
 */
class test_helper {
    /** @var string Client id from 資料5. */
    public const CLIENT_ID = 'MDAwMDAx';
    /** @var string School code from 資料5 (invalid check digit on purpose: never hard-rejected). */
    public const SCHOOL_CODE = 'C113210000010';

    /** @var string PEM private key of the fake tool. */
    public string $privatekey;
    /** @var string Key id. */
    public string $kid = 'tool-test-key';
    /** @var array JWKS. */
    public array $jwks;

    /**
     * Create a tool key pair.
     */
    public function __construct() {
        $res = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($res, $pem);
        $this->privatekey = $pem;
        $details = openssl_pkey_get_details($res);
        $b64 = fn($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $this->jwks = ['keys' => [[
            'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => $this->kid,
            'n' => $b64($details['rsa']['n']), 'e' => $b64($details['rsa']['e']),
        ]]];
    }

    /**
     * Sign a payload as the tool.
     *
     * @param array $payload
     * @return string
     */
    public function sign(array $payload): string {
        return JWT::encode($payload, $this->privatekey, 'RS256', $this->kid);
    }

    /**
     * A jwt_helper verifying with this tool key.
     *
     * @return stub_jwt_helper
     */
    public function jwt_helper(): stub_jwt_helper {
        return new stub_jwt_helper(json_encode($this->jwks));
    }

    /**
     * Configure the MEXCBT registration.
     *
     * @return void
     */
    public static function configure(): void {
        set_config('issuer', 'https://portal.example', 'mod_mexcbt');
        set_config('clientid', self::CLIENT_ID, 'mod_mexcbt');
        set_config('portalid', 'portal-0001', 'mod_mexcbt');
        set_config('loginurl', 'https://mexcbt.example/lti/login', 'mod_mexcbt');
        set_config('redirecturis', "https://mexcbt.example/lti/launch\nhttps://mexcbt.example/other", 'mod_mexcbt');
        set_config('deeplinkurl', 'https://lti.mexcbt.mext.go.jp/deep-linking-launch', 'mod_mexcbt');
        set_config('tooljwksurl', 'https://mexcbt.example/.well-known/jwks.json', 'mod_mexcbt');
        set_config('customencoding', 'json', 'mod_mexcbt');
        \mod_mexcbt\platform::ensure_key();
    }

    /**
     * Create a user with a UUID and the identity profile values.
     *
     * @param \testing_data_generator $generator
     * @param string $uuid
     * @param string $role student|teacher
     * @param string|null $schoolcode
     * @return \stdClass
     */
    public static function create_identity_user(\testing_data_generator $generator, string $uuid, string $role = 'student',
            ?string $schoolcode = self::SCHOOL_CODE): \stdClass {
        $user = $generator->create_user();
        \ltisource_eportal\identity::assign_uuid((int) $user->id, $uuid, \ltisource_eportal\identity::SOURCE_ADMIN);
        $profile = [\ltisource_eportal\user_profile::FIELD_ROLE => $role];
        if ($schoolcode !== null) {
            $profile[\ltisource_eportal\user_profile::FIELD_SCHOOLCODE] = $schoolcode;
        }
        \ltisource_eportal\identity::set_profile((int) $user->id, $profile);
        return $user;
    }
}
