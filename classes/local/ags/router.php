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

use mod_mexcbt\local\access;
use mod_mexcbt\local\token_service;

/**
 * Routes AGS requests: {contextid}/lineitems/{lineitemid}[/scores|/results] under ags.php.
 *
 * Path shape: V6 形式 ベース URL/{contextId}/lineitems/{lineItemId} (V6 p.54). Routing by path
 * info follows mod/lti/services.php.
 *
 * @package    mod_mexcbt
 * @copyright  2014 Vital Source Technologies http://vitalsource.com
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class router {
    /**
     * Handle one request.
     *
     * @param string $method HTTP method
     * @param string $path path info, e.g. /12/lineitems/<uuid>/scores
     * @param string $authorization Authorization header
     * @param string $body raw request body
     * @param string $contenttype request Content-Type (without parameters)
     * @param array $query query parameters
     * @return response
     */
    public static function handle(
        string $method,
        string $path,
        string $authorization,
        string $body,
        string $contenttype,
        array $query = []
    ): response {
        global $DB;
        if (!access::is_enabled()) {
            return response::error(403, 'access_denied');
        }
        if (!preg_match('#^/(\d+)/lineitems/([0-9a-fA-F-]{36})(/scores|/results)?/?$#', $path, $m)) {
            return response::error(404, 'not_found');
        }
        $courseid = (int) $m[1];
        $lineitemid = strtolower($m[2]);
        $suffix = $m[3] ?? '';
        $method = strtoupper($method);

        if ($suffix === '' && $method === 'GET') {
            $scopes = [token_service::SCOPE_LINEITEM_READONLY];
        } else if ($suffix === '/scores' && $method === 'POST') {
            $scopes = [token_service::SCOPE_SCORE];
        } else if ($suffix === '/results' && $method === 'GET') {
            $scopes = [token_service::SCOPE_RESULT_READONLY];
        } else {
            return response::error(405, 'method_not_allowed');
        }
        if (!token_service::check_bearer($authorization, $scopes)) {
            return response::error(401, 'invalid_token');
        }

        $mexcbt = $DB->get_record('mexcbt', ['lineitemid' => $lineitemid]);
        if (!$mexcbt || (int) $mexcbt->course !== $courseid) {
            return response::error(404, 'not_found');
        }
        $cm = get_coursemodule_from_instance('mexcbt', $mexcbt->id, $mexcbt->course, false, IGNORE_MISSING);
        if (!$cm) {
            return response::error(404, 'not_found');
        }

        if ($suffix === '/scores') {
            if ($contenttype !== scores::CONTENT_TYPE && $contenttype !== 'application/json') {
                return response::error(415, 'unsupported_media_type');
            }
            return scores::post($mexcbt, $cm, $body);
        }
        if ($suffix === '/results') {
            return results::get($mexcbt, $query);
        }
        return lineitem::get($mexcbt);
    }
}
