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

namespace local_aicourseindex\hook;

/**
 * Asks the AI course plugins which courses use the index of their materials, so the index is kept up to date
 * there (every night, and when an activity changes) and nowhere else.
 *
 * A plugin listens to it in its db/hooks.php and calls add() with the courses where it is on. When the hook
 * asks about one course ($courseid set), only that course matters.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Ask which courses use the index of their materials (AI Course Index)')]
#[\core\attribute\tags('course', 'ai')]
final class courses_in_use {
    /** @var int[] Courses in use, id => id. */
    private array $courseids = [];

    /**
     * Constructor.
     *
     * @param int|null $courseid The only course that matters, or null for all of them.
     */
    public function __construct(
        /** @var int|null The only course that matters, or null for all of them. */
        public readonly ?int $courseid = null,
    ) {
    }

    /**
     * Say that some courses use the index.
     *
     * @param int ...$courseids Courses.
     */
    public function add(int ...$courseids): void {
        foreach ($courseids as $courseid) {
            if ($this->courseid === null || $this->courseid === $courseid) {
                $this->courseids[$courseid] = $courseid;
            }
        }
    }

    /**
     * The courses the plugins said use the index.
     *
     * @return int[]
     */
    public function get_courseids(): array {
        return array_values($this->courseids);
    }

    /**
     * Every course that uses the index, according to the plugins installed.
     *
     * @return int[]
     */
    public static function all(): array {
        $hook = new self();
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_courseids();
    }

    /**
     * Whether a course uses the index.
     *
     * @param int $courseid The course.
     * @return bool
     */
    public static function includes(int $courseid): bool {
        $hook = new self($courseid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return in_array($courseid, $hook->get_courseids(), true);
    }
}
