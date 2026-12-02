<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
// @copyright 2026 Andreas Giesen <andreas@108design.com>
// @license See LICENSE.md for the full terms.

namespace local_moveactivities\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Stores source identity in mapped archive-root descriptions without replacing owner content.
 *
 * @package local_moveactivities
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license See LICENSE.md for the full terms.
 */
final class archive_origin {
    /** Class retained by Moodle's HTML editor and used only to avoid duplicate origin blocks. */
    private const MARKER = 'local-moveactivities-origin';

    /**
     * Add the first source snapshot to an unambiguous mapped hierarchy root.
     * Caller holds the target-course lock after checking update permission, or runs a native upgrade.
     *
     * @param int $sourceid Source course ID.
     * @param int $targetid Target course ID.
     * @param int $sectionid Stable archive-root section ID.
     * @param bool $duringupgrade Use upgrade-safe writes; Core purges caches after upgrading.
     * @return bool Whether a description was updated.
     */
    public static function ensure(int $sourceid, int $targetid, int $sectionid, bool $duringupgrade = false): bool {
        global $DB, $CFG;
        if (!$DB->record_exists('local_moveactivities_section', ['sourcecourseid' => $sourceid,
                'targetcourseid' => $targetid, 'sourcesectionid' => 0, 'targetsectionid' => $sectionid])
                || $DB->count_records('local_moveactivities_section', ['targetsectionid' => $sectionid,
                    'sourcesectionid' => 0]) !== 1
                || $DB->get_field('course', 'format', ['id' => $targetid]) !== 'flexsections') {
            return false;
        }
        $source = $DB->get_record('course', ['id' => $sourceid], 'id,shortname');
        if (!$source || (!$duringupgrade && course_get_format($targetid)->get_format() !== 'flexsections')) {
            return false;
        }
        // Read stored text, not formatted/cached content, so owner HTML stays byte-for-byte intact.
        $section = $DB->get_record('course_sections', ['id' => $sectionid, 'course' => $targetid]);
        $parent = $DB->get_field('course_format_options', 'value', ['courseid' => $targetid,
            'format' => 'flexsections', 'sectionid' => $sectionid, 'name' => 'parent']);
        if (!$section || (int)$section->section === 0 || !empty($section->component) || (int)$parent !== 0) {
            return false;
        }
        $summary = (string)$section->summary;
        if ((int)$section->summaryformat === (int)FORMAT_HTML && self::contains_origin($summary)) {
            return false;
        }
        if ($summary !== '' && (int)$section->summaryformat !== (int)FORMAT_HTML) {
            // Preserve visible non-HTML text using Moodle's native formatter; keep attachment placeholders.
            $summary = format_text($summary, (int)$section->summaryformat, [
                'context' => \context_course::instance($targetid), 'filter' => false,
            ]);
        }
        $classes = 'badge bg-light text-dark border text-wrap text-break mw-100';
        $badges = \html_writer::span(s(get_string('originsourcecourseid', 'local_moveactivities', $source->id)), $classes)
            . ' | ' . \html_writer::span(s(get_string('originsourceshortname', 'local_moveactivities', $source->shortname)), $classes);
        $summary .= ($summary !== '' ? "\n" : '') . \html_writer::div($badges, self::MARKER . ' mt-2');
        if ($duringupgrade) {
            // get_fast_modinfo()/course_update_section() are prohibited while an upgrade is running.
            $DB->update_record('course_sections', (object)['id' => $sectionid, 'summary' => $summary,
                'summaryformat' => FORMAT_HTML, 'timemodified' => time()]);
        } else {
            require_once($CFG->dirroot . '/course/lib.php');
            course_update_section($targetid, $section, ['summary' => $summary, 'summaryformat' => FORMAT_HTML]);
        }
        return true;
    }

    /** Add metadata to existing mapped roots during a native upgrade; never matches section names. */
    public static function backfill(bool $duringupgrade = false): int {
        global $DB;
        $updated = 0;
        $records = $DB->get_recordset('local_moveactivities_section', ['sourcesectionid' => 0], 'id');
        try {
            foreach ($records as $record) {
                $updated += (int)self::ensure((int)$record->sourcecourseid, (int)$record->targetcourseid,
                    (int)$record->targetsectionid, $duringupgrade);
            }
        } finally {
            $records->close();
        }
        return $updated;
    }

    /** Inspect, but never reserialise, existing owner HTML. External network access is disabled. */
    private static function contains_origin(string $summary): bool {
        if (!str_contains($summary, self::MARKER)) {
            return false;
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            $document->loadHTML('<?xml encoding="UTF-8">' . $summary, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            foreach ($document->getElementsByTagName('div') as $element) {
                $classes = preg_split('/\s+/', trim($element->getAttribute('class')));
                if (in_array(self::MARKER, $classes, true)) {
                    return true;
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        return false;
    }
}
