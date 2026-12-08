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

namespace mod_mexcbt\local\ags;

use mod_mexcbt\platform;

/**
 * AGS line item resource (GET) (AGS 2.0 §3.2).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lineitem {
    /** @var string Media type. */
    public const CONTENT_TYPE = 'application/vnd.ims.lis.v2.lineitem+json';

    /**
     * The line item JSON for an activity.
     *
     * @param \stdClass $mexcbt
     * @return array
     */
    public static function to_array(\stdClass $mexcbt): array {
        $label = trim((string) $mexcbt->name);
        $item = [
            'id' => platform::get_lineitem_url((int) $mexcbt->course, (string) $mexcbt->lineitemid),
            'scoreMaximum' => (float) $mexcbt->grade,
            'label' => $label !== '' ? $label : get_string('defaultname', 'mod_mexcbt'),
            'resourceLinkId' => (string) $mexcbt->resourcelinkid,
        ];
        if (!empty($mexcbt->timeopen)) {
            $item['startDateTime'] = gmdate('Y-m-d\TH:i:s\Z', (int) $mexcbt->timeopen);
        }
        if (!empty($mexcbt->timeclose)) {
            $item['endDateTime'] = gmdate('Y-m-d\TH:i:s\Z', (int) $mexcbt->timeclose);
        }
        return $item;
    }

    /**
     * GET handler.
     *
     * @param \stdClass $mexcbt
     * @return response
     */
    public static function get(\stdClass $mexcbt): response {
        return response::json(200, self::to_array($mexcbt), self::CONTENT_TYPE);
    }
}
