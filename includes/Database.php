<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Database Class
 *
 * Manages the custom log table and handles database queries.
 */
class Database {

	/**
	 * Get table name with prefix.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'mail_inspector_logs';
	}

	/**
	 * Create or update custom database tables.
	 */
	public static function create_tables() {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			recipient text NOT NULL,
			subject varchar(255) NOT NULL,
			status varchar(20) NOT NULL,
			mailer varchar(50) NOT NULL,
			response text DEFAULT NULL,
			execution_time float NOT NULL DEFAULT 0,
			source varchar(100) DEFAULT 'Unknown' NOT NULL,
			retry_count int(11) NOT NULL DEFAULT 0,
			last_retry_at datetime DEFAULT NULL,
			next_retry_at datetime DEFAULT NULL,
			retry_status varchar(20) DEFAULT 'none' NOT NULL,
			raw_data longtext DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY status (status),
			KEY retry_status (retry_status)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Insert a new email log.
	 *
	 * @param array $data Log data.
	 * @return int|bool Inserted ID or false on failure.
	 */
	public function log_email( $data ) {
		global $wpdb;

		$defaults = array(
			'created_at'     => current_time( 'mysql' ),
			'recipient'      => '',
			'subject'        => '',
			'status'         => 'success',
			'mailer'         => 'php',
			'response'       => '',
			'execution_time' => 0.0,
			'source'         => 'Unknown',
			'retry_count'    => 0,
			'last_retry_at'  => null,
			'next_retry_at'  => null,
			'retry_status'   => 'none',
			'raw_data'       => '',
		);

		$data = wp_parse_args( $data, $defaults );

		// Ensure raw_data is serialized/JSON encoded if array or object.
		if ( is_array( $data['raw_data'] ) || is_object( $data['raw_data'] ) ) {
			$data['raw_data'] = wp_json_encode( $data['raw_data'] );
		}

		$result = $wpdb->insert(
			self::get_table_name(),
			$data,
			array(
				'%s', // created_at
				'%s', // recipient
				'%s', // subject
				'%s', // status
				'%s', // mailer
				'%s', // response
				'%f', // execution_time
				'%s', // source
				'%d', // retry_count
				$data['last_retry_at'] ? '%s' : null,
				$data['next_retry_at'] ? '%s' : null,
				'%s', // retry_status
				'%s', // raw_data
			)
		);

		if ( $result ) {
			return $wpdb->insert_id;
		}

		return false;
	}

	/**
	 * Update an existing log.
	 *
	 * @param int   $log_id Log ID.
	 * @param array $data   Data to update.
	 * @return bool
	 */
	public function update_log( $log_id, $data ) {
		global $wpdb;

		if ( isset( $data['raw_data'] ) && ( is_array( $data['raw_data'] ) || is_object( $data['raw_data'] ) ) ) {
			$data['raw_data'] = wp_json_encode( $data['raw_data'] );
		}

		$formats = array();
		foreach ( array_keys( $data ) as $key ) {
			if ( in_array( $key, array( 'id', 'retry_count' ), true ) ) {
				$formats[] = '%d';
			} elseif ( 'execution_time' === $key ) {
				$formats[] = '%f';
			} else {
				$formats[] = '%s';
			}
		}

		$result = $wpdb->update(
			self::get_table_name(),
			$data,
			array( 'id' => $log_id ),
			$formats,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Get single email log.
	 *
	 * @param int $id Log ID.
	 * @return object|null
	 */
	public function get_log( $id ) {
		global $wpdb;

		$table = self::get_table_name();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	/**
	 * Get list of logs.
	 *
	 * @param array $args Filter and pagination parameters.
	 * @return array Array of logs.
	 */
	public function get_logs( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'limit'   => 20,
			'offset'  => 0,
			'search'  => '',
			'status'  => '',
			'mailer'  => '',
			'orderby' => 'id',
			'order'   => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		$table_name = self::get_table_name();
		$where      = array();
		$params     = array();

		// Filter by status.
		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_text_field( $args['status'] );
		}

		// Filter by mailer.
		if ( ! empty( $args['mailer'] ) ) {
			$where[]  = 'mailer = %s';
			$params[] = sanitize_text_field( $args['mailer'] );
		}

		// Search in recipient, subject, or response.
		if ( ! empty( $args['search'] ) ) {
			$search_term = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]     = '(recipient LIKE %s OR subject LIKE %s OR response LIKE %s OR source LIKE %s)';
			$params[]    = $search_term;
			$params[]    = $search_term;
			$params[]    = $search_term;
			$params[]    = $search_term;
		}

		$where_sql = '';
		if ( ! empty( $where ) ) {
			$where_sql = 'WHERE ' . implode( ' AND ', $where );
		}

		// Order by.
		$orderby = in_array( $args['orderby'], array( 'id', 'created_at', 'execution_time' ), true ) ? $args['orderby'] : 'id';
		$order   = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

		$query = "SELECT * FROM {$table_name} {$where_sql} ORDER BY {$orderby} {$order}";

		// Limit and offset.
		if ( $args['limit'] > 0 ) {
			$query   .= ' LIMIT %d OFFSET %d';
			$params[] = (int) $args['limit'];
			$params[] = (int) $args['offset'];
		}

		if ( ! empty( $params ) ) {
			return $wpdb->get_results( $wpdb->prepare( $query, $params ) );
		}

		return $wpdb->get_results( $query );
	}

	/**
	 * Get total count of logs matching search/filters.
	 *
	 * @param array $args Filter parameters.
	 * @return int Total logs count.
	 */
	public function get_logs_count( $args = array() ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$where      = array();
		$params     = array();

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_text_field( $args['status'] );
		}

		if ( ! empty( $args['mailer'] ) ) {
			$where[]  = 'mailer = %s';
			$params[] = sanitize_text_field( $args['mailer'] );
		}

		if ( ! empty( $args['search'] ) ) {
			$search_term = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]     = '(recipient LIKE %s OR subject LIKE %s OR response LIKE %s OR source LIKE %s)';
			$params[]    = $search_term;
			$params[]    = $search_term;
			$params[]    = $search_term;
			$params[]    = $search_term;
		}

		$where_sql = '';
		if ( ! empty( $where ) ) {
			$where_sql = 'WHERE ' . implode( ' AND ', $where );
		}

		$query = "SELECT COUNT(*) FROM {$table_name} {$where_sql}";

		if ( ! empty( $params ) ) {
			return (int) $wpdb->get_var( $wpdb->prepare( $query, $params ) );
		}

		return (int) $wpdb->get_var( $query );
	}

	/**
	 * Delete single email log.
	 *
	 * @param int $id Log ID.
	 * @return bool
	 */
	public function delete_log( $id ) {
		global $wpdb;

		$result = $wpdb->delete(
			self::get_table_name(),
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete all email logs.
	 *
	 * @return bool
	 */
	public function clear_logs() {
		global $wpdb;

		$table  = self::get_table_name();
		$result = $wpdb->query( "TRUNCATE TABLE {$table}" );

		return false !== $result;
	}

	/**
	 * Get diagnostic statistics.
	 *
	 * @return array
	 */
	public function get_stats() {
		global $wpdb;

		$table_name = self::get_table_name();

		$today_start = date( 'Y-m-d 00:00:00', current_time( 'timestamp' ) );
		$today_end   = date( 'Y-m-d 23:59:59', current_time( 'timestamp' ) );

		// Stats Queries.
		$sent_today = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE created_at >= %s AND created_at <= %s",
				$today_start,
				$today_end
			)
		);

		$failed_today = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE status = 'failed' AND created_at >= %s AND created_at <= %s",
				$today_start,
				$today_end
			)
		);

		$total_failed = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table_name} WHERE status = 'failed'"
		);

		$total_sent = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table_name}"
		);

		// Calculate Success Rate.
		$success_rate = 100;
		if ( $total_sent > 0 ) {
			$success_rate = round( ( ( $total_sent - $total_failed ) / $total_sent ) * 100 );
		}

		// Weekly statistics.
		$week_start = date( 'Y-m-d 00:00:00', strtotime( '-7 days', current_time( 'timestamp' ) ) );
		$failed_week = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE status = 'failed' AND created_at >= %s",
				$week_start
			)
		);

		// Monthly statistics.
		$month_start = date( 'Y-m-d 00:00:00', strtotime( '-30 days', current_time( 'timestamp' ) ) );
		$failed_month = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE status = 'failed' AND created_at >= %s",
				$month_start
			)
		);

		return array(
			'sent_today'   => $sent_today,
			'failed_today' => $failed_today,
			'failed_week'  => $failed_week,
			'failed_month' => $failed_month,
			'total_failed' => $total_failed,
			'total_sent'   => $total_sent,
			'success_rate' => $success_rate,
		);
	}

	/**
	 * Export logs to CSV.
	 *
	 * Outputs a CSV stream directly and exits.
	 */
	public function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'mail-inspector' ) );
		}

		// Clean output buffer.
		if ( ob_get_length() ) {
			ob_clean();
		}

		$filename = 'mail-inspector-logs-' . date( 'Y-m-d-His' ) . '.csv';

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );

		// Header.
		fputcsv(
			$output,
			array(
				__( 'ID', 'mail-inspector' ),
				__( 'Date', 'mail-inspector' ),
				__( 'Recipient', 'mail-inspector' ),
				__( 'Subject', 'mail-inspector' ),
				__( 'Status', 'mail-inspector' ),
				__( 'Mailer', 'mail-inspector' ),
				__( 'Source', 'mail-inspector' ),
				__( 'Duration (s)', 'mail-inspector' ),
				__( 'Retry Status', 'mail-inspector' ),
				__( 'Response/Error', 'mail-inspector' ),
			)
		);

		$logs = $this->get_logs( array( 'limit' => -1 ) );

		if ( ! empty( $logs ) ) {
			foreach ( $logs as $log ) {
				fputcsv(
					$output,
					array(
						$log->id,
						$log->created_at,
						$log->recipient,
						$log->subject,
						$log->status,
						$log->mailer,
						$log->source,
						$log->execution_time,
						$log->retry_status,
						$log->response,
					)
				);
			}
		}

		fclose( $output );
		exit;
	}
}
