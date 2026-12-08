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
 * Library of functions for mod_mexcbt.
 *
 * mexcbt_get_course_content_items() mirrors lti_get_course_content_items() (mod/lti/lib.php).
 *
 * @package    mod_mexcbt
 * @copyright  2009 Marc Alier, Jordi Piguillem, Nikolas Galanis
 * @copyright  2009 Universitat Politecnica de Catalunya http://www.upc.edu
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_mexcbt\local\content_item;
use mod_mexcbt\local\grade_writer;
use mod_mexcbt\local\util;

/**
 * Supported features. Activity-level groups are not supported: the course's separate groups mode
 * limits the results list and test reviews instead (\mod_mexcbt\local\access).
 * FEATURE_GROUPMEMBERSONLY is deprecated in 5.3.
 *
 * @param string $feature FEATURE_xx constant
 * @return mixed
 */
function mexcbt_supports($feature) {
    return match ($feature) {
        FEATURE_MOD_INTRO, FEATURE_SHOW_DESCRIPTION, FEATURE_GRADE_HAS_GRADE, FEATURE_BACKUP_MOODLE2,
        FEATURE_COMPLETION_TRACKS_VIEWS, FEATURE_COMPLETION_HAS_RULES => true,
        FEATURE_GROUPS, FEATURE_GROUPINGS, FEATURE_GRADE_OUTCOMES => false,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_ASSESSMENT,
        default => null,
    };
}

/**
 * Fill the derived fields of an instance record.
 *
 * @param stdClass $data
 * @return void
 */
function mexcbt_prepare_instance(stdClass $data): void {
    if (isset($data->targetlinkuri)) {
        $data->targetlinkuri = trim((string) $data->targetlinkuri);
        if (!property_exists($data, 'deliveryid') || $data->deliveryid === null || $data->deliveryid === '') {
            $data->deliveryid = content_item::extract_delivery_id($data->targetlinkuri);
        }
    }
    if (property_exists($data, 'deliveryid')) {
        $data->deliveryidhash = ($data->deliveryid === null || $data->deliveryid === '') ? null : sha1($data->deliveryid);
    }
    if (isset($data->gradepolicy) && !in_array($data->gradepolicy, [grade_writer::POLICY_LATEST, grade_writer::POLICY_HIGHEST])) {
        $data->gradepolicy = grade_writer::POLICY_LATEST;
    }
    if (isset($data->grade) && (!is_numeric($data->grade) || (float) $data->grade <= 0)) {
        $data->grade = 100;
    }
}

/**
 * Add an instance.
 *
 * @param stdClass $data form or Deep Linking data
 * @param mod_mexcbt_mod_form|null $mform
 * @return int new instance id
 */
function mexcbt_add_instance(stdClass $data, $mform = null): int {
    global $DB;
    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->resourcelinkid = util::uuid4();
    $data->lineitemid = util::uuid4();
    if (!isset($data->academicstandardcodes)) {
        $data->academicstandardcodes = '[]';
    }
    if (!isset($data->grade)) {
        $data->grade = 100;
    }
    if (empty($data->completionsubmit)) {
        $data->completionsubmit = 0;
    }
    mexcbt_prepare_instance($data);
    $data->id = $DB->insert_record('mexcbt', $data);
    if (!empty($data->coursemodule)) {
        $data->cmidnumber = $data->cmidnumber ?? '';
    }
    mexcbt_grade_item_update($data);
    return (int) $data->id;
}

/**
 * Update an instance.
 *
 * The identifiers (resourcelinkid, lineitemid) and the MEXCBT metadata are never changed here.
 *
 * @param stdClass $data
 * @param mod_mexcbt_mod_form|null $mform
 * @return bool
 */
function mexcbt_update_instance(stdClass $data, $mform = null): bool {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = time();
    unset($data->resourcelinkid, $data->lineitemid, $data->contentitem);
    if (empty($data->completionsubmit)) {
        $data->completionsubmit = 0;
    }
    mexcbt_prepare_instance($data);
    $DB->update_record('mexcbt', $data);
    $mexcbt = $DB->get_record('mexcbt', ['id' => $data->id], '*', MUST_EXIST);
    $mexcbt->cmidnumber = $data->cmidnumber ?? '';
    mexcbt_grade_item_update($mexcbt);
    mexcbt_update_grades($mexcbt, 0, false);
    return true;
}

/**
 * Delete an instance and its user data.
 *
 * @param int $id
 * @return bool
 */
function mexcbt_delete_instance($id): bool {
    global $DB;
    $mexcbt = $DB->get_record('mexcbt', ['id' => $id]);
    if (!$mexcbt) {
        return false;
    }
    $cm = get_coursemodule_from_instance('mexcbt', $id, $mexcbt->course, false, IGNORE_MISSING);
    if ($cm) {
        $DB->delete_records('mexcbt_launch', ['cmid' => $cm->id]);
    }
    $DB->delete_records('mexcbt_score', ['mexcbtid' => $id]);
    $DB->delete_records('mexcbt_grade', ['mexcbtid' => $id]);
    mexcbt_grade_item_delete($mexcbt);
    $DB->delete_records('mexcbt', ['id' => $id]);
    return true;
}

/**
 * Course module info for the course page and completion.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|false
 */
function mexcbt_get_coursemodule_info($coursemodule) {
    global $DB;
    $fields = 'id, name, intro, introformat, completionsubmit, timeopen, timeclose';
    if (!$mexcbt = $DB->get_record('mexcbt', ['id' => $coursemodule->instance], $fields)) {
        return false;
    }
    $result = new cached_cm_info();
    $result->name = $mexcbt->name;
    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('mexcbt', $mexcbt, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules']['completionsubmit'] = (int) $mexcbt->completionsubmit;
    }
    if ($mexcbt->timeopen) {
        $result->customdata['timeopen'] = (int) $mexcbt->timeopen;
    }
    if ($mexcbt->timeclose) {
        $result->customdata['timeclose'] = (int) $mexcbt->timeclose;
    }
    return $result;
}

/**
 * Descriptions of the active custom completion rules.
 *
 * @param cm_info|stdClass $cm
 * @return string[]
 */
function mod_mexcbt_get_completion_active_rule_descriptions($cm) {
    if (empty($cm->customdata['customcompletionrules']) || $cm->completion != COMPLETION_TRACKING_AUTOMATIC) {
        return [];
    }
    $descriptions = [];
    foreach ($cm->customdata['customcompletionrules'] as $key => $val) {
        if ($key === 'completionsubmit' && !empty($val)) {
            $descriptions[] = get_string('completionsubmit', 'mod_mexcbt');
        }
    }
    return $descriptions;
}

/**
 * Create or update the grade item.
 *
 * @param stdClass $mexcbt instance record (with optional cmidnumber)
 * @param mixed $grades null, 'reset', or grade objects/arrays
 * @return int GRADE_UPDATE_xx
 */
function mexcbt_grade_item_update($mexcbt, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    $params = [
        'itemname' => $mexcbt->name,
        'gradetype' => GRADE_TYPE_VALUE,
        'grademax' => (float) $mexcbt->grade,
        'grademin' => 0,
    ];
    if (isset($mexcbt->cmidnumber)) {
        $params['idnumber'] = $mexcbt->cmidnumber;
    }
    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/mexcbt', $mexcbt->course, 'mod', 'mexcbt', $mexcbt->id, 0, $grades, $params);
}

/**
 * Delete the grade item.
 *
 * @param stdClass $mexcbt
 * @return int GRADE_UPDATE_xx
 */
function mexcbt_grade_item_delete($mexcbt) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update('mod/mexcbt', $mexcbt->course, 'mod', 'mexcbt', $mexcbt->id, 0, null, ['deleted' => 1]);
}

/**
 * Grades computed from the stored scores.
 *
 * @param stdClass $mexcbt
 * @param int $userid 0 = all users
 * @return array
 */
function mexcbt_get_user_grades($mexcbt, $userid = 0) {
    return grade_writer::get_user_grades($mexcbt, (int) $userid);
}

/**
 * Push grades to the gradebook.
 *
 * @param stdClass $mexcbt
 * @param int $userid 0 = all users
 * @param bool $nullifnone write a null grade when the user has none
 * @return void
 */
function mexcbt_update_grades($mexcbt, $userid = 0, $nullifnone = true) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    if ($grades = mexcbt_get_user_grades($mexcbt, $userid)) {
        mexcbt_grade_item_update($mexcbt, $grades);
    } else if ($userid && $nullifnone) {
        mexcbt_grade_item_update($mexcbt, (object) ['userid' => $userid, 'rawgrade' => null]);
    } else {
        mexcbt_grade_item_update($mexcbt);
    }
}

/**
 * Scales are not used.
 *
 * @param int $mexcbtid
 * @param int $scaleid
 * @return bool
 */
function mexcbt_scale_used($mexcbtid, $scaleid) {
    return false;
}

/**
 * Scales are not used.
 *
 * @param int $scaleid
 * @return bool
 */
function mexcbt_scale_used_anywhere($scaleid) {
    return false;
}

/**
 * Log the view and mark viewed for completion.
 *
 * @param stdClass $mexcbt
 * @param stdClass $course
 * @param stdClass|cm_info $cm
 * @param context_module $context
 * @return void
 */
function mexcbt_view($mexcbt, $course, $cm, $context) {
    global $CFG;
    require_once($CFG->libdir . '/completionlib.php');
    $event = \mod_mexcbt\event\course_module_viewed::create([
        'objectid' => $mexcbt->id,
        'context' => $context,
    ]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('mexcbt', $mexcbt);
    $event->trigger();
    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

/**
 * The activity chooser item: adding a MEXCBT activity starts a Deep Linking selection.
 *
 * Mirrors lti_get_course_content_items() (mod/lti/lib.php:233). Dispatched by core through
 * component_callback('mod_mexcbt', 'get_course_content_items', ...)
 * (course/classes/local/repository/content_item_readonly_repository.php:274-276).
 *
 * @param \core_course\local\entity\content_item $defaultmodulecontentitem
 * @param stdClass $user
 * @param stdClass $course
 * @return \core_course\local\entity\content_item[]
 */
function mexcbt_get_course_content_items(
    \core_course\local\entity\content_item $defaultmodulecontentitem,
    \stdClass $user,
    \stdClass $course
) {
    $configured = \mod_mexcbt\platform::is_configured() && \mod_mexcbt\local\login_request::get_deep_link_url() !== '';
    $link = new moodle_url('/mod/mexcbt/deeplink.php', ['course' => $course->id]);
    return [
        new \core_course\local\entity\content_item(
            id: $defaultmodulecontentitem->get_id(),
            name: $defaultmodulecontentitem->get_name(),
            title: $defaultmodulecontentitem->get_title(),
            link: $link,
            icon: $defaultmodulecontentitem->get_icon(),
            help: $defaultmodulecontentitem->get_help(),
            archetype: $defaultmodulecontentitem->get_archetype(),
            componentname: $defaultmodulecontentitem->get_component_name(),
            purpose: $defaultmodulecontentitem->get_purpose(),
            branded: $defaultmodulecontentitem->is_branded(),
            gradable: $defaultmodulecontentitem->is_gradable(),
            otherpurpose: $defaultmodulecontentitem->get_other_purpose(),
            summary: $defaultmodulecontentitem->get_summary(),
            disabled: !$configured,
            disabledreason: $configured ? null : get_string('error:noregistration', 'mod_mexcbt'),
        ),
    ];
}

/**
 * Course reset form elements.
 *
 * @param MoodleQuickForm $mform
 * @return void
 */
function mexcbt_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'mexcbtheader', get_string('modulenameplural', 'mod_mexcbt'));
    $mform->addElement('advcheckbox', 'reset_mexcbt_results', get_string('resetresults', 'mod_mexcbt'));
}

/**
 * Course reset defaults.
 *
 * @param stdClass $course
 * @return array
 */
function mexcbt_reset_course_form_defaults($course) {
    return ['reset_mexcbt_results' => 1];
}

/**
 * Reset the gradebook grades of every MEXCBT activity in a course.
 *
 * @param int $courseid
 * @param string $type
 * @return void
 */
function mexcbt_reset_gradebook($courseid, $type = '') {
    global $DB;
    $sql = "SELECT m.*, cm.idnumber AS cmidnumber, m.course AS courseid
              FROM {mexcbt} m
              JOIN {course_modules} cm ON cm.instance = m.id
              JOIN {modules} md ON md.id = cm.module AND md.name = 'mexcbt'
             WHERE m.course = ?";
    foreach ($DB->get_records_sql($sql, [$courseid]) as $mexcbt) {
        mexcbt_grade_item_update($mexcbt, 'reset');
    }
}

/**
 * Course reset: delete results (mexcbt_grade, mexcbt_score), launch state and grades; shift dates.
 *
 * @param stdClass $data
 * @return array status
 */
function mexcbt_reset_userdata($data) {
    global $DB;
    $component = get_string('modulenameplural', 'mod_mexcbt');
    $status = [];
    if (!empty($data->reset_mexcbt_results)) {
        $instancesql = "SELECT id FROM {mexcbt} WHERE course = :courseid";
        $params = ['courseid' => $data->courseid];
        $DB->delete_records_select('mexcbt_score', "mexcbtid IN ($instancesql)", $params);
        $DB->delete_records_select('mexcbt_grade', "mexcbtid IN ($instancesql)", $params);
        $DB->delete_records('mexcbt_launch', ['courseid' => $data->courseid]);
        if (empty($data->reset_gradebook_grades)) {
            mexcbt_reset_gradebook($data->courseid);
        }
        $status[] = ['component' => $component, 'item' => get_string('resetresults', 'mod_mexcbt'), 'error' => false];
    }
    if (!empty($data->timeshift)) {
        shift_course_mod_dates('mexcbt', ['timeopen', 'timeclose'], $data->timeshift, $data->courseid);
        $status[] = ['component' => $component, 'item' => get_string('datechanged', 'mod_mexcbt'), 'error' => false];
    }
    return $status;
}

/**
 * Whether an activity is open now.
 *
 * @param stdClass $mexcbt
 * @param int|null $now
 * @return string|null null when open, otherwise 'notopen' or 'closed'
 */
function mexcbt_get_window_state(stdClass $mexcbt, ?int $now = null): ?string {
    $now = $now ?? time();
    if (!empty($mexcbt->timeopen) && $now < (int) $mexcbt->timeopen) {
        return 'notopen';
    }
    if (!empty($mexcbt->timeclose) && $now > (int) $mexcbt->timeclose) {
        return 'closed';
    }
    return null;
}

/**
 * Print a page that auto-submits a form, then stop.
 *
 * @param string $url form action
 * @param array $params fields
 * @param context $context page context
 * @param moodle_url $pageurl this page
 * @param moodle_url|null $returnurl target of the "MEXCBT did not respond" help, null = none
 * @return void
 */
function mexcbt_output_autopost(
    string $url,
    array $params,
    context $context,
    moodle_url $pageurl,
    ?moodle_url $returnurl = null
): void {
    global $OUTPUT, $PAGE;
    $PAGE->set_url($pageurl);
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('embedded');
    $PAGE->set_title(get_string('modulename', 'mod_mexcbt'));
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template(
        'mod_mexcbt/autopost',
        (new \mod_mexcbt\output\autopost($url, $params, $returnurl))->export_for_template($OUTPUT)
    );
    echo $OUTPUT->footer();
}

/**
 * Re-send a cross-site POST from this site so the session cookie is included, then stop.
 *
 * Browsers drop SameSite=Lax cookies on cross-site POSTs (as handled in mod/lti/auth.php and
 * mod/lti/contentitem_return.php). Returns without output when no repost is needed.
 *
 * @param moodle_url $pageurl
 * @return bool true when the repost page was printed (the caller must stop)
 */
function mexcbt_repost_if_needed(moodle_url $pageurl): bool {
    if (isloggedin() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !empty($_POST['repost'])) {
        return false;
    }
    header_remove('Set-Cookie');
    $fields = [];
    foreach ($_POST as $key => $value) {
        if (is_string($key) && is_string($value)) {
            $fields[$key] = $value;
        }
    }
    $fields['repost'] = '1';
    mexcbt_output_autopost($pageurl->out(false), $fields, context_system::instance(), $pageurl);
    return true;
}

/**
 * Refuse a launch: log launch_refused and throw the user-facing error.
 *
 * @param context $context module or course context
 * @param string $reason nodeployment|notopen|closed|noregistration|notarget|noretake
 * @param moodle_url $returnurl
 * @return never
 * @throws moodle_exception
 */
function mexcbt_refuse_launch(context $context, string $reason, moodle_url $returnurl): never {
    \mod_mexcbt\event\launch_refused::create([
        'context' => $context,
        'other' => ['reason' => $reason],
    ])->trigger();
    throw new moodle_exception('error:' . $reason, 'mod_mexcbt', $returnurl);
}

/**
 * Why the user cannot launch the test now, or null.
 *
 * @param stdClass $mexcbt
 * @param int $userid
 * @return string|null notopen|closed|noregistration|notarget|noretake
 */
function mexcbt_get_launch_block_reason(stdClass $mexcbt, int $userid): ?string {
    global $DB;
    if (!\mod_mexcbt\platform::is_configured()) {
        return 'noregistration';
    }
    if (!preg_match('#^https?://#i', trim((string) ($mexcbt->targetlinkuri ?? '')))) {
        // For example a restored backup whose launch URL was not http(s).
        return 'notarget';
    }
    if ($window = mexcbt_get_window_state($mexcbt)) {
        return $window;
    }
    if (empty($mexcbt->allowretake)) {
        $progress = $DB->get_field('mexcbt_grade', 'activityprogress', ['mexcbtid' => $mexcbt->id, 'userid' => $userid]);
        if (in_array($progress, ['Submitted', 'Completed'], true)) {
            return 'noretake';
        }
    }
    return null;
}
