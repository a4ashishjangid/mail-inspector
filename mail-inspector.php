<?php
/**
 * Plugin Name: Mail Inspector
 * Plugin URI: https://wordpress.org/plugins/mail-inspector/
 * Description: Diagnose, monitor, and troubleshoot outgoing emails. Features include SMTP presets, SMTP Connection Tester, Failure Reason Analyzer, DNS Health Scanner, and email retry queue.
 * Version: 1.0.0
 * Author:            Aashish Kumar Jangid
 * Author URI: https://github.com/a4ashishjangid
 * License: GPLv2 or later
 * Text Domain: mail-inspector
 * Domain Path: /languages
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'MAIL_INSPECTOR_VERSION', '1.0.0' );
define( 'MAIL_INSPECTOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'MAIL_INSPECTOR_URL', plugin_dir_url( __FILE__ ) );
define( 'MAIL_INSPECTOR_BASENAME', plugin_basename( __FILE__ ) );

// Include the autoloader.
require_once MAIL_INSPECTOR_DIR . 'includes/Autoloader.php';

// Register activation hook.
register_activation_hook( __FILE__, array( 'MailInspector\Plugin', 'activate' ) );

// Register deactivation hook.
register_deactivation_hook( __FILE__, array( 'MailInspector\Plugin', 'deactivate' ) );

// Initialize the plugin.
add_action( 'plugins_loaded', array( 'MailInspector\Plugin', 'get_instance' ) );
