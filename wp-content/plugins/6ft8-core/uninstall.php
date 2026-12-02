<?php
/**
 * Runs when the plugin is deleted from the Plugins screen (not on simple
 * deactivation). Per §23.5, leads and related data are NOT deleted unless an
 * admin has explicitly opted in via the 'cc_core_delete_data_on_uninstall'
 * option (there is no UI for this yet — Phase 4 settings page should expose
 * it as a checkbox rather than leaving it DB-only).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! get_option( 'cc_core_delete_data_on_uninstall', false ) ) {
	return;
}

global $wpdb;

$tables = array(
	$wpdb->prefix . 'cc_leads',
	$wpdb->prefix . 'cc_lead_notes',
	$wpdb->prefix . 'cc_lead_attachments',
	$wpdb->prefix . 'cc_event_log',
	$wpdb->prefix . 'cc_email_log',
);

foreach ( $tables as $table ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
}

delete_option( 'cc_core_db_version' );
delete_option( 'cc_core_company_info' );
delete_option( 'cc_core_routing_table' );
delete_option( 'cc_core_retention_policy' );
delete_option( 'cc_core_delete_data_on_uninstall' );

remove_role( 'cc_sales' );
