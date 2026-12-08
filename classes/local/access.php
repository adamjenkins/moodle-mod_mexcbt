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

namespace mod_mexcbt\local;

/**
 * Access rules shared by the page scripts and services: the module's enabled state and the course's
 * separate groups.
 *
 * The activity does not support activity-level groups (FEATURE_GROUPS is false), so the course's group
 * mode decides: in separate groups, a viewer without moodle/site:accessallgroups sees and reviews only
 * the members of their own groups.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /**
     * Whether the MEXCBT activity module is enabled on the site (Site administration > Plugins >
     * Activity modules > Manage activities).
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return (bool) \core\plugininfo\mod::get_enabled_plugin('mexcbt');
    }

    /**
     * Throw when the module is disabled.
     *
     * @return void
     * @throws \moodle_exception error:moduledisabled
     */
    public static function require_enabled(): void {
        if (!self::is_enabled()) {
            throw new \moodle_exception('error:moduledisabled', 'mod_mexcbt');
        }
    }

    /**
     * The groups a viewer is limited to, or null when the viewer may see every user.
     *
     * @param \stdClass $course course record (groupmode)
     * @param \context $context the activity context
     * @param int $viewerid
     * @return int[]|null group ids (possibly empty: the viewer sees nobody), null = no restriction
     */
    public static function get_viewer_groupids(\stdClass $course, \context $context, int $viewerid): ?array {
        if ((int) ($course->groupmode ?? NOGROUPS) !== SEPARATEGROUPS) {
            return null;
        }
        if (has_capability('moodle/site:accessallgroups', $context, $viewerid)) {
            return null;
        }
        return array_map('intval', array_keys(groups_get_all_groups((int) $course->id, $viewerid)));
    }

    /**
     * Whether a viewer may see the results of, and open a review for, an examinee.
     *
     * The examinee must be actively enrolled in the activity's course and, in separate groups, share a
     * group with the viewer. The caller checks the viewer's capability.
     *
     * @param \stdClass $course
     * @param \context $context the activity context
     * @param int $viewerid
     * @param int $userid the examinee
     * @return bool
     */
    public static function can_see_examinee(\stdClass $course, \context $context, int $viewerid, int $userid): bool {
        if (!is_enrolled(\context_course::instance((int) $course->id), $userid, '', true)) {
            return false;
        }
        $groupids = self::get_viewer_groupids($course, $context, $viewerid);
        if ($groupids === null) {
            return true;
        }
        foreach ($groupids as $groupid) {
            if (groups_is_member($groupid, $userid)) {
                return true;
            }
        }
        return false;
    }
}
