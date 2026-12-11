<?php
/*
Plugin Name: Link Checker
Description: Scans database content for broken links, missing images, and malformed contact links
Version: 1.03
CMS Version Required: 3.50
Author: Sagentic Web Design
Author URI: https://www.sagentic.com
*/

// Plugin constants
$GLOBALS['LINKCHECKER_PLUGIN'] = true;
$GLOBALS['LINKCHECKER_VERSION'] = '1.03';

// Load helper functions
require_once __DIR__ . '/linkChecker_functions.php';

// Register scheduled tasks (dispatched by webadmin/cron.php, which runs from the command line,
// so these must be registered before the command-line check below).
// Each site gets its own time between 0:00 and 4:59 so sites don't all scan at once;
// the scan itself only runs when it's due by the Scan Frequency setting.
$linkChecker_slot = crc32(__DIR__ . '/linkChecker') % 300;
addCronJob('linkChecker_scheduledScan', 'Link Checker - Scheduled Scan', sprintf('%d %d * * *', $linkChecker_slot % 60, intdiv($linkChecker_slot, 60)));
addCronJob('linkChecker_cleanup', 'Link Checker - Cleanup Old Results', sprintf('%d %d * * *', $linkChecker_slot % 60, intdiv($linkChecker_slot, 60) + 1));
unset($linkChecker_slot);

// Don't register anything else from command-line
if (inCLI()) {
	return;
}

// Initialize plugin on admin login
addAction('admin_postlogin', 'linkChecker_pluginInit', null, -999);

// Admin UI - only load when in admin area
if (defined('IS_CMS_ADMIN')) {
	require_once __DIR__ . '/linkChecker_admin.php';

	// Register plugin menu pages
	pluginAction_addHandlerAndLink(t('Dashboard'), 'linkChecker_adminDashboard', 'admins', 'allowGetWithParams'); // GET is read-only: shows the dashboard. Changes need a post with the CSRF token
	pluginAction_addHandlerAndLink(t('Scan Results'), 'linkChecker_adminResults', 'admins', 'allowGetWithParams'); // GET is read-only: shows the results. Changes need a post with the CSRF token
	pluginAction_addHandlerAndLink(t('Run Scan'), 'linkChecker_adminRunScan', 'admins', 'allowGetWithParams'); // GET is read-only: shows the scan form. Changes need a post with the CSRF token
	pluginAction_addHandlerAndLink(t('Settings'), 'linkChecker_adminSettings', 'admins', 'allowGetWithParams'); // GET is read-only: shows the settings form. Changes need a post with the CSRF token
	pluginAction_addHandlerAndLink(t('Scan History'), 'linkChecker_adminHistory', 'admins', 'allowGetWithParams'); // GET is read-only: shows the scan history. Changes need a post with the CSRF token
	pluginAction_addHandlerAndLink(t('Help'), 'linkChecker_adminHelp', 'admins', 'allowGetWithParams'); // GET is read-only: shows the help page. Changes need a post with the CSRF token
}

/**
 * Initialize plugin - create database tables if needed
 */
function linkChecker_pluginInit(): void
{
	// Create tables if they don't exist
	linkChecker_createTablesIfNeeded();
}

/**
 * Process scheduled scan (called by daily cron)
 */
function linkChecker_scheduledScan(): string
{
	linkChecker_createTablesIfNeeded();
	$settings = linkChecker_loadPluginSettings();

	if (!$settings['scheduledScan']) {
		return 'Scheduled scans disabled';
	}

	$lastScan = $settings['lastScanDate'];
	$frequency = $settings['scanFrequency'];

	// Check if scan is due
	$shouldScan = false;
	if (!$lastScan) {
		$shouldScan = true;
	} else {
		// The cron job runs at the same minute each day and the last scan is timed when it
		// finished, so allow an hour's slack or a daily scan only runs every other day
		$sinceLastScan = time() - strtotime($lastScan) + 3600;
		switch ($frequency) {
			case 'daily':
				$shouldScan = $sinceLastScan >= 86400;
				break;
			case 'weekly':
				$shouldScan = $sinceLastScan >= 604800;
				break;
			case 'monthly':
				$shouldScan = $sinceLastScan >= 2592000;
				break;
		}
	}

	if (!$shouldScan) {
		return "Not due (last scan {$lastScan}, {$frequency})";
	}

	$results = linkChecker_runScheduledScan();
	linkChecker_sendNotificationEmail($results);

	return sprintf('Checked %d links: %d broken, %d redirects, %d invalid, %d timeouts',
		$results['linksChecked'], $results['broken'], $results['warnings'], $results['invalid'], $results['timeouts']);
}

/**
 * Cleanup old results based on retention setting
 * Called by daily cron; returns a summary for the Background Tasks log
 */
function linkChecker_cleanup(): string
{
	global $TABLE_PREFIX;

	linkChecker_createTablesIfNeeded();
	$settings = linkChecker_loadPluginSettings();
	$retentionDays = $settings['logRetentionDays'];
	if ($retentionDays <= 0) {
		return 'Retention disabled'; // Retention disabled
	}

	$cutoffDate = date('Y-m-d H:i:s', strtotime("-{$retentionDays} days"));

	// Clean up results table
	$query = "DELETE FROM `{$TABLE_PREFIX}_linkchecker_results` WHERE `createdDate` < ?";
	mysqli()->query(mysql_escapef($query, $cutoffDate));

	// Clean up scans table
	$query = "DELETE FROM `{$TABLE_PREFIX}_linkchecker_scans` WHERE `createdDate` < ?";
	mysqli()->query(mysql_escapef($query, $cutoffDate));

	return "Removed results older than {$retentionDays} days";
}
