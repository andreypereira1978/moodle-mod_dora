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
 * Restore structure.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Reads the backup file.
 */
class restore_dora_activity_structure_step extends restore_activity_structure_step {
    /**
     * Paths to process.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [new restore_path_element('dora', '/activity/dora')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('dora_attempt', '/activity/dora/attempts/attempt');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the activity.
     *
     * @param array $data Data.
     */
    protected function process_dora($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();
        if ($data->grade < 0) {
            $data->grade = -($this->get_mappingid('scale', abs($data->grade)));
        }
        $newid = $DB->insert_record('dora', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restores a learner attempt.
     *
     * @param array $data Data.
     */
    protected function process_dora_attempt($data) {
        global $DB;

        $data = (object) $data;
        $data->doraid = $this->get_new_parentid('dora');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if ($data->userid) {
            $DB->insert_record('dora_attempts', $data);
        }
    }

    /**
     * Restores the files of the description.
     */
    protected function after_execute() {
        $this->add_related_files('mod_dora', 'intro', null);
    }
}
