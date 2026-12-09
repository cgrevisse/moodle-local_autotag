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
 * Plugin administration pages are defined here.
 *
 * @package     local_autotag
 * @category    admin
 * @copyright   2025 Christian Grévisse <christian.grevisse@uni.lu>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/autotag/lib.php');

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_autotag', get_string('pluginname', 'local_autotag'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        // API (OpenAI or Bedrock Mantle).
        $settings->add(new admin_setting_configselect(
            'local_autotag/api',
            get_string('api', 'local_autotag'),
            '',
            LOCAL_AUTOTAG_API_OPENAI,
            local_autotag_get_apis()
        ));

        // API Key.
        $settings->add(new admin_setting_configpasswordunmask(
            'local_autotag/apikey',
            get_string('apikey', 'local_autotag'),
            get_string('apikey_help', 'local_autotag'),
            '',
        ));

        // Model.
        $settings->add(new admin_setting_configtext(
            'local_autotag/model',
            get_string('model', 'local_autotag'),
            get_string('model_help', 'local_autotag'),
            'gpt-6.2-sol',
        ));

        // Region.
        $settings->add(new admin_setting_configtext(
            'local_autotag/region',
            get_string('region', 'local_autotag'),
            get_string('region_help', 'local_autotag'),
            '',
        ));
    }
}
