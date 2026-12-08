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

use mod_mexcbt\local\access;
use mod_mexcbt\local\review;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/tablelib.php');

/**
 * Teacher list of examinees with their MEXCBT status, score and the review launch (テスト結果レビュー).
 *
 * Name, status, score and last-modified columns sort the core way (preferences kept per user); the
 * review column does not sort. Only actively enrolled users who can take the test are listed, and in
 * separate groups only the members of the viewer's groups (unless the viewer can access all groups).
 *
 * @package    mod_mexcbt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class results_table extends \core_table\sql_table {
    /** @var \stdClass Activity. */
    protected \stdClass $mexcbt;
    /** @var \cm_info|\stdClass Course module. */
    protected $cm;
    /** @var \context_module Activity context. */
    protected \context_module $modcontext;
    /** @var bool Viewer may launch reviews. */
    protected bool $canreview;

    /**
     * Constructor.
     *
     * @param \stdClass $mexcbt
     * @param \cm_info|\stdClass $cm
     * @param \stdClass $course course record (groupmode)
     * @param \context_module $context
     * @param int $viewerid the user looking at the list
     * @param bool $canreview whether the viewer holds mod/mexcbt:review
     */
    public function __construct(
        \stdClass $mexcbt,
        $cm,
        \stdClass $course,
        \context_module $context,
        int $viewerid,
        bool $canreview
    ) {
        parent::__construct('mod_mexcbt-results-' . $cm->id);
        $this->mexcbt = $mexcbt;
        $this->cm = $cm;
        $this->modcontext = $context;
        $this->canreview = $canreview;

        $this->define_columns(['fullname', 'status', 'score', 'lastmodified', 'review']);
        $this->define_headers([
            get_string('fullnameuser'),
            get_string('status', 'mod_mexcbt'),
            get_string('score', 'mod_mexcbt'),
            get_string('lastmodified'),
            get_string('review', 'mod_mexcbt'),
        ]);
        // A 'fullname' default sort would put ORDER BY fullname into the SQL: sort on lastname instead.
        $this->sortable(true, 'lastname', SORT_ASC);
        $this->no_sorting('review');
        $this->collapsible(false);
        $this->set_attribute('class', 'generaltable mod_mexcbt-results');

        $groupids = access::get_viewer_groupids($course, $context, $viewerid);
        [$esql, $eparams] = get_enrolled_sql($context, 'mod/mexcbt:attempt', $groupids ?: 0, true);
        $where = ($groupids !== null && !$groupids) ? '1 = 0' : '1 = 1';
        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $this->set_sql(
            "u.id, {$namefields}, g.id AS gradeid, g.activityprogress AS status, g.scoregiven AS score,
             g.scoremaximum, g.timemodified AS lastmodified",
            "{user} u
             JOIN ({$esql}) je ON je.id = u.id
        LEFT JOIN {mexcbt_grade} g ON g.userid = u.id AND g.mexcbtid = :mexcbtid",
            $where,
            $eparams + ['mexcbtid' => $mexcbt->id]
        );
    }

    /**
     * The context the table belongs to (used for viewfullnames).
     *
     * @return \context
     */
    public function get_context(): \context {
        return $this->modcontext;
    }

    /**
     * Status column.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_status($row): string {
        if ($row->gradeid === null) {
            return get_string('progress_none', 'mod_mexcbt');
        }
        return view_page::progress_label((string) $row->status);
    }

    /**
     * Score column.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_score($row): string {
        if ($row->gradeid === null || $row->score === null) {
            return '';
        }
        $score = format_float((float) $row->score, 2);
        if ($row->scoremaximum !== null) {
            $score .= ' / ' . format_float((float) $row->scoremaximum, 2);
        }
        return $score;
    }

    /**
     * Last-modified column.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_lastmodified($row): string {
        if ($row->gradeid === null || empty($row->lastmodified)) {
            return '';
        }
        return userdate((int) $row->lastmodified, get_string('strftimedatetimeshort', 'langconfig'));
    }

    /**
     * Review column: the launch link when MEXCBT allows a review for this examinee.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_review($row): string {
        if (!$this->canreview || $row->gradeid === null) {
            return '';
        }
        if (!review::is_available($this->mexcbt, (object) ['activityprogress' => (string) $row->status])) {
            return '';
        }
        $url = new \moodle_url(
            '/mod/mexcbt/review.php',
            ['id' => $this->cm->id, 'userid' => $row->id, 'sesskey' => sesskey()]
        );
        return \html_writer::link($url, get_string('reviewtest', 'mod_mexcbt'), ['class' => 'btn btn-secondary btn-sm']);
    }

    /**
     * The message shown when nobody is listed (core's layout, this plugin's message).
     *
     * @return void
     */
    public function print_nothing_to_display() {
        global $OUTPUT;
        echo $this->get_dynamic_table_html_start();
        echo $this->render_reset_button();
        $this->print_initials_bar();
        echo $OUTPUT->notification(get_string('noexaminees', 'mod_mexcbt'), 'info', false);
        echo $this->get_dynamic_table_html_end();
    }
}
