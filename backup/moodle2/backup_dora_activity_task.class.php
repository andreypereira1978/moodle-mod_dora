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
 * Backup task.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/dora/backup/moodle2/backup_dora_stepslib.php');

/**
 * Backup of one Dora activity.
 */
class backup_dora_activity_task extends backup_activity_task {
    /**
     * No particular settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Single structure step.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_dora_activity_structure_step('dora_structure', 'dora.xml'));
    }

    /**
     * Makes links portable between sites.
     *
     * @param string $content Content.
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace("/({$base}\/mod\/dora\/index.php\?id=)([0-9]+)/", '$@DORAINDEX*$2@$', $content);
        return preg_replace("/({$base}\/mod\/dora\/view.php\?id=)([0-9]+)/", '$@DORAVIEWBYID*$2@$', $content);
    }
}
