<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
// @copyright 2026 Andreas Giesen <andreas@108design.com>
// @license See LICENSE.md for the full terms.

namespace local_moveactivities\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Filters File resources by the MIME type of Moodle's main content file.
 *
 * @package local_moveactivities
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license See LICENSE.md for the full terms.
 */
final class resource_filetypes {
    /** Validate and canonicalise submitted or persisted MIME values. */
    public static function normalise(array $types): array {
        if (count($types) > 64) {
            throw new \invalid_parameter_exception('Too many resource file types');
        }
        $result = [];
        foreach ($types as $type) {
            if (!is_string($type) || strlen($type) > 127
                    || !preg_match('~^[a-z0-9][a-z0-9.+-]*/[a-z0-9][a-z0-9.+-]*$~iD', $type)) {
                throw new \invalid_parameter_exception('Invalid resource file type');
            }
            $result[] = strtolower($type);
        }
        return array_values(array_unique($result));
    }

    /**
     * Read current file metadata in one streamed query, without opening file contents.
     *
     * @param int[] $cmids Resource course-module IDs already authorised by the caller.
     * @return array<int,string> Main-file MIME types; resources without files are absent.
     */
    public static function main_types(array $cmids): array {
        global $DB, $CFG;
        if (!$cmids) {
            return [];
        }
        require_once($CFG->libdir . '/filelib.php');
        [$insql, $params] = $DB->get_in_or_equal(array_unique(array_map('intval', $cmids)), SQL_PARAMS_NAMED);
        $params += ['contextlevel' => CONTEXT_MODULE, 'component' => 'mod_resource', 'filearea' => 'content'];
        // Same main-file ordering as resource_get_coursemodule_info(), including its id tie-breaker.
        $records = $DB->get_recordset_sql("SELECT f.id, ctx.instanceid AS cmid, f.filename, f.mimetype
              FROM {files} f
              JOIN {context} ctx ON ctx.id = f.contextid
             WHERE ctx.contextlevel = :contextlevel AND ctx.instanceid $insql
                   AND f.component = :component AND f.filearea = :filearea AND f.itemid = 0 AND f.filename <> '.'
          ORDER BY f.sortorder DESC, f.id ASC", $params);
        $types = [];
        foreach ($records as $record) {
            $cmid = (int)$record->cmid;
            if (isset($types[$cmid])) {
                continue;
            }
            $type = strtolower((string)$record->mimetype);
            if ($type === '' || $type === 'application/octet-stream') {
                $type = mimeinfo('type', $record->filename);
            }
            $types[$cmid] = $type ?: 'application/octet-stream';
        }
        $records->close();
        return $types;
    }

    /** Recheck a queued filter against the current main file, including before deletion. */
    public static function require_match(int $cmid, array $types): void {
        if (!$types) {
            return;
        }
        $types = self::normalise($types);
        $resource = get_coursemodule_from_id('resource', $cmid, 0, false, IGNORE_MISSING);
        $actual = $resource ? self::main_types([$cmid]) : [];
        if (!isset($actual[$cmid]) || !in_array($actual[$cmid], $types, true)) {
            throw new \moodle_exception('resourcefiletypechanged', 'local_moveactivities');
        }
    }
}
