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

/**
 * Site settings of AI Course Index: Site administration > Plugins > Local plugins > AI Course Index.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    require_once($CFG->dirroot . '/local/aicourseindex/lib.php');   // The callback of the assistant's settings.
    $settings = new admin_settingpage('local_aicourseindex_settings', get_string('pluginname', 'local_aicourseindex'));

    $settings->add(new admin_setting_heading(
        'local_aicourseindex/intro',
        '',
        get_string('setting_intro', 'local_aicourseindex')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_aicourseindex/redactnames',
        get_string('setting_redactnames', 'local_aicourseindex'),
        get_string('setting_redactnames_desc', 'local_aicourseindex'),
        1
    ));
    $settings->add(new admin_setting_configduration(
        'local_aicourseindex/logretention',
        get_string('setting_logretention', 'local_aicourseindex'),
        get_string('setting_logretention_desc', 'local_aicourseindex'),
        \local_aicourseindex\audit::DEFAULT_RETENTION,
        DAYSECS
    ));

    // The assistant's user: name and picture (Tiko the fox by default).
    $settings->add(new admin_setting_heading(
        'local_aicourseindex/assistantheading',
        get_string('setting_assistant_heading', 'local_aicourseindex'),
        get_string('setting_assistant_heading_desc', 'local_aicourseindex')
    ));
    $setting = new admin_setting_configtext(
        'local_aicourseindex/assistantname',
        get_string('setting_assistantname', 'local_aicourseindex'),
        get_string('setting_assistantname_desc', 'local_aicourseindex'),
        \local_aicourseindex\assistant::DEFAULT_NAME,
        PARAM_TEXT,
        30
    );
    $setting->set_updatedcallback('local_aicourseindex_assistant_updated');
    $settings->add($setting);
    $setting = new admin_setting_configstoredfile(
        'local_aicourseindex/assistantpicture',
        get_string('setting_assistantpicture', 'local_aicourseindex'),
        get_string('setting_assistantpicture_desc', 'local_aicourseindex'),
        \local_aicourseindex\assistant::PICTURE_AREA,
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.gif']]
    );
    $setting->set_updatedcallback('local_aicourseindex_assistant_updated');
    $settings->add($setting);

    $ADMIN->add('localplugins', $settings);
}
