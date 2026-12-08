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

use ltisource_eportal\identity;
use mod_mexcbt\platform;

/**
 * AGS results container (GET) (AGS 2.0 §3.3); userId values are the users' UUIDs.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class results {
    /** @var string Media type. */
    public const CONTENT_TYPE = 'application/vnd.ims.lis.v2.resultcontainer+json';

    /**
     * GET handler. Filters: user_id (UUID), limit.
     *
     * @param \stdClass $mexcbt
     * @param array $query
     * @return response
     */
    public static function get(\stdClass $mexcbt, array $query): response {
        global $DB;
        $params = ['mexcbtid' => $mexcbt->id];
        if (!empty($query['user_id']) && is_string($query['user_id'])) {
            $userid = identity::find_userid_by_uuid(strtolower(trim($query['user_id'])));
            if (!$userid) {
                return response::json(200, [], self::CONTENT_TYPE);
            }
            $params['userid'] = $userid;
        }
        $limit = isset($query['limit']) ? max(0, (int) $query['limit']) : 0;
        $rows = $DB->get_records('mexcbt_grade', $params, 'id ASC', '*', 0, $limit);
        $lineitemurl = platform::get_lineitem_url((int) $mexcbt->course, (string) $mexcbt->lineitemid);
        $out = [];
        foreach ($rows as $row) {
            $uuid = identity::get_uuid((int) $row->userid);
            if ($uuid === null) {
                continue;
            }
            $result = [
                'id' => $lineitemurl . '/results/' . $uuid,
                'scoreOf' => $lineitemurl,
                'userId' => $uuid,
            ];
            if ($row->scoregiven !== null) {
                $result['resultScore'] = (float) $row->scoregiven;
                $result['resultMaximum'] = $row->scoremaximum !== null ? (float) $row->scoremaximum : 1.0;
            }
            $out[] = $result;
        }
        return response::json(200, $out, self::CONTENT_TYPE);
    }
}
