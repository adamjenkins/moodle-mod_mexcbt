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

namespace mod_mexcbt;

use mod_mexcbt\local\content_item;

/**
 * Tests for the Deep Linking content item parser (RELATIONS.md section 4.4, SPEC DL-4).
 *
 * @package    mod_mexcbt
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(content_item::class)]
final class content_item_test extends \advanced_testcase {
    /** @var string Delivery id as in 資料5. */
    private const DELIVERY = 'http://cbt.mexcbt.mext.go.jp/tao.rdf#ib382caa454690ac9eabe518fed484d9755';

    /**
     * An item in the shape the mock emits (RELATIONS.md section 7.1).
     *
     * @param mixed $metadata
     * @return array
     */
    private function item($metadata): array {
        $item = [
            'type' => 'ltiResourceLink',
            'title' => '全国学力・学習状況調査 練習 小6 算数',
            'url' => 'https://cbt.mexcbt.mext.go.jp/ltiDeliveryProvider/DeliveryTool/launch1p3?delivery=' .
                rawurlencode(self::DELIVERY),
            'lineItem' => ['scoreMaximum' => 20, 'label' => 'x'],
        ];
        if ($metadata !== '__absent__') {
            $item['custom'] = [content_item::METADATA_KEY => $metadata];
        }
        return $item;
    }

    /**
     * The metadata object from the mock.
     *
     * @return array
     */
    private function metadata(): array {
        return [
            'testReview' => [
                'reviewableStatus' => ['Submitted', 'Completed'],
                'url' => 'https://cbt.mexcbt.mext.go.jp/ltiTestReview/ReviewTool/launch1p3?delivery=x',
                'custom' => ['custom_show_score' => true, 'custom_show_correct' => true],
            ],
            'maxAttempts' => 1,
            'academicStandardCodes' => ['8260263111100000'],
        ];
    }

    public function test_object_metadata(): void {
        $this->resetAfterTest();
        $out = content_item::parse($this->item($this->metadata()));
        $this->assertSame(self::DELIVERY, $out->deliveryid);
        $this->assertSame(20.0, $out->grade);
        $this->assertSame(1, $out->reviewable);
        $this->assertSame('Submitted,Completed', $out->reviewstatuses);
        $this->assertSame(['custom_show_score' => true, 'custom_show_correct' => true], json_decode($out->reviewcustom, true));
        $this->assertSame(1, $out->maxattempts);
        $this->assertSame(0, $out->allowretake);
        $this->assertSame(['8260263111100000'], json_decode($out->academicstandardcodes, true));
        $this->assertSame('全国学力・学習状況調査 練習 小6 算数', $out->name);
        $this->assertNotEmpty(json_decode($out->contentitem, true));
    }

    public function test_json_string_metadata(): void {
        $this->resetAfterTest();
        $object = content_item::parse($this->item($this->metadata()));
        $string = content_item::parse($this->item(json_encode($this->metadata())));
        foreach (
            ['deliveryid', 'reviewable', 'reviewurl', 'reviewstatuses', 'reviewcustom', 'maxattempts',
                'academicstandardcodes'] as $field
        ) {
            $this->assertSame($object->$field, $string->$field, $field);
        }
    }

    public function test_review_null(): void {
        $this->resetAfterTest();
        $metadata = $this->metadata();
        $metadata['testReview'] = null;
        $out = content_item::parse($this->item($metadata));
        $this->assertSame(0, $out->reviewable);
        $this->assertNull($out->reviewurl);
        $this->assertNull($out->reviewstatuses);
    }

    public function test_metadata_absent(): void {
        $this->resetAfterTest();
        $out = content_item::parse($this->item('__absent__'));
        $this->assertSame(0, $out->reviewable);
        $this->assertNull($out->maxattempts);
        $this->assertSame(1, $out->allowretake);
        $this->assertSame('[]', $out->academicstandardcodes);
        $this->assertSame(self::DELIVERY, $out->deliveryid);
    }

    public function test_maxattempts_without_value_is_unlimited(): void {
        $this->resetAfterTest();
        $metadata = $this->metadata();
        $metadata['maxAttempts'] = null;
        $out = content_item::parse($this->item($metadata));
        $this->assertNull($out->maxattempts);
        $this->assertSame(1, $out->allowretake);
        // A JSON string with "maxAttempts": "" behaves the same.
        $metadata['maxAttempts'] = '';
        $this->assertNull(content_item::parse($this->item(json_encode($metadata)))->maxattempts);
    }

    public function test_extract_delivery_id(): void {
        $this->assertSame(self::DELIVERY, content_item::extract_delivery_id(
            'https://cbt.mexcbt.mext.go.jp/ltiDeliveryProvider/DeliveryTool/launch1p3?delivery=' .
            'http%3A%2F%2Fcbt.mexcbt.mext.go.jp%2Ftao.rdf%23ib382caa454690ac9eabe518fed484d9755'
        ));
        $this->assertNull(content_item::extract_delivery_id('https://cbt.example/launch'));
        $this->assertSame('a b', content_item::extract_delivery_id('https://cbt.example/launch?x=1&delivery=a%20b'));
    }

    public function test_invalid_items_rejected(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        content_item::parse(['type' => 'link', 'url' => 'https://example.com']);
    }

    public function test_item_without_url_rejected(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        content_item::parse(['type' => 'ltiResourceLink', 'title' => 'x']);
    }
}
