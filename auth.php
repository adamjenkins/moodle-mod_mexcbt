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
 * OIDC authorization endpoint for MEXCBT launches: checks the authentication request, then
 * builds, signs and form-posts the id_token to the registered redirect_uri.
 *
 * Adapted from mod/lti/auth.php. The launch state comes from the mexcbt_launch row named by
 * lti_message_hint (not from $SESSION), the login_hint is an opaque random value, and the
 * nonce is recorded so the launch cannot be replayed.
 *
 * @package    mod_mexcbt
 * @copyright  2019 Stephen Vickers
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_mexcbt\local\id_token_builder;
use mod_mexcbt\local\util;
use mod_mexcbt\platform;

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$pageurl = new moodle_url('/mod/mexcbt/auth.php');
if (mexcbt_repost_if_needed($pageurl)) {
    die();
}

$scope = optional_param('scope', '', PARAM_TEXT);
$responsetype = optional_param('response_type', '', PARAM_TEXT);
$clientid = optional_param('client_id', '', PARAM_TEXT);
$redirecturi = optional_param('redirect_uri', '', PARAM_URL);
$loginhint = optional_param('login_hint', '', PARAM_ALPHANUM);
$messagehint = optional_param('lti_message_hint', '', PARAM_ALPHANUM);
$state = optional_param('state', '', PARAM_RAW_TRIMMED);
$responsemode = optional_param('response_mode', '', PARAM_TEXT);
$nonce = optional_param('nonce', '', PARAM_RAW_TRIMMED);
$prompt = optional_param('prompt', '', PARAM_TEXT);

// The redirect URI must be trusted before anything is posted to it.
if ($redirecturi === '' || !in_array($redirecturi, platform::get_redirect_uris(), true)) {
    throw new moodle_exception('invalidrequest', 'error');
}

$error = null;
$desc = null;
$launch = null;
if ($scope === '' || $responsetype === '' || $clientid === '' || $loginhint === '' || $messagehint === '' || $nonce === '') {
    $error = 'invalid_request';
} else if ($scope !== 'openid') {
    $error = 'invalid_scope';
} else if ($responsetype !== 'id_token') {
    $error = 'unsupported_response_type';
} else if ($clientid !== platform::get_client_id()) {
    $error = 'unauthorized_client';
} else if ($responsemode !== 'form_post') {
    $error = 'invalid_request';
    $desc = 'Invalid response_mode';
} else if ($prompt !== '' && $prompt !== 'none') {
    $error = 'invalid_request';
    $desc = 'Invalid prompt';
} else if (!isloggedin() || isguestuser()) {
    $error = 'login_required';
} else {
    $launch = $DB->get_record('mexcbt_launch', ['token' => $messagehint]);
    if (
        !$launch || (int) $launch->timeexpires < time() || (int) $launch->userid !== (int) $USER->id
            || !hash_equals((string) $launch->loginhint, $loginhint) || $launch->nonce !== null
    ) {
        $launch = null;
        $error = 'access_denied';
    }
}

$params = [];
if ($launch) {
    $course = get_course($launch->courseid);
    if ($launch->messagetype === util::MSG_DEEPLINKING) {
        require_login($course);
        $context = context_course::instance($course->id);
        require_capability('moodle/course:manageactivities', $context);
        require_capability('mod/mexcbt:addinstance', $context);
    } else {
        $cm = get_coursemodule_from_id('mexcbt', $launch->cmid, $course->id, false, MUST_EXIST);
        require_login($course, false, $cm);
        $context = context_module::instance($cm->id);
        require_capability(empty($launch->examineeid) ? 'mod/mexcbt:attempt' : 'mod/mexcbt:review', $context);
    }

    // Single use: claim the launch by recording the nonce (only one request can win).
    $noncehash = hash('sha256', $nonce);
    $DB->set_field_select('mexcbt_launch', 'nonce', $noncehash, 'id = :id AND nonce IS NULL', ['id' => $launch->id]);
    $claimed = $DB->get_field('mexcbt_launch', 'nonce', ['id' => $launch->id]);
    if ($claimed !== $noncehash) {
        $error = 'access_denied';
    } else {
        if ($launch->messagetype === util::MSG_DEEPLINKING) {
            // Keep the state while the teacher browses MEXCBT.
            $DB->set_field(
                'mexcbt_launch',
                'timeexpires',
                time() + \mod_mexcbt\local\login_request::DL_TTL,
                ['id' => $launch->id]
            );
        }
        try {
            $params['id_token'] = platform::sign(id_token_builder::build_for_launch($launch, $nonce));
        } catch (\ltisource_eportal\exception\deployment_unresolved $e) {
            mexcbt_refuse_launch($context, 'nodeployment', course_get_url($course));
        }
    }
}
if ($error !== null) {
    $params = ['error' => $error];
    if ($desc !== null) {
        $params['error_description'] = $desc;
    }
}
if ($state !== '') {
    $params['state'] = $state;
}

$returnurl = null;
if ($launch && !empty($launch->cmid)) {
    $returnurl = new moodle_url('/mod/mexcbt/view.php', ['id' => $launch->cmid]);
}
mexcbt_output_autopost($redirecturi, $params, $launch ? $context : context_system::instance(), $pageurl, $returnurl);
