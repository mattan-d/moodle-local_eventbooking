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
 * Plugin library.
 *
 * @package    local_eventbooking
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Serve event banners and editor files.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function local_eventbooking_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;

    if ($context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }
    if (!in_array($filearea, ['banner', 'intro', 'marketing'], true)) {
        return false;
    }

    // Visible event banners are used in the confirmation email, which is opened
    // without a Moodle session. Other files stay behind the normal login.
    $itemid = (int) ($args[0] ?? 0);
    $publicbanner = false;
    if ($filearea === 'banner' && $itemid) {
        $event = $DB->get_record('local_eventbooking', ['id' => $itemid], 'id, visible', IGNORE_MISSING);
        $publicbanner = $event && (int) $event->visible === 1;
    }
    if (!$publicbanner) {
        require_login(null, false);
        if (!has_capability('local/eventbooking:view', $context) &&
                !has_capability('local/eventbooking:manage', $context)) {
            return false;
        }
    }

    $itemid = (int) array_shift($args);
    $filename = array_pop($args);
    if ($filename === null) {
        return false;
    }
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'local_eventbooking', $filearea, $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Add the events link on Moodle releases older than 4.4.
 *
 * @return void
 */
function local_eventbooking_before_http_headers() {
    \local_eventbooking\hook_callbacks::extend_primary_navigation_legacy();
}
