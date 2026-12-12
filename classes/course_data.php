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

namespace local_aicourseindex;

/**
 * What the AI course plugins share about a course (table local_aicourseindex_course): the teacher's notes
 * and when the materials were last indexed.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_data {
    /** Values of a course with nothing stored yet. */
    public const DEFAULTS = ['notes' => null, 'indexedtime' => 0];

    /**
     * A course's row, with defaults when there is none.
     *
     * @param int $courseid The course.
     * @return \stdClass Row of {local_aicourseindex_course} (id 0 when not stored yet).
     */
    public static function get(int $courseid): \stdClass {
        global $DB;
        $record = $DB->get_record('local_aicourseindex_course', ['courseid' => $courseid]);
        return $record ?: (object) (['id' => 0, 'courseid' => $courseid, 'usermodified' => 0] + self::DEFAULTS);
    }

    /**
     * Store some values of a course.
     *
     * @param int $courseid The course.
     * @param array $values Field => value, any subset of DEFAULTS. Changing the notes records who did it.
     * @return \stdClass The stored row.
     */
    public static function save(int $courseid, array $values): \stdClass {
        global $DB, $USER;
        $record = self::get($courseid);
        foreach (array_intersect_key($values, self::DEFAULTS) as $field => $value) {
            $record->$field = $value;
        }
        if (array_key_exists('notes', $values)) {
            $record->usermodified = (int) ($USER->id ?? 0);
        }
        $record->timemodified = time();
        if ($record->id) {
            $DB->update_record('local_aicourseindex_course', $record);
        } else {
            unset($record->id);
            $record->timecreated = $record->timemodified;
            $record->id = $DB->insert_record('local_aicourseindex_course', $record);
        }
        return $record;
    }
}
