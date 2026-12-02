<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
// @copyright 2026 Andreas Giesen <andreas@108design.com>
// @license See LICENSE.md for the full terms.

namespace local_moveactivities;

use local_moveactivities\local\flex_hierarchy;

defined('MOODLE_INTERNAL') || die();

/**
 * Native Flexsections hierarchy, queue and backup/restore regressions.
 *
 * @package local_moveactivities
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license See LICENSE.md for the full terms.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(flex_hierarchy::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(manager::class)]
final class flex_hierarchy_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('maxsectiondepth', 10, 'format_flexsections');
    }

    /** Build actual Flexsections sections via its public API. */
    private function fixture(): array {
        $source = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $format = course_get_format($source);
        $a = $format->create_new_section();
        course_update_section($source, $format->get_section($a), ['name' => 'Same name']);
        $b = $format->create_new_section($a);
        course_update_section($source, $format->get_section($b), ['name' => 'Same name']);
        $c = $format->create_new_section($b);
        course_update_section($source, $format->get_section($c), ['name' => 'Deep section']);
        $other = $format->create_new_section();
        course_update_section($source, $format->get_section($other), ['name' => 'Unselected branch']);
        $page = $this->getDataGenerator()->create_module('page', [
            'course' => $source->id, 'section' => $c, 'name' => 'Nested page', 'content' => 'Preserved content',
        ]);
        return [$source, $target, $page];
    }

    /** Get the mapped destination by stable source-section ID. */
    private function mapped(int $sourceid, int $targetid, int $sectionid): \section_info {
        global $DB;
        $id = $DB->get_field('local_moveactivities_section', 'targetsectionid', [
            'sourcecourseid' => $sourceid, 'targetcourseid' => $targetid, 'sourcesectionid' => $sectionid,
        ], MUST_EXIST);
        return get_fast_modinfo($targetid)->get_section_info_by_id($id, MUST_EXIST);
    }

    public function test_native_copy_preserves_three_levels_and_distinguishes_duplicate_names(): void {
        global $DB, $USER;
        [$source, $target, $page] = $this->fixture();
        $sourceinfo = get_fast_modinfo($source->id);
        $leaf = $sourceinfo->get_section_info($sourceinfo->get_cm($page->cmid)->sectionnum);
        $parent = $sourceinfo->get_section_info($leaf->parent);
        $top = $sourceinfo->get_section_info($parent->parent);
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, false, [$page->cmid], []);
        manager::process_job($id);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        $root = $this->mapped($source->id, $target->id, 0);
        $newtop = $this->mapped($source->id, $target->id, $top->id);
        $newparent = $this->mapped($source->id, $target->id, $parent->id);
        $newleaf = $this->mapped($source->id, $target->id, $leaf->id);
        $this->assertSame(0, (int)$root->parent);
        $this->assertSame($source->fullname, $root->name);
        $this->assertEquals($root->section, $newtop->parent);
        $this->assertEquals($newtop->section, $newparent->parent);
        $this->assertEquals($newparent->section, $newleaf->parent);
        $this->assertSame($newtop->name, $newparent->name);
        $this->assertNotEquals($newtop->id, $newparent->id);
        $this->assertSame(4, $DB->count_records('local_moveactivities_section'));
        $restored = $DB->get_record('page', ['course' => $target->id], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('page', $restored->id, $target->id, false, MUST_EXIST);
        $this->assertEquals($newleaf->id, $cm->section);
        $this->assertStringContainsString('Preserved content', $restored->content);
        $this->assertTrue($DB->record_exists('course_modules', ['id' => $page->cmid]));
    }

    public function test_native_move_removes_only_selected_original_and_keeps_source_sections(): void {
        global $DB, $USER;
        [$source, $target, $page] = $this->fixture();
        $before = $DB->count_records('course_sections', ['course' => $source->id]);
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, true, [$page->cmid], []);
        manager::process_job($id);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        $this->assertFalse($DB->record_exists('course_modules', ['id' => $page->cmid]));
        $this->assertSame($before, $DB->count_records('course_sections', ['course' => $source->id]));
        $this->assertSame(1, $DB->count_records('page', ['course' => $target->id]));
    }

    public function test_later_earlier_sibling_is_inserted_in_source_order_and_reuses_ids(): void {
        global $DB;
        [$source, $target, $page] = $this->fixture();
        $format = course_get_format($source);
        $earlier = $format->get_section(1);
        $earlierpage = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 1]);
        $laternum = $format->create_new_section();
        $laterid = $format->get_section($laternum)->id;
        $laterpage = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => $laternum]);
        flex_hierarchy::prepare($source->id, $target->id, [$laterpage->cmid]);
        $later = $this->mapped($source->id, $target->id, $laterid);
        course_update_section($target, $later, ['name' => 'Owner name']);
        flex_hierarchy::prepare($source->id, $target->id, [$page->cmid, $earlierpage->cmid]);
        $newlater = $this->mapped($source->id, $target->id, $laterid);
        $newearlier = $this->mapped($source->id, $target->id, $earlier->id);
        $this->assertEquals($later->id, $newlater->id);
        $this->assertSame('Owner name', $newlater->name);
        $this->assertLessThan($newlater->section, $newearlier->section);
        $count = $DB->count_records('course_sections', ['course' => $target->id]);
        flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        $this->assertSame($count, $DB->count_records('course_sections', ['course' => $target->id]));
    }

    public function test_general_section_and_homonymous_courses_have_distinct_mappings(): void {
        [$source, $target] = $this->fixture();
        $other = $this->getDataGenerator()->create_course(['fullname' => $source->fullname, 'format' => 'flexsections']);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 0]);
        $page2 = $this->getDataGenerator()->create_module('page', ['course' => $other->id, 'section' => 0]);
        $dest = flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        flex_hierarchy::prepare($other->id, $target->id, [$page2->cmid]);
        $root = $this->mapped($source->id, $target->id, 0);
        $root2 = $this->mapped($other->id, $target->id, 0);
        $this->assertNotEquals($root->id, $root2->id);
        $child = get_fast_modinfo($target->id)->get_section_info_by_id($dest[$page->cmid]);
        $this->assertEquals($root->section, $child->parent);
    }

    public function test_format_change_after_queue_prevents_copy_and_deletion(): void {
        global $DB, $USER;
        [$source, $target, $page] = $this->fixture();
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, true, [$page->cmid], []);
        $DB->set_field('course', 'format', 'topics', ['id' => $target->id]);
        try {
            manager::process_job($id);
            $this->fail('A format change must stop processing.');
        } catch (\moodle_exception $e) {
            $this->assertSame('hierarchyrequiresflex', $e->errorcode);
            $this->assertSame(0, $DB->count_records('page', ['course' => $target->id]));
            $this->assertTrue($DB->record_exists('course_modules', ['id' => $page->cmid]));
            $this->assertSame(0, $DB->count_records('local_moveactivities_section'));
        }
    }

    public function test_insufficient_depth_rejects_job_before_any_write(): void {
        global $DB, $USER;
        [$source, $target, $page] = $this->fixture();
        set_config('maxsectiondepth', 3, 'format_flexsections');
        try {
            manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, false, [$page->cmid], []);
            $this->fail('The extra archive level must fit the configured limit.');
        } catch (\moodle_exception $e) {
            $this->assertSame('hierarchydepth', $e->errorcode);
            $this->assertSame(0, $DB->count_records('local_moveactivities_job'));
            $this->assertSame(0, $DB->count_records('local_moveactivities_section'));
        }
    }

    public function test_update_permission_is_required_even_when_sections_were_prepared(): void {
        global $DB;
        [$source, $target, $page] = $this->fixture();
        flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        $operator = $this->getDataGenerator()->create_user();
        foreach ([$source, $target] as $course) {
            $this->getDataGenerator()->enrol_user($operator->id, $course->id, 'editingteacher');
        }
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('moodle/course:update', CAP_PROHIBIT, $role, \context_course::instance($target->id), true);
        $this->setUser($operator);
        $this->expectException(\required_capability_exception::class);
        flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
    }

    public function test_hidden_source_section_stays_hidden_in_archive(): void {
        [$source, $target, $page] = $this->fixture();
        $modinfo = get_fast_modinfo($source->id);
        $leaf = $modinfo->get_section_info($modinfo->get_cm($page->cmid)->sectionnum);
        course_update_section($source, $leaf, ['visible' => 0]);
        $result = flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        $archived = get_fast_modinfo($target->id)->get_section_info_by_id($result[$page->cmid]);
        $this->assertSame(0, (int)$archived->visible);
    }

    public function test_manually_reparented_archive_branch_is_rejected_without_new_sections(): void {
        global $DB;
        [$source, $target, $page] = $this->fixture();
        $result = flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        $leaf = get_fast_modinfo($target->id)->get_section_info_by_id($result[$page->cmid]);
        course_get_format($target)->move_section($leaf, 0);
        $count = $DB->count_records('course_sections', ['course' => $target->id]);
        try {
            flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
            $this->fail('Moved archive branches must not silently change the transfer destination.');
        } catch (\moodle_exception $e) {
            $this->assertSame('hierarchytargetchanged', $e->errorcode);
            $this->assertSame($count, $DB->count_records('course_sections', ['course' => $target->id]));
            $this->assertTrue($DB->record_exists('course_modules', ['id' => $page->cmid]));
        }
    }

    public function test_topics_source_copies_sections_below_one_course_node_and_reuses_order(): void {
        global $DB, $USER;
        $source = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 2]);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $general = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 0]);
        $first = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 1]);
        $second = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 2]);
        $sections = get_fast_modinfo($source->id)->get_section_info_all();
        course_update_section($source, $sections[2], ['name' => 'Selected topic']);
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, false,
            [$general->cmid, $second->cmid], []);
        manager::process_job($id);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        $root = $this->mapped($source->id, $target->id, 0);
        $newgeneral = $this->mapped($source->id, $target->id, $sections[0]->id);
        $newsecond = $this->mapped($source->id, $target->id, $sections[2]->id);
        $this->assertSame(0, (int)$root->parent);
        $this->assertSame($source->fullname, $root->name);
        $this->assertEquals($root->section, $newgeneral->parent);
        $this->assertEquals($root->section, $newsecond->parent);
        $this->assertSame('Selected topic', $newsecond->name);
        $this->assertNotEmpty($newgeneral->name);
        $this->assertSame(0, (int)$newsecond->collapsed);
        $this->assertSame(3, $DB->count_records('local_moveactivities_section'));
        $this->assertSame(2, $DB->count_records('page', ['course' => $target->id]));
        $this->assertSame(3, $DB->count_records('page', ['course' => $source->id]));
        $targetsections = array_map('intval', $DB->get_fieldset_select('course_modules', 'section',
            'course = :course', ['course' => $target->id]));
        sort($targetsections);
        $expected = [(int)$newgeneral->id, (int)$newsecond->id];
        sort($expected);
        $this->assertSame($expected, $targetsections);
        flex_hierarchy::prepare($source->id, $target->id, [$first->cmid]);
        $newfirst = $this->mapped($source->id, $target->id, $sections[1]->id);
        $later = $this->mapped($source->id, $target->id, $sections[2]->id);
        $this->assertEquals($newsecond->id, $later->id);
        $this->assertLessThan($later->section, $newfirst->section);
        $this->assertEquals($root->section, $newfirst->parent);
        $this->assertSame(html_to_text(course_get_format($source)->get_section_name($sections[1]), 0, false), $newfirst->name);
    }

    public function test_topics_move_keeps_other_activities_and_source_sections(): void {
        global $DB, $USER;
        $source = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 2]);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 1]);
        $other = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 2]);
        $sections = $DB->count_records('course_sections', ['course' => $source->id]);
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, true, [$page->cmid], []);
        manager::process_job($id);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        $this->assertFalse($DB->record_exists('course_modules', ['id' => $page->cmid]));
        $this->assertTrue($DB->record_exists('course_modules', ['id' => $other->cmid]));
        $this->assertSame($sections, $DB->count_records('course_sections', ['course' => $source->id]));
        $this->assertSame(1, $DB->count_records('page', ['course' => $target->id]));
        $this->assertSame(2, $DB->count_records('local_moveactivities_section'));
    }

    public function test_only_target_requires_flexsections_and_flat_source_needs_two_levels(): void {
        global $DB, $USER;
        $source = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1]);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $this->assertTrue(flex_hierarchy::supported($source->id, $target->id));
        $this->assertFalse(flex_hierarchy::supported($target->id, $source->id));
        $this->assertFalse(flex_hierarchy::supported($source->id, $source->id));
        $this->assertFalse(flex_hierarchy::supported(0, $target->id));
        $this->assertFalse(flex_hierarchy::supported(999999, $target->id));
        $this->assertFalse(flex_hierarchy::supported(SITEID, $target->id));
        $page = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 1]);
        set_config('maxsectiondepth', 1, 'format_flexsections');
        try {
            manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, false, [$page->cmid], []);
            $this->fail('A flat source still needs the additional archive level.');
        } catch (\moodle_exception $e) {
            $this->assertSame('hierarchydepth', $e->errorcode);
            $this->assertSame(0, $DB->count_records('local_moveactivities_job'));
            $this->assertSame(0, $DB->count_records('local_moveactivities_section'));
        }
    }

    public function test_topics_native_subsection_becomes_a_flexsections_child_on_move(): void {
        global $DB, $USER;
        $source = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1]);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $source->id, 'section' => 1]);
        $section = $DB->get_record('course_sections', ['course' => $source->id,
            'component' => 'mod_subsection', 'itemid' => $subsection->id], '*', MUST_EXIST);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => $section->section]);
        $host = get_fast_modinfo($source->id)->get_section_info(1);
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, true, [$page->cmid], []);
        manager::process_job($id);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        $root = $this->mapped($source->id, $target->id, 0);
        $newhost = $this->mapped($source->id, $target->id, $host->id);
        $newchild = $this->mapped($source->id, $target->id, $section->id);
        $this->assertEquals($root->section, $newhost->parent);
        $this->assertEquals($newhost->section, $newchild->parent);
        $this->assertFalse($newchild->is_delegated());
        $this->assertSame($subsection->name, $newchild->name);
        $this->assertSame(0, $DB->count_records('subsection', ['course' => $target->id]));
        $this->assertTrue($DB->record_exists('course_modules', ['id' => $subsection->cmid]));
        $this->assertFalse($DB->record_exists('course_modules', ['id' => $page->cmid]));
        $this->assertTrue($DB->record_exists('course_sections', ['id' => $section->id]));
    }

    public function test_mixed_flexsections_and_native_children_keep_pdf_parentage_and_sibling_order(): void {
        global $DB, $USER;
        [$source, $target, $unselected] = $this->fixture();
        $leaf = get_fast_modinfo($source->id)->get_cm($unselected->cmid)->get_section_info();
        $host = get_fast_modinfo($source->id)->get_section_info($leaf->parent);
        $first = $this->getDataGenerator()->create_module('subsection', ['course' => $source->id,
            'section' => $host->section, 'name' => 'First native']);
        $second = $this->getDataGenerator()->create_module('subsection', ['course' => $source->id,
            'section' => $host->section, 'name' => 'Second native']);
        // Make activity order differ from delegated-section creation order.
        \core_courseformat\formatactions::cm($source)->move_end_section($first->cmid, $host->id);
        $firstsection = $DB->get_record('course_sections', ['component' => 'mod_subsection', 'itemid' => $first->id]);
        $secondsection = $DB->get_record('course_sections', ['component' => 'mod_subsection', 'itemid' => $second->id]);
        $pdf = $this->getDataGenerator()->create_module('resource', ['course' => $source->id,
            'section' => $firstsection->section, 'name' => 'Nested PDF']);
        get_file_storage()->delete_area_files(\context_module::instance($pdf->cmid)->id, 'mod_resource', 'content', 0);
        get_file_storage()->create_file_from_string(['contextid' => \context_module::instance($pdf->cmid)->id,
            'component' => 'mod_resource', 'filearea' => 'content', 'itemid' => 0, 'filepath' => '/',
            'filename' => 'nested.pdf', 'mimetype' => 'application/pdf', 'sortorder' => 1], 'Synthetic PDF content');
        rebuild_course_cache($source->id, true);
        $other = $this->getDataGenerator()->create_module('page', ['course' => $source->id,
            'section' => $secondsection->section]);
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, false,
            [$pdf->cmid], [], ['application/pdf']);
        manager::process_job($id);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        $newhost = $this->mapped($source->id, $target->id, $host->id);
        $newfirst = $this->mapped($source->id, $target->id, $firstsection->id);
        $this->assertEquals($newhost->section, $newfirst->parent);
        $restored = $DB->get_record('resource', ['course' => $target->id], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('resource', $restored->id, $target->id);
        $this->assertEquals($newfirst->id, $cm->section);
        $this->assertFalse($newfirst->is_delegated());
        $this->assertSame(0, $DB->count_records('subsection', ['course' => $target->id]));
        $this->assertSame(0, $DB->count_records('page', ['course' => $target->id]));
        $this->assertTrue($DB->record_exists('course_modules', ['id' => $pdf->cmid]));
        flex_hierarchy::prepare($source->id, $target->id, [$other->cmid]);
        $newsecond = $this->mapped($source->id, $target->id, $secondsection->id);
        $later = $this->mapped($source->id, $target->id, $firstsection->id);
        $this->assertEquals($newfirst->id, $later->id);
        $this->assertLessThan($later->section, $newsecond->section);
    }

    public function test_native_subsection_in_general_section_preserves_the_general_parent(): void {
        global $DB;
        $source = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $native = $this->getDataGenerator()->create_module('subsection', ['course' => $source->id, 'section' => 0]);
        $section = $DB->get_record('course_sections', ['component' => 'mod_subsection', 'itemid' => $native->id]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => $section->section]);
        $general = get_fast_modinfo($source->id)->get_section_info(0);
        flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        $root = $this->mapped($source->id, $target->id, 0);
        $newgeneral = $this->mapped($source->id, $target->id, $general->id);
        $newchild = $this->mapped($source->id, $target->id, $section->id);
        $this->assertEquals($root->section, $newgeneral->parent);
        $this->assertEquals($newgeneral->section, $newchild->parent);
        $this->assertSame(3, $DB->count_records('local_moveactivities_section'));
    }

    public function test_native_container_itself_cannot_be_queued_as_an_activity(): void {
        global $DB, $USER;
        [$source, $target] = $this->fixture();
        $native = $this->getDataGenerator()->create_module('subsection', ['course' => $source->id, 'section' => 1]);
        try {
            manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, true, [$native->cmid], []);
            $this->fail('Structural containers must not copy their unselected contents.');
        } catch (\moodle_exception $e) {
            $this->assertSame('hierarchyinvalidsource', $e->errorcode);
            $this->assertSame(0, $DB->count_records('local_moveactivities_job'));
            $this->assertSame(0, $DB->count_records('local_moveactivities_section'));
        }
    }

    public function test_chunked_jobs_and_completed_reentry_reuse_one_tree(): void {
        global $DB, $USER;
        [$source, $target, $page] = $this->fixture();
        $section = get_fast_modinfo($source->id)->get_cm($page->cmid)->sectionnum;
        $ids = [$page->cmid];
        for ($i = 0; $i < 3; $i++) {
            $ids[] = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => $section])->cmid;
        }
        $id = manager::create_job($USER->id, $source->id, $target->id, flex_hierarchy::MODE, false, $ids, []);
        manager::process_job($id);
        $this->assertSame('running', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        manager::process_job($id);
        manager::process_job($id);
        $this->assertSame('done', $DB->get_field('local_moveactivities_job', 'status', ['id' => $id]));
        $this->assertSame(4, $DB->count_records('local_moveactivities_section'));
        $this->assertSame(4, $DB->count_records('page', ['course' => $target->id]));
    }
}
