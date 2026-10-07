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
 * Uninstall steps for mod_mexcbt.
 *
 * Core drops the tables, the plugin config (including the platform private key), the
 * capabilities, the grade items and the course modules. This removes what core does not:
 * the cached MEXCBT JWKS.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Custom uninstallation procedure.
 *
 * @return bool
 */
function xmldb_mexcbt_uninstall() {
    try {
        \cache::make('mod_mexcbt', 'jwks')->purge();
    } catch (\Throwable $e) {
        // The cache definition may already be gone; nothing else to clean.
        debugging('mod_mexcbt uninstall: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
    return true;
}
