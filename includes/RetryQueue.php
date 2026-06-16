<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MailInspector\Settings;
use MailInspector\Database;

/**
 * RetryQueue Class
 *
 * Manages the background retrying of failed emails using WP-Cron.
 */
class RetryQueue {

	/**
	 * Tracks active original log ID during retry sending.
	 *
	 * @var int|null
	 */
	public static $active_retry_log_id = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Register custom cron intervals.
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_interval' ) );

		// Hook into cron action.
		add_action( 'mail_inspector_retry_cron', array( $this, 'process_queue' ) );
	}

	/**
	 * Add a 15-minute cron schedule.
	 *
	 * @param array $schedules Cron schedules.
	 * @return array
	 */
	public static function add_cron_interval( $schedules ) {
		$schedules['every_fifteen_minutes'] = array(
			'interval' => 900,
			'display'  => esc_html__( 'Every 15 Minutes', 'mail-inspector' ),
		);
		return $schedules;
	}

	/**
	 * Schedule the retry queue cron job.
	 */
	public static function schedule_cron() {
		if ( ! wp_next_scheduled( 'mail_inspector_retry_cron' ) ) {
			wp_schedule_event( time() + 300, 'every_fifteen_minutes', 'mail_inspector_retry_cron' );
		}
	}

	/**
	 * Clear scheduled cron on deactivation.
	 */
	public static function clear_cron() {
		$timestamp = wp_next_scheduled( 'mail_inspector_retry_cron' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'mail_inspector_retry_cron' );
		}
	}

	/**
	 * Processes the pending email retry queue.
	 */
	public function process_queue() {
		global $wpdb;

		$table_name = Database::get_table_name();
		$now        = current_time( 'mysql' );

		// Find queued failed emails where retry time is in the past.
		$queued_logs = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE status = 'failed' AND retry_status = 'queued' AND next_retry_at <= %s ORDER BY id ASC LIMIT 5",
				$now
			)
		);

		if ( empty( $queued_logs ) ) {
			return;
		}

		foreach ( $queued_logs as $log ) {
			$this->resend_log_entry( $log );
		}
	}

	/**
	 * Execute the resend attempt for a specific log entry.
	 *
	 * @param object $log Database log row.
	 * @return bool True if successfully dispatched, false otherwise.
	 */
	public function resend_log_entry( $log ) {
		global $wpdb;

		$raw_data = json_decode( $log->raw_data, true );
		if ( ! is_array( $raw_data ) ) {
			// Mark as invalid/exhausted if raw arguments are missing.
			$wpdb->update(
				Database::get_table_name(),
				array( 'retry_status' => 'exhausted' ),
				array( 'id' => $log->id ),
				array( '%s' ),
				array( '%d' )
			);
			return false;
		}

		// Mark the active log ID so Logger can link execution.
		self::$active_retry_log_id = $log->id;

		// Set temp retry state in original log to prevent concurrent processing.
		$wpdb->update(
			Database::get_table_name(),
			array( 'retry_status' => 'retrying' ),
			array( 'id' => $log->id ),
			array( '%s' ),
			array( '%d' )
		);

		// Determine if the original email content type was HTML.
		$is_html = false;
		if ( isset( $raw_data['content_type'] ) && 'text/html' === $raw_data['content_type'] ) {
			$is_html = true;
		} else {
			$headers_str = is_array( $raw_data['headers'] ) ? implode( "\n", $raw_data['headers'] ) : $raw_data['headers'];
			if ( stripos( $headers_str, 'Content-Type: text/html' ) !== false ) {
				$is_html = true;
			} else {
				$msg = isset( $raw_data['message'] ) ? $raw_data['message'] : '';
				if ( stripos( $msg, '<html' ) !== false || stripos( $msg, '<body' ) !== false || stripos( $msg, '<div' ) !== false || stripos( $msg, '<p' ) !== false || stripos( $msg, '<br' ) !== false || stripos( $msg, '<table' ) !== false ) {
					$is_html = true;
				}
			}
		}

		if ( $is_html ) {
			add_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );
		}

		// Trigger sending.
		$result = wp_mail(
			$raw_data['to'],
			$raw_data['subject'],
			$raw_data['message'],
			$raw_data['headers'],
			$raw_data['attachments']
		);

		if ( $is_html ) {
			remove_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );
		}

		// Logger will have handled inserting the new attempt and updating the original log.
		// In case Logger failed or didn't run (e.g. wp_mail bypassed or failed early), check if status is still 'retrying' and update it.
		$table_name  = Database::get_table_name();
		$current_log = $wpdb->get_row( $wpdb->prepare( "SELECT retry_status, retry_count FROM {$table_name} WHERE id = %d", $log->id ) );
		if ( $current_log && 'retrying' === $current_log->retry_status ) {
			$max_retries = (int) Settings::get( 'max_retries', 3 );
			$new_count   = $current_log->retry_count + 1;
			$new_status  = ( $new_count >= $max_retries ) ? 'exhausted' : 'queued';
			
			// Schedule next retry with exponential backoff (e.g. 5, 10, 20 mins).
			$delay       = 300 * pow( 2, $new_count );
			$next_run    = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) + $delay );

			$wpdb->update(
				Database::get_table_name(),
				array(
					'retry_count'   => $new_count,
					'retry_status'  => $new_status,
					'last_retry_at' => current_time( 'mysql' ),
					'next_retry_at' => 'queued' === $new_status ? $next_run : null,
				),
				array( 'id' => $log->id ),
				array( '%d', '%s', '%s', '%s' ),
				array( '%d' )
			);
		}

		self::$active_retry_log_id = null;

		return $result;
	}

	/**
	 * Temporary filter helper to return 'text/html' for HTML email retries.
	 *
	 * @return string
	 */
	public function set_html_content_type() {
		return 'text/html';
	}
}
