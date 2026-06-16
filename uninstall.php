<?php
/**
 * Mail Inspector Uninstall
 *
 * Runs when the plugin is deleted.
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Delete custom table.
$table_name = $wpdb->prefix . 'mail_inspector_logs';
$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );

// Delete plugin settings option.
delete_option( 'mail_inspector_settings' );

// Delete transients.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		'_transient_mail_inspector_%',
		'_transient_timeout_mail_inspector_%'
	)
);
