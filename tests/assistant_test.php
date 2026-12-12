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
 * Tests for the AI assistant's user: created on demand, named and pictured from the site settings, taken over from
 * AI Forum Pro's earlier versions, and deleted on uninstall.
 *
 * @package    local_aicourseindex
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aicourseindex\assistant
 */
final class assistant_test extends \advanced_testcase {
    /**
     * Tiko is a user who cannot log in, with the fox picture; it is created again if someone deletes it.
     */
    public function test_user(): void {
        global $DB;
        $this->resetAfterTest();
        $id = assistant::user_id();
        $user = $DB->get_record('user', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame(assistant::USERNAME, $user->username);
        $this->assertSame('nologin', $user->auth);
        $this->assertSame('Tiko', $user->firstname);
        $this->assertSame('(AI assistant)', $user->lastname);
        $this->assertNotEmpty($user->picture);
        $this->assertSame($id, assistant::user_id());

        delete_user($user);
        $this->assertNotEquals($id, assistant::user_id());
    }

    /**
     * The name and picture chosen in the site settings are given to the assistant's user; emptied, they bring
     * Tiko back.
     */
    public function test_name_and_picture(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/aicourseindex/lib.php');
        $this->resetAfterTest();
        $id = assistant::user_id();
        $fox = $this->picture_hash($id);
        $this->assertNotSame('', $fox);

        set_config('assistantname', ' <b>Nova</b> ', 'local_aicourseindex');
        $files = get_file_storage();
        $area = [
            'contextid' => \context_system::instance()->id, 'component' => 'local_aicourseindex',
            'filearea' => assistant::PICTURE_AREA, 'itemid' => 0,
        ];
        $files->create_file_from_string($area + ['filepath' => '/', 'filename' => 'nova.png'], $this->png());
        local_aicourseindex_assistant_updated('s_local_aicourseindex_assistantname');

        $user = $DB->get_record('user', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame('Nova', assistant::name());
        $this->assertSame('Nova', $user->firstname);
        $this->assertStringContainsString('I am Nova, an AI assistant.', $user->description);
        $this->assertNotSame($fox, $this->picture_hash($id));

        set_config('assistantname', str_repeat('a', 80), 'local_aicourseindex');
        $this->assertSame(assistant::MAX_NAME, \core_text::strlen(assistant::name()));

        set_config('assistantname', '', 'local_aicourseindex');
        $files->delete_area_files($area['contextid'], $area['component'], $area['filearea'], 0);
        local_aicourseindex_assistant_updated();
        $this->assertSame('Tiko', $DB->get_field('user', 'firstname', ['id' => $id]));
        $this->assertSame($fox, $this->picture_hash($id));
    }

    /**
     * Installed next to AI Forum Pro v0.5, it takes over that plugin's assistant, so its posts keep their author.
     */
    public function test_install_takes_over_the_forum_assistant(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/aicourseindex/db/install.php');
        $this->resetAfterTest();
        assistant::delete();
        $legacy = $this->getDataGenerator()->create_user(['username' => 'aiforumassist_tiko', 'auth' => 'nologin']);

        $this->assertTrue(xmldb_local_aicourseindex_install());
        $this->assertSame((int) $legacy->id, assistant::user_id());
        $this->assertSame(assistant::USERNAME, $DB->get_field('user', 'username', ['id' => $legacy->id]));
    }

    /**
     * Uninstalling the plugin deletes the assistant's user.
     */
    public function test_uninstall_deletes_the_assistant(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/aicourseindex/db/uninstall.php');
        $this->resetAfterTest();
        $id = assistant::user_id();

        $this->assertTrue(xmldb_local_aicourseindex_uninstall());
        $this->assertEquals(1, $DB->get_field('user', 'deleted', ['id' => $id]));
        $this->assertFalse(get_config('local_aicourseindex', 'assistantuserid'));
        $this->assertTrue(xmldb_local_aicourseindex_uninstall());
    }

    /**
     * Content hash of a user's profile picture.
     *
     * @param int $userid The user.
     * @return string Empty without a picture.
     */
    private function picture_hash(int $userid): string {
        $file = get_file_storage()->get_file(\context_user::instance($userid)->id, 'user', 'icon', 0, '/', 'f1.png');
        return $file ? $file->get_contenthash() : '';
    }

    /**
     * A small red square.
     *
     * @return string PNG image.
     */
    private function png(): string {
        $image = imagecreatetruecolor(64, 64);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
        ob_start();
        imagepng($image);
        return ob_get_clean();
    }
}
