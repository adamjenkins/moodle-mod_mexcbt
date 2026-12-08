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
 * The launch-state checks of the OIDC authorization endpoint (auth.php).
 *
 * The launch state is the mexcbt_launch row named by lti_message_hint. It must belong to the logged-in
 * user, be unexpired, match the opaque login_hint and not have been used: the first authentication
 * request records the nonce, so a replayed request is refused (1EdTech Security Framework 1.0 §5.1.1).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class auth_request {
    /**
     * The usable launch state for an authentication request, or null (the endpoint answers access_denied).
     *
     * @param string $messagehint lti_message_hint
     * @param string $loginhint login_hint
     * @param int $userid the logged-in user
     * @param int|null $now current time, null = time()
     * @return \stdClass|null the mexcbt_launch row
     */
    public static function find_launch(string $messagehint, string $loginhint, int $userid, ?int $now = null): ?\stdClass {
        global $DB;
        if ($messagehint === '' || $loginhint === '') {
            return null;
        }
        $launch = $DB->get_record('mexcbt_launch', ['token' => $messagehint]);
        if (
            !$launch || (int) $launch->timeexpires < ($now ?? time()) || (int) $launch->userid !== $userid
                || !hash_equals((string) $launch->loginhint, $loginhint) || $launch->nonce !== null
        ) {
            return null;
        }
        return $launch;
    }

    /**
     * Claim a launch for one authentication request by recording the nonce; only one request can win.
     *
     * @param \stdClass $launch the row from find_launch()
     * @param string $nonce the request's nonce
     * @return bool false when another request claimed it first
     */
    public static function claim(\stdClass $launch, string $nonce): bool {
        global $DB;
        $noncehash = hash('sha256', $nonce);
        $DB->set_field_select('mexcbt_launch', 'nonce', $noncehash, 'id = :id AND nonce IS NULL', ['id' => $launch->id]);
        return $DB->get_field('mexcbt_launch', 'nonce', ['id' => $launch->id]) === $noncehash;
    }
}
