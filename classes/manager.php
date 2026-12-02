<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
//
// Copyright (C) 2026 Andreas Giesen <andreas@108design.com>
//
// @package    local_moveactivities
// @copyright  2026 Andreas Giesen <andreas@108design.com>
// @license    See LICENSE.md for the full terms.

namespace local_moveactivities;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

use backup;
use backup_controller;
use core\task\manager as task_manager;
use context_course;
use context_module;
use core\lock\lock_config;
use restore_controller;
use local_moveactivities\local\flex_hierarchy;
use local_moveactivities\local\resource_filetypes;

/**
 * Activity move manager.
 */
class manager {
    /** @var int Items processed per task run. */
    public const CHUNK_SIZE = 3;

    /**
     * Preload only the explicitly selected courses; AJAX supplies search results.
     * @param array $courseids Selected course IDs.
     * @param string $purpose Source or target.
     * @return array<int,string> Plain course labels.
     */
    public static function get_course_autocomplete_options(array $courseids = [], string $purpose = 'source'): array {
        $options = [];
        foreach (array_unique(array_map('intval', $courseids)) as $id) {
            $options += \local_moveactivities\local\course_selector::selected($id, $purpose);
        }
        return $options;
    }

    /**
     * Return movable activities from source course.
     *
     * @param int $sourcecourseid
     * @return array<int,string>
     */
    public static function get_source_activities(int $sourcecourseid): array {
        return self::get_source_activities_filtered($sourcecourseid, [], []);
    }

    /**
     * Return movable activities from source course with optional filters.
     *
     * @param int $sourcecourseid
     * @param array<int,string> $modtypes
     * @param array<int,int> $sectionnums
     * @param array<int,string> $filetypes Optional resource main-file MIME filter.
     * @return array<int,string>
     */
    public static function get_source_activities_filtered(int $sourcecourseid, array $modtypes = [],
            array $sectionnums = [], array $filetypes = []): array {
        $modinfo = get_fast_modinfo($sourcecourseid);
        $filetypes = resource_filetypes::normalise($filetypes);
        $resourcetypes = [];
        if ($filetypes) {
            $resourceids = [];
            foreach ($modinfo->get_cms() as $cm) {
                if ($cm->modname === 'resource' && $cm->uservisible && !$cm->deletioninprogress) {
                    $resourceids[] = (int)$cm->id;
                }
            }
            $resourcetypes = resource_filetypes::main_types($resourceids);
        }
        $options = [];
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->deletioninprogress || !$cm->uservisible) {
                continue;
            }
            if (!empty($modtypes) && !in_array($cm->modname, $modtypes, true)) {
                continue;
            }
            if (!empty($sectionnums) && !in_array((int)$cm->sectionnum, $sectionnums, true)) {
                continue;
            }
            if ($filetypes && ($cm->modname !== 'resource'
                    || !in_array($resourcetypes[$cm->id] ?? '', $filetypes, true))) {
                continue;
            }
            $options[(int)$cm->id] = '[' . $cm->modname . '] ' . format_string($cm->name);
        }
        return $options;
    }

    /** Return main-file types found in the visible File resources of this course. */
    public static function get_source_filetype_options(int $sourcecourseid): array {
        $ids = [];
        foreach (get_fast_modinfo($sourcecourseid)->get_cms() as $cm) {
            if ($cm->modname === 'resource' && $cm->uservisible && !$cm->deletioninprogress) {
                $ids[] = (int)$cm->id;
            }
        }
        $options = [];
        foreach (array_unique(resource_filetypes::main_types($ids)) as $type) {
            $options[$type] = $type === 'application/pdf' ? 'PDF' : get_mimetype_description($type);
        }
        natcasesort($options);
        return $options;
    }

    /**
     * Get available module type filter options for a source course.
     *
     * @param int $sourcecourseid
     * @return array<string,string>
     */
    public static function get_source_modtype_options(int $sourcecourseid): array {
        $modinfo = get_fast_modinfo($sourcecourseid);
        $types = [];
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->deletioninprogress) {
                continue;
            }
            // Keep module types explicitly distinct (e.g. hvp vs h5pactivity).
            $types[$cm->modname] = $cm->modname . ' — ' . $cm->modplural;
        }
        asort($types);
        return $types;
    }

    /**
     * Get available section filter options for a source course.
     *
     * @param int $sourcecourseid
     * @return array<int,string>
     */
    public static function get_source_section_options(int $sourcecourseid): array {
        $modinfo = get_fast_modinfo($sourcecourseid);
        $sections = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if ((int)$section->section < 0) {
                continue;
            }
            $label = trim((string)$section->name);
            if ($label === '') {
                $label = get_string('section') . ' ' . (int)$section->section;
            }
            $sections[(int)$section->section] = $label;
        }
        return $sections;
    }

    /**
     * Ensure target section exists and return section number.
     *
     * @param int $targetcourseid
     * @param string $sourcename
     * @param bool $usesourcename
     * @return int
     */
    public static function resolve_target_sectionnum(int $targetcourseid, string $sourcename, bool $usesourcename): int {
        global $DB;

        if (!$usesourcename) {
            if (!$DB->record_exists('course_sections', ['course' => $targetcourseid, 'section' => 1])) {
                require_capability('moodle/course:update', context_course::instance($targetcourseid));
                course_create_sections_if_missing($targetcourseid, [1]);
            }
            return 1;
        }

        $sections = $DB->get_records('course_sections', ['course' => $targetcourseid], 'section ASC', 'id, section, name');
        foreach ($sections as $section) {
            if (trim((string)$section->name) !== '' && trim($section->name) === trim($sourcename)) {
                return (int)$section->section;
            }
        }

        $maxsection = 0;
        foreach ($sections as $section) {
            $maxsection = max($maxsection, (int)$section->section);
        }

        require_capability('moodle/course:update', context_course::instance($targetcourseid));
        $newsectionnum = $maxsection + 1;
        course_create_sections_if_missing($targetcourseid, [$newsectionnum]);
        rebuild_course_cache($targetcourseid, true);

        $sectionrecord = $DB->get_record('course_sections', ['course' => $targetcourseid, 'section' => $newsectionnum], '*', MUST_EXIST);
        $sectionrecord->name = $sourcename;
        $DB->update_record('course_sections', $sectionrecord);

        return $newsectionnum;
    }

    /**
     * Move one activity by backup/restore then delete original.
     *
     * @param int $cmid
     * @param int $targetcourseid
     * @param int $targetsectionnum
     * @param bool $deletesource Whether to delete the original after restoration.
     * @param int $targetsectionid Stable destination identity for hierarchical transfers.
     * @param array $filetypes Persisted resource file-type constraint.
     * @return array{success:bool,message:string}
     */
    public static function move_activity(int $cmid, int $targetcourseid, int $targetsectionnum,
            bool $deletesource = true, int $targetsectionid = 0, array $filetypes = []): array {
        global $USER, $DB;

        try {
            $cm = get_coursemodule_from_id(null, $cmid, 0, false, MUST_EXIST);
            $sourcecourse = get_course($cm->course);

            require_capability('local/moveactivities:move', context_course::instance($sourcecourse->id));
            require_capability('local/moveactivities:move', context_course::instance($targetcourseid));
            require_capability('moodle/backup:backupactivity', context_module::instance($cmid));
            require_capability('moodle/restore:restoreactivity', context_course::instance($targetcourseid));

            if ($deletesource) {
                require_capability('moodle/course:manageactivities', context_module::instance($cmid));
            }

            resource_filetypes::require_match($cmid, $filetypes);
            $before = array_keys(get_fast_modinfo($targetcourseid)->get_cms());

            $bc = new backup_controller(
                backup::TYPE_1ACTIVITY,
                $cmid,
                backup::FORMAT_MOODLE,
                backup::INTERACTIVE_NO,
                backup::MODE_IMPORT,
                $USER->id
            );
            $bc->execute_plan();
            $backupid = $bc->get_backupid();
            $bc->destroy();

            $rc = new restore_controller(
                $backupid,
                $targetcourseid,
                backup::INTERACTIVE_NO,
                backup::MODE_IMPORT,
                $USER->id,
                backup::TARGET_CURRENT_ADDING
            );
            if (!$rc->execute_precheck()) {
                $rc->destroy();
                return ['success' => false, 'message' => get_string('resulterror', 'local_moveactivities') . ': precheck failed'];
            }
            $rc->execute_plan();
            $rc->destroy();

            $after = array_keys(get_fast_modinfo($targetcourseid)->get_cms());
            $newcmids = array_values(array_diff($after, $before));

            if (empty($newcmids)) {
                return ['success' => false, 'message' => get_string('resulterror', 'local_moveactivities') . ': no restored module found'];
            }

            $newcm = get_coursemodule_from_id(null, (int)$newcmids[0], 0, false, MUST_EXIST);
            $targetmodinfo = get_fast_modinfo($targetcourseid);
            $targetsection = $targetsectionid
                ? $targetmodinfo->get_section_info_by_id($targetsectionid)
                : $targetmodinfo->get_section_info($targetsectionnum);
            if (!$targetsection) {
                return ['success' => false, 'message' => get_string('resulterror', 'local_moveactivities') . ': target section not found'];
            }
            $actions = \core_courseformat\formatactions::cm($targetcourseid);
            if (method_exists($actions, 'move_end_section')) {
                $actions->move_end_section((int)$newcm->id, (int)$targetsection->id);
            } else {
                // Moodle 4.5 exposes placement through the earlier public helper.
                moveto_module($newcm, $targetsection);
            }
            if ((int)$DB->get_field('course_modules', 'section', ['id' => $newcm->id]) !== (int)$targetsection->id) {
                return ['success' => false, 'message' => get_string('resulterror', 'local_moveactivities')
                    . ': target placement not completed'];
            }

            if ($deletesource) {
                // Recheck at the destructive operation after the potentially lengthy restore.
                require_capability('moodle/course:manageactivities', context_module::instance($cmid));
                resource_filetypes::require_match($cmid, $filetypes);
                $sourceactions = \core_courseformat\formatactions::cm($sourcecourse->id);
                if (method_exists($sourceactions, 'delete')) {
                    $sourceactions->delete($cmid);
                    $deleted = !$DB->record_exists('course_modules', ['id' => $cmid]);
                } else {
                    $deleted = course_delete_module($cmid);
                }
                if (!$deleted) {
                    // Some module flows may return false even when deletion already happened.
                    if (get_coursemodule_from_id(null, $cmid, 0, false, IGNORE_MISSING)) {
                        return ['success' => false, 'message' => get_string('resulterror', 'local_moveactivities') . ': source delete failed'];
                    }
                }
                return ['success' => true, 'message' => get_string('resultok', 'local_moveactivities')];
            }

            return ['success' => true, 'message' => get_string('resultokcopy', 'local_moveactivities')];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => get_string('resulterror', 'local_moveactivities') . ': ' . $e->getMessage()];
        }
    }

    /**
     * Create job with items and queue task.
     *
     * @param int $userid
     * @param int $sourcecourseid
     * @param int $targetcourseid
     * @param string $targetsectionmode
     * @param bool $deletesource
     * @param array<int,int> $cmids
     * @param array<int,string> $activitylabels
     * @param array<int,string> $filetypes Optional resource main-file MIME filter.
     * @return int
     */
    public static function create_job(
        int $userid,
        int $sourcecourseid,
        int $targetcourseid,
        string $targetsectionmode,
        bool $deletesource,
        array $cmids,
        array $activitylabels,
        array $filetypes = []
    ): int {
        global $DB, $USER;

        if ($userid !== (int)$USER->id
                || !in_array($targetsectionmode, ['sourcecoursename', 'first', flex_hierarchy::MODE], true)) {
            throw new \invalid_parameter_exception('Invalid job owner or destination mode');
        }
        $filetypes = resource_filetypes::normalise($filetypes);
        // Derive labels from the current modules rather than accepting caller-supplied metadata.
        $activitylabels = \local_moveactivities\local\transfer_selection::validate(
            $sourcecourseid, $targetcourseid, $cmids, $deletesource, $filetypes
        );
        $cmids = array_keys($activitylabels);
        if ($targetsectionmode === flex_hierarchy::MODE) {
            flex_hierarchy::validate($sourcecourseid, $targetcourseid, $cmids);
        }
        $now = time();
        $job = (object)[
            'userid' => $userid,
            'sourcecourseid' => $sourcecourseid,
            'targetcourseid' => $targetcourseid,
            'targetsectionmode' => $targetsectionmode,
            'resourcefiletypes' => $filetypes ? json_encode($filetypes, JSON_THROW_ON_ERROR) : null,
            'deletesource' => $deletesource ? 1 : 0,
            'status' => 'queued',
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $jobid = (int)$DB->insert_record('local_moveactivities_job', $job);

        foreach ($cmids as $cmid) {
            $item = (object)[
                'jobid' => $jobid,
                'cmid' => (int)$cmid,
                'activityname' => $activitylabels[$cmid] ?? ('CMID ' . $cmid),
                'status' => 'queued',
                'message' => null,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $DB->insert_record('local_moveactivities_item', $item);
        }

        self::queue_job_task($jobid, $userid);
        return $jobid;
    }

    /** Queue processor task. */
    public static function queue_job_task(int $jobid, int $userid): void {
        $task = new \local_moveactivities\task\process_job();
        $task->set_custom_data(['jobid' => $jobid]);
        $task->set_userid($userid);
        task_manager::queue_adhoc_task($task);
    }

    /** Process one chunk of queued items. */
    public static function process_job(int $jobid): void {
        global $DB;

        $lockfactory = lock_config::get_lock_factory('local_moveactivities');
        $lock = $lockfactory->get_lock('job_' . $jobid, 0);
        if (!$lock) {
            return;
        }

        $targetlock = null;
        try {
            $job = $DB->get_record('local_moveactivities_job', ['id' => $jobid]);
            if (!$job) {
                // Privacy erasure may have removed a job while its task was queued.
                return;
            }
            if (in_array($job->status, ['done', 'done_with_errors'], true)) {
                return;
            }
            // Serialise destination writes, including section renumbering and restored-module discovery.
            $targetlock = $lockfactory->get_lock('target_' . $job->targetcourseid, 0);
            if (!$targetlock) {
                self::queue_job_task($jobid, (int)$job->userid);
                return;
            }
            $job->status = 'running';
            $job->timemodified = time();
            $DB->update_record('local_moveactivities_job', $job);

            require_capability('local/moveactivities:move', context_course::instance($job->sourcecourseid));
            require_capability('local/moveactivities:move', context_course::instance($job->targetcourseid));
            require_capability('moodle/restore:restoreactivity', context_course::instance($job->targetcourseid));
            $items = $DB->get_records('local_moveactivities_item', ['jobid' => $jobid, 'status' => 'queued'],
                'id ASC', '*', 0, self::CHUNK_SIZE);
            $filetypes = empty($job->resourcefiletypes) ? []
                : resource_filetypes::normalise(json_decode($job->resourcefiletypes, true, 16, JSON_THROW_ON_ERROR));
            $hierarchy = $job->targetsectionmode === flex_hierarchy::MODE;
            $destinations = [];
            if ($hierarchy) {
                // Validate every pending branch before any copy or destructive operation in this chunk.
                $pendingids = $DB->get_fieldset_select('local_moveactivities_item', 'cmid',
                    'jobid = :jobid AND status = :status', ['jobid' => $jobid, 'status' => 'queued']);
                $destinations = flex_hierarchy::prepare(
                    (int)$job->sourcecourseid, (int)$job->targetcourseid, array_map('intval', $pendingids)
                );
            } else {
                $sourcecourse = get_course((int)$job->sourcecourseid);
                $targetsectionnum = self::resolve_target_sectionnum(
                    (int)$job->targetcourseid, $sourcecourse->fullname, $job->targetsectionmode === 'sourcecoursename'
                );
            }

            foreach ($items as $item) {
                if ($hierarchy) {
                    $targetsectionnum = (int)get_fast_modinfo($job->targetcourseid)->get_section_info_by_id(
                        $destinations[$item->cmid], MUST_EXIST
                    )->section;
                }
                $result = self::move_activity(
                    (int)$item->cmid,
                    (int)$job->targetcourseid,
                    $targetsectionnum,
                    (bool)$job->deletesource,
                    $destinations[$item->cmid] ?? 0,
                    $filetypes
                );
                $item->status = $result['success'] ? 'done' : 'failed';
                $item->message = $result['message'];
                $item->timemodified = time();
                $DB->update_record('local_moveactivities_item', $item);
            }

            rebuild_course_cache((int)$job->targetcourseid, true);
            if ((bool)$job->deletesource) {
                rebuild_course_cache((int)$job->sourcecourseid, true);
            }

            $remaining = $DB->count_records('local_moveactivities_item', ['jobid' => $jobid, 'status' => 'queued']);
            $failed = $DB->count_records('local_moveactivities_item', ['jobid' => $jobid, 'status' => 'failed']);

            $job->status = $remaining > 0 ? 'running' : ($failed > 0 ? 'done_with_errors' : 'done');
            $job->timemodified = time();
            $DB->update_record('local_moveactivities_job', $job);

            if ($remaining > 0) {
                self::queue_job_task($jobid, (int)$job->userid);
            }
        } finally {
            if ($targetlock) {
                $targetlock->release();
            }
            $lock->release();
        }
    }

    /**
     * Get jobs for user.
     * @return array<int,\stdClass>
     */
    public static function get_jobs_for_user(int $userid): array {
        global $DB;
        return $DB->get_records('local_moveactivities_job', ['userid' => $userid], 'id DESC');
    }

    /** Retry failed items in a job. */
    public static function retry_failed_items(int $jobid, int $userid): void {
        global $DB;
        $job = $DB->get_record('local_moveactivities_job', ['id' => $jobid, 'userid' => $userid], '*', MUST_EXIST);
        global $USER;
        if ($userid !== (int)$USER->id) {
            throw new \invalid_parameter_exception('Invalid retry owner');
        }
        require_capability('local/moveactivities:move', context_course::instance($job->sourcecourseid));
        require_capability('local/moveactivities:move', context_course::instance($job->targetcourseid));
        require_capability('moodle/restore:restoreactivity', context_course::instance($job->targetcourseid));
        $faileditems = $DB->get_records('local_moveactivities_item', ['jobid' => $jobid, 'status' => 'failed']);
        foreach ($faileditems as $item) {
            $item->status = 'queued';
            $item->message = null;
            $item->timemodified = time();
            $DB->update_record('local_moveactivities_item', $item);
        }
        $job->status = 'queued';
        $job->timemodified = time();
        $DB->update_record('local_moveactivities_job', $job);
        self::queue_job_task($jobid, $userid);
    }
}
