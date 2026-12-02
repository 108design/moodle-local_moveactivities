<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
// @copyright 2026 Andreas Giesen <andreas@108design.com>
// @license See LICENSE.md for the full terms.

namespace local_moveactivities\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Copies selected source sections into Flexsections below a source-course node.
 *
 * @package local_moveactivities
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license See LICENSE.md for the full terms.
 */
final class flex_hierarchy {
    /** Destination mode stored in the existing job column. */
    public const MODE = 'flexhierarchy';

    /** Whether the selected destination supports the additional archive level. */
    public static function supported(int $sourceid, int $targetid): bool {
        global $DB;
        return $sourceid > 0 && $targetid > 0 && $sourceid !== $targetid
            && $sourceid !== (int)SITEID && $targetid !== (int)SITEID
            && $DB->record_exists('course', ['id' => $sourceid])
            && $DB->record_exists('course', ['id' => $targetid, 'format' => 'flexsections']);
    }

    /**
     * Validate before queuing and again before any background structure writes.
     *
     * @param int $sourceid Source course ID.
     * @param int $targetid Target course ID.
     * @param int[] $cmids Activities still awaiting processing.
     * @return array Source sections in course order, including necessary ancestors.
     */
    public static function validate(int $sourceid, int $targetid, array $cmids): array {
        if (!self::supported($sourceid, $targetid)) {
            throw new \moodle_exception('hierarchyrequiresflex', 'local_moveactivities');
        }
        require_capability('local/moveactivities:move', \context_course::instance($sourceid));
        require_capability('local/moveactivities:move', \context_course::instance($targetid));
        require_capability('moodle/restore:restoreactivity', \context_course::instance($targetid));
        require_capability('moodle/course:update', \context_course::instance($targetid));
        $targetformat = course_get_format($targetid);
        if (!method_exists($targetformat, 'create_new_section')
                || !method_exists($targetformat, 'get_max_section_depth')) {
            throw new \moodle_exception('hierarchyrequiresflex', 'local_moveactivities');
        }
        $modinfo = get_fast_modinfo($sourceid);
        $sections = $modinfo->get_section_info_all();
        $sourceflex = get_course($sourceid)->format === 'flexsections';
        $needed = [];
        $paths = [];
        foreach ($cmids as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            if ($cm->deletioninprogress || !$cm->uservisible || $cm->modname === 'subsection') {
                throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
            }
            require_capability('moodle/backup:backupactivity', \context_module::instance($cmid));
            $number = (int)$cm->sectionnum;
            $visited = [];
            $branch = [];
            do {
                if (!isset($sections[$number]) || isset($visited[$number])) {
                    throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
                }
                $visited[$number] = true;
                $node = $sections[$number];
                if ($node->is_delegated() && !self::subsection($node)->uservisible) {
                    throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
                }
                $branch[$number] = $node;
                $parent = self::source_parent($node, $sourceflex);
                // Null is the course root; zero can be a native subsection's actual parent.
                if ($parent === null) {
                    break;
                }
                $number = $parent;
            } while (true);
            // The new course node adds one level to every transferred source section.
            if (count($visited) + 1 > $targetformat->get_max_section_depth()) {
                throw new \moodle_exception('hierarchydepth', 'local_moveactivities');
            }
            foreach (array_reverse($branch, true) as $number => $node) {
                $parent = self::source_parent($node, $sourceflex);
                $paths[$number] = ($parent === null ? '' : $paths[$parent] . '/') . self::source_position($node);
                $needed[$number] = $node;
            }
        }
        uksort($needed, static fn($a, $b) => strcmp($paths[$a], $paths[$b]));
        return $needed;
    }

    /**
     * Create/reuse stable section-ID mappings. Caller must hold the target-course lock.
     *
     * @param int $sourceid Source course ID.
     * @param int $targetid Target course ID.
     * @param int[] $cmids Pending activity IDs.
     * @return array<int,int> Source course-module ID to target section ID.
     */
    public static function prepare(int $sourceid, int $targetid, array $cmids): array {
        global $DB;
        $nodes = self::validate($sourceid, $targetid, $cmids);
        if (!$cmids) {
            return [];
        }
        $transaction = $DB->start_delegated_transaction();
        // A zero source-section ID is reserved for the source-course container.
        $rootid = self::resolve($sourceid, $targetid, 0, 0, get_course($sourceid)->fullname);
        archive_origin::ensure($sourceid, $targetid, $rootid);
        $mapped = [];
        $sourceformat = course_get_format($sourceid);
        $sourceflex = get_course($sourceid)->format === 'flexsections';
        foreach ($nodes as $number => $node) {
            $parentnum = self::source_parent($node, $sourceflex);
            $parentid = $parentnum === null ? $rootid : ($mapped[$parentnum] ?? null);
            if (!$parentid) {
                throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
            }
            $name = $node->is_delegated() ? self::subsection($node)->name
                : (trim((string)$node->name) !== '' ? $node->name
                    : html_to_text($sourceformat->get_section_name($node), 0, false));
            $mapped[$number] = self::resolve($sourceid, $targetid, (int)$node->id, $parentid,
                $name, $node);
        }
        $destinations = [];
        foreach ($cmids as $cmid) {
            $destinations[$cmid] = $mapped[(int)get_fast_modinfo($sourceid)->get_cm($cmid)->sectionnum];
        }
        $transaction->allow_commit();
        return $destinations;
    }

    /**
     * Resolve one identity without matching names or storing mutable section numbers.
     *
     * @param int $sourceid Source course ID.
     * @param int $targetid Target course ID.
     * @param int $sourcesectionid Source section ID, or zero for the course node.
     * @param int $parentid Target parent section ID, or zero for the course root.
     * @param string $name Initial section name.
     * @param \section_info|null $source Source section, when creating a child.
     * @return int Stable target section ID.
     */
    private static function resolve(int $sourceid, int $targetid, int $sourcesectionid,
            int $parentid, string $name, ?\section_info $source = null): int {
        global $DB;
        $key = ['sourcecourseid' => $sourceid, 'targetcourseid' => $targetid, 'sourcesectionid' => $sourcesectionid];
        $mapping = $DB->get_record('local_moveactivities_section', $key);
        $format = course_get_format($targetid);
        $parent = $parentid ? get_fast_modinfo($targetid)->get_section_info_by_id($parentid, MUST_EXIST) : null;
        $parentnum = $parent ? (int)$parent->section : 0;
        if ($mapping && $DB->record_exists('course_sections', ['id' => $mapping->targetsectionid, 'course' => $targetid])) {
            $section = get_fast_modinfo($targetid)->get_section_info_by_id($mapping->targetsectionid, MUST_EXIST);
            if ($section->is_delegated() || (int)$section->section === 0 || (int)$section->parent !== $parentnum) {
                throw new \moodle_exception('hierarchytargetchanged', 'local_moveactivities');
            }
            return (int)$section->id;
        }
        $before = null;
        $sourceflex = get_course($sourceid)->format === 'flexsections';
        if ($source) {
            // Consider all source siblings, including ones from earlier jobs outside this selection.
            $siblings = [];
            foreach (get_fast_modinfo($sourceid)->get_section_info_all() as $sibling) {
                if ($sibling->is_delegated() && $sibling->component !== 'mod_subsection') {
                    continue;
                }
                if (self::source_parent($sibling, $sourceflex) !== self::source_parent($source, $sourceflex)
                        || strcmp(self::source_position($sibling), self::source_position($source)) <= 0) {
                    continue;
                }
                $siblings[] = $sibling;
            }
            usort($siblings, static fn($a, $b) => strcmp(self::source_position($a), self::source_position($b)));
            foreach ($siblings as $sibling) {
                $siblingid = $DB->get_field('local_moveactivities_section', 'targetsectionid', [
                    'sourcecourseid' => $sourceid, 'targetcourseid' => $targetid, 'sourcesectionid' => $sibling->id,
                ]);
                if ($siblingid && $DB->record_exists('course_sections', ['id' => $siblingid, 'course' => $targetid])) {
                    $candidate = get_fast_modinfo($targetid)->get_section_info_by_id($siblingid, MUST_EXIST);
                    if ((int)$candidate->parent === $parentnum) {
                        $before = (int)$candidate->section;
                        break;
                    }
                }
            }
        }
        $number = $format->create_new_section($parentnum, $before);
        $section = get_fast_modinfo($targetid)->get_section_info($number, MUST_EXIST);
        if ((int)$section->parent !== $parentnum) {
            throw new \moodle_exception('hierarchytargetchanged', 'local_moveactivities');
        }
        course_update_section($targetid, $section, ['name' => $name]);
        if ($source) {
            $format->update_section_format_options(['id' => $section->id,
                'collapsed' => $sourceflex && !$source->is_delegated() ? (int)$source->collapsed : 0]);
            if (!$source->visible) {
                course_update_section($targetid, $section, ['visible' => 0]);
            }
        }
        $record = (object)($key + ['targetsectionid' => (int)$section->id]);
        if ($mapping) {
            $record->id = $mapping->id;
            $DB->update_record('local_moveactivities_section', $record);
        } else {
            $DB->insert_record('local_moveactivities_section', $record);
        }
        rebuild_course_cache($targetid, true);
        return (int)$section->id;
    }

    /** Resolve only native subsection delegates; other component-owned sections stay unsupported. */
    private static function subsection(\section_info $section): \cm_info {
        $delegate = $section->get_component_instance();
        if ($section->component !== 'mod_subsection'
                || !($delegate instanceof \core_courseformat\sectiondelegatemodule) || !$delegate->is_enabled()) {
            throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
        }
        $cm = $delegate->get_cm();
        if ($cm->modname !== 'subsection' || $cm->deletioninprogress || (int)$cm->course !== (int)$section->course) {
            throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
        }
        return $cm;
    }

    /** Native subsections follow their owning module; ordinary sections follow the source format. */
    private static function source_parent(\section_info $section, bool $sourceflex): ?int {
        if ($section->is_delegated()) {
            return (int)self::subsection($section)->sectionnum;
        }
        $parent = $sourceflex ? (int)$section->parent : 0;
        if ($parent && $parent >= (int)$section->section) {
            throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
        }
        return $parent ?: null;
    }

    /** Sort native siblings by activity order, then ordinary Flexsections children by section order. */
    private static function source_position(\section_info $section): string {
        if ($section->is_delegated()) {
            $cm = self::subsection($section);
            $sequence = array_map('intval', explode(',', (string)$cm->get_section_info()->sequence));
            $position = array_search((int)$cm->id, $sequence, true);
            if ($position === false) {
                throw new \moodle_exception('hierarchyinvalidsource', 'local_moveactivities');
            }
            return sprintf('0.%010d', $position);
        }
        return sprintf('1.%010d', $section->section);
    }
}
