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
 * Activity settings form.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Form used to add or edit a Dora activity.
 */
class mod_dora_mod_form extends moodleform_mod {
    /** @var array Trainings available to this site, id => title. */
    private $trainings = [];

    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $error = null;
        try {
            foreach (\mod_dora\local\api::list_trainings() as $training) {
                $this->trainings[$training['id']] = $training['title'];
            }
        } catch (\moodle_exception $e) {
            $error = $e->getMessage();
        }
        // Keep the current choice even if the service is unreachable or no longer lists it.
        if (!empty($this->current->trainingid) && !isset($this->trainings[$this->current->trainingid])) {
            $this->trainings[$this->current->trainingid] = $this->current->trainingname;
        }
        $options = ['' => get_string('choosedots')] + array_map('s', $this->trainings);
        $mform->addElement('select', 'trainingid', get_string('training', 'mod_dora'), $options);
        $mform->setType('trainingid', PARAM_ALPHANUMEXT);
        $mform->addRule('trainingid', null, 'required', null, 'client');
        $mform->addHelpButton('trainingid', 'training', 'mod_dora');
        if ($error !== null) {
            $mform->addElement('static', 'doraerror', '', html_writer::div(s($error), 'alert alert-warning'));
        }

        $this->standard_intro_elements();
        $this->standard_grading_coursemodule_elements();
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Validation.
     *
     * @param array $data Data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['trainingid']) || !isset($this->trainings[$data['trainingid']])) {
            $errors['trainingid'] = get_string('required');
        }
        return $errors;
    }

    /**
     * Stores the training title together with its id.
     *
     * @param stdClass $data Data.
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (isset($data->trainingid) && isset($this->trainings[$data->trainingid])) {
            $data->trainingname = core_text::substr($this->trainings[$data->trainingid], 0, 255);
        }
        if (!empty($data->completionunlocked)) {
            $suffix = $this->get_suffix();
            $completion = $data->{'completion' . $suffix} ?? null;
            if (empty($data->{'completionlesson' . $suffix}) || $completion != COMPLETION_TRACKING_AUTOMATIC) {
                $data->{'completionlesson' . $suffix} = 0;
            }
        }
    }

    /**
     * Adds the "finish the lesson" completion rule.
     *
     * @return array Names of the added elements.
     */
    public function add_completion_rules() {
        $name = 'completionlesson' . $this->get_suffix();
        $this->_form->addElement('checkbox', $name, '', get_string('completionlesson', 'mod_dora'));
        return [$name];
    }

    /**
     * Whether the custom rule is selected.
     *
     * @param array $data Data.
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionlesson' . $this->get_suffix()]);
    }
}
