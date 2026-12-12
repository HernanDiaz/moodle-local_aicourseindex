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
 * The AI assistant (Tiko by default) of the AI course plugins: the user that signs what it posts and makes
 * their background AI calls.
 *
 * A user without login (auth "nologin"), with a profile that says it is an AI. Its first name and picture
 * come from the site settings (Tiko and the fox mascot by default); its last name is always "(AI assistant)"
 * in the site's language.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assistant {
    /** Username of the assistant's user. */
    public const USERNAME = 'aicourseindex_assistant';

    /** Name of the assistant when the site setting is empty. */
    public const DEFAULT_NAME = 'Tiko';

    /** Longest name the setting accepts. */
    public const MAX_NAME = 50;

    /** File area (system context) of the picture chosen in the site settings. */
    public const PICTURE_AREA = 'assistantpicture';

    /**
     * The assistant's name, from the site settings.
     *
     * @return string
     */
    public static function name(): string {
        $name = trim(strip_tags((string) get_config('local_aicourseindex', 'assistantname')));
        return $name === '' ? self::DEFAULT_NAME : \core_text::substr($name, 0, self::MAX_NAME);
    }

    /**
     * Id of the assistant's user, created when it does not exist.
     *
     * @return int
     */
    public static function user_id(): int {
        global $DB;
        $id = (int) get_config('local_aicourseindex', 'assistantuserid');
        if ($id && $DB->record_exists('user', ['id' => $id, 'deleted' => 0])) {
            return $id;
        }
        return (int) self::create()->id;
    }

    /**
     * Create the assistant's user (or adopt an existing one with its username) and remember its id.
     *
     * @return \stdClass The user record.
     */
    public static function create(): \stdClass {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');

        $user = $DB->get_record('user', ['username' => self::USERNAME, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0]);
        if (!$user) {
            $lang = $CFG->lang ?: 'en';
            $strings = get_string_manager();
            $user = (object) [
                'auth' => 'nologin',
                'username' => self::USERNAME,
                'firstname' => self::name(),
                'lastname' => $strings->get_string('assistant_lastname', 'local_aicourseindex', null, $lang),
                'email' => \core_user::get_noreply_user()->email,
                'emailstop' => 1,
                'maildisplay' => 0,
                'confirmed' => 1,
                'mnethostid' => $CFG->mnet_localhost_id,
                'lang' => $lang,
                'description' => $strings->get_string('assistant_description', 'local_aicourseindex', self::name(), $lang),
                'descriptionformat' => FORMAT_HTML,
            ];
            // Moodle 5.3 replaced user_create_user() (MDL-82650).
            $user->id = method_exists(\core\user::class, 'create_user')
                ? \core\user::create_user($user, false, false)
                : user_create_user($user, false, false);
            self::set_picture((int) $user->id);
        }
        set_config('assistantuserid', $user->id, 'local_aicourseindex');
        return $user;
    }

    /**
     * Bring the assistant's user in line with the site settings: name, profile text and picture.
     */
    public static function sync(): void {
        global $CFG, $DB;
        $id = self::user_id();
        $lang = $CFG->lang ?: 'en';
        $strings = get_string_manager();
        $DB->update_record('user', (object) [
            'id' => $id,
            'firstname' => self::name(),
            'lastname' => $strings->get_string('assistant_lastname', 'local_aicourseindex', null, $lang),
            'description' => $strings->get_string('assistant_description', 'local_aicourseindex', self::name(), $lang),
            'descriptionformat' => FORMAT_HTML,
            'timemodified' => time(),
        ]);
        self::set_picture($id);
    }

    /**
     * Delete the assistant's user. What it posted stays, shown like the posts of any deleted user.
     */
    public static function delete(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');
        $id = (int) get_config('local_aicourseindex', 'assistantuserid');
        $user = $id ? $DB->get_record('user', ['id' => $id, 'deleted' => 0]) : false;
        $user = $user ?: $DB->get_record('user', [
            'username' => self::USERNAME, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0,
        ]);
        if ($user) {
            delete_user($user);
        }
        unset_config('assistantuserid', 'local_aicourseindex');
    }

    /**
     * Give the assistant its picture: the one chosen in the site settings, or Tiko the fox.
     *
     * @param int $userid The assistant's user.
     */
    private static function set_picture(int $userid): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/gdlib.php');
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'local_aicourseindex',
            self::PICTURE_AREA,
            0,
            'id',
            false
        );
        $temp = $files ? reset($files)->copy_content_to_temp() : false;
        try {
            $path = $temp ?: __DIR__ . '/../pix/tiko.png';
            $iconid = process_new_icon(\context_user::instance($userid), 'user', 'icon', 0, $path);
        } finally {
            if ($temp && file_exists($temp)) {
                unlink($temp);
            }
        }
        if ($iconid) {
            $DB->set_field('user', 'picture', $iconid, ['id' => $userid]);
        }
    }
}
