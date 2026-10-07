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
 * Review availability (テスト結果レビュー), computed on read from the DL metadata and the latest
 * AGS activityProgress [SPEC DL-4; V6 p.53].
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class review {
    /**
     * The reviewableStatus values stored on the activity.
     *
     * @param \stdClass $mexcbt
     * @return string[]
     */
    public static function get_statuses(\stdClass $mexcbt): array {
        $list = array_map('trim', explode(',', (string) ($mexcbt->reviewstatuses ?? '')));
        return array_values(array_filter($list, fn($s) => $s !== ''));
    }

    /**
     * Whether a review launch is enabled for an examinee.
     *
     * @param \stdClass $mexcbt
     * @param \stdClass|null $grade the examinee's mexcbt_grade row
     * @return bool
     */
    public static function is_available(\stdClass $mexcbt, ?\stdClass $grade): bool {
        if (empty($mexcbt->reviewable) || trim((string) ($mexcbt->reviewurl ?? '')) === '' || !$grade) {
            return false;
        }
        return in_array((string) $grade->activityprogress, self::get_statuses($mexcbt), true);
    }
}
