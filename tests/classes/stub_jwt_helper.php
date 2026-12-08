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
 * JWKS-stubbed jwt_helper for the mod_mexcbt PHPUnit tests (autoloaded from tests/classes).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_mexcbt\tests;

/**
 * A jwt_helper whose JWKS comes from the test instead of HTTP.
 */
class stub_jwt_helper extends \mod_mexcbt\local\jwt_helper {
    /** @var string JWKS JSON. */
    private string $jwks;
    /** @var int How many times the key set was fetched. */
    public int $fetches = 0;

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
     * Return the stub JWKS and count the fetch.
     *
     * @return string
     */
    protected function fetch_jwks(): string {
        $this->fetches++;
        return $this->jwks;
    }
}
