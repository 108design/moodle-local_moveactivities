<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
// @copyright 2026 Andreas Giesen <andreas@108design.com>
// @license See LICENSE.md for the full terms.

namespace local_moveactivities;

use local_moveactivities\local\resource_filetypes;

defined('MOODLE_INTERNAL') || die();

/**
 * Resource main-file selection, persisted constraints and real transfer regressions.
 *
 * @package local_moveactivities
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license See LICENSE.md for the full terms.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(resource_filetypes::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(manager::class)]
final class resource_filetypes_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /** Replace a synthetic resource's content area; never uses real files. */
    private function files(object $resource, array $files): void {
        $fs = get_file_storage();
        $contextid = \context_module::instance($resource->cmid)->id;
        $fs->delete_area_files($contextid, 'mod_resource', 'content', 0);
        foreach ($files as $index => [$name, $mime]) {
            $fs->create_file_from_string(['contextid' => $contextid, 'component' => 'mod_resource',
                'filearea' => 'content', 'itemid' => 0, 'filepath' => '/', 'filename' => $name,
                'mimetype' => $mime, 'sortorder' => $index === 0 ? 1 : 0], 'Synthetic content ' . $name);
        }
        rebuild_course_cache($resource->course, true);
    }

    private function resource(object $course, string $name, array $files, int $section = 1): object {
        $resource = $this->getDataGenerator()->create_module('resource', [
            'course' => $course->id, 'section' => $section, 'name' => $name,
        ]);
        $this->files($resource, $files);
        return $resource;
    }

    public function test_main_pdf_matches_but_companion_pdf_does_not(): void {
        $course = $this->getDataGenerator()->create_course(['numsections' => 1]);
        $pdf = $this->resource($course, 'PDF main', [['MAIN.PDF', 'application/pdf'], ['companion.html', 'text/html']]);
        $html = $this->resource($course, 'HTML main', [['index.html', 'text/html'], ['companion.pdf', 'application/pdf']]);
        $unknown = $this->resource($course, 'Uppercase extension', [['REPORT.PDF', 'application/octet-stream']]);
        $extensionless = $this->resource($course, 'Extensionless', [['download', 'application/pdf']]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $matches = manager::get_source_activities_filtered($course->id, [], [], ['application/pdf']);
        $this->assertSame([$pdf->cmid, $unknown->cmid, $extensionless->cmid], array_keys($matches));
        $this->assertArrayNotHasKey($html->cmid, $matches);
        $this->assertArrayNotHasKey($page->cmid, $matches);
        $options = manager::get_source_filetype_options($course->id);
        $this->assertArrayHasKey('application/pdf', $options);
        $this->assertArrayHasKey('text/html', $options);
        $this->assertArrayHasKey($page->cmid, manager::get_source_activities_filtered($course->id));
    }

    public function test_multiple_types_intersect_with_activity_and_section_filters(): void {
        $course = $this->getDataGenerator()->create_course(['numsections' => 2]);
        $pdf = $this->resource($course, 'PDF', [['a.pdf', 'application/pdf']], 1);
        $word = $this->resource($course, 'Word', [['a.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']], 2);
        $types = ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $this->assertSame([$pdf->cmid, $word->cmid], array_keys(manager::get_source_activities_filtered(
            $course->id, ['resource'], [], $types)));
        $this->assertSame([$word->cmid], array_keys(manager::get_source_activities_filtered(
            $course->id, ['resource'], [2], $types)));
        $this->assertSame([], manager::get_source_activities_filtered($course->id, ['page'], [], ['application/pdf']));
    }

    public function test_hidden_file_type_does_not_leak_into_options(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $pdf = $this->resource($course, 'Visible PDF', [['a.pdf', 'application/pdf']]);
        $image = $this->resource($course, 'Hidden image', [['a.png', 'image/png']]);
        \core_courseformat\formatactions::cm($course)->set_visibility($image->cmid, 0);
        $operator = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($operator->id, $course->id, 'editingteacher');
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('moodle/course:viewhiddenactivities', CAP_PROHIBIT, $role,
            \context_course::instance($course->id), true);
        $this->setUser($operator);
        $this->assertSame(['application/pdf'], array_keys(manager::get_source_filetype_options($course->id)));
        $this->assertSame([$pdf->cmid], array_keys(manager::get_source_activities_filtered(
            $course->id, [], [], ['application/pdf'])));
    }

    public function test_nonmatching_forged_selection_cannot_create_a_job(): void {
        global $DB, $USER;
        $source = $this->getDataGenerator()->create_course();
        $target = $this->getDataGenerator()->create_course();
        $word = $this->resource($source, 'Word', [['a.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']]);
        try {
            manager::create_job($USER->id, $source->id, $target->id, 'first', true, [$word->cmid], [], ['application/pdf']);
            $this->fail('A forged non-PDF selection must fail before queue writes.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertSame(0, $DB->count_records('local_moveactivities_job'));
            $this->assertTrue($DB->record_exists('course_modules', ['id' => $word->cmid]));
        }
    }

    public function test_filtered_copy_keeps_companions_and_works_with_hierarchy(): void {
        global $DB, $USER;
        set_config('maxsectiondepth', 10, 'format_flexsections');
        $source = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 1]);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 1]);
        $pdf = $this->resource($source, 'PDF and companion', [['a.pdf', 'application/pdf'], ['data.txt', 'text/plain']]);
        $job = manager::create_job($USER->id, $source->id, $target->id, 'flexhierarchy', false,
            [$pdf->cmid], [], ['Application/PDF']);
        $this->assertSame(['application/pdf'], json_decode($DB->get_field(
            'local_moveactivities_job', 'resourcefiletypes', ['id' => $job]), true));
        manager::process_job($job);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $job]));
        $resource = $DB->get_record('resource', ['course' => $target->id], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('resource', $resource->id, $target->id, false, MUST_EXIST);
        $this->assertSame('application/pdf', resource_filetypes::main_types([$cm->id])[$cm->id]);
        $files = get_file_storage()->get_area_files(\context_module::instance($cm->id)->id,
            'mod_resource', 'content', 0, 'id', false);
        $this->assertCount(2, $files);
        $this->assertSame(2, $DB->count_records('local_moveactivities_section'));
        $this->assertTrue($DB->record_exists('course_modules', ['id' => $pdf->cmid]));
    }

    public function test_replaced_main_file_is_retained_and_retry_rechecks_original_filter(): void {
        global $DB, $USER;
        $source = $this->getDataGenerator()->create_course();
        $target = $this->getDataGenerator()->create_course();
        $pdf = $this->resource($source, 'Initially PDF', [['a.pdf', 'application/pdf']]);
        $job = manager::create_job($USER->id, $source->id, $target->id, 'first', true, [$pdf->cmid], [], ['application/pdf']);
        $this->files($pdf, [['replacement.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']]);
        manager::process_job($job);
        $this->assertSame('done_with_errors', $DB->get_field('local_moveactivities_job', 'status', ['id' => $job]));
        $this->assertTrue($DB->record_exists('course_modules', ['id' => $pdf->cmid]));
        $this->assertSame(0, $DB->count_records('resource', ['course' => $target->id]));
        $this->files($pdf, [['restored.pdf', 'application/pdf']]);
        manager::retry_failed_items($job, $USER->id);
        manager::process_job($job);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $job]));
        $this->assertFalse($DB->record_exists('course_modules', ['id' => $pdf->cmid]));
        $this->assertSame(1, $DB->count_records('resource', ['course' => $target->id]));
    }

    public function test_invalid_mime_value_is_rejected_before_queue_writes(): void {
        global $DB, $USER;
        $source = $this->getDataGenerator()->create_course();
        $target = $this->getDataGenerator()->create_course();
        $pdf = $this->resource($source, 'PDF', [['a.pdf', 'application/pdf']]);
        try {
            manager::create_job($USER->id, $source->id, $target->id, 'first', false,
                [$pdf->cmid], [], ["application/pdf' OR 1=1"]);
            $this->fail('Only canonical MIME tokens are accepted.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertSame(0, $DB->count_records('local_moveactivities_job'));
        }
    }
}
