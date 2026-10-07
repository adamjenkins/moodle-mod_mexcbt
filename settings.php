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
 * Admin settings: the site's MEXCBT registration (dev-docs/gakushu-e-portal/RELATIONS.md section 4.1).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // What to give MEXCBT when registering this portal.
    $endpoints = html_writer::alist([
        get_string('endpoint_issuer', 'mod_mexcbt') . ': ' . html_writer::tag('code', s(\mod_mexcbt\platform::get_issuer())),
        get_string('endpoint_auth', 'mod_mexcbt') . ': ' . html_writer::tag('code', s(\mod_mexcbt\platform::get_auth_url())),
        get_string('endpoint_jwks', 'mod_mexcbt') . ': ' . html_writer::tag('code', s(\mod_mexcbt\platform::get_jwks_url())),
        get_string('endpoint_token', 'mod_mexcbt') . ': ' . html_writer::tag('code', s(\mod_mexcbt\platform::get_token_url())),
        get_string('endpoint_deeplinkreturn', 'mod_mexcbt') . ': ' .
            html_writer::tag('code', s(\mod_mexcbt\local\id_token_builder::get_deep_link_return_url())),
        get_string('endpoint_ags', 'mod_mexcbt') . ': ' .
            html_writer::tag('code', s(\mod_mexcbt\platform::get_ags_base_url() . '/{contextId}/lineitems/{lineItemId}')),
    ]);
    $settings->add(new admin_setting_heading(
        'mod_mexcbt/platformheading',
        get_string('settings:platform', 'mod_mexcbt'),
        get_string('settings:platform_desc', 'mod_mexcbt') . $endpoints
    ));

    $settings->add(new admin_setting_heading(
        'mod_mexcbt/registrationheading',
        get_string('settings:registration', 'mod_mexcbt'),
        get_string('settings:registration_desc', 'mod_mexcbt')
    ));

    $settings->add(new admin_setting_configtext(
        'mod_mexcbt/issuer',
        get_string('issuer', 'mod_mexcbt'),
        get_string('issuer_desc', 'mod_mexcbt'),
        $CFG->wwwroot,
        PARAM_URL,
        60
    ));
    $settings->add(new admin_setting_configtext(
        'mod_mexcbt/clientid',
        get_string('clientid', 'mod_mexcbt'),
        get_string('clientid_desc', 'mod_mexcbt'),
        '',
        PARAM_RAW_TRIMMED,
        40
    ));
    $settings->add(new admin_setting_configtext(
        'mod_mexcbt/portalid',
        get_string('portalid', 'mod_mexcbt'),
        get_string('portalid_desc', 'mod_mexcbt'),
        '',
        PARAM_RAW_TRIMMED,
        40
    ));
    $settings->add(new admin_setting_configtext(
        'mod_mexcbt/loginurl',
        get_string('loginurl', 'mod_mexcbt'),
        get_string('loginurl_desc', 'mod_mexcbt'),
        '',
        PARAM_URL,
        60
    ));
    $settings->add(new admin_setting_configtextarea(
        'mod_mexcbt/redirecturis',
        get_string('redirecturis', 'mod_mexcbt'),
        get_string('redirecturis_desc', 'mod_mexcbt'),
        '',
        PARAM_RAW_TRIMMED,
        60,
        4
    ));
    $settings->add(new admin_setting_configtext(
        'mod_mexcbt/deeplinkurl',
        get_string('deeplinkurl', 'mod_mexcbt'),
        get_string('deeplinkurl_desc', 'mod_mexcbt'),
        '',
        PARAM_URL,
        60
    ));
    $settings->add(new admin_setting_configtext(
        'mod_mexcbt/tooljwksurl',
        get_string('tooljwksurl', 'mod_mexcbt'),
        get_string('tooljwksurl_desc', 'mod_mexcbt'),
        '',
        PARAM_URL,
        60
    ));
    $settings->add(new admin_setting_configselect(
        'mod_mexcbt/customencoding',
        get_string('customencoding', 'mod_mexcbt'),
        get_string('customencoding_desc', 'mod_mexcbt'),
        'json',
        [
            'json' => get_string('customencoding_json', 'mod_mexcbt'),
            'string' => get_string('customencoding_string', 'mod_mexcbt'),
        ]
    ));
}
