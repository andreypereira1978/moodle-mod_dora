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
 * Learner attempts and their results.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_dora\local;

/**
 * One attempt per service session. Results are pulled from the service.
 */
class attempts {
    /** @var int Attempts older than this are no longer checked. */
    private const GIVE_UP_AFTER = 7 * DAYSECS;

    /**
     * Opens (or reopens) the learner's session.
     *
     * @param \stdClass $dora Activity.
     * @param \stdClass $user Learner.
     * @return string Player address, valid for a few minutes.
     */
    public static function start(\stdClass $dora, \stdClass $user): string {
        global $DB;

        $session = api::create_session($dora->trainingid, self::learner_id($user->id), $user->firstname);
        $now = time();
        $attempt = $DB->get_record('dora_attempts', ['doraid' => $dora->id, 'sessionid' => $session['id'], 'userid' => $user->id]);
        if ($attempt) {
            $attempt->timemodified = $now;
            $DB->update_record('dora_attempts', $attempt);
        } else {
            $DB->insert_record('dora_attempts', (object) [
                'doraid' => $dora->id,
                'userid' => $user->id,
                'sessionid' => $session['id'],
                'status' => 'open',
                'completed' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'timecompleted' => 0,
            ]);
        }
        return $session['url'];
    }

    /**
     * Identifier sent to the service instead of the Moodle user id.
     *
     * @param int $userid User.
     * @return string
     */
    public static function learner_id(int $userid): string {
        return 'moodle-' . substr(hash('sha256', get_site_identifier() . '|' . $userid), 0, 40);
    }

    /**
     * Refreshes the open attempts of one learner in one activity.
     *
     * @param \stdClass $dora Activity.
     * @param int $userid Learner.
     */
    public static function sync_user(\stdClass $dora, int $userid): void {
        global $DB;

        $open = $DB->get_records('dora_attempts', ['doraid' => $dora->id, 'userid' => $userid, 'status' => 'open']);
        foreach ($open as $attempt) {
            self::sync($dora, $attempt);
        }
    }

    /**
     * Refreshes open attempts of the whole site, least recently checked first.
     *
     * @param int $limit Maximum number of attempts.
     * @return int Number checked.
     */
    public static function sync_pending(int $limit = 200): int {
        global $DB;

        $open = $DB->get_records('dora_attempts', ['status' => 'open'], 'timemodified ASC', '*', 0, $limit);
        $activities = [];
        foreach ($open as $attempt) {
            if (!isset($activities[$attempt->doraid])) {
                $activities[$attempt->doraid] = $DB->get_record('dora', ['id' => $attempt->doraid]);
            }
            if ($activities[$attempt->doraid]) {
                self::sync($activities[$attempt->doraid], $attempt);
            }
        }
        return count($open);
    }

    /**
     * Reads the session state and records a finished lesson.
     *
     * @param \stdClass $dora Activity.
     * @param \stdClass $attempt Attempt.
     */
    private static function sync(\stdClass $dora, \stdClass $attempt): void {
        global $DB;

        try {
            $session = api::get_session($attempt->sessionid);
        } catch (\moodle_exception $e) {
            debugging('mod_dora: could not read a session: ' . $e->debuginfo, DEBUG_DEVELOPER);
            $session = null;
        }
        $now = time();
        $attempt->timemodified = $now;
        $status = $session['status'] ?? '';
        $finished = $status === 'concluida' && ($session['motivo_encerramento'] ?? '') === 'treinamento_concluido';
        if ($finished) {
            $attempt->status = 'closed';
            $attempt->completed = 1;
            $attempt->timecompleted = $now;
        } else if ($status === 'concluida' || $status === 'expirada' || $attempt->timecreated < $now - self::GIVE_UP_AFTER) {
            $attempt->status = 'closed';
        }
        $DB->update_record('dora_attempts', $attempt);
        if ($finished) {
            self::record_completion($dora, (int) $attempt->userid);
        }
    }

    /**
     * Sends the grade and updates activity completion.
     *
     * @param \stdClass $dora Activity.
     * @param int $userid Learner.
     */
    private static function record_completion(\stdClass $dora, int $userid): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/dora/lib.php');
        require_once($CFG->libdir . '/completionlib.php');

        dora_update_grades($dora, $userid);
        [$course, $cm] = get_course_and_cm_from_instance($dora->id, 'dora', $dora->course);
        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm) && $cm->completion == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
        }
    }
}
