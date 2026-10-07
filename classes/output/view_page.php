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

use renderable;
use renderer_base;
use templatable;

/**
 * The activity page: test window, retake flag, the user's own status and the launch button.
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class view_page implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param \stdClass $mexcbt
     * @param \cm_info $cm
     * @param bool $canattempt
     * @param string|null $blockedreason lang string key when the launch is not possible
     * @param \stdClass|null $mygrade the user's mexcbt_grade row
     * @param float|null $mygradebook the user's gradebook grade
     * @param review_list|null $reviewlist shown to teachers
     */
    public function __construct(
        /** @var \stdClass Activity. */
        protected \stdClass $mexcbt,
        /** @var \cm_info Course module. */
        protected \cm_info $cm,
        /** @var bool Whether the user may take the test. */
        protected bool $canattempt,
        /** @var string|null Why the launch is blocked. */
        protected ?string $blockedreason,
        /** @var \stdClass|null Own AGS state. */
        protected ?\stdClass $mygrade,
        /** @var float|null Own gradebook grade. */
        protected ?float $mygradebook,
        /** @var review_list|null Teacher list. */
        protected ?review_list $reviewlist = null,
    ) {
    }

    /**
     * Template data.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $m = $this->mexcbt;
        $data = [
            'timeopen' => $m->timeopen ? userdate($m->timeopen) : null,
            'timeclose' => $m->timeclose ? userdate($m->timeclose) : null,
            'hasdates' => !empty($m->timeopen) || !empty($m->timeclose),
            'allowretake' => get_string(!empty($m->allowretake) ? 'retakeallowed' : 'retakenotallowed', 'mod_mexcbt'),
            'maxattempts' => $m->maxattempts ? (int) $m->maxattempts : null,
            'canattempt' => $this->canattempt,
            'launchurl' => (new \moodle_url('/mod/mexcbt/launch.php', ['id' => $this->cm->id, 'sesskey' => sesskey()]))
                ->out(false),
            'blocked' => $this->blockedreason !== null,
            'blockedmessage' => $this->blockedreason !== null ? get_string($this->blockedreason, 'mod_mexcbt') : '',
            'hasstatus' => $this->mygrade !== null,
            'status' => $this->mygrade ? self::progress_label((string) $this->mygrade->activityprogress) : '',
            'hasgrade' => $this->mygradebook !== null,
            'grade' => $this->mygradebook !== null ? format_float($this->mygradebook, 2) : '',
            'grademax' => format_float((float) $m->grade, 2),
            'hasreviewlist' => $this->reviewlist !== null,
            'reviewlist' => $this->reviewlist ? $this->reviewlist->export_for_template($output) : null,
        ];
        return $data;
    }

    /**
     * Localised label for an activityProgress value.
     *
     * @param string $progress
     * @return string
     */
    public static function progress_label(string $progress): string {
        $key = 'progress_' . strtolower($progress);
        if (get_string_manager()->string_exists($key, 'mod_mexcbt')) {
            return get_string($key, 'mod_mexcbt');
        }
        return s($progress);
    }
}
