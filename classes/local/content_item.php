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
 * Parses one Deep Linking ltiResourceLink content item from MEXCBT into activity fields.
 *
 * MEXCBT metadata rules: V6 p.53-54. The metadata under custom["https://mexcbt.mext.go.jp/lti/metadata"]
 * is read as an object or as a JSON-encoded string (the standard model names the fields but gives no
 * sample of a Deep Linking response, so the exact nesting is not known).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class content_item {
    /** @var string The MEXCBT metadata key in the item's custom map. */
    public const METADATA_KEY = 'https://mexcbt.mext.go.jp/lti/metadata';

    /** @var string[] The reviewableStatus values V6 defines. */
    public const REVIEW_STATUSES = ['Submitted', 'Completed'];

    /**
     * Parse a content item.
     *
     * @param array $item the decoded item (associative arrays)
     * @return \stdClass mexcbt fields: name, intro, introformat, targetlinkuri, deliveryid, grade, maxattempts,
     *     allowretake, reviewable, reviewurl, reviewstatuses, reviewcustom, academicstandardcodes, contentitem,
     *     timeopen, timeclose
     * @throws \moodle_exception error:invalidcontentitem when the item cannot be used
     */
    public static function parse(array $item): \stdClass {
        if (($item['type'] ?? '') !== 'ltiResourceLink') {
            throw new \moodle_exception('error:invalidcontentitem', 'mod_mexcbt', '', 'type');
        }
        $url = isset($item['url']) && is_string($item['url']) ? trim($item['url']) : '';
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            throw new \moodle_exception('error:invalidcontentitem', 'mod_mexcbt', '', 'url');
        }

        $out = new \stdClass();
        $title = isset($item['title']) && is_string($item['title']) ? trim($item['title']) : '';
        $out->name = $title !== '' ? \core_text::substr($title, 0, 1333) : get_string('defaultname', 'mod_mexcbt');
        $out->intro = isset($item['text']) && is_string($item['text']) ? $item['text'] : '';
        $out->introformat = FORMAT_PLAIN;
        $out->targetlinkuri = $url;
        $out->deliveryid = self::extract_delivery_id($url);

        $out->grade = 100;
        if (
            isset($item['lineItem']['scoreMaximum']) && is_numeric($item['lineItem']['scoreMaximum'])
                && (float) $item['lineItem']['scoreMaximum'] > 0
        ) {
            $out->grade = (float) $item['lineItem']['scoreMaximum'];
        }

        $out->timeopen = self::iso_to_time($item['available']['startDateTime'] ?? null);
        $out->timeclose = self::iso_to_time($item['available']['endDateTime'] ?? null);

        $metadata = self::get_metadata($item);

        // Key without a value = unlimited (V6 p.53).
        $out->maxattempts = null;
        if (isset($metadata['maxAttempts']) && is_numeric($metadata['maxAttempts']) && (int) $metadata['maxAttempts'] > 0) {
            $out->maxattempts = (int) $metadata['maxAttempts'];
        }
        $out->allowretake = ($out->maxattempts === 1) ? 0 : 1;

        $codes = [];
        if (isset($metadata['academicStandardCodes']) && is_array($metadata['academicStandardCodes'])) {
            foreach ($metadata['academicStandardCodes'] as $code) {
                if (is_scalar($code) && trim((string) $code) !== '') {
                    $codes[] = trim((string) $code);
                }
            }
        }
        $out->academicstandardcodes = json_encode(array_values($codes));

        $out->reviewable = 0;
        $out->reviewurl = null;
        $out->reviewstatuses = null;
        $out->reviewcustom = null;
        $review = $metadata['testReview'] ?? null;
        if (is_array($review)) {
            $reviewurl = isset($review['url']) && is_string($review['url']) ? trim($review['url']) : '';
            $statuses = [];
            foreach ((array) ($review['reviewableStatus'] ?? []) as $status) {
                if (is_string($status) && preg_match('/^[A-Za-z]+$/', $status)) {
                    $statuses[] = $status;
                }
            }
            $custom = (isset($review['custom']) && is_array($review['custom'])) ? $review['custom'] : [];
            if ($reviewurl !== '' && preg_match('#^https?://#i', $reviewurl) && $statuses) {
                $out->reviewable = 1;
                $out->reviewurl = $reviewurl;
                $out->reviewstatuses = implode(',', array_unique($statuses));
                $out->reviewcustom = json_encode((object) $custom);
            }
        }

        $out->contentitem = json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $out;
    }

    /**
     * The MEXCBT metadata as an array, from an object or a JSON string; [] when absent or invalid.
     *
     * @param array $item
     * @return array
     */
    public static function get_metadata(array $item): array {
        $custom = $item['custom'] ?? null;
        if (!is_array($custom) || !array_key_exists(self::METADATA_KEY, $custom)) {
            return [];
        }
        $metadata = $custom[self::METADATA_KEY];
        if (is_string($metadata)) {
            $metadata = json_decode($metadata, true);
        }
        return is_array($metadata) ? $metadata : [];
    }

    /**
     * The URL-decoded delivery query parameter of a launch URL, the study-log join key.
     *
     * @param string $url
     * @return string|null
     */
    public static function extract_delivery_id(string $url): ?string {
        $query = parse_url($url, PHP_URL_QUERY);
        if (!is_string($query) || $query === '') {
            return null;
        }
        $params = [];
        parse_str($query, $params);
        $delivery = $params['delivery'] ?? null;
        return (is_string($delivery) && $delivery !== '') ? $delivery : null;
    }

    /**
     * ISO 8601 to a Unix time, 0 when absent or invalid.
     *
     * @param mixed $value
     * @return int
     */
    private static function iso_to_time($value): int {
        if (!is_string($value) || $value === '') {
            return 0;
        }
        $us = util::timestamp_to_us($value);
        return $us === null ? 0 : intdiv($us, 1000000);
    }
}
