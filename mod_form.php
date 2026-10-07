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
 * Activity settings form for mod_mexcbt.
 *
 * Activities are normally created by Deep Linking (deeplink.php); this form edits the teacher-owned
 * settings (name, dates, retake flag, grading). The MEXCBT metadata is shown read-only.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity settings form.
 */
class mod_mexcbt_mod_form extends moodleform_mod {
    /**
     * Form definition.
     *
     * @return void
     */
    public function definition() {
        global $DB;
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 1333), 'maxlength', 1333, 'client');
        $this->standard_intro_elements();

        $mform->addElement('header', 'mexcbtheader', get_string('mexcbttest', 'mod_mexcbt'));
        $instance = !empty($this->current->instance)
            ? $DB->get_record('mexcbt', ['id' => $this->current->instance]) : null;
        if ($instance) {
            $mform->addElement(
                'static',
                'targetlinkuri_display',
                get_string('targetlinkuri', 'mod_mexcbt'),
                s($instance->targetlinkuri)
            );
            $mform->addElement(
                'static',
                'deliveryid_display',
                get_string('deliveryid', 'mod_mexcbt'),
                s((string) $instance->deliveryid)
            );
            $codes = json_decode((string) $instance->academicstandardcodes, true);
            $mform->addElement(
                'static',
                'codes_display',
                get_string('academicstandardcodes', 'mod_mexcbt'),
                is_array($codes) && $codes ? s(implode(', ', $codes)) : get_string('none')
            );
            $mform->addElement(
                'static',
                'reviewable_display',
                get_string('reviewable', 'mod_mexcbt'),
                $instance->reviewable ? s(get_string('reviewableyes', 'mod_mexcbt', (string) $instance->reviewstatuses))
                : get_string('no')
            );
            $mform->addElement(
                'static',
                'maxattempts_display',
                get_string('maxattempts', 'mod_mexcbt'),
                $instance->maxattempts ? (int) $instance->maxattempts : get_string('unlimited')
            );
        } else {
            $mform->addElement('static', 'addviadeeplinking', '', get_string('addviadeeplinking', 'mod_mexcbt'));
            $mform->addElement('text', 'targetlinkuri', get_string('targetlinkuri', 'mod_mexcbt'), ['size' => '80']);
            $mform->setType('targetlinkuri', PARAM_URL);
            $mform->addRule('targetlinkuri', null, 'required', null, 'client');
            $mform->addHelpButton('targetlinkuri', 'targetlinkuri', 'mod_mexcbt');
        }

        $mform->addElement('header', 'availabilityhdr', get_string('testwindow', 'mod_mexcbt'));
        $mform->addElement('date_time_selector', 'timeopen', get_string('timeopen', 'mod_mexcbt'), ['optional' => true]);
        $mform->addHelpButton('timeopen', 'timeopen', 'mod_mexcbt');
        $mform->addElement('date_time_selector', 'timeclose', get_string('timeclose', 'mod_mexcbt'), ['optional' => true]);
        $mform->addElement('selectyesno', 'allowretake', get_string('allowretake', 'mod_mexcbt'));
        $mform->setDefault('allowretake', 1);
        $mform->addHelpButton('allowretake', 'allowretake', 'mod_mexcbt');

        $mform->addElement('header', 'gradinghdr', get_string('gradenoun'));
        $mform->addElement('float', 'grade', get_string('maximumgrade', 'mod_mexcbt'));
        $mform->setDefault('grade', 100);
        $mform->addHelpButton('grade', 'maximumgrade', 'mod_mexcbt');
        $mform->addElement('select', 'gradepolicy', get_string('gradepolicy', 'mod_mexcbt'), [
            'latest' => get_string('gradepolicy_latest', 'mod_mexcbt'),
            'highest' => get_string('gradepolicy_highest', 'mod_mexcbt'),
        ]);
        $mform->setDefault('gradepolicy', 'latest');
        $mform->addHelpButton('gradepolicy', 'gradepolicy', 'mod_mexcbt');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Custom completion rule: activityProgress Submitted or Completed.
     *
     * @return string[]
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $el = 'completionsubmit' . $this->get_suffix();
        $mform->addElement('checkbox', $el, '', get_string('completionsubmit', 'mod_mexcbt'));
        return [$el];
    }

    /**
     * Whether the custom rule is enabled.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionsubmit' . $this->get_suffix()]);
    }

    /**
     * Keep the rule value when completion is unlocked and the box is unticked.
     *
     * @param stdClass $data
     * @return void
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (!empty($data->completionunlocked)) {
            $el = 'completionsubmit' . $this->get_suffix();
            if (empty($data->{$el})) {
                $data->{$el} = 0;
            }
        }
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array errors
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($data['timeopen']) && !empty($data['timeclose']) && $data['timeclose'] < $data['timeopen']) {
            $errors['timeclose'] = get_string('error:closebeforeopen', 'mod_mexcbt');
        }
        if (!isset($data['grade']) || (float) $data['grade'] <= 0) {
            $errors['grade'] = get_string('error:gradepositive', 'mod_mexcbt');
        }
        if (array_key_exists('targetlinkuri', $data) && !preg_match('#^https?://#i', trim((string) $data['targetlinkuri']))) {
            $errors['targetlinkuri'] = get_string('error:invalidurl', 'mod_mexcbt');
        }
        return $errors;
    }
}
