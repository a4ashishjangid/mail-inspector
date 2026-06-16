<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Class
 *
 * Singleton container that initializes all modules and sets hooks.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin
	 */
	private static $instance = null;

	/**
	 * Database instance.
	 *
	 * @var Database
	 */
	private $database;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * RetryQueue instance.
	 *
	 * @var RetryQueue
	 */
	private $retry_queue;

	/**
	 * Admin controller instance.
	 *
	 * @var Admin\AdminController
	 */
	private $admin;

	/**
	 * ReportScheduler instance.
	 *
	 * @var ReportScheduler
	 */
	private $report_scheduler;


	/**
	 * Get the singleton instance of the plugin.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_components();
	}

	/**
	 * Initialize all plugin components.
	 */
	private function init_components() {
		// Initialize Core Components.
		$this->database    = new Database();
		$this->settings    = new Settings();
		$this->logger      = new Logger();
		$this->retry_queue = new RetryQueue();

		// Initialize Site Health Integration.
		new SiteHealth();

		// Initialize Report Scheduler.
		$this->report_scheduler = new ReportScheduler();

		// Initialize Admin Interface.
		if ( is_admin() ) {
			$this->admin = new Admin\AdminController();
		}

	}

	/**
	 * Plugin activation hook.
	 */
	public static function activate() {
		// Create/Update Database Tables.
		Database::create_tables();

		// Schedule Retry Cron Job.
		RetryQueue::schedule_cron();

		// Set default settings if not exists.
		Settings::init_defaults();

		// Schedule Scheduled Reports if enabled.
		ReportScheduler::reschedule_report();

	}

	/**
	 * Plugin deactivation hook.
	 */
	public static function deactivate() {
		// Clear Retry Cron.
		RetryQueue::clear_cron();

		// Clear Reports Cron.
		ReportScheduler::clear_cron();


		// Clear cached transients.
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_mail_inspector_%',
				'_transient_timeout_mail_inspector_%'
			)
		);
	}

	/**
	 * Get database manager.
	 *
	 * @return Database
	 */
	public function get_database() {
		return $this->database;
	}

	/**
	 * Get settings manager.
	 *
	 * @return Settings
	 */
	public function get_settings() {
		return $this->settings;
	}

	/**
	 * Get email logger.
	 *
	 * @return Logger
	 */
	public function get_logger() {
		return $this->logger;
	}

	/**
	 * Get retry queue manager.
	 *
	 * @return RetryQueue
	 */
	public function get_retry_queue() {
		return $this->retry_queue;
	}

	/**
	 * Get admin controller.
	 *
	 * @return Admin\AdminController
	 */
	public function get_admin() {
		return $this->admin;
	}
}
