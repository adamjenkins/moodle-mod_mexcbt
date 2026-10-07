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

namespace mod_mexcbt\local\ags;

/**
 * An HTTP response from the AGS endpoints.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class response {
    /**
     * Constructor.
     *
     * @param int $status HTTP status
     * @param string $contenttype
     * @param string $body
     */
    public function __construct(
        /** @var int HTTP status. */
        public readonly int $status,
        /** @var string Content type. */
        public readonly string $contenttype = 'application/json',
        /** @var string Body. */
        public readonly string $body = '',
    ) {
    }

    /**
     * A JSON response.
     *
     * @param int $status
     * @param mixed $data
     * @param string $contenttype
     * @return self
     */
    public static function json(int $status, $data, string $contenttype = 'application/json'): self {
        return new self($status, $contenttype, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * An error response.
     *
     * @param int $status
     * @param string $reason
     * @return self
     */
    public static function error(int $status, string $reason): self {
        return self::json($status, ['error' => $reason]);
    }

    /**
     * Send the response and stop.
     *
     * @return void
     */
    public function send(): void {
        http_response_code($this->status);
        if ($this->status !== 204) {
            header('Content-Type: ' . $this->contenttype . '; charset=utf-8');
            echo $this->body;
        }
    }
}
