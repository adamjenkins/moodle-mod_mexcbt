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

namespace mod_mexcbt\output;

use mod_mexcbt\local\review;
use renderable;
use renderer_base;
use templatable;

/**
 * Teacher list of examinees with their MEXCBT status and the review launch link (テスト結果レビュー).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class review_list implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param \stdClass $mexcbt
     * @param \cm_info $cm
     * @param \stdClass[] $users examinees (id + name fields)
     * @param \stdClass[] $grades [userid => mexcbt_grade row]
     * @param bool $canreview whether the viewer holds mod/mexcbt:review
     */
    public function __construct(
        /** @var \stdClass Activity. */
        protected \stdClass $mexcbt,
        /** @var \cm_info Course module. */
        protected \cm_info $cm,
        /** @var \stdClass[] Examinees. */
        protected array $users,
        /** @var \stdClass[] Grades by user id. */
        protected array $grades,
        /** @var bool Viewer may launch reviews. */
        protected bool $canreview,
    ) {
    }

    /**
     * Template data.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $rows = [];
        foreach ($this->users as $user) {
            $grade = $this->grades[$user->id] ?? null;
            $available = $this->canreview && review::is_available($this->mexcbt, $grade);
            $score = '';
            if ($grade && $grade->scoregiven !== null) {
                $score = format_float((float) $grade->scoregiven, 2);
                if ($grade->scoremaximum !== null) {
                    $score .= ' / ' . format_float((float) $grade->scoremaximum, 2);
                }
            }
            $rows[] = [
                'fullname' => fullname($user),
                'status' => $grade ? view_page::progress_label((string) $grade->activityprogress)
                    : get_string('progress_none', 'mod_mexcbt'),
                'score' => $score,
                'reviewavailable' => $available,
                'reviewurl' => $available ? (new \moodle_url(
                    '/mod/mexcbt/review.php',
                    ['id' => $this->cm->id, 'userid' => $user->id, 'sesskey' => sesskey()]
                ))->out(false) : '',
            ];
        }
        return [
            'rows' => $rows,
            'hasrows' => !empty($rows),
            'reviewable' => !empty($this->mexcbt->reviewable),
        ];
    }
}
