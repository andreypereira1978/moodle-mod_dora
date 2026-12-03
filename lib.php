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
 * Moodle callbacks for the Dora activity.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Features supported by the activity.
 *
 * @param string $feature FEATURE_xx constant.
 * @return mixed True, false, a value, or null when unknown.
 */
function dora_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_GRADE_HAS_GRADE:
            return true;
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Creates an activity.
 *
 * @param stdClass $data Form data.
 * @return int New instance id.
 */
function dora_add_instance($data) {
    global $DB;

    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->id = $DB->insert_record('dora', $data);
    dora_grade_item_update($data);
    return $data->id;
}

/**
 * Updates an activity.
 *
 * @param stdClass $data Form data.
 * @return bool
 */
function dora_update_instance($data) {
    global $DB;

    $data->id = $data->instance;
    $data->timemodified = time();
    $DB->update_record('dora', $data);
    dora_grade_item_update($data);
    dora_update_grades($data);
    return true;
}

/**
 * Deletes an activity.
 *
 * @param int $id Instance id.
 * @return bool
 */
function dora_delete_instance($id) {
    global $DB;

    $dora = $DB->get_record('dora', ['id' => $id]);
    if (!$dora) {
        return false;
    }
    $DB->delete_records('dora_attempts', ['doraid' => $id]);
    dora_grade_item_delete($dora);
    $DB->delete_records('dora', ['id' => $id]);
    return true;
}

/**
 * Grade awarded to a learner who finished the lesson.
 *
 * @param stdClass $dora Instance.
 * @return float|null Null when the activity is not graded.
 */
function dora_full_grade($dora) {
    global $DB;

    if ($dora->grade > 0) {
        return (float) $dora->grade;
    }
    if ($dora->grade < 0) {
        $scale = $DB->get_field('scale', 'scale', ['id' => -$dora->grade]);
        return $scale ? (float) count(explode(',', $scale)) : null;
    }
    return null;
}

/**
 * Creates or updates the grade item.
 *
 * @param stdClass $dora Instance.
 * @param mixed $grades Grades, 'reset', or null.
 * @return int GRADE_UPDATE_xx constant.
 */
function dora_grade_item_update($dora, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $item = ['itemname' => clean_param($dora->name, PARAM_NOTAGS)];
    if (isset($dora->cmidnumber)) {
        $item['idnumber'] = $dora->cmidnumber;
    }
    if ($dora->grade > 0) {
        $item['gradetype'] = GRADE_TYPE_VALUE;
        $item['grademax'] = $dora->grade;
        $item['grademin'] = 0;
    } else if ($dora->grade < 0) {
        $item['gradetype'] = GRADE_TYPE_SCALE;
        $item['scaleid'] = -$dora->grade;
    } else {
        $item['gradetype'] = GRADE_TYPE_NONE;
    }
    if ($grades === 'reset') {
        $item['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/dora', $dora->course, 'mod', 'dora', $dora->id, 0, $grades, $item);
}

/**
 * Deletes the grade item.
 *
 * @param stdClass $dora Instance.
 * @return int
 */
function dora_grade_item_delete($dora) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    return grade_update('mod/dora', $dora->course, 'mod', 'dora', $dora->id, 0, null, ['deleted' => 1]);
}

/**
 * Pushes the grades of learners who finished the lesson to the gradebook.
 *
 * @param stdClass $dora Instance.
 * @param int $userid One user, or 0 for all.
 * @param bool $nullifnone Unused: learners who did not finish get no grade.
 */
function dora_update_grades($dora, $userid = 0, $nullifnone = true) {
    global $DB;

    $full = dora_full_grade($dora);
    if ($full === null) {
        return;
    }
    $params = ['doraid' => $dora->id, 'completed' => 1];
    if ($userid) {
        $params['userid'] = $userid;
    }
    $grades = [];
    foreach ($DB->get_records('dora_attempts', $params, '', 'id, userid, timecompleted') as $attempt) {
        $grades[$attempt->userid] = (object) [
            'userid' => $attempt->userid,
            'rawgrade' => $full,
            'dategraded' => $attempt->timecompleted,
            'datesubmitted' => $attempt->timecompleted,
        ];
    }
    if ($grades) {
        dora_grade_item_update($dora, $grades);
    }
}

/**
 * Information shown on the course page, including the custom completion rule.
 *
 * @param stdClass $coursemodule Course module.
 * @return cached_cm_info|bool
 */
function dora_get_coursemodule_info($coursemodule) {
    global $DB;

    $fields = 'id, name, intro, introformat, completionlesson';
    $dora = $DB->get_record('dora', ['id' => $coursemodule->instance], $fields);
    if (!$dora) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $dora->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('dora', $dora, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionlesson'] = $dora->completionlesson;
    }
    return $info;
}

/**
 * Adds the reset option to the course reset form.
 *
 * @param MoodleQuickForm $mform Form.
 */
function dora_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'doraheader', get_string('modulenameplural', 'mod_dora'));
    $mform->addElement('advcheckbox', 'reset_dora_attempts', get_string('resetattempts', 'mod_dora'));
}

/**
 * Default values of the course reset form.
 *
 * @param stdClass $course Course.
 * @return array
 */
function dora_reset_course_form_defaults($course) {
    return ['reset_dora_attempts' => 1];
}

/**
 * Removes learner data during a course reset.
 *
 * @param stdClass $data Reset form data.
 * @return array Status lines.
 */
function dora_reset_userdata($data) {
    global $DB;

    if (empty($data->reset_dora_attempts)) {
        return [];
    }
    $select = 'doraid IN (SELECT id FROM {dora} WHERE course = ?)';
    $DB->delete_records_select('dora_attempts', $select, [$data->courseid]);
    if (empty($data->reset_gradebook_grades)) {
        dora_reset_gradebook($data->courseid);
    }
    return [[
        'component' => get_string('modulenameplural', 'mod_dora'),
        'item' => get_string('resetattempts', 'mod_dora'),
        'error' => false,
    ]];
}

/**
 * Clears the grades of every Dora activity in a course.
 *
 * @param int $courseid Course id.
 */
function dora_reset_gradebook($courseid) {
    global $DB;

    foreach ($DB->get_records('dora', ['course' => $courseid]) as $dora) {
        dora_grade_item_update($dora, 'reset');
    }
}
