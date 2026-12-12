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

use local_aicourseindex\ai\result;

/**
 * Tests for the audit log shared by the AI course plugins.
 *
 * @package    local_aicourseindex
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aicourseindex\audit
 * @covers     \local_aicourseindex\task\clean_log
 */
final class audit_test extends \advanced_testcase {
    /**
     * Each entry says which plugin wrote it and what it is about there; daily limits count one plugin's action.
     */
    public function test_entries(): void {
        global $DB;
        $this->resetAfterTest();
        $courseid = (int) $this->getDataGenerator()->create_course()->id;
        $ok = new result(true, '{"answer": "Yes"}', null, 1000, 200, 'aiprovider_openai', 'gpt-4o', 1500);
        $failed = new result(false, '', '500: Provider down', durationms: 30);

        $call = audit::ai_call('local_aiforumassist', $courseid, 'answer', 'What is dropout?', $ok);
        audit::set_item($call, 7);
        $failedcall = audit::ai_call('local_aiforumassist', $courseid, 'answer', 'And L2?', $failed);
        audit::ai_call('local_other', $courseid, 'answer', 'Hello', $ok);
        audit::record('local_aiforumassist', $courseid, 'publish', 7, 5);

        $entry = $DB->get_record('local_aicourseindex_log', ['id' => $call], '*', MUST_EXIST);
        $this->assertSame('local_aiforumassist', $entry->component);
        $this->assertEquals(7, $entry->itemid);
        $this->assertSame('{"answer": "Yes"}', $entry->response);
        $this->assertSame(hash('sha256', 'What is dropout?'), $entry->prompthash);
        $this->assertSame('gpt-4o', $entry->model);
        $this->assertNull($DB->get_field('local_aicourseindex_log', 'response', ['id' => $failedcall]));
        $this->assertSame('500: Provider down', $DB->get_field('local_aicourseindex_log', 'error', ['id' => $failedcall]));

        $this->assertSame(2, audit::count_since('local_aiforumassist', $courseid, 'answer', time() - DAYSECS));
        $this->assertSame(1, audit::count_since('local_aiforumassist', $courseid, 'publish', 0));
        $this->assertSame(0, audit::count_since('local_aiforumassist', $courseid, 'answer', time() + 10));
    }

    /**
     * The text sent to the AI and its response leave the log after the site's retention time; the rest stays.
     */
    public function test_old_prompts_are_forgotten(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $now = time();
        $entry = fn(int $age): int => (int) $DB->insert_record('local_aicourseindex_log', (object) [
            'courseid' => $course->id, 'component' => 'local_aiforumassist', 'itemid' => 0, 'userid' => 0,
            'action' => 'answer', 'prompthash' => 'x', 'prompt' => 'What is dropout?',
            'response' => '{"answer": "It switches off neurons."}', 'durationms' => 0, 'timecreated' => $now - $age,
        ]);
        $old = $entry(31 * DAYSECS);
        $recent = $entry(29 * DAYSECS);

        $this->assertSame(1, audit::forget_old($now));
        $this->assertNull($DB->get_field('local_aicourseindex_log', 'prompt', ['id' => $old]));
        $this->assertNull($DB->get_field('local_aicourseindex_log', 'response', ['id' => $old]));
        $this->assertSame('answer', $DB->get_field('local_aicourseindex_log', 'action', ['id' => $old]));
        $this->assertSame('What is dropout?', $DB->get_field('local_aicourseindex_log', 'prompt', ['id' => $recent]));
        $this->assertSame(0, audit::forget_old($now));

        // The nightly task does the same, with the site's retention time.
        set_config('logretention', 7 * DAYSECS, 'local_aicourseindex');
        $this->expectOutputRegex('/texts removed from 1 log entries/');
        (new task\clean_log())->execute();
        $this->assertNull($DB->get_field('local_aicourseindex_log', 'prompt', ['id' => $recent]));

        // 0 keeps them.
        $kept = $entry(90 * DAYSECS);
        set_config('logretention', 0, 'local_aicourseindex');
        $this->assertSame(0, audit::forget_old($now));
        $this->assertSame('What is dropout?', $DB->get_field('local_aicourseindex_log', 'prompt', ['id' => $kept]));
    }

    /**
     * A plugin can remove the texts about some of its items, e.g. a student's questions, keeping the entries.
     */
    public function test_forget_items(): void {
        global $DB;
        $this->resetAfterTest();
        $courseid = (int) $this->getDataGenerator()->create_course()->id;
        $ok = new result(true, 'Answer', null, 1, 1, 'aiprovider_openai', null, 10);
        $mine = audit::ai_call('local_aiforumassist', $courseid, 'answer', 'Question of item 3', $ok, 3);
        $other = audit::ai_call('local_aiforumassist', $courseid, 'answer', 'Question of item 4', $ok, 4);
        $elsewhere = audit::ai_call('local_other', $courseid, 'answer', 'Item 3 of another plugin', $ok, 3);

        audit::forget_items('local_aiforumassist', [3]);
        audit::forget_items('local_aiforumassist', []);

        $this->assertNull($DB->get_field('local_aicourseindex_log', 'prompt', ['id' => $mine]));
        $this->assertNull($DB->get_field('local_aicourseindex_log', 'response', ['id' => $mine]));
        $this->assertSame('Question of item 4', $DB->get_field('local_aicourseindex_log', 'prompt', ['id' => $other]));
        $this->assertSame('Item 3 of another plugin', $DB->get_field('local_aicourseindex_log', 'prompt', ['id' => $elsewhere]));
        $this->assertSame(3, $DB->count_records('local_aicourseindex_log'));
    }
}
