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

namespace local_aicourseindex\task;

use local_aicourseindex\content\indexer;
use local_aicourseindex\hook\courses_in_use;

/**
 * Scheduled task: rebuild the material index of every course an AI course plugin uses once a night, catching
 * changes that fire no course module event (a replaced file, a renamed section).
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class refresh_indexes extends \core\task\scheduled_task {
    /**
     * Name shown in the scheduled tasks list.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_refresh_indexes', 'local_aicourseindex');
    }

    /**
     * Run the task.
     */
    public function execute() {
        global $DB;
        foreach (courses_in_use::all() as $courseid) {
            if (!$DB->record_exists('course', ['id' => $courseid])) {
                continue;
            }
            try {
                $stats = indexer::index_course($courseid);
                mtrace("local_aicourseindex: course $courseid: {$stats['fragments']} fragments");
            } catch (\Throwable $e) {
                mtrace("local_aicourseindex: course $courseid: index failed: " . $e->getMessage());
            }
        }
    }
}
