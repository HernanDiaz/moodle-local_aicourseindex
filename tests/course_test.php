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
 * Tests for what the AI course plugins share about a course: the teacher's notes, which courses keep their index
 * up to date, and course backup and restore.
 *
 * @package    local_aicourseindex
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aicourseindex\notes
 * @covers     \local_aicourseindex\course_data
 * @covers     \local_aicourseindex\hook\courses_in_use
 * @covers     \local_aicourseindex\observer
 * @covers     \local_aicourseindex\task\refresh_indexes
 * @covers     \backup_local_aicourseindex_plugin
 * @covers     \restore_local_aicourseindex_plugin
 */
final class course_test extends \advanced_testcase {
    /**
     * The notes keep the teacher who changed them; a teacher's answer is added without the student's name, while
     * the notes fit.
     */
    public function test_notes(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $courseid = (int) $generator->create_course()->id;
        $teacher = $generator->create_user();
        $student = $generator->create_user(['firstname' => 'Irene', 'lastname' => 'Soler']);
        $this->assertSame('', notes::get($courseid));

        $this->setUser($teacher);
        notes::set($courseid, "  Office hours: Tuesdays at 10.\n");
        $this->assertSame('Office hours: Tuesdays at 10.', notes::get($courseid));
        $this->assertEquals($teacher->id, course_data::get($courseid)->usermodified);

        $this->assertTrue(notes::add_answer(
            $courseid,
            "Exam. Hi, I am Irene Soler.\nIs the exam open book?",
            'Yes, Irene, you can bring your notes.',
            (int) $student->id
        ));
        $this->assertSame(
            "Office hours: Tuesdays at 10.\n\nQ: Exam. Hi, I am [STUDENT]. Is the exam open book?\n"
                . 'A: Yes, [STUDENT], you can bring your notes.',
            notes::get($courseid)
        );

        notes::set($courseid, str_repeat('x', notes::MAX_LENGTH - 10));
        $this->assertFalse(notes::add_answer($courseid, 'A question', 'A long enough answer', (int) $student->id));

        // Indexing does not change who wrote the notes.
        $this->setAdminUser();
        course_data::save($courseid, ['indexedtime' => 123]);
        $this->assertEquals($teacher->id, course_data::get($courseid)->usermodified);
        notes::set($courseid, '');
        $this->assertNull($DB->get_field('local_aicourseindex_course', 'notes', ['courseid' => $courseid]));
    }

    /**
     * Only courses a plugin says it uses are indexed: once when activities change, and every night.
     */
    public function test_courses_in_use(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $unused = $generator->create_course();
        $manager = \core\di::get(\core\hook\manager::class);
        $manager->phpunit_redirect_hook(courses_in_use::class, function (courses_in_use $hook) use ($course): void {
            $hook->add((int) $course->id);
        });

        $this->assertSame([(int) $course->id], courses_in_use::all());
        $this->assertTrue(courses_in_use::includes((int) $course->id));
        $this->assertFalse(courses_in_use::includes((int) $unused->id));

        $generator->create_module('page', ['course' => $course->id, 'content' => '<p>Dropout reduces overfitting.</p>']);
        $generator->create_module('page', ['course' => $course->id]);
        $generator->create_module('page', ['course' => $unused->id]);
        $tasks = \core\task\manager::get_adhoc_tasks('\\local_aicourseindex\\task\\reindex_course');
        $this->assertCount(1, $tasks);
        $this->assertEquals($course->id, reset($tasks)->get_custom_data()->courseid);

        $this->expectOutputRegex('/course ' . $course->id . ': \d+ fragments/');
        (new task\refresh_indexes())->execute();
        $this->assertNotEmpty(indexer::last_indexed((int) $course->id));
        $this->assertSame(0, indexer::last_indexed((int) $unused->id));
        $this->assertFalse($DB->record_exists('local_aicourseindex_chunk', ['courseid' => $unused->id]));
        $manager->phpunit_stop_redirections();
    }

    /**
     * A copy of a course keeps the teacher's notes; the index starts again.
     */
    public function test_backup_and_restore(): void {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        notes::set((int) $course->id, 'Office hours: Tuesdays.');
        course_data::save((int) $course->id, ['indexedtime' => 456]);

        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();
        $copyid = (int) \restore_dbops::create_new_course('Copy', 'COPY', $course->category);
        $restore = new \restore_controller(
            $backupid,
            $copyid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $restore->execute_precheck();
        $restore->execute_plan();
        $restore->destroy();

        $this->assertSame('Office hours: Tuesdays.', notes::get($copyid));
        $this->assertSame(0, indexer::last_indexed($copyid));
    }
}
