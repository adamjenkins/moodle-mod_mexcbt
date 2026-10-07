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
 * AGS endpoints: ags.php/{contextid}/lineitems/{lineitemid}[/scores|/results].
 *
 * Path-info routing follows mod/lti/services.php.
 *
 * @package    mod_mexcbt
 * @copyright  2014 Vital Source Technologies http://vitalsource.com
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_DEBUG_DISPLAY', true);
define('NO_MOODLE_COOKIES', true);

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$path = get_file_argument();
$contenttype = isset($_SERVER['CONTENT_TYPE']) ? trim(explode(';', $_SERVER['CONTENT_TYPE'], 2)[0]) : '';
$query = [];
$userfilter = optional_param('user_id', '', PARAM_RAW_TRIMMED);
if ($userfilter !== '') {
    $query['user_id'] = $userfilter;
}
$limit = optional_param('limit', 0, PARAM_INT);
if ($limit > 0) {
    $query['limit'] = $limit;
}

$response = \mod_mexcbt\local\ags\router::handle(
    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    $path === false ? '' : (string) $path,
    \mod_mexcbt\local\token_service::get_authorization_header(),
    (string) file_get_contents('php://input'),
    $contenttype,
    $query
);
$response->send();
