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
 * MEXCBT activity page.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->libdir . '/gradelib.php');

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'mexcbt');
$mexcbt = $DB->get_record('mexcbt', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/mexcbt:view', $context);

mexcbt_view($mexcbt, $course, $cm, $context);

$PAGE->set_url(new moodle_url('/mod/mexcbt/view.php', ['id' => $cm->id]));
$PAGE->set_title(format_string($mexcbt->name, true, ['context' => $context]));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => context_course::instance($course->id)]));

$canattempt = has_capability('mod/mexcbt:attempt', $context);
$blocked = null;
if ($canattempt) {
    $blocked = mexcbt_get_launch_block_reason($mexcbt, (int) $USER->id);
    if ($blocked === null && \ltisource_eportal\deployment::get_deployment_id((int) $USER->id, $context) === null) {
        $blocked = 'nodeployment';
    }
    if ($blocked !== null) {
        $blocked = 'error:' . $blocked;
    }
}

$mygrade = $DB->get_record('mexcbt_grade', ['mexcbtid' => $mexcbt->id, 'userid' => $USER->id]) ?: null;
$mygradebook = null;
$gradinginfo = grade_get_grades($course->id, 'mod', 'mexcbt', $mexcbt->id, $USER->id);
if (
    !empty($gradinginfo->items[0]->grades[$USER->id]) && $gradinginfo->items[0]->grades[$USER->id]->grade !== null
        && empty($gradinginfo->items[0]->grades[$USER->id]->hidden)
) {
    $mygradebook = (float) $gradinginfo->items[0]->grades[$USER->id]->grade;
}

$reviewlist = null;
if (has_capability('mod/mexcbt:viewresults', $context)) {
    $users = get_enrolled_users($context, 'mod/mexcbt:attempt', 0, 'u.*', 'u.lastname ASC, u.firstname ASC');
    $grades = [];
    if ($users) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_keys($users), SQL_PARAMS_NAMED);
        $records = $DB->get_records_select(
            'mexcbt_grade',
            "mexcbtid = :mexcbtid AND userid $insql",
            ['mexcbtid' => $mexcbt->id] + $inparams
        );
        foreach ($records as $record) {
            $grades[$record->userid] = $record;
        }
    }
    $reviewlist = new \mod_mexcbt\output\review_list(
        $mexcbt,
        $cm,
        $users,
        $grades,
        has_capability('mod/mexcbt:review', $context)
    );
}

$page = new \mod_mexcbt\output\view_page($mexcbt, $cm, $canattempt, $blocked, $mygrade, $mygradebook, $reviewlist);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_mexcbt/view', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
