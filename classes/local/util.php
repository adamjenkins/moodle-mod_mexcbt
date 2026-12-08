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

namespace mod_mexcbt\local;

/**
 * Small helpers shared by the launch, Deep Linking and AGS code.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class util {
    /** @var string Message type of a resource link launch. */
    public const MSG_RESOURCELINK = 'LtiResourceLinkRequest';
    /** @var string Message type of a Deep Linking request. */
    public const MSG_DEEPLINKING = 'LtiDeepLinkingRequest';
    /** @var string Message type of a Deep Linking response. */
    public const MSG_DEEPLINKINGRESPONSE = 'LtiDeepLinkingResponse';

    /** @var string[] Valid AGS activityProgress values (AGS 2.0 §3.4.7). */
    public const ACTIVITY_PROGRESS = ['Initialized', 'Started', 'InProgress', 'Submitted', 'Completed'];
    /** @var string[] Valid AGS gradingProgress values (AGS 2.0 §3.4.8). */
    public const GRADING_PROGRESS = ['FullyGraded', 'Pending', 'PendingManual', 'Failed', 'NotReady'];

    /**
     * A random v4 UUID from random_bytes() (CSPRNG), lower case.
     *
     * @return string
     */
    public static function uuid4(): string {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        $h = bin2hex($b);
        return substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-' . substr($h, 12, 4) . '-' .
            substr($h, 16, 4) . '-' . substr($h, 20, 12);
    }

    /**
     * A random hex token of 64 characters.
     *
     * @return string
     */
    public static function random_token(): string {
        return bin2hex(random_bytes(32));
    }

    /**
     * Parse an ISO 8601 timestamp into microseconds since the epoch.
     *
     * A timestamp without a zone is read as UTC.
     *
     * @param string $timestamp
     * @return int|null null when it cannot be parsed
     */
    public static function timestamp_to_us(string $timestamp): ?int {
        $timestamp = trim($timestamp);
        if ($timestamp === '' || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $timestamp)) {
            return null;
        }
        try {
            $dt = new \DateTimeImmutable($timestamp, new \DateTimeZone('UTC'));
        } catch (\Exception $e) {
            return null;
        }
        return ((int) $dt->format('U')) * 1000000 + (int) $dt->format('u');
    }

    /**
     * Whether an aud claim (string or array) contains a value.
     *
     * @param mixed $aud
     * @param string $value
     * @return bool
     */
    public static function audience_contains($aud, string $value): bool {
        if (is_string($aud)) {
            return $aud === $value;
        }
        if (is_array($aud)) {
            return in_array($value, $aud, true);
        }
        return false;
    }

    /**
     * Record a single-use value (jti, nonce) until it expires.
     *
     * @param string $kind short prefix, e.g. 'jti' or 'dlnonce'
     * @param string $value
     * @param int $timeexpires
     * @return bool false when the value was already used (a replay)
     */
    public static function use_once(string $kind, string $value, int $timeexpires): bool {
        global $DB;
        $key = $kind . ':' . hash('sha256', $value);
        $existing = $DB->get_record('mexcbt_jti', ['value' => $key]);
        if ($existing) {
            if ((int) $existing->timeexpires >= time()) {
                return false;
            }
            // Reusable after exp (V6 p.61).
            $DB->delete_records('mexcbt_jti', ['id' => $existing->id]);
        }
        try {
            $DB->insert_record('mexcbt_jti', (object) ['value' => $key, 'timeexpires' => max($timeexpires, time() + 60)]);
        } catch (\dml_write_exception $e) {
            return false;
        }
        return true;
    }
}
