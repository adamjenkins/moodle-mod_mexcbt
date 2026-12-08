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
 * Deep Linking response handler: verifies MEXCBT's JWT and creates one activity per selected test.
 *
 * The cross-site repost follows mod/lti/contentitem_return.php.
 *
 * @package    mod_mexcbt
 * @copyright  2015 Vital Source Technologies http://vitalsource.com
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_mexcbt\local\deeplink_response;

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$pageurl = new moodle_url('/mod/mexcbt/deeplinkreturn.php');
if (mexcbt_repost_if_needed($pageurl)) {
    die();
}

$jwt = required_param('JWT', PARAM_RAW_TRIMMED);
require_login(null, false);
\mod_mexcbt\local\access::require_enabled();

try {
    $response = (new deeplink_response())->process($jwt, (int) $USER->id);
} catch (moodle_exception $e) {
    debugging('mod_mexcbt Deep Linking response rejected: ' . $e->errorcode . ' ' . ($e->a ?? ''), DEBUG_DEVELOPER);
    throw new moodle_exception(
        $e->errorcode === 'error:mexcbtunavailable' ? 'error:mexcbtunavailable' : 'error:dlrejected',
        'mod_mexcbt',
        new moodle_url('/my/courses.php')
    );
}

$launch = $response['launch'];
$course = get_course($launch->courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/course:manageactivities', $context);
require_capability('mod/mexcbt:addinstance', $context);

$sectionnum = (int) ($SESSION->mod_mexcbt_dlsection[$launch->id] ?? 0);
unset($SESSION->mod_mexcbt_dlsection[$launch->id]);
$DB->delete_records('mexcbt_launch', ['id' => $launch->id]);

$courseurl = course_get_url($course, $sectionnum);
if ($response['errormsg'] !== null) {
    redirect(
        $courseurl,
        get_string('dlerrorfrommexcbt', 'mod_mexcbt', s($response['errormsg'])),
        null,
        \core\output\notification::NOTIFY_ERROR
    );
}
if (!$response['items']) {
    redirect($courseurl, get_string('dlnoitems', 'mod_mexcbt'), null, \core\output\notification::NOTIFY_INFO);
}

$cmids = deeplink_response::create_activities($course, $sectionnum, $response['items']);

\mod_mexcbt\event\content_items_received::create([
    'context' => $context,
    'other' => ['count' => count($cmids)],
])->trigger();

if (count($cmids) === 1) {
    redirect(
        new moodle_url('/course/modedit.php', ['update' => reset($cmids), 'return' => 0]),
        get_string('dlitemsadded', 'mod_mexcbt', 1),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}
redirect(
    $courseurl,
    get_string('dlitemsadded', 'mod_mexcbt', count($cmids)),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
