# Dora lesson (mod_dora)

Activity module for Moodle. A virtual instructor, Dora, presents your slides by voice, answers
questions from the learner, and reports completion and grade back to Moodle.

The lesson runs in the external Dora service. **A Dora account with an API key is required.**
The plugin itself only connects your Moodle site to that service.

## Requirements

- Moodle 4.5 to 5.3 (PostgreSQL or MySQL).
- The Moodle site served over HTTPS (needed for the microphone and for embedding the player).
- The server must be able to reach `https://dorai.online`.
- Cron running, so lessons finished after the learner leaves the page are recorded.

## Installation

1. Site administration → Plugins → Install plugins, and upload the ZIP file
   (or copy this folder to `mod/dora`).
2. Follow the upgrade screen.
3. In the Dora panel, open **Integration key**, choose **Generate key** and copy it (it is shown only
   once).
4. Paste it as the **Dora API key** in the plugin settings.

## Use

1. Create a training in the Dora panel by uploading a PDF of your slides.
2. In a course, turn editing on and add the activity **Dora lesson**.
3. Choose the training, the grade and, if wanted, the completion condition
   **Learner must finish the lesson**.

A learner who reaches the end of the lesson receives the maximum grade. Leaving earlier gives no
grade. Results appear when the learner reloads the page or when the scheduled task
*Collect Dora lesson results* runs (every 5 minutes).

## Personal data

Sent to the Dora service: a pseudonymous identifier derived from the user id, the user's first
name, microphone audio while the learner asks a question, the questions and answers, and the time
spent. E-mail address, surname and Moodle user id are not sent. The API key stays on the Moodle
server. Deleting data in Moodle does not delete data held by the Dora service; request that from
support.

## Support

contact@ia4all.tech

## Licence

GNU GPL v3 or later. Copyright 2026 Eficia Tech Solutions.
