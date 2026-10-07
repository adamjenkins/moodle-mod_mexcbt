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
 * A page that auto-submits a form (OIDC login initiation, id_token response, or a same-site repost).
 *
 * The same-site repost adapts \mod_lti\output\repost_crosssite_page: re-sending a cross-site POST from
 * this site makes the browser include the Moodle session cookie.
 *
 * @package    mod_mexcbt
 * @copyright  2021 Cengage
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class autopost implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param string $url form action
     * @param array $params name => value
     * @param \moodle_url|null $returnurl where the "MEXCBT did not respond" help sends the user; null = no help
     */
    public function __construct(
        /** @var string Form action. */
        protected string $url,
        /** @var array Fields. */
        protected array $params,
        /** @var \moodle_url|null Return URL for the outage help. */
        protected ?\moodle_url $returnurl = null,
    ) {
    }

    /**
     * Template data.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $fields = [];
        foreach ($this->params as $name => $value) {
            $fields[] = ['name' => (string) $name, 'value' => (string) $value];
        }
        return [
            'url' => $this->url,
            'fields' => $fields,
            'hashelp' => $this->returnurl !== null,
            'returnurl' => $this->returnurl ? $this->returnurl->out(false) : '',
        ];
    }
}
