<?php
// This file is part of Moodle - https://moodle.org/
// This file is part of a 108design source-available software product.
//
// Copyright (C) 2026 Andreas Giesen <andreas@108design.com>
//
// @package    local_moveactivities
// @copyright  2026 Andreas Giesen <andreas@108design.com>
// @license    See LICENSE.md for the full terms.

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade script for local_moveactivities.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_moveactivities_upgrade($oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026051307) {
        // Table local_moveactivities_job.
        $table = new xmldb_table('local_moveactivities_job');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sourcecourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('targetcourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('targetsectionmode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'sourcecoursename');
        $table->add_field('deletesource', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'queued');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Table local_moveactivities_item.
        $table = new xmldb_table('local_moveactivities_item');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('jobid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('activityname', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'queued');
        $table->add_field('message', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('job_fk', XMLDB_KEY_FOREIGN, ['jobid'], 'local_moveactivities_job', ['id']);
        $table->add_index('jobid_status_ix', XMLDB_INDEX_NOTUNIQUE, ['jobid', 'status']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026051307, 'local', 'moveactivities');
    }

    if ($oldversion < 2026102400) {
        // Refresh the capability metadata, including its destructive-operation risk.
        upgrade_plugin_savepoint(true, 2026102400, 'local', 'moveactivities');
    }

    if ($oldversion < 2026120200) {
        $table = new xmldb_table('local_moveactivities_section');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        foreach (['sourcecourseid', 'targetcourseid', 'sourcesectionid', 'targetsectionid'] as $name) {
            $table->add_field($name, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        }
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('source_target_section', XMLDB_INDEX_UNIQUE, ['sourcecourseid', 'targetcourseid', 'sourcesectionid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026120200, 'local', 'moveactivities');
    }

    if ($oldversion < 2026120201) {
        $table = new xmldb_table('local_moveactivities_job');
        $field = new xmldb_field('resourcefiletypes', XMLDB_TYPE_TEXT, null, null, null, null, null, 'targetsectionmode');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026120201, 'local', 'moveactivities');
    }

    if ($oldversion < 2026120203) {
        \local_moveactivities\local\archive_origin::backfill(true);
        upgrade_plugin_savepoint(true, 2026120203, 'local', 'moveactivities');
    }

    return true;
}
