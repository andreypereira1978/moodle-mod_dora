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
 * Lists the Dora activities of a course.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_course_login($course);
$context = context_course::instance($course->id);

$PAGE->set_url('/mod/dora/index.php', ['id' => $id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($course->shortname . ': ' . get_string('modulenameplural', 'mod_dora'));
$PAGE->set_heading(format_string($course->fullname));

\mod_dora\event\course_module_instance_list_viewed::create(['context' => $context])->trigger();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_dora'));

$instances = get_all_instances_in_course('dora', $course);
if (!$instances) {
    notice(get_string('thereareno', 'moodle', get_string('modulenameplural', 'mod_dora')),
        new moodle_url('/course/view.php', ['id' => $course->id]));
}
$table = new html_table();
$table->head = [get_string('name'), get_string('training', 'mod_dora')];
foreach ($instances as $instance) {
    $link = html_writer::link(
        new moodle_url('/mod/dora/view.php', ['id' => $instance->coursemodule]),
        format_string($instance->name),
        $instance->visible ? [] : ['class' => 'dimmed']
    );
    $table->data[] = [$link, s($instance->trainingname)];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
