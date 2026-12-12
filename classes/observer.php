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

use local_aicourseindex\content\indexer;
use local_aicourseindex\hook\courses_in_use;

/**
 * Event observers: refresh a course's index when its materials change, if an AI course plugin uses it there.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * An activity was added, changed or deleted: refresh the course's index in the background.
     *
     * @param \core\event\base $event course_module_created, course_module_updated or course_module_deleted.
     */
    public static function course_module_changed(\core\event\base $event): void {
        if ($event->courseid && courses_in_use::includes((int) $event->courseid)) {
            indexer::queue((int) $event->courseid);
        }
    }
}
