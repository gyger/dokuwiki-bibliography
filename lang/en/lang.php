<?php
/**
 * English language file for bibliography plugin
 *
 * @author Samuel Gyger <samuel@gyger.tech>
 */

// menu entry for admin plugins
$lang['menu'] = 'Bibliography';
$lang['admin_title'] = 'Bibliography';

// custom language strings for the plugin
$lang['tab_edit']   = 'Manage sources';
$lang['tab_entries'] = 'All entries';

$lang['source_type'] = 'Data provider';
$lang['source_name'] = 'Name of data source';
$lang['source_conf'] = 'Configuration';
$lang['source_enabled'] = 'Enabled / order';
$lang['source_up'] = 'Move source up';
$lang['source_down'] = 'Move source down';
$lang['source_settings'] = 'Data providers';
$lang['source_manage'] = 'Synchronization';
$lang['save_sources'] = 'Save sources';
$lang['sources_saved'] = 'Bibliography sources saved.';
$lang['sync_now'] = 'Sync now';
$lang['sync_resume'] = 'Resume sync';
$lang['sync_running'] = 'Synchronizing…';
$lang['sync_complete'] = 'Synchronization complete.';
$lang['sync_failed'] = 'Synchronization failed.';
$lang['sync_reset'] = 'Full resync';
$lang['sync_reset_confirm'] = 'Delete all cached items for this source and synchronize them again?';
$lang['invalid_token'] = 'The security token is invalid.';
$lang['source_name_required'] = 'Each source needs a name.';
$lang['invalid_source'] = 'The source identifier is invalid.';
$lang['invalid_source_order'] = 'The source order is invalid.';
$lang['invalid_provider'] = 'The data provider is invalid.';
$lang['invalid_json'] = 'Source configuration must be a JSON object.';

$lang['Exception no sqlite'] = 'This plugin requires the sqlite plugin. Please install/enable it.';
$lang['Exception database init'] = 'The bibliography database could not be initialized.';
$lang['Exception source save'] = 'The bibliography source could not be saved.';
$lang['Exception sync plan'] = 'The synchronization queue could not be saved.';
$lang['Exception item save'] = 'A bibliography item could not be saved.';
$lang['Exception source reset'] = 'The bibliography source could not be reset.';
