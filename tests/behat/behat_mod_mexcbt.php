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
 * Behat steps for mod_mexcbt against the eportal-mock-mexcbt app
 * (https://github.com/adamjenkins/eportal-mock-mexcbt).
 *
 * The mock base URL comes from the MEXCBT_MOCK_URL environment variable (default
 * http://127.0.0.1:8301). Steps skip the scenario when the mock is not running.
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps for the MEXCBT mock.
 */
class behat_mod_mexcbt extends behat_base {
    /**
     * Base URL of the mock.
     *
     * @return string
     */
    protected function mock_url(): string {
        $url = getenv('MEXCBT_MOCK_URL');
        return rtrim($url ?: 'http://127.0.0.1:8301', '/');
    }

    /**
     * HTTP call to the mock from the Behat process.
     *
     * @param string $method
     * @param string $path
     * @return string|null body, or null when the mock does not answer
     */
    protected function mock_request(string $method, string $path): ?string {
        $context = stream_context_create(['http' => ['method' => $method, 'timeout' => 5, 'ignore_errors' => true,
            'header' => "Content-Type: application/json\r\n", 'content' => $method === 'POST' ? '{}' : '']]);
        $body = @file_get_contents($this->mock_url() . $path, false, $context);
        return $body === false ? null : $body;
    }

    /**
     * Point the MEXCBT registration at the mock and give the site a default school code.
     *
     * @Given /^the MEXCBT registration points at the mock$/
     * @return void
     */
    public function the_mexcbt_registration_points_at_the_mock(): void {
        if ($this->mock_request('GET', '/_mock/status') === null) {
            throw new SkippedException('eportal-mock-mexcbt is not running at ' . $this->mock_url());
        }
        $base = $this->mock_url();
        // The Behat site starts with core's curl defaults, which block the loopback mock: keep core's other
        // blocked ranges and allow the mock's port.
        $port = (string) (parse_url($base, PHP_URL_PORT) ?? 80);
        set_config('curlsecurityblockedhosts', "192.168.0.0/16\n10.0.0.0/8\n172.16.0.0/12\n0.0.0.0\n169.254.169.254\n0000::1");
        set_config('curlsecurityallowedport', "443\n80\n" . $port);
        set_config('clientid', 'MDAwMDAx', 'mod_mexcbt');
        set_config('portalid', 'portal-0001', 'mod_mexcbt');
        set_config('loginurl', $base . '/lti/login', 'mod_mexcbt');
        set_config('redirecturis', $base . '/lti/launch', 'mod_mexcbt');
        set_config('deeplinkurl', $base . '/lti/deeplink', 'mod_mexcbt');
        set_config('tooljwksurl', $base . '/.well-known/jwks.json', 'mod_mexcbt');
        set_config('defaultschoolcode', 'C113210000010', 'ltisource_eportal');
        \mod_mexcbt\platform::ensure_key();
        $this->mock_request('POST', '/_mock/reset');
    }

    /**
     * Assert the mock's check report of the last launch.
     *
     * @Then /^the MEXCBT mock check report is ok$/
     * @return void
     */
    public function the_mexcbt_mock_check_report_is_ok(): void {
        $body = $this->mock_request('GET', '/_mock/checks/last');
        $report = $body === null ? null : json_decode($body, true);
        if (!is_array($report)) {
            throw new ExpectationException('No check report from the MEXCBT mock', $this->getSession());
        }
        if (empty($report['ok'])) {
            $failed = array_filter($report['checks'] ?? [], fn($c) => empty($c['ok']));
            throw new ExpectationException(
                'MEXCBT mock checks failed: ' . json_encode(array_values($failed)),
                $this->getSession()
            );
        }
    }

    /**
     * Assert one named check of the last launch passed.
     *
     * @Then /^the MEXCBT mock check "(?P<id_string>[^"]*)" passed$/
     * @param string $id
     * @return void
     */
    public function the_mexcbt_mock_check_passed(string $id): void {
        $report = json_decode((string) $this->mock_request('GET', '/_mock/checks/last'), true);
        foreach ((array) ($report['checks'] ?? []) as $check) {
            if (($check['id'] ?? null) === $id) {
                if (!empty($check['ok'])) {
                    return;
                }
                throw new ExpectationException("Check $id failed: " . json_encode($check), $this->getSession());
            }
        }
        throw new ExpectationException("Check $id not found in the mock report", $this->getSession());
    }
}
