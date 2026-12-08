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
 * Test review launch (テスト結果レビュー) for one examinee: the same line item as the test launch, with
 * for_user_id and for_roles naming the examinee (V6 p.53-55, 資料6).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);
$userid = required_param('userid', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'mexcbt');
$mexcbt = $DB->get_record('mexcbt', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/mexcbt:review', $context);
require_sesskey();
\mod_mexcbt\local\access::require_enabled();

$viewurl = new moodle_url('/mod/mexcbt/view.php', ['id' => $cm->id]);
if (!\mod_mexcbt\platform::is_configured()) {
    mexcbt_refuse_launch($context, 'noregistration', $viewurl);
}
// The examinee must be actively enrolled here and, in separate groups, share a group with the teacher.
if (!\mod_mexcbt\local\access::can_see_examinee($course, $context, (int) $USER->id, $userid)) {
    throw new moodle_exception('error:reviewnotavailable', 'mod_mexcbt', $viewurl);
}
$grade = $DB->get_record('mexcbt_grade', ['mexcbtid' => $mexcbt->id, 'userid' => $userid]) ?: null;
if (!\mod_mexcbt\local\review::is_available($mexcbt, $grade)) {
    throw new moodle_exception('error:reviewnotavailable', 'mod_mexcbt', $viewurl);
}
if (\ltisource_eportal\identity::get_uuid($userid) === null) {
    throw new moodle_exception('error:nouuid', 'mod_mexcbt', $viewurl);
}
$deploymentid = \ltisource_eportal\deployment::get_deployment_id((int) $USER->id, $context);
if ($deploymentid === null) {
    mexcbt_refuse_launch($context, 'nodeployment', $viewurl);
}

$request = \mod_mexcbt\local\login_request::create_resource_link(
    $mexcbt,
    (int) $cm->id,
    (int) $USER->id,
    $deploymentid,
    $userid
);

\mod_mexcbt\event\review_launched::create([
    'context' => $context,
    'objectid' => $mexcbt->id,
    'relateduserid' => $userid,
])->trigger();

mexcbt_output_autopost(
    $request['url'],
    $request['params'],
    $context,
    new moodle_url('/mod/mexcbt/review.php', ['id' => $cm->id, 'userid' => $userid]),
    $viewurl
);
