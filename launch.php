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
 * Test launch: records the launch state and auto-posts the OIDC login initiation to MEXCBT.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'mexcbt');
$mexcbt = $DB->get_record('mexcbt', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/mexcbt:attempt', $context);
require_sesskey();
\mod_mexcbt\local\access::require_enabled();

$viewurl = new moodle_url('/mod/mexcbt/view.php', ['id' => $cm->id]);
if ($reason = mexcbt_get_launch_block_reason($mexcbt, (int) $USER->id)) {
    mexcbt_refuse_launch($context, $reason, $viewurl);
}
$deploymentid = \ltisource_eportal\deployment::get_deployment_id((int) $USER->id, $context);
if ($deploymentid === null) {
    mexcbt_refuse_launch($context, 'nodeployment', $viewurl);
}

$request = \mod_mexcbt\local\login_request::create_resource_link($mexcbt, (int) $cm->id, (int) $USER->id, $deploymentid);

\mod_mexcbt\event\test_launched::create([
    'context' => $context,
    'objectid' => $mexcbt->id,
    'relateduserid' => $USER->id,
])->trigger();

mexcbt_output_autopost(
    $request['url'],
    $request['params'],
    $context,
    new moodle_url('/mod/mexcbt/launch.php', ['id' => $cm->id]),
    $viewurl
);
