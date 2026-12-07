<?php
// This file is part of the Certificate Pro plugin for Moodle - https://lms-labs.com
//
// Certificate Pro is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Certificate Pro is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Certificate Pro.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_certificatepro\element\type;

use mod_certificatepro\element\render_context;
use mod_certificatepro\element\text_base;

/**
 * The name of the course the certificate was earned in.
 *
 * @package    mod_certificatepro
 * @copyright  2026 LMS Labs <https://lms-labs.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class coursename extends text_base {
    /**
     * The element type identifier.
     *
     * @return string
     */
    public static function type(): string {
        return 'coursename';
    }

    /**
     * The picker drawer this element belongs to.
     *
     * @return string
     */
    public static function category(): string {
        return self::CATEGORY_DATA;
    }

    /**
     * The picker icon.
     *
     * @return string
     */
    public static function icon(): string {
        return 'fa-graduation-cap';
    }

    /**
     * The default box size in millimetres.
     *
     * @return array{0: float, 1: float}
     */
    public static function default_size(): array {
        return [190.0, 16.0];
    }

    /**
     * The default typography for a newly created element.
     *
     * @return array
     */
    public static function default_style(): array {
        return array_merge(parent::default_style(), [
            'font' => 'heading',
            'scalerole' => 'course',
            'size' => null,
            'colour' => 'ink',
            'maxlines' => 2,
            'fit' => true,
        ]);
    }

    /**
     * The configuration a newly dropped course name starts with.
     *
     * @return array
     */
    public static function default_data(): array {
        return [
            'coursenamefield' => 'fullname',
        ];
    }

    /**
     * Add the choice between the full and the short course name.
     *
     * @param \MoodleQuickForm $mform the form to extend
     * @param \context $context the context the element lives in
     * @return void
     */
    public function definition_form(\MoodleQuickForm $mform, \context $context): void {
        $mform->addElement(
            'select',
            'coursenamefield',
            get_string('coursenamefield', 'mod_certificatepro'),
            [
                'fullname' => get_string('fullnamecourse'),
                'shortname' => get_string('shortnamecourse'),
                'idnumber' => get_string('idnumbercourse'),
            ]
        );
        $mform->setDefault('coursenamefield', 'fullname');
    }

    /**
     * Persist the chosen field.
     *
     * @param \stdClass $data the submitted data
     * @return array
     */
    public function save_form_data(\stdClass $data): array {
        return ['coursenamefield' => $data->coursenamefield ?? 'fullname'];
    }

    /**
     * The course name.
     *
     * @param render_context $ctx the render context
     * @return string
     */
    protected function text(render_context $ctx): string {
        $course = $ctx->get_course();
        if ($course === null) {
            return get_string('sample_coursename', 'mod_certificatepro');
        }
        $field = $this->config('coursenamefield', 'fullname');
        $value = (string) ($course->{$field} ?? $course->fullname ?? '');
        return format_string($value, true, ['context' => $ctx->get_context()]);
    }
}
