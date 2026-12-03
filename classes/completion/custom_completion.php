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
 * Custom completion rule.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace mod_dora\completion;

use core_completion\activity_custom_completion;

/**
 * The learner must finish the lesson.
 */
class custom_completion extends activity_custom_completion {
    /**
     * State of a rule for the user.
     *
     * @param string $rule Rule name.
     * @return int
     */
    public function get_state(string $rule): int {
        global $DB;

        $this->validate_rule($rule);
        $done = $DB->record_exists('dora_attempts', [
            'doraid' => $this->cm->instance,
            'userid' => $this->userid,
            'completed' => 1,
        ]);
        return $done ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Rules defined by this activity.
     *
     * @return array
     */
    public static function get_defined_custom_rules(): array {
        return ['completionlesson'];
    }

    /**
     * Descriptions shown to learners.
     *
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        return ['completionlesson' => get_string('completiondetail:lesson', 'mod_dora')];
    }

    /**
     * Display order of the rules.
     *
     * @return array
     */
    public function get_sort_order(): array {
        return ['completionview', 'completionlesson', 'completionusegrade', 'completionpassgrade'];
    }
}
