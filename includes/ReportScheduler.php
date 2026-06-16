<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ReportScheduler Class
 *
 * Handles custom cron schedules and weekly/monthly/daily deliverability digest emails.
 */
class ReportScheduler {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Register custom cron intervals
		add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) );

		// Hook into cron execution
		add_action( 'mail_inspector_report_cron', array( $this, 'send_digest_report' ) );
	}

	/**
	 * Add custom cron schedules for weekly and monthly reports.
	 *
	 * @param array $schedules Existing cron schedules.
	 * @return array Modified cron schedules.
	 */
	public function add_cron_schedules( $schedules ) {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => 604800,
				'display'  => __( 'Once Weekly', 'mail-inspector' ),
			);
		}
		if ( ! isset( $schedules['monthly'] ) ) {
			$schedules['monthly'] = array(
				'interval' => 2592000,
				'display'  => __( 'Once Monthly', 'mail-inspector' ),
			);
		}
		return $schedules;
	}

	/**
	 * Reschedule the report cron job based on active settings.
	 */
	public static function reschedule_report() {
		$enabled   = Settings::get( 'report_enabled', 0 );
		$frequency = Settings::get( 'report_frequency', 'weekly' );

		// Clear existing scheduled action
		$timestamp = wp_next_scheduled( 'mail_inspector_report_cron' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'mail_inspector_report_cron' );
		}

		if ( $enabled ) {
			// Schedule new cron
			wp_schedule_event( time(), $frequency, 'mail_inspector_report_cron' );
		}
	}

	/**
	 * Clear the cron event when plugin is deactivated.
	 */
	public static function clear_cron() {
		$timestamp = wp_next_scheduled( 'mail_inspector_report_cron' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'mail_inspector_report_cron' );
		}
	}

	/**
	 * Gather statistics and send the HTML digest report.
	 *
	 * @param array  $manual_recipients Optional override list of email addresses.
	 * @param string $manual_frequency  Optional override frequency.
	 * @return bool True on success, false on failure.
	 */
	public function send_digest_report( $manual_recipients = null, $manual_frequency = null ) {
		if ( is_array( $manual_recipients ) && ! empty( $manual_recipients ) ) {
			$recipients = $manual_recipients;
		} else {
			$enabled = Settings::get( 'report_enabled', 0 );
			if ( ! $enabled && null === $manual_recipients ) {
				return false;
			}

			$recipients_str = Settings::get( 'report_recipients', '' );
			if ( empty( $recipients_str ) ) {
				$recipients_str = get_option( 'admin_email' );
			}

			$recipients = array_map( 'trim', explode( ',', $recipients_str ) );
			$recipients = array_filter( $recipients, 'is_email' );
		}

		if ( empty( $recipients ) ) {
			$recipients = array( get_option( 'admin_email' ) );
		}

		$recipients = array_filter( $recipients, 'is_email' );
		if ( empty( $recipients ) ) {
			return false;
		}

		$frequency = ! empty( $manual_frequency ) ? $manual_frequency : Settings::get( 'report_frequency', 'weekly' );
		$data      = self::get_report_data( $frequency );

		// Run a quick health scan for real-time status.
		$scanner = new HealthScanner();
		$scan    = $scanner->scan();

		$subject = sprintf(
			/* translators: %s: Frequency (Daily/Weekly/Monthly) */
			__( 'Mail Inspector: %s Deliverability Digest', 'mail-inspector' ),
			ucfirst( $frequency )
		);

		$body = $this->generate_report_html( $frequency, $data, $scan );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
		);

		return wp_mail( $recipients, $subject, $body, $headers );
	}

	/**
	 * Retrieve report data for a specific frequency/period.
	 *
	 * @param string $frequency daily|weekly|monthly
	 * @return array Data list.
	 */
	private static function get_report_data( $frequency ) {
		global $wpdb;
		$table_name = Database::get_table_name();

		switch ( $frequency ) {
			case 'daily':
				$days = 1;
				break;
			case 'monthly':
				$days = 30;
				break;
			case 'weekly':
			default:
				$days = 7;
				break;
		}

		$start_date = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( $days * DAY_IN_SECONDS ) );

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE created_at >= %s",
				$start_date
			)
		);

		$failed = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE status = 'failed' AND created_at >= %s",
				$start_date
			)
		);

		$success = $total - $failed;
		$success_rate = $total > 0 ? round( ( $success / $total ) * 100 ) : 100;

		$failures = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT created_at, recipient, subject, response, mailer FROM {$table_name} WHERE status = 'failed' AND created_at >= %s ORDER BY id DESC LIMIT 10",
				$start_date
			)
		);

		return array(
			'total'        => $total,
			'success'      => $success,
			'failed'       => $failed,
			'success_rate' => $success_rate,
			'failures'     => $failures,
		);
	}

	/**
	 * Generate beautiful dark/modern HTML for the email digest.
	 */
	private function generate_report_html( $frequency, $data, $scan ) {
		$site_url = site_url();
		$site_name = get_bloginfo( 'name' );

		// Determine rating class and label
		$rating_label = __( 'Excellent', 'mail-inspector' );
		$rating_color = '#10b981'; // Green
		if ( $scan['score'] < 60 ) {
			$rating_label = __( 'Needs Attention', 'mail-inspector' );
			$rating_color = '#ef4444'; // Red
		} elseif ( $scan['score'] < 85 ) {
			$rating_label = __( 'Fair', 'mail-inspector' );
			$rating_color = '#f59e0b'; // Amber
		}

		// Format counts
		$total_count = esc_html( $data['total'] );
		$success_count = esc_html( $data['success'] );
		$failed_count = esc_html( $data['failed'] );
		$success_rate = esc_html( $data['success_rate'] );

		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="utf-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title>Mail Inspector Deliverability Digest</title>
			<style>
				body {
					font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
					background-color: #0d1117;
					color: #c9d1d9;
					margin: 0;
					padding: 0;
					-webkit-font-smoothing: antialiased;
				}
				.container {
					max-width: 600px;
					margin: 40px auto;
					background-color: #161b22;
					border: 1px solid #30363d;
					border-radius: 12px;
					overflow: hidden;
					box-shadow: 0 8px 24px rgba(0,0,0,0.5);
				}
				.header {
					background: linear-gradient(135deg, #1f2937, #111827);
					padding: 30px;
					text-align: center;
					border-bottom: 1px solid #30363d;
				}
				.logo {
					color: #58a6ff;
					font-size: 24px;
					font-weight: 700;
					text-transform: uppercase;
					letter-spacing: 1.5px;
					margin-bottom: 5px;
				}
				.subtitle {
					color: #8b949e;
					font-size: 14px;
					margin: 0;
				}
				.content {
					padding: 30px;
				}
				.score-section {
					background-color: #0d1117;
					border: 1px solid #30363d;
					border-radius: 8px;
					padding: 20px;
					text-align: center;
					margin-bottom: 25px;
				}
				.score-title {
					font-size: 14px;
					color: #8b949e;
					text-transform: uppercase;
					letter-spacing: 1px;
					margin-top: 0;
					margin-bottom: 10px;
				}
				.score-value {
					font-size: 48px;
					font-weight: 800;
					color: <?php echo esc_attr( $rating_color ); ?>;
					line-height: 1;
					margin-bottom: 5px;
				}
				.score-rating {
					font-size: 14px;
					font-weight: 600;
					color: #c9d1d9;
				}
				.metrics-grid {
					display: table;
					width: 100%;
					table-layout: fixed;
					margin-bottom: 25px;
				}
				.metric-card {
					display: table-cell;
					background-color: #0d1117;
					border: 1px solid #30363d;
					border-radius: 8px;
					padding: 15px;
					text-align: center;
					width: 31%;
				}
				.metric-card-spacer {
					display: table-cell;
					width: 3.5%;
				}
				.metric-value {
					font-size: 22px;
					font-weight: 700;
					color: #f0f6fc;
					margin-bottom: 4px;
				}
				.metric-label {
					font-size: 11px;
					color: #8b949e;
					text-transform: uppercase;
					letter-spacing: 0.5px;
				}
				.section-title {
					font-size: 16px;
					font-weight: 600;
					color: #f0f6fc;
					margin-top: 30px;
					margin-bottom: 15px;
					border-bottom: 1px solid #30363d;
					padding-bottom: 8px;
				}
				.dns-badge {
					display: inline-block;
					padding: 3px 8px;
					font-size: 11px;
					font-weight: 600;
					border-radius: 12px;
					margin-right: 5px;
				}
				.badge-active {
					background-color: rgba(16, 185, 129, 0.15);
					color: #10b981;
					border: 1px solid rgba(16, 185, 129, 0.3);
				}
				.badge-missing {
					background-color: rgba(239, 68, 68, 0.15);
					color: #ef4444;
					border: 1px solid rgba(239, 68, 68, 0.3);
				}
				.badge-warning {
					background-color: rgba(245, 158, 11, 0.15);
					color: #f59e0b;
					border: 1px solid rgba(245, 158, 11, 0.3);
				}
				.failures-table {
					width: 100%;
					border-collapse: collapse;
					margin-top: 10px;
					font-size: 13px;
				}
				.failures-table th {
					text-align: left;
					padding: 10px;
					background-color: #0d1117;
					color: #8b949e;
					border-bottom: 1px solid #30363d;
					font-weight: 600;
					text-transform: uppercase;
					font-size: 11px;
				}
				.failures-table td {
					padding: 12px 10px;
					border-bottom: 1px solid #21262d;
					vertical-align: top;
					color: #c9d1d9;
				}
				.failures-table tr:last-child td {
					border-bottom: none;
				}
				.failures-table .date {
					color: #8b949e;
					white-space: nowrap;
				}
				.failures-table .recipient {
					font-weight: 500;
				}
				.failures-table .reason {
					color: #f85149;
					font-size: 12px;
				}
				.empty-state {
					background-color: rgba(16, 185, 129, 0.05);
					border: 1px dashed rgba(16, 185, 129, 0.3);
					border-radius: 8px;
					padding: 30px 20px;
					text-align: center;
					color: #10b981;
					font-weight: 500;
				}
				.footer {
					background-color: #0d1117;
					padding: 20px;
					text-align: center;
					font-size: 12px;
					color: #8b949e;
					border-top: 1px solid #30363d;
				}
				.footer a {
					color: #58a6ff;
					text-decoration: none;
				}
			</style>
		</head>
		<body>
			<div class="container">
				<div class="header">
					<div class="logo">Mail Inspector</div>
					<div class="subtitle"><?php echo esc_html( ucfirst( $frequency ) ); ?> Deliverability Digest for <?php echo esc_html( $site_name ); ?></div>
				</div>
				<div class="content">
					<div class="score-section">
						<div class="score-title"><?php esc_html_e( 'Email Health Score', 'mail-inspector' ); ?></div>
						<div class="score-value"><?php echo esc_html( $scan['score'] ); ?></div>
						<div class="score-rating"><?php echo esc_html( $rating_label ); ?></div>
					</div>

					<div class="metrics-grid">
						<div class="metric-card">
							<div class="metric-value"><?php echo $total_count; ?></div>
							<div class="metric-label"><?php esc_html_e( 'Total Sent', 'mail-inspector' ); ?></div>
						</div>
						<div class="metric-card-spacer"></div>
						<div class="metric-card">
							<div class="metric-value" style="color: #10b981;"><?php echo $success_rate; ?>%</div>
							<div class="metric-label"><?php esc_html_e( 'Success Rate', 'mail-inspector' ); ?></div>
						</div>
						<div class="metric-card-spacer"></div>
						<div class="metric-card">
							<div class="metric-value" style="color: <?php echo $failed_count > 0 ? '#ef4444' : '#f0f6fc'; ?>;"><?php echo $failed_count; ?></div>
							<div class="metric-label"><?php esc_html_e( 'Failures', 'mail-inspector' ); ?></div>
						</div>
					</div>

					<div class="section-title"><?php esc_html_e( 'DNS Records Check', 'mail-inspector' ); ?></div>
					<div style="margin-bottom: 25px;">
						<div style="margin-bottom: 10px; font-size: 13px;">
							<span style="font-weight:600; color:#f0f6fc;">SPF Record:</span>
							<?php if ( ! empty( $scan['dns']['spf_exists'] ) ) : ?>
								<span class="dns-badge badge-active"><?php esc_html_e( 'Valid SPF', 'mail-inspector' ); ?></span>
							<?php else : ?>
								<span class="dns-badge badge-missing"><?php esc_html_e( 'Missing SPF', 'mail-inspector' ); ?></span>
							<?php endif; ?>
						</div>
						<div style="margin-bottom: 10px; font-size: 13px;">
							<span style="font-weight:600; color:#f0f6fc;">DKIM Record:</span>
							<?php if ( ! empty( $scan['dns']['dkim_exists'] ) ) : ?>
								<span class="dns-badge badge-active"><?php esc_html_e( 'Valid DKIM', 'mail-inspector' ); ?></span>
							<?php else : ?>
								<span class="dns-badge badge-warning"><?php esc_html_e( 'Not Detected', 'mail-inspector' ); ?></span>
							<?php endif; ?>
						</div>
						<div style="font-size: 13px;">
							<span style="font-weight:600; color:#f0f6fc;">DMARC Record:</span>
							<?php if ( ! empty( $scan['dns']['dmarc_exists'] ) ) : ?>
								<span class="dns-badge badge-active"><?php esc_html_e( 'Valid DMARC', 'mail-inspector' ); ?></span>
							<?php else : ?>
								<span class="dns-badge badge-missing"><?php esc_html_e( 'Missing DMARC', 'mail-inspector' ); ?></span>
							<?php endif; ?>
						</div>
					</div>

					<div class="section-title"><?php esc_html_e( 'Failing Deliverability Log', 'mail-inspector' ); ?></div>
					<?php if ( empty( $data['failures'] ) ) : ?>
						<div class="empty-state">
							🎉 <?php esc_html_e( 'All clear! No email failures detected in this period.', 'mail-inspector' ); ?>
						</div>
					<?php else : ?>
						<table class="failures-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Date', 'mail-inspector' ); ?></th>
									<th><?php esc_html_e( 'Recipient / Subject', 'mail-inspector' ); ?></th>
									<th><?php esc_html_e( 'Error Reason', 'mail-inspector' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $data['failures'] as $failure ) : ?>
									<tr>
										<td class="date"><?php echo esc_html( date( 'M d, H:i', strtotime( $failure->created_at ) ) ); ?></td>
										<td>
											<div class="recipient"><?php echo esc_html( $failure->recipient ); ?></div>
											<div style="color: #8b949e; font-size: 12px; margin-top: 2px;"><?php echo esc_html( $failure->subject ); ?></div>
										</td>
										<td class="reason"><?php echo esc_html( $failure->response ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
				<div class="footer">
					<p><?php printf( esc_html__( 'This digest was generated by Mail Inspector on %s.', 'mail-inspector' ), esc_html( $site_name ) ); ?></p>
					<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=mail-inspector-settings' ) ); ?>"><?php esc_html_e( 'Manage digest subscription settings', 'mail-inspector' ); ?></a></p>
				</div>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}
}
