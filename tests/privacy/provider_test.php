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

namespace local_aicourseindex\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_aicourseindex\ai\result;
use local_aicourseindex\audit;
use local_aicourseindex\notes;

/**
 * Tests for the privacy provider of AI Course Index.
 *
 * @package    local_aicourseindex
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aicourseindex\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass Teacher who tried the assistant and wrote the notes. */
    private \stdClass $teacher;

    /** @var \stdClass Teacher who published a draft. */
    private \stdClass $other;

    /**
     * A teacher's tried question and notes, another teacher's decision, and a background call about a student.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->teacher = $generator->create_user();
        $this->other = $generator->create_user();
        $ok = new result(true, 'Dropout switches off neurons.', null, 10, 5, 'aiprovider_openai', null, 100);
        $courseid = (int) $this->course->id;
        audit::ai_call('local_aiforumassist', $courseid, 'preview', 'What does dropout do?', $ok, 0, (int) $this->teacher->id);
        audit::ai_call('local_aiforumassist', $courseid, 'answer', '[STUDENT] asks: what is dropout?', $ok, 9);
        audit::record('local_aiforumassist', $courseid, 'publish', 9, (int) $this->other->id);
        $this->setUser($this->teacher);
        notes::set($courseid, 'Office hours: Tuesdays.');
        $this->setUser(null);
    }

    /**
     * The course context holds data of both teachers, nobody else.
     */
    public function test_contexts_and_users(): void {
        $context = \context_course::instance($this->course->id);
        $contexts = fn(\stdClass $user): array => array_map(
            'intval',
            provider::get_contexts_for_userid((int) $user->id)->get_contextids()
        );
        $this->assertSame([(int) $context->id], $contexts($this->teacher));
        $this->assertSame([(int) $context->id], $contexts($this->other));
        $this->assertSame([], $contexts($this->getDataGenerator()->create_user()));

        $userlist = new userlist($context, 'local_aicourseindex');
        provider::get_users_in_context($userlist);
        $expected = [(int) $this->teacher->id, (int) $this->other->id];
        sort($expected);
        $actual = array_values(array_unique(array_filter(array_map('intval', $userlist->get_userids()))));
        sort($actual);
        $this->assertSame($expected, $actual);
    }

    /**
     * A teacher gets their log entries and the notes they wrote.
     */
    public function test_export(): void {
        $context = \context_course::instance($this->course->id);
        $this->export_context_data_for_user((int) $this->teacher->id, $context, 'local_aicourseindex');
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_aicourseindex')]);
        $this->assertCount(1, $data->log);
        $this->assertSame('preview', $data->log[0]->action);
        $this->assertSame('What does dropout do?', $data->log[0]->prompt);
        $this->assertSame('Office hours: Tuesdays.', $data->notes->text);
    }

    /**
     * Deleting a teacher keeps their entries without them or the texts they sent, and anonymises the notes.
     */
    public function test_delete_for_users(): void {
        global $DB;
        $context = \context_course::instance($this->course->id);
        provider::delete_data_for_user(new approved_contextlist($this->teacher, 'local_aicourseindex', [$context->id]));
        $preview = $DB->get_record('local_aicourseindex_log', ['action' => 'preview'], '*', MUST_EXIST);
        $this->assertEquals(0, $preview->userid);
        $this->assertNull($preview->prompt);
        $this->assertNull($preview->response);
        $this->assertEquals(0, $DB->get_field('local_aicourseindex_course', 'usermodified', ['courseid' => $this->course->id]));
        $this->assertSame('Office hours: Tuesdays.', notes::get((int) $this->course->id));
        $call = $DB->get_record('local_aicourseindex_log', ['itemid' => 9, 'action' => 'answer'], '*', MUST_EXIST);
        $this->assertSame('[STUDENT] asks: what is dropout?', $call->prompt);

        provider::delete_data_for_users(new approved_userlist($context, 'local_aicourseindex', [(int) $this->other->id]));
        $this->assertSame(0, $DB->count_records('local_aicourseindex_log', ['userid' => $this->other->id]));
        $this->assertSame(3, $DB->count_records('local_aicourseindex_log'));
    }

    /**
     * Deleting a course's data removes its log; the notes and the index are about the course, not people.
     */
    public function test_delete_all_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context(\context_course::instance($this->course->id));
        $this->assertSame(0, $DB->count_records('local_aicourseindex_log'));
        $this->assertEquals(0, $DB->get_field('local_aicourseindex_course', 'usermodified', ['courseid' => $this->course->id]));
    }
}
