<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Autoloader Class
 *
 * Automatically loads plugin classes based on PSR-4 standards.
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload class file.
	 *
	 * @param string $class Class name.
	 */
	public static function autoload( $class ) {
		// Only load classes in the MailInspector namespace.
		if ( strpos( $class, 'MailInspector\\' ) !== 0 ) {
			return;
		}

		// Get the relative class name by removing the prefix.
		$relative_class = substr( $class, 14 );

		// Replace namespace separators with directory separators and append .php.
		$file = MAIL_INSPECTOR_DIR . 'includes/' . str_replace( '\\', '/', $relative_class ) . '.php';

		// If the file exists, load it.
		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}

// Register the autoloader.
Autoloader::register();
