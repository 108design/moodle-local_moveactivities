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

$string['pluginname'] = 'Bulk Activity Transfer';
$string['moveactivities'] = 'Bulk Activity Transfer';
$string['moveactivities:move'] = 'Copy/move activities between courses';
$string['sourcecourse'] = 'Source course';
$string['targetcourse'] = 'Target course';
$string['sourcecoursesearch'] = 'Source course search';
$string['targetcoursesearch'] = 'Target course search';
$string['coursehint'] = 'Enter at least two characters of the name, short name or ID number, or a numeric course ID. Up to 20 matching courses are shown.';
$string['activities'] = 'Activities to copy/move';
$string['activitytypefilter'] = 'Filter by activity type';
$string['sectionfilter'] = 'Filter by section';
$string['selectallvisible'] = 'Select all visible';
$string['clearselection'] = 'Clear selection';
$string['resetfilters'] = 'Reset filters';
$string['targetsectionmode'] = 'Target section handling';
$string['targetsectionmode_sourcecoursename'] = 'Use/create section named as source course';
$string['targetsectionmode_first'] = 'Use first section';
$string['execute'] = 'Copy/move selected activities';
$string['enqueue'] = 'Start background job';
$string['actionmode'] = 'Action';
$string['actionmode_move'] = 'Move (copy and delete source)';
$string['actionmode_copy'] = 'Copy only (keep source)';
$string['moveconfirmwarning'] = 'This will delete the selected activities in the source course.';
$string['moveconfirmquestion'] = 'Moving deletes the selected originals after restoring them in the target course. The restored activities have new IDs. Copying them back later does not restore the original activity IDs or their learner records. Check the source, destination and activities before confirming.';
$string['noactivities'] = 'No movable activities found in this source course.';
$string['resultheader'] = 'Copy/move result';
$string['resultok'] = 'Moved successfully';
$string['resultokcopy'] = 'Copied successfully';
$string['resulterror'] = 'Failed';
$string['jobqueued'] = 'Job queued successfully.';
$string['jobstatus'] = 'Job status';
$string['jobs'] = 'Background jobs';
$string['status'] = 'Status';
$string['created'] = 'Created';
$string['modified'] = 'Last update';
$string['items'] = 'Items';
$string['done'] = 'Done';
$string['failed'] = 'Failed';
$string['queued'] = 'Queued';
$string['running'] = 'Running';
$string['done_with_errors'] = 'Done with errors';
$string['retryfailed'] = 'Retry failed items';
$string['viewjobs'] = 'View jobs';
$string['backtoselection'] = 'Back to copy/move selection';
$string['loadactivities'] = 'Load activities';
$string['selectsourcefirst'] = 'Select a source course and choose "Load activities".';
$string['nojobsyet'] = 'No jobs yet. Create one from the selection page.';
$string['jobid'] = 'Job ID';
$string['source'] = 'Source';
$string['target'] = 'Target';
$string['action'] = 'Action';
$string['progress'] = 'Progress';
$string['details'] = 'Details';
$string['autorefreshhint'] = 'Auto-refresh every 10 seconds while jobs are running.';
$string['refreshnow'] = 'Refresh now';
$string['jobstatus_queued'] = 'Queued';
$string['jobstatus_running'] = 'Running';
$string['jobstatus_done'] = 'Done';
$string['jobstatus_done_with_errors'] = 'Done with errors';
$string['privacy:path'] = 'Move/copy jobs';
$string['privacy:metadata:job'] = 'A move or copy job created by a user.';
$string['privacy:metadata:job:userid'] = 'The user who created the job.';
$string['privacy:metadata:job:sourcecourseid'] = 'The source course ID.';
$string['privacy:metadata:job:targetcourseid'] = 'The target course ID.';
$string['privacy:metadata:job:deletesource'] = 'Whether the source activity is deleted after copying.';
$string['privacy:metadata:job:status'] = 'The processing status of the job.';
$string['privacy:metadata:job:timecreated'] = 'When the job was created.';
$string['privacy:metadata:job:timemodified'] = 'When the job was last updated.';
$string['privacy:metadata:item'] = 'An activity processed as part of a move or copy job.';
$string['privacy:metadata:item:cmid'] = 'The source course module ID.';
$string['privacy:metadata:item:activityname'] = 'The activity name recorded for the job.';
$string['privacy:metadata:item:status'] = 'The processing status of the activity.';
$string['privacy:metadata:item:message'] = 'The processing result or error message.';
$string['privacy:metadata:item:timecreated'] = 'When the job item was created.';
$string['privacy:metadata:item:timemodified'] = 'When the job item was last updated.';

// Contextual administration help.
$string['adminhelp'] = 'Administration help';
$string['adminhelpmore'] = 'More in the help panel';
$string['adminhelptopics'] = 'Help topics';
$string['adminhelp_overview'] = 'Transferring activities';
$string['adminhelp_overview_article'] = '<p>Select the source course, target course and activities. Before starting, check whether the selected action copies or moves content and whether the intended target section is selected.</p><p>You need the appropriate source, target and Moodle backup or restore permissions. Back up important content before larger transfers.</p>';
$string['adminhelp_results'] = 'Jobs and results';
$string['adminhelp_results_article'] = '<p>Check the job status, then inspect the transferred activities in the target course. Starting a job does not confirm that the transfer is complete.</p><p>If an error occurs, review the existing job\'s result before starting the same selection again. This helps avoid unintended duplicate copies.</p>';

$string['coursesearch'] = 'Search by name, short name or course ID';
$string['confirmmove'] = 'Confirm move';
$string['sourcecourse_help'] = 'Search for a course where you can transfer activities. Enter at least two characters of its name, short name or ID number, or its numeric course ID. Up to 20 matching courses are shown.';
$string['targetcourse_help'] = 'Select a different destination course. You need transfer and activity restore permissions there. Course selection does not change your permissions.';
$string['activities_help'] = 'Load the source activities, then select the ones to transfer. Selection buttons affect only the activities currently listed. Changing the source or filters requires loading the list again.';
$string['activitytypefilter_help'] = 'Select one or more activity types, then load the activities again. Leave this filter empty to include all types.';
$string['sectionfilter_help'] = 'Select one or more source sections, then load the activities again. "Reset filters" keeps the selected courses.';
$string['targetsectionmode_help'] = 'Use a section named after the source course, or the first section. When the target uses Flexible sections, you can also retain source sections below a source-course section. Flat source sections become child sections; Flexsections sources retain their nesting. Creating sections or retaining the hierarchy requires permission to update the target course.';
$string['actionmode_help'] = 'Copy keeps the originals. Move restores copies in the target course and then deletes each successfully restored original. A separate confirmation page appears before a move is queued.';
$string['jobs_help'] = 'This page shows your own jobs and their per-activity results. Queued and running jobs need Moodle cron. Review failures and the target course before retrying to avoid duplicate copies.';
$string['adminhelp_overview_help'] = 'Check the source, destination, activity selection and copy or move action. The help panel explains permissions and confirmation.';
$string['adminhelp_results_help'] = 'Starting a job does not mean the transfer has finished. The help panel explains progress, results and retries.';



// Optional information before native package confirmation.
$string['updateinfo_heading'] = 'Package information: {$a}';
$string['updateinfo_verified'] = 'The embedded publisher record matches the installed release line.';
$string['updateinfo_missing'] = 'This package has no embedded publisher verification record.';
$string['updateinfo_line'] = 'This package identifies a different release line from the installed plugin.';
$string['updateinfo_mismatch'] = 'The embedded publisher record could not be verified against the installed plugin\'s publisher information.';
$string['updateinfo_unavailable'] = 'Publisher information for the selected package could not be read.';
$string['updateinfo_choice'] = 'Review the package source and Moodle\'s validation details before continuing. Use "{$a}" below to cancel.';

$string['targetsectionmode_flexhierarchy'] = 'Keep section hierarchy below a source-course section';

$string['hierarchyrequiresflex'] = 'Keeping the hierarchy requires different source and target courses. The target must use the Flexible sections format.';

$string['hierarchyinvalidsource'] = 'The selected source hierarchy is unavailable or invalid. Reload the activities and check the source sections.';

$string['hierarchydepth'] = 'The transferred hierarchy would exceed the Flexible sections nesting limit. Increase the permitted depth before starting this transfer.';

$string['hierarchytargetchanged'] = 'A mapped archive section has been moved outside its expected parent. Check the target hierarchy before retrying.';

$string['adminhelp_hierarchy'] = 'Target sections and hierarchy';

$string['adminhelp_hierarchy_help'] = 'When the target uses Flexible sections, you can retain source sections below a source-course section. The help panel explains flat sources, reuse and nesting limits.';

$string['adminhelp_hierarchy_article'] = '<p>Under “Target section handling”, choose “Keep section hierarchy below a source-course section”. This option appears when the target course uses the Flexible sections format. A flat source, such as a Topics course, produces two archive levels: the source-course section and its child sections. Flexsections sources retain their nesting.</p><p>The transfer creates a top-level section named after the source course. It copies the names and nesting of the selected activities\' sections and their ancestors beneath it, one level deeper. Activities from the source course\'s general section get their own child section. Unselected activities and unrelated empty sections are left out. Native subsections (mod_subsection) are recreated as Flexsections child sections beneath their original parent. This also applies to mixed Flexsections courses. Select their contents for transfer; native subsection containers are structural and are omitted from the activity selection in this mode. Other activity-delegated section types are not supported.</p><p>Later transfers from the same source course reuse these mapped archive sections, even if section names are identical. Existing target names and content are preserved. The first transfer creates a separate course node instead of merging with an unrelated section of the same name.</p><p>You need permission to update the target course. Its nesting limit must allow the additional level. The target format and your permissions are checked again during processing. If you manually move a mapped archive section to another parent, restore its expected position before retrying. Copy and move still apply only to the selected activities; moving leaves the source section structure in place.</p><p>This mode copies section names and hierarchy. Section descriptions and access restrictions are not copied; check the target course before making the archived content available.</p><p>The top-level source-course section records the source course ID and short name as badges in its description. These values are captured when first added and remain identifiable after the course title changes. Existing description text is retained. Existing unambiguously mapped archive roots receive missing badges during the plugin upgrade or the next transfer if the source course still exists. Unrelated sections are left unchanged.</p>';

// Resource main-file type selection.
$string['resourcefiletypefilter'] = 'File resource type';
$string['resourcefiletypefilter_help'] = 'Select one or more file types, then load the activities again. This filter includes only File resources and combines with the other filters. Leave it empty to include all file types.';
$string['resourcefiletypechanged'] = 'The resource no longer matches the selected file type. Reload the source activities and review the job before retrying.';
$string['privacy:metadata:job:resourcefiletypes'] = 'The main-file MIME types selected for this transfer job.';
$string['adminhelp_filetypes'] = 'Filtering File resources';
$string['adminhelp_filetypes_help'] = 'The file type is determined by the resource\'s main file. The job checks it again before copying or deleting. The help panel explains PDF selection and companion files.';
$string['adminhelp_filetypes_article'] = '<p>Under “File resource type”, select PDF and choose “Load activities”. The list then contains only File resources whose main file is a PDF. You can select several file types. A blank selection adds no file-type restriction. Activity type and section filters also apply.</p><p>The filter uses the stored MIME type of the main file. For an unspecified type, the filename extension is used. It follows Moodle\'s main-file ordering; a companion PDF inside an HTML resource does not make that resource a PDF match. Files inside folders and PDFs in other activity types are outside this filter.</p><p>The selected types stay with the background job and are checked again against the current main file. If it has been replaced with a different type, the activity fails that job item and its original is retained. Review the source and target before retrying.</p><p>Transfers still copy or move the complete selected resource, including its companion files. This is a selection filter based on file metadata, not a check of the file\'s contents. “Reset filters” clears this filter too.</p>';

// Source identity snapshot in archive-root descriptions.
$string['originsourcecourseid'] = 'Source course ID: {$a}';
$string['originsourceshortname'] = 'Short name: {$a}';
