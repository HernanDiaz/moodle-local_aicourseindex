<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for AI Course Index.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['assistant_description'] = '<p>I am {$a}, an AI assistant. I help in some courses, from their materials. What I write can contain mistakes.</p>';
$string['assistant_lastname'] = '(AI assistant)';
$string['pluginname'] = 'AI Course Index';
$string['privacy:metadata:ai_provider'] = 'The AI course plugins send what they need to answer (for example a forum discussion) and excerpts of the course materials to the AI provider configured in Moodle\'s AI subsystem.';
$string['privacy:metadata:ai_provider:prompt'] = 'The text sent, which may quote what students wrote, with their names replaced when the site setting is on.';
$string['privacy:metadata:course'] = 'What the AI course plugins share about each course: the teacher\'s notes for the assistant.';
$string['privacy:metadata:course:usermodified'] = 'The teacher who last changed the notes.';
$string['privacy:metadata:log'] = 'Audit log of the AI calls of the AI course plugins and of teachers\' decisions on what they prepared.';
$string['privacy:metadata:log:action'] = 'What happened (answer, publish, discard...).';
$string['privacy:metadata:log:prompt'] = 'The text sent to the AI, which may quote a student\'s question (with names replaced when the site setting is on) or the question a teacher tried. It is removed after the time the site sets (30 days by default).';
$string['privacy:metadata:log:response'] = 'The AI\'s response, removed with the text sent.';
$string['privacy:metadata:log:timecreated'] = 'When it happened.';
$string['privacy:metadata:log:userid'] = 'The teacher who decided, or who tried the assistant.';
$string['setting_assistant_heading'] = 'The assistant';
$string['setting_assistant_heading_desc'] = 'The name and picture of the AI assistant: the user that signs what the AI course plugins post by themselves. Its last name is always "(AI assistant)", and what it posts always says that it is an AI.';
$string['setting_assistantname'] = 'Name';
$string['setting_assistantname_desc'] = 'Shown as its first name, and used in its notes and notifications. Empty = Tiko.';
$string['setting_assistantpicture'] = 'Picture';
$string['setting_assistantpicture_desc'] = 'Its profile picture: a square PNG, JPG or GIF image. Empty = Tiko the fox.';
$string['setting_intro'] = 'AI Course Index is the shared base of the AI course plugins (AI Forum Pro): it reads the course materials they answer from, keeps the teachers\' notes, the AI assistant\'s user and the log of AI calls, and removes students\' names before anything is sent to the AI. These settings apply to all of them. It does nothing on its own, and it is provided as is, without any warranty (GNU GPL v3 or later).';
$string['setting_logretention'] = 'Keep the text sent to the AI';
$string['setting_logretention_desc'] = 'How long the log keeps the text sent to the AI (what students wrote, with names replaced when that setting is on) and the AI\'s response. After that they are removed; the date and what happened stay. 0 = keep them.';
$string['setting_redactnames'] = 'Keep students\' names away from the AI';
$string['setting_redactnames_desc'] = 'Before what students wrote is sent to the AI provider, their names, email addresses, usernames and ID numbers are replaced with [STUDENT].';
$string['source_empty'] = 'No text found';
$string['source_error'] = 'It could not be read';
$string['source_hidden'] = 'Hidden from students: not used';
$string['source_link'] = 'A link: it reads the name and description, not the page it points to';
$string['source_media'] = 'Video, audio or image: it cannot watch or listen to it';
$string['source_ok'] = 'Read';
$string['source_ok_fragments'] = 'Read ({$a} fragment(s))';
$string['source_scanned'] = 'PDF without text (scanned?): it cannot read it';
$string['source_summary'] = 'What {$a->name} can read: {$a->total} activities and files; {$a->problems} it cannot read, and {$a->links} link(s) whose page it does not open';
$string['source_unsupported'] = 'A file type it cannot read';
$string['task_clean_log'] = 'Remove old texts sent to the AI from the log';
$string['task_refresh_indexes'] = 'Refresh the indexes of the course materials';
