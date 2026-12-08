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
 * Start a MEXCBT test selection (Deep Linking request) from "Add an activity".
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('course', PARAM_INT);
$sectionnum = optional_param('section', -1, PARAM_INT);
$sectionid = optional_param('sectionid', 0, PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/course:manageactivities', $context);
require_capability('mod/mexcbt:addinstance', $context);
\mod_mexcbt\local\access::require_enabled();

if ($sectionid) {
    $found = $DB->get_field('course_sections', 'section', ['id' => $sectionid, 'course' => $course->id]);
    $sectionnum = ($found === false) ? 0 : (int) $found;
}
if ($sectionnum < 0) {
    $sectionnum = 0;
}

$pageurl = new moodle_url('/mod/mexcbt/deeplink.php', ['course' => $course->id, 'section' => $sectionnum]);
$courseurl = course_get_url($course, $sectionnum);

// The activity chooser link carries no sesskey: ask for a click first.
$sesskey = optional_param('sesskey', '', PARAM_RAW);
if ($sesskey === '' || !confirm_sesskey($sesskey)) {
    $PAGE->set_url($pageurl);
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_title(get_string('selecttest', 'mod_mexcbt'));
    $PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('selecttest', 'mod_mexcbt'));
    echo $OUTPUT->confirm(
        get_string('selecttest_desc', 'mod_mexcbt'),
        new single_button(
            new moodle_url($pageurl, ['sesskey' => sesskey()]),
            get_string('selecttestbutton', 'mod_mexcbt'),
            'post',
            single_button::BUTTON_PRIMARY
        ),
        $courseurl
    );
    echo $OUTPUT->footer();
    die();
}

if (!\mod_mexcbt\platform::is_configured() || \mod_mexcbt\local\login_request::get_deep_link_url() === '') {
    mexcbt_refuse_launch($context, 'noregistration', $courseurl);
}
$deploymentid = \ltisource_eportal\deployment::get_deployment_id((int) $USER->id, $context);
if ($deploymentid === null) {
    mexcbt_refuse_launch($context, 'nodeployment', $courseurl);
}

$request = \mod_mexcbt\local\login_request::create_deep_linking((int) $course->id, (int) $USER->id, $deploymentid);
// Remember where the selected tests go; read back by deeplinkreturn.php in the same session.
if (!isset($SESSION->mod_mexcbt_dlsection) || !is_array($SESSION->mod_mexcbt_dlsection)) {
    $SESSION->mod_mexcbt_dlsection = [];
}
$SESSION->mod_mexcbt_dlsection[$request['launch']->id] = $sectionnum;

mexcbt_output_autopost($request['url'], $request['params'], $context, $pageurl, $courseurl);
