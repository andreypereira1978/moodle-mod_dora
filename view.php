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
 * Shows the lesson to a learner.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
$again = optional_param('again', 0, PARAM_BOOL);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'dora');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/dora:view', $context);
$dora = $DB->get_record('dora', ['id' => $cm->instance], '*', MUST_EXIST);

$PAGE->set_url('/mod/dora/view.php', ['id' => $cm->id]);
$PAGE->set_title($course->shortname . ': ' . format_string($dora->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($dora);

$event = \mod_dora\event\course_module_viewed::create(['objectid' => $dora->id, 'context' => $context]);
$event->add_record_snapshot('course_modules', $cm->get_course_module_record());
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('dora', $dora);
$event->trigger();
(new completion_info($course))->set_module_viewed($cm);

$player = null;
$problem = null;
$finished = false;
if (isguestuser()) {
    $problem = get_string('noguests', 'mod_dora');
} else {
    // Pick up a lesson finished since the last visit before deciding what to show.
    \mod_dora\local\attempts::sync_user($dora, $USER->id);
    $finished = $DB->record_exists('dora_attempts', ['doraid' => $dora->id, 'userid' => $USER->id, 'completed' => 1]);
    if (!$finished || ($again && confirm_sesskey())) {
        try {
            $player = \mod_dora\local\attempts::start($dora, $USER);
        } catch (\moodle_exception $e) {
            $problem = $e->getMessage();
        }
    }
}

echo $OUTPUT->header();
if ($problem !== null) {
    echo $OUTPUT->notification($problem, \core\output\notification::NOTIFY_ERROR);
} else if ($player !== null) {
    echo html_writer::tag('iframe', '', [
        'src' => $player,
        'class' => 'mod-dora-player',
        'title' => format_string($dora->name),
        'allow' => 'autoplay; fullscreen; microphone',
        'allowfullscreen' => 'allowfullscreen',
        'referrerpolicy' => 'no-referrer',
    ]);
    echo html_writer::tag('p', get_string('completionnote', 'mod_dora'), ['class' => 'text-muted small mt-2']);
} else {
    echo $OUTPUT->notification(get_string('finished', 'mod_dora'), \core\output\notification::NOTIFY_SUCCESS);
    $url = new moodle_url('/mod/dora/view.php', ['id' => $cm->id, 'again' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->single_button($url, get_string('watchagain', 'mod_dora'), 'get');
}
echo $OUTPUT->footer();
