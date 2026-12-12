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
 * The teacher's notes for the assistant in a course: what students ask that is not in the materials (office
 * hours, how the exam works). The assistant uses them like the materials, so they go to the AI with every
 * question.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notes {
    /** Longest notes, in characters: they go with every question to the AI. */
    public const MAX_LENGTH = 10000;

    /**
     * The notes of a course.
     *
     * @param int $courseid The course.
     * @return string Plain text, '' when there are none.
     */
    public static function get(int $courseid): string {
        return (string) course_data::get($courseid)->notes;
    }

    /**
     * Replace the notes of a course.
     *
     * @param int $courseid The course.
     * @param string $notes Plain text; '' removes them.
     */
    public static function set(int $courseid, string $notes): void {
        $notes = trim($notes);
        course_data::save($courseid, ['notes' => $notes === '' ? null : $notes]);
    }

    /**
     * Add a question and the teacher's answer to the notes, so the assistant can answer it next time. The
     * student's names are always removed: the notes go to the AI with every question.
     *
     * @param int $courseid The course.
     * @param string $question The student's question (plain text).
     * @param string $answer The teacher's answer (plain text).
     * @param int $studentid Who asked.
     * @return bool False when the notes would be too long.
     */
    public static function add_answer(int $courseid, string $question, string $answer, int $studentid): bool {
        [$names, $identifiers] = name_redactor::terms_for_users([$studentid]);
        $clean = fn(string $text): string => trim(preg_replace('/\s+/u', ' ', name_redactor::redact($text, $names, $identifiers)));
        $entry = 'Q: ' . $clean($question) . "\nA: " . $clean($answer);
        $notes = trim(self::get($courseid));
        $notes = $notes === '' ? $entry : $notes . "\n\n" . $entry;
        if (\core_text::strlen($notes) > self::MAX_LENGTH) {
            return false;
        }
        self::set($courseid, $notes);
        return true;
    }
}
