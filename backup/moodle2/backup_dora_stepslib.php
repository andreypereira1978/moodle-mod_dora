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
 * Backup structure.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Structure of the backup file. The API key is a site setting and is never included.
 */
class backup_dora_activity_structure_step extends backup_activity_structure_step {
    /**
     * Defines the structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $dora = new backup_nested_element('dora', ['id'], [
            'name', 'intro', 'introformat', 'trainingid', 'trainingname', 'grade',
            'completionlesson', 'timecreated', 'timemodified',
        ]);
        $attempts = new backup_nested_element('attempts');
        $attempt = new backup_nested_element('attempt', ['id'], [
            'userid', 'sessionid', 'status', 'completed', 'timecreated', 'timemodified', 'timecompleted',
        ]);
        $dora->add_child($attempts);
        $attempts->add_child($attempt);

        $dora->set_source_table('dora', ['id' => backup::VAR_ACTIVITYID]);
        if ($userinfo) {
            $attempt->set_source_table('dora_attempts', ['doraid' => backup::VAR_PARENTID], 'id ASC');
        }
        $attempt->annotate_ids('user', 'userid');
        $dora->annotate_ids('scale', 'grade');
        $dora->annotate_files('mod_dora', 'intro', null);

        return $this->prepare_activity_structure($dora);
    }
}
