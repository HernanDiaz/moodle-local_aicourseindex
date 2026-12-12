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
 * Callbacks of AI Course Index.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Callback of the assistant's name and picture settings: apply them to its user.
 *
 * A function, not a method: the picture setting (admin_setting_configstoredfile) only calls functions.
 *
 * @param string $setting Full name of the setting that changed.
 */
function local_aicourseindex_assistant_updated(string $setting = ''): void {
    \local_aicourseindex\assistant::sync();
}
