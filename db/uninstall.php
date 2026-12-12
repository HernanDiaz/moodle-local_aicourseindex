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
 * Uninstallation of AI Course Index: delete the assistant's user.
 *
 * Moodle removes the plugin's tables, settings and files by itself, and does not let it be uninstalled while a
 * plugin that needs it (AI Forum Pro) is installed. The posts the assistant wrote stay, shown like the posts of
 * any deleted user.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Delete the assistant's user.
 *
 * @return bool
 */
function xmldb_local_aicourseindex_uninstall() {
    \local_aicourseindex\assistant::delete();
    return true;
}
