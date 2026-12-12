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

namespace local_aicourseindex\output;

use html_writer;
use local_aicourseindex\content\indexer;

/**
 * For teachers: what the last indexing could read of each activity and file of a course, folded, with the
 * problems first (scanned PDFs, videos, file types it cannot read).
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class index_report {
    /**
     * The report as a folded list.
     *
     * @param int $courseid The course.
     * @param string $name The assistant's name.
     * @return string HTML, '' when the course was never indexed.
     */
    public static function render(int $courseid, string $name): string {
        $rows = indexer::report($courseid);
        // A resource or folder read fine is told by its files: leave out its own row (its name and description).
        $titles = array_map(fn($row) => $row->title, $rows);
        $rows = array_filter($rows, fn($row) => $row->status !== indexer::OK
            || !preg_grep('/^' . preg_quote($row->title . ' · ', '/') . '/u', $titles));
        if (!$rows) {
            return '';
        }
        $fine = [indexer::OK, indexer::HIDDEN, indexer::LINK];
        $problems = count(array_filter($rows, fn($row) => !in_array($row->status, $fine, true)));
        $links = count(array_filter($rows, fn($row) => $row->status === indexer::LINK));
        $items = [];
        foreach ($rows as $row) {
            $label = get_string('source_' . $row->status, 'local_aicourseindex');
            if ($row->status === indexer::OK) {
                $label = get_string('source_ok_fragments', 'local_aicourseindex', $row->fragments);
            }
            $class = in_array($row->status, $fine, true) ? 'text-muted' : 'text-danger';
            $items[] = s($row->title) . ' — ' . html_writer::span(s($label), $class);
        }
        $summary = get_string('source_summary', 'local_aicourseindex', (object) [
            'name' => $name, 'total' => count($rows), 'problems' => $problems, 'links' => $links,
        ]);
        $list = html_writer::alist($items, ['class' => 'small mb-0']);
        return html_writer::tag('details', html_writer::tag('summary', s($summary)) . $list);
    }
}
