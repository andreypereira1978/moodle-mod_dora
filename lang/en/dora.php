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
 * English strings.
 *
 * @package    mod_dora
 * @copyright  2026 Eficia Tech Solutions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apikey'] = 'Dora API key';
$string['apikey_desc'] = 'Key of your Dora account (starts with tk_live_). It is used only by this server and is never sent to browsers.';
$string['apiurl'] = 'Dora service address';
$string['apiurl_desc'] = 'Keep the default unless the Dora team asks you to change it.';
$string['completiondetail:lesson'] = 'Finish the lesson';
$string['completionlesson'] = 'Learner must finish the lesson';
$string['completionnote'] = 'Completion and grade are recorded when the lesson reaches the end. This may take a few minutes to appear.';
$string['dora:addinstance'] = 'Add a new Dora lesson';
$string['dora:view'] = 'View a Dora lesson';
$string['error_busy'] = 'Too many learners are taking lessons right now. Try again in a few minutes.';
$string['error_https'] = 'The lesson requires this Moodle site to use HTTPS.';
$string['error_inactive'] = 'This Dora account is inactive. Contact your site administrator.';
$string['error_key'] = 'The Dora API key was not accepted. Contact your site administrator.';
$string['error_notconfigured'] = 'The Dora API key has not been set. A site administrator must add it in the plugin settings.';
$string['error_notready'] = 'This training is still being prepared. Try again later.';
$string['error_quota'] = 'The lesson hours of this plan have been used up. Contact your site administrator.';
$string['error_service'] = 'The Dora service could not be reached. Try again in a few minutes.';
$string['error_training'] = 'The training of this activity is no longer available. A teacher must choose another one.';
$string['error_url'] = 'The Dora service returned an unexpected address.';
$string['finished'] = 'You have finished this lesson.';
$string['modulename'] = 'Dora lesson';
$string['modulename_help'] = 'A virtual instructor presents your slides by voice and answers questions from the learner.';
$string['modulenameplural'] = 'Dora lessons';
$string['noguests'] = 'Guests cannot take the lesson. Log in with your account.';
$string['pluginadministration'] = 'Dora lesson administration';
$string['pluginname'] = 'Dora lesson';
$string['privacy:metadata:dora_attempts'] = 'Lessons each user has opened.';
$string['privacy:metadata:dora_attempts:completed'] = 'Whether the lesson was finished.';
$string['privacy:metadata:dora_attempts:sessionid'] = 'Identifier of the session in the Dora service.';
$string['privacy:metadata:dora_attempts:timecompleted'] = 'When the completion was recorded.';
$string['privacy:metadata:dora_attempts:timecreated'] = 'When the lesson was first opened.';
$string['privacy:metadata:dora_attempts:userid'] = 'The user.';
$string['privacy:metadata:doraservice'] = 'The lesson runs in the external Dora service, which receives the following data.';
$string['privacy:metadata:doraservice:firstname'] = 'First name, so the instructor can address the learner.';
$string['privacy:metadata:doraservice:learnerid'] = 'A pseudonymous identifier derived from the user id.';
$string['privacy:metadata:doraservice:questions'] = 'Written or spoken questions and the answers given.';
$string['privacy:metadata:doraservice:usage'] = 'Time spent in the lesson and its progress.';
$string['privacy:metadata:doraservice:voice'] = 'Microphone audio, only while the learner is asking a question, to transcribe it.';
$string['resetattempts'] = 'Delete Dora lesson attempts';
$string['tasksync'] = 'Collect Dora lesson results';
$string['training'] = 'Training';
$string['training_help'] = 'Trainings are created in the Dora panel by uploading a PDF of slides. Only trainings that are ready are listed.';
$string['watchagain'] = 'Watch again';
