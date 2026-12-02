<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
// @copyright 2026 Andreas Giesen <andreas@108design.com>
// @license See LICENSE.md for the full terms.

namespace local_moveactivities;

use local_moveactivities\local\archive_origin;
use local_moveactivities\local\flex_hierarchy;

defined('MOODLE_INTERNAL') || die();

/**
 * Source identity snapshots, owner descriptions and native upgrade regressions.
 *
 * @package local_moveactivities
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license See LICENSE.md for the full terms.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(archive_origin::class)]
final class archive_origin_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('maxsectiondepth', 10, 'format_flexsections');
    }

    /** Create an actual mapped archive root through the production hierarchy path. */
    private function fixture(): array {
        global $DB;
        $source = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1,
            'fullname' => 'Source title', 'shortname' => 'VK <A> & "B"']);
        $target = $this->getDataGenerator()->create_course(['format' => 'flexsections', 'numsections' => 0]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 1]);
        $destinations = flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        $rootid = $DB->get_field('local_moveactivities_section', 'targetsectionid', [
            'sourcecourseid' => $source->id, 'targetcourseid' => $target->id, 'sourcesectionid' => 0], MUST_EXIST);
        return [$source, $target, (int)$rootid, (int)$destinations[$page->cmid], $page];
    }

    public function test_new_root_has_escaped_badges_and_keeps_snapshot_after_source_rename(): void {
        global $DB;
        [$source, $target, $rootid, $childid, $page] = $this->fixture();
        $root = $DB->get_record('course_sections', ['id' => $rootid], '*', MUST_EXIST);
        $this->assertSame((int)FORMAT_HTML, (int)$root->summaryformat);
        $this->assertStringContainsString('Source course ID: ' . $source->id, $root->summary);
        $this->assertStringContainsString('Short name: VK &lt;A&gt; &amp; &quot;B&quot;', $root->summary);
        $this->assertStringNotContainsString('<A>', $root->summary);
        $this->assertSame(2, substr_count($root->summary, 'class="badge '));
        $this->assertSame('', $DB->get_field('course_sections', 'summary', ['id' => $childid]));
        $DB->set_field('course', 'fullname', 'Changed course title', ['id' => $source->id]);
        $DB->set_field('course', 'shortname', 'Changed short name', ['id' => $source->id]);
        rebuild_course_cache($source->id, true);
        flex_hierarchy::prepare($source->id, $target->id, [$page->cmid]);
        $again = $DB->get_record('course_sections', ['id' => $rootid], '*', MUST_EXIST);
        $this->assertSame($root->summary, $again->summary);
        $this->assertSame($root->name, $again->name);
        $this->assertFalse(archive_origin::ensure($source->id, $target->id, $rootid));
    }

    public function test_existing_root_preserves_owner_html_and_unrelated_sections(): void {
        global $DB;
        [$source, $target, $rootid, $childid] = $this->fixture();
        $owner = '<p><strong>Owner text</strong> <a href="/course/view.php?id=5">Keep link</a></p><!-- keep -->';
        course_update_section($target, $DB->get_record('course_sections', ['id' => $rootid]),
            ['summary' => $owner, 'summaryformat' => FORMAT_HTML]);
        course_update_section($target, $DB->get_record('course_sections', ['id' => $childid]), ['summary' => 'Child owner text']);
        $format = course_get_format($target);
        $unrelated = $format->get_section($format->create_new_section());
        course_update_section($target, $unrelated, ['name' => $source->fullname, 'summary' => 'Unrelated owner text']);
        $this->assertSame(1, archive_origin::backfill());
        $summary = $DB->get_field('course_sections', 'summary', ['id' => $rootid]);
        $this->assertStringStartsWith($owner . "\n", $summary);
        $this->assertSame('Child owner text', $DB->get_field('course_sections', 'summary', ['id' => $childid]));
        $this->assertSame('Unrelated owner text', $DB->get_field('course_sections', 'summary', ['id' => $unrelated->id]));
        $this->assertSame(0, archive_origin::backfill());
        $this->assertSame($summary, $DB->get_field('course_sections', 'summary', ['id' => $rootid]));
    }

    public function test_plain_description_remains_text_when_converted_to_html_badges(): void {
        global $DB;
        [$source, $target, $rootid] = $this->fixture();
        $text = "<Owner> & keep\n@@PLUGINFILE@@/notes.txt\n<div class=\"local-moveactivities-origin\">Literal text</div>";
        course_update_section($target, $DB->get_record('course_sections', ['id' => $rootid]),
            ['summary' => $text, 'summaryformat' => FORMAT_PLAIN]);
        $this->assertTrue(archive_origin::ensure($source->id, $target->id, $rootid));
        $root = $DB->get_record('course_sections', ['id' => $rootid]);
        $this->assertSame((int)FORMAT_HTML, (int)$root->summaryformat);
        $this->assertStringContainsString('&lt;Owner&gt; &amp; keep', $root->summary);
        $this->assertStringContainsString('@@PLUGINFILE@@/notes.txt', $root->summary);
        $this->assertStringContainsString('&lt;div', $root->summary);
        $this->assertFalse(archive_origin::ensure($source->id, $target->id, $rootid));
    }

    public function test_editor_class_changes_do_not_duplicate_or_rewrite_owner_badges(): void {
        global $DB;
        [$source, $target, $rootid] = $this->fixture();
        $owner = "<p>Edited description</p><div class='other local-moveactivities-origin custom'><span>Owner-edited badge</span></div>";
        course_update_section($target, $DB->get_record('course_sections', ['id' => $rootid]),
            ['summary' => $owner, 'summaryformat' => FORMAT_HTML]);
        $this->assertFalse(archive_origin::ensure($source->id, $target->id, $rootid));
        $this->assertSame($owner, $DB->get_field('course_sections', 'summary', ['id' => $rootid]));
    }

    public function test_ambiguous_moved_and_stale_mappings_do_not_change_descriptions(): void {
        global $DB;
        [$source, $target, $rootid] = $this->fixture();
        course_update_section($target, $DB->get_record('course_sections', ['id' => $rootid]), ['summary' => 'Owner text']);
        $other = $this->getDataGenerator()->create_course();
        $mappingid = $DB->insert_record('local_moveactivities_section', (object)[
            'sourcecourseid' => $other->id, 'targetcourseid' => $target->id,
            'sourcesectionid' => 0, 'targetsectionid' => $rootid]);
        $this->assertSame(0, archive_origin::backfill());
        $this->assertSame('Owner text', $DB->get_field('course_sections', 'summary', ['id' => $rootid]));
        $DB->delete_records('local_moveactivities_section', ['id' => $mappingid]);
        $format = course_get_format($target);
        $parent = $format->create_new_section();
        $format->move_section(get_fast_modinfo($target->id)->get_section_info_by_id($rootid), $parent);
        $this->assertFalse(archive_origin::ensure($source->id, $target->id, $rootid));
        $this->assertSame('Owner text', $DB->get_field('course_sections', 'summary', ['id' => $rootid]));
        $DB->set_field('local_moveactivities_section', 'targetsectionid', 999999, ['sourcecourseid' => $source->id,
            'targetcourseid' => $target->id, 'sourcesectionid' => 0]);
        $this->assertSame(0, archive_origin::backfill());
    }

    public function test_native_upgrade_adds_badges_to_existing_mapped_roots(): void {
        global $DB, $CFG;
        [$source, $target, $rootid] = $this->fixture();
        course_update_section($target, $DB->get_record('course_sections', ['id' => $rootid]),
            ['summary' => '<Before & upgrade>', 'summaryformat' => FORMAT_PLAIN]);
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/local/moveactivities/db/upgrade.php');
        set_config('version', 2026120202, 'local_moveactivities');
        $this->assertTrue(xmldb_local_moveactivities_upgrade(2026120202));
        $this->assertSame('2026120203', get_config('local_moveactivities', 'version'));
        $summary = $DB->get_field('course_sections', 'summary', ['id' => $rootid]);
        $this->assertStringContainsString('&lt;Before &amp; upgrade&gt;', $summary);
        $this->assertStringContainsString('Source course ID: ' . $source->id, $summary);
        $this->assertSame(0, archive_origin::backfill());
    }
}
