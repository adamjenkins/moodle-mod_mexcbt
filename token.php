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
 * OAuth 2.0 token endpoint for MEXCBT's AGS calls (client credentials + JWT client assertion).
 *
 * Adapted from mod/lti/token.php.
 *
 * @package    mod_mexcbt
 * @copyright  1999 onwards Martin Dougiamas  {@link http://moodle.com}
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_DEBUG_DISPLAY', true);
define('NO_MOODLE_COOKIES', true);

require(__DIR__ . '/../../config.php');

$contenttype = isset($_SERVER['CONTENT_TYPE']) ? trim(explode(';', $_SERVER['CONTENT_TYPE'], 2)[0]) : '';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $contenttype !== 'application/x-www-form-urlencoded') {
    [$status, $body] = [400, ['error' => 'invalid_request']];
} else {
    $post = [
        'grant_type' => optional_param('grant_type', '', PARAM_RAW_TRIMMED),
        'client_assertion_type' => optional_param('client_assertion_type', '', PARAM_RAW_TRIMMED),
        'client_assertion' => optional_param('client_assertion', '', PARAM_RAW_TRIMMED),
        'scope' => optional_param('scope', '', PARAM_RAW_TRIMMED),
    ];
    [$status, $body] = (new \mod_mexcbt\local\token_service())->issue($post);
}

http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Pragma: no-cache');
echo json_encode($body, JSON_UNESCAPED_SLASHES);
