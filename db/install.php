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
 * Installation of AI Course Index: create the AI assistant's user.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Create the assistant's user, or take over the one AI Forum Pro (local_aiforumassist) had before v0.6, so its
 * posts keep their author. AI Forum Pro's upgrade then moves its other shared data here.
 *
 * @return bool
 */
function xmldb_local_aicourseindex_install() {
    global $CFG, $DB;
    $username = \local_aicourseindex\assistant::USERNAME;
    $host = $CFG->mnet_localhost_id;
    $legacy = $DB->get_record('user', ['username' => 'aiforumassist_tiko', 'mnethostid' => $host, 'deleted' => 0]);
    if ($legacy && !$DB->record_exists('user', ['username' => $username, 'mnethostid' => $host])) {
        $DB->set_field('user', 'username', $username, ['id' => $legacy->id]);
    }
    \local_aicourseindex\assistant::create();
    return true;
}
