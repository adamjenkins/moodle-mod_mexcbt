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
 * English strings for mod_mexcbt.
 *
 * @package    mod_mexcbt
 * @category   string
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['academicstandardcodes'] = 'Curriculum guideline codes';
$string['addviadeeplinking'] = 'MEXCBT tests are normally added with "Add an activity" > MEXCBT, which lets you choose a test in MEXCBT. Enter a launch URL here only if MEXCBT gave you one directly.';
$string['allowretake'] = 'Retakes';
$string['allowretake_help'] = 'Whether students may take this test again after submitting it. This is shown to students and stops a new launch after a submitted attempt. MEXCBT applies its own attempt limit as well.';
$string['backtoactivity'] = 'Back to the activity';
$string['cachedef_jwks'] = 'MEXCBT public keys (JWKS)';
$string['clientid'] = 'Client ID';
$string['clientid_desc'] = 'The client ID that MEXCBT issued to this learning e-portal. It is sent as the audience (aud) of every launch.';
$string['completiondetail:submit'] = 'Submit the MEXCBT test';
$string['completionsubmit'] = 'Student must submit the test in MEXCBT';
$string['customencoding'] = 'Custom value format';
$string['customencoding_desc'] = 'How values such as custom_show_score are sent in review launches. The 学習eポータル standard model sample sends JSON booleans and arrays; LTI Core expects strings. Keep "JSON" unless MEXCBT asks otherwise.';
$string['customencoding_json'] = 'JSON (as in the standard model sample)';
$string['customencoding_string'] = 'Strings (LTI Core)';
$string['datechanged'] = 'Test dates changed';
$string['deeplinkurl'] = 'Deep Linking URL';
$string['deeplinkurl_desc'] = 'The MEXCBT URL that opens test selection (target_link_uri of Deep Linking requests), for example https://lti.mexcbt.mext.go.jp/deep-linking-launch.';
$string['defaultname'] = 'MEXCBT test';
$string['deliveryid'] = 'Delivery ID';
$string['dlerrorfrommexcbt'] = 'MEXCBT reported an error: {$a}';
$string['dlitemsadded'] = 'MEXCBT tests added: {$a}';
$string['dlnoitems'] = 'No test was selected in MEXCBT.';
$string['endpoint_ags'] = 'Score (AGS) line item URL';
$string['endpoint_auth'] = 'OIDC authorization URL';
$string['endpoint_deeplinkreturn'] = 'Deep Linking return URL';
$string['endpoint_issuer'] = 'Issuer (iss)';
$string['endpoint_jwks'] = 'Public key set URL (JWKS)';
$string['endpoint_token'] = 'Access token URL';
$string['error:closebeforeopen'] = 'The end of the test window must be after its start.';
$string['error:closed'] = 'The test window has closed.';
$string['error:dlrejected'] = 'The test selection returned by MEXCBT could not be verified, so no activity was added. Please try again; if this keeps happening, ask your site administrator.';
$string['error:dlresponse'] = 'Invalid Deep Linking response ({$a}).';
$string['error:gradepositive'] = 'The maximum grade must be greater than 0.';
$string['error:invalidcontentitem'] = 'Invalid MEXCBT content item ({$a}).';
$string['error:invalidjwt'] = 'Invalid token from MEXCBT ({$a}).';
$string['error:invalidurl'] = 'Enter a URL that starts with http:// or https://.';
$string['error:mexcbtunavailable'] = 'MEXCBT is not responding at the moment. Please try again later.';
$string['error:moduledisabled'] = 'The MEXCBT activity module is disabled on this site.';
$string['error:nodeployment'] = 'This test cannot be started because no school code (or municipality/prefecture code) is set for your account or this course. Please ask your school office or site administrator.';
$string['error:noregistration'] = 'MEXCBT is not set up on this site yet. Please ask your site administrator.';
$string['error:noretake'] = 'You have already submitted this test, and retakes are not allowed.';
$string['error:notarget'] = 'This test has no valid MEXCBT launch URL, so it cannot be started. Please ask your teacher to add the test again.';
$string['error:notopen'] = 'The test window has not opened yet.';
$string['error:nouuid'] = 'This student has no user identifier (UUID), so the test review cannot be opened.';
$string['error:opensslkey'] = 'The platform key pair could not be created or read. Check the PHP OpenSSL configuration.';
$string['error:reviewnotavailable'] = 'The test review is not available for this student yet.';
$string['event:content_items_received'] = 'MEXCBT tests added';
$string['event:launch_refused'] = 'MEXCBT launch refused';
$string['event:review_launched'] = 'MEXCBT test review opened';
$string['event:score_received'] = 'MEXCBT score received';
$string['event:test_launched'] = 'MEXCBT test started';
$string['gradepolicy'] = 'Grade to record';
$string['gradepolicy_help'] = 'Which score goes to the gradebook when a student takes the test more than once: the latest score, or the highest score.';
$string['gradepolicy_highest'] = 'Highest score';
$string['gradepolicy_latest'] = 'Latest score';
$string['issuer'] = 'Issuer';
$string['issuer_desc'] = 'The issuer (iss) this portal uses in launches and in study-log requests. It must match what is registered with MEXCBT. Leave the default (this site\'s URL) unless MEXCBT registered a different value.';
$string['loginurl'] = 'MEXCBT login URL';
$string['loginurl_desc'] = 'The OIDC login initiation URL of MEXCBT.';
$string['maxattempts'] = 'Maximum attempts (set in MEXCBT)';
$string['maximumgrade'] = 'Maximum grade';
$string['maximumgrade_help'] = 'The maximum grade in the gradebook. Scores from MEXCBT are scaled to it. It is set from the test\'s maximum score when the test is added.';
$string['mexcbt:addinstance'] = 'Add a MEXCBT test';
$string['mexcbt:attempt'] = 'Take MEXCBT tests';
$string['mexcbt:review'] = 'Open test reviews of students';
$string['mexcbt:view'] = 'View MEXCBT activities';
$string['mexcbt:viewresults'] = 'View MEXCBT results of students';
$string['mexcbtnoresponse'] = 'MEXCBT did not respond. It may be busy or under maintenance. Please wait a moment and try again; if the problem continues, tell your teacher.';
$string['mexcbttest'] = 'MEXCBT test';
$string['modulename'] = 'MEXCBT';
$string['modulename_help'] = 'The MEXCBT activity adds a test from MEXCBT (the Ministry of Education\'s computer-based testing system) to the course. Students start the test from the activity; their results come back to the gradebook. Teachers can open each student\'s test review in MEXCBT when MEXCBT allows it.';
$string['modulenameplural'] = 'MEXCBT tests';
$string['mygrade'] = 'My grade';
$string['mystatus'] = 'My status';
$string['noexaminees'] = 'No students are enrolled yet.';
$string['pluginadministration'] = 'MEXCBT administration';
$string['pluginname'] = 'MEXCBT';
$string['portalid'] = 'Learning e-portal ID';
$string['portalid_desc'] = 'The learning e-portal identifier MEXCBT issued to this portal. The study-log sync (tool_eportal_xapi) uses it in the token URL.';
$string['privacy:metadata:core_grades'] = 'Grades from MEXCBT are stored in the gradebook.';
$string['privacy:metadata:mexcbt'] = 'To start a test, this portal sends MEXCBT the data below. Names, e-mail addresses and Moodle user IDs are never sent.';
$string['privacy:metadata:mexcbt:contextid'] = 'The course ID.';
$string['privacy:metadata:mexcbt:contexttitle'] = 'The course name.';
$string['privacy:metadata:mexcbt:deploymentid'] = 'The deployment ID, built from the school code (or municipality/prefecture code).';
$string['privacy:metadata:mexcbt:foruserid'] = 'For a test review, the student\'s user identifier (UUID) and roles.';
$string['privacy:metadata:mexcbt:resourcelink'] = 'The ID and name of the test activity.';
$string['privacy:metadata:mexcbt:roles'] = 'The user\'s roles (student, teacher or staff).';
$string['privacy:metadata:mexcbt:sub'] = 'The user identifier (UUID).';
$string['privacy:metadata:mexcbt_grade'] = 'The latest result MEXCBT reported for each student.';
$string['privacy:metadata:mexcbt_grade:activityprogress'] = 'The test progress (for example Submitted or Completed).';
$string['privacy:metadata:mexcbt_grade:gradingprogress'] = 'The grading progress.';
$string['privacy:metadata:mexcbt_grade:scoregiven'] = 'The score.';
$string['privacy:metadata:mexcbt_grade:scoremaximum'] = 'The maximum score.';
$string['privacy:metadata:mexcbt_grade:scoretimestamp'] = 'When MEXCBT recorded the score.';
$string['privacy:metadata:mexcbt_grade:timemodified'] = 'When the result was received.';
$string['privacy:metadata:mexcbt_grade:userid'] = 'The student.';
$string['privacy:metadata:mexcbt_launch'] = 'Short-lived launch state, deleted automatically within about an hour. While a teacher is choosing tests in MEXCBT (before any activity exists), this state belongs to no activity; it is deleted with the user\'s data but not included in a data export.';
$string['privacy:metadata:mexcbt_launch:courseid'] = 'The course.';
$string['privacy:metadata:mexcbt_launch:deploymentid'] = 'The deployment ID sent with the launch.';
$string['privacy:metadata:mexcbt_launch:examineeid'] = 'The student whose test review is opened.';
$string['privacy:metadata:mexcbt_launch:timeexpires'] = 'When the state expires.';
$string['privacy:metadata:mexcbt_launch:userid'] = 'The user who started the launch.';
$string['privacy:metadata:mexcbt_score'] = 'Every score MEXCBT sent, kept as a history (for example for retakes).';
$string['privacy:metadata:mexcbt_score:activityprogress'] = 'The test progress.';
$string['privacy:metadata:mexcbt_score:comment'] = 'A comment from MEXCBT, if any.';
$string['privacy:metadata:mexcbt_score:gradingprogress'] = 'The grading progress.';
$string['privacy:metadata:mexcbt_score:scoregiven'] = 'The score.';
$string['privacy:metadata:mexcbt_score:scoremaximum'] = 'The maximum score.';
$string['privacy:metadata:mexcbt_score:scoretimestamp'] = 'When MEXCBT recorded the score.';
$string['privacy:metadata:mexcbt_score:timecreated'] = 'When the score was received.';
$string['privacy:metadata:mexcbt_score:userid'] = 'The student.';
$string['progress_completed'] = 'Completed';
$string['progress_initialized'] = 'Not started';
$string['progress_inprogress'] = 'In progress';
$string['progress_none'] = 'Not started';
$string['progress_started'] = 'Started';
$string['progress_submitted'] = 'Submitted';
$string['redirecting'] = 'Connecting to MEXCBT...';
$string['redirecturis'] = 'Redirect URIs';
$string['redirecturis_desc'] = 'The redirect_uri values MEXCBT registered, one per line. Launches are posted only to these addresses.';
$string['resetresults'] = 'Delete all MEXCBT results';
$string['results'] = 'Students\' results';
$string['retakeallowed'] = 'Retakes are allowed';
$string['retakenotallowed'] = 'Retakes are not allowed';
$string['review'] = 'Test review';
$string['reviewable'] = 'Test review';
$string['reviewableyes'] = 'Available when the status is: {$a}';
$string['reviewnotoffered'] = 'MEXCBT does not offer a test review for this test.';
$string['reviewtest'] = 'Open test review';
$string['score'] = 'Score';
$string['selecttest'] = 'Choose a MEXCBT test';
$string['selecttest_desc'] = 'MEXCBT will open so that you can choose one or more tests. Each test you choose is added to this course as an activity.';
$string['selecttestbutton'] = 'Open MEXCBT';
$string['settings:platform'] = 'Values to register with MEXCBT';
$string['settings:platform_desc'] = 'Give MEXCBT these values for this learning e-portal. The key pair was created when the plugin was installed (key rotation is not supported yet).';
$string['settings:registration'] = 'MEXCBT registration';
$string['settings:registration_desc'] = 'Enter the values MEXCBT issued to this learning e-portal.';
$string['starttest'] = 'Start the test';
$string['status'] = 'Status';
$string['targetlinkuri'] = 'Launch URL';
$string['targetlinkuri_help'] = 'The MEXCBT launch URL of the test. The delivery ID is read from its "delivery" parameter.';
$string['task:purgelaunchstate'] = 'Delete expired MEXCBT launch state';
$string['testwindow'] = 'Test window';
$string['timeclose'] = 'Test closes';
$string['timeopen'] = 'Test opens';
$string['timeopen_help'] = 'Students can start the test only between these dates. Leave them disabled for no limit.';
$string['tooljwksurl'] = 'MEXCBT public key set URL (JWKS)';
$string['tooljwksurl_desc'] = 'Used to verify test selections and score submissions sent by MEXCBT. This site must be able to reach this URL: check that the MEXCBT host is not listed in "cURL blocked hosts list" (curlsecurityblockedhosts) and that its port is listed in "cURL allowed ports list" (curlsecurityallowedport) under Site administration > General > Security > HTTP security.';
