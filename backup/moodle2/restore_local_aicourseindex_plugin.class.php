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
 * Restore of AI Course Index in a course.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores the teacher's notes for the assistant.
 *
 * Moodle restores course.xml only into a new course or when "Overwrite course configuration" is chosen, so the
 * notes replace the target course's ones. Importing activities into an existing course keeps its notes.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_aicourseindex_plugin extends restore_local_plugin {
    /**
     * Path of the notes inside course.xml.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        return [
            new restore_path_element('aicourseindex_course', $this->get_pathfor('/aicourseindex_course')),
        ];
    }

    /**
     * Store the notes in the restored course.
     *
     * @param array $data Decoded element data.
     */
    public function process_aicourseindex_course($data) {
        \local_aicourseindex\notes::set((int) $this->task->get_courseid(), (string) ($data['notes'] ?? ''));
    }
}
