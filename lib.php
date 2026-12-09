<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Callback implementations for AutoTag
 *
 * @package    local_autotag
 * @copyright  2025 Christian Grévisse <christian.grevisse@uni.lu>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('LOCAL_AUTOTAG_API_OPENAI', 1);
define('LOCAL_AUTOTAG_API_BEDROCK', 2);

/**
 * Returns array of APIs
 *
 * @return array
 */
function local_autotag_get_apis() {
    return [
        LOCAL_AUTOTAG_API_OPENAI => get_string('openai', 'local_autotag'),
        LOCAL_AUTOTAG_API_BEDROCK => get_string('bedrock', 'local_autotag'),
    ];
}

/**
 * Checks the API configuration based on the site-wide settings, or throws an exception if it is invalid or missing.
 *
 * @throws \Exception If the configuration is invalid or missing
 */
function local_autotag_require_valid_settings() {
    $api = get_config('local_autotag', 'api');
    $apikey = get_config('local_autotag', 'apikey');
    $model = get_config('local_autotag', 'model');
    $region = get_config('local_autotag', 'region');

    if (empty($apikey)) {
        throw new \Exception(get_string('noapikey', 'local_autotag'));
    }

    if (empty($model)) {
        throw new \Exception(get_string('nomodel', 'local_autotag'));
    }

    if ($api == LOCAL_AUTOTAG_API_BEDROCK && empty($region)) {
        throw new \Exception(get_string('noregion', 'local_autotag'));
    }
}

/**
 * Initializes the OpenAI client according to the site-wide settings and returns both the client and the model.
 *
 * @return stdClass The initialized client and the model
 */
function local_autotag_get_api_configuration() {
    $api = get_config('local_autotag', 'api');
    $apikey = get_config('local_autotag', 'apikey');
    $model = get_config('local_autotag', 'model');
    $region = get_config('local_autotag', 'region');

    // Initialize OpenAI client.
    $clientfactory = \OpenAI::factory()->withApiKey($apikey);

    if ($api == LOCAL_AUTOTAG_API_BEDROCK) {
        $uri = "https://bedrock-mantle." . $region . ".api.aws/openai/v1";
        $clientfactory = $clientfactory->withBaseUri($uri);
    }

    $client = $clientfactory->withHttpClient(new \GuzzleHttp\Client(['timeout' => 600]))->make();

    return (object) [
        "client" => $client,
        "model" => $model,
    ];
}

/**
 * Add the AutoTag button to the add/edit resource page
 *
 * @param moodleform $formwrapper Moodleform wrapper
 * @param MoodleQuickForm $mform Moodle Mform that we want to add our code to.
 */
function local_autotag_coursemodule_standard_elements($formwrapper, $mform) {
    $context = context_course::instance($formwrapper->get_course()->id);
    $resourceid = $formwrapper->get_current()->coursemodule;

    // Only enable this for resource modules.
    if ($formwrapper->get_current()->modulename != 'resource') {
        return;
    }

    $mform->addElement('header', 'autotagsection', get_string('pluginname', 'local_autotag'));

    // Add a button to the form.
    $mform->addElement('button', 'autotagbutton', get_string('pluginname', 'local_autotag'));
    $mform->addHelpButton('autotagbutton', 'autotagbutton', 'local_autotag');

    // Add Javascript module.
    global $PAGE;
    $PAGE->requires->js_call_amd('local_autotag/autotag', 'init', [$resourceid]);
}

/**
 * Get the name, extension and path on the file storage for the first file associated to a resource (if any).
 *
 * @param int $resourceid The ID of the resource
 * @return stdClass The file info
 */
function local_autotag_get_fileinfo_for_resource(int $resourceid) {
    $fs = get_file_storage();
    $cmid = context_module::instance($resourceid)->id;
    $files = $fs->get_area_files($cmid, 'mod_resource', 'content', 0, 'filename', false);
    $file = reset($files);

    if ($file) {
        $filename = $file->get_filename();
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $path = $fs->get_file_system()->get_remote_path_from_storedfile($file);

        return (object) [
            "file" => $file,
            "name" => $filename,
            "extension" => strtolower($extension),
            "path" => $path,
        ];
    } else {
        return null;
    }
}
