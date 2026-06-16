<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MailInspector\Settings;

/**
 * Logger Class
 *
 * Hooks into WordPress email dispatch and records metrics.
 */
class Logger {

	/**
	 * Temporary store for currently sending email.
	 *
	 * @var array|null
	 */
	private $pending_email = null;

	/**
	 * Last inserted log database ID.
	 *
	 * @var int|null
	 */
	private $last_inserted_id = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Hook into early wp_mail to capture arguments.
		add_filter( 'wp_mail', array( $this, 'wp_mail_start_capture' ), 1 );

		// Configure SMTP details and hook callback.
		add_action( 'phpmailer_init', array( $this, 'configure_smtp' ), 999 );

		// Hook into failures.
		add_action( 'wp_mail_failed', array( $this, 'log_wp_mail_failed' ), 999 );

		// Envelope filters.
		add_filter( 'wp_mail_from', array( $this, 'filter_from_email' ), 999 );
		add_filter( 'wp_mail_from_name', array( $this, 'filter_from_name' ), 999 );
	}

	/**
	 * Force enveloper from email.
	 *
	 * @param string $email Current from email.
	 * @return string
	 */
	public function filter_from_email( $email ) {
		$settings = Settings::get_all();
		if ( ! empty( $settings['from_email'] ) && ( $settings['force_from'] || empty( $email ) || $email === get_option( 'admin_email' ) ) ) {
			return $settings['from_email'];
		}
		return $email;
	}

	/**
	 * Force envelope from name.
	 *
	 * @param string $name Current from name.
	 * @return string
	 */
	public function filter_from_name( $name ) {
		$settings = Settings::get_all();
		if ( ! empty( $settings['from_name'] ) && ( $settings['force_from'] || empty( $name ) || 'WordPress' === $name ) ) {
			return $settings['from_name'];
		}
		return $name;
	}

	/**
	 * Capture email parameters before sending.
	 *
	 * @param array $args wp_mail arguments.
	 * @return array Unmodified arguments.
	 */
	public function wp_mail_start_capture( $args ) {
		$this->pending_email = array(
			'to'          => isset( $args['to'] ) ? $args['to'] : '',
			'subject'     => isset( $args['subject'] ) ? $args['subject'] : '',
			'message'     => isset( $args['message'] ) ? $args['message'] : '',
			'headers'     => isset( $args['headers'] ) ? $args['headers'] : array(),
			'attachments' => isset( $args['attachments'] ) ? $args['attachments'] : array(),
			'start_time'  => microtime( true ),
			'source'      => $this->detect_source(),
			'logged'      => false,
		);

		$this->last_inserted_id = null;

		return $args;
	}

	/**
	 * Configure PHPMailer parameters globally.
	 *
	 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer
	 */
	public function configure_smtp( $phpmailer ) {
		$settings = Settings::get_all();
		$mailer   = $settings['mailer'];

		// Always hook the action callback to capture results.
		$phpmailer->action_function = array( $this, 'phpmailer_action_callback' );

		// Capture the content type configured by wp_mail
		if ( $this->pending_email && isset( $phpmailer->ContentType ) ) {
			$this->pending_email['content_type'] = $phpmailer->ContentType;
		}

		if ( 'php' === $mailer ) {
			return;
		}

		// SMTP configuration setup.
		$phpmailer->isSMTP();

		switch ( $mailer ) {
			case 'gmail':
				$phpmailer->Host       = 'smtp.gmail.com';
				$phpmailer->Port       = 587;
				$phpmailer->SMTPSecure = 'tls';
				$phpmailer->SMTPAuth   = true;
				$phpmailer->Username   = $settings['gmail_username'];
				$phpmailer->Password   = $settings['gmail_password'];
				break;

			case 'brevo':
				$phpmailer->Host       = 'smtp-relay.brevo.com';
				$phpmailer->Port       = (int) $settings['brevo_port'];
				$phpmailer->SMTPSecure = 'none' === $settings['brevo_encryption'] ? '' : $settings['brevo_encryption'];
				$phpmailer->SMTPAuth   = true;
				$phpmailer->Username   = $settings['brevo_username'];
				$phpmailer->Password   = $settings['brevo_password'];
				break;

			case 'ses':
				$phpmailer->Host       = $settings['ses_host'];
				$phpmailer->Port       = 587;
				$phpmailer->SMTPSecure = 'tls';
				$phpmailer->SMTPAuth   = true;
				$phpmailer->Username   = $settings['ses_username'];
				$phpmailer->Password   = $settings['ses_password'];
				break;

			case 'smtp':
			default:
				$phpmailer->Host       = $settings['smtp_host'];
				$phpmailer->Port       = (int) $settings['smtp_port'];
				$phpmailer->SMTPSecure = 'none' === $settings['smtp_encryption'] ? '' : $settings['smtp_encryption'];
				$phpmailer->SMTPAuth   = (bool) $settings['smtp_auth'];
				$phpmailer->Username   = $settings['smtp_username'];
				$phpmailer->Password   = $settings['smtp_password'];
				break;
		}

		$phpmailer->SMTPOptions = array(
			'ssl' => array(
				'verify_peer'       => false,
				'verify_peer_name'  => false,
				'allow_self_signed' => true,
			),
		);
	}

	/**
	 * PHPMailer action callback for success/failure detection.
	 */
	public function phpmailer_action_callback( $result, $to, $cc, $bcc, $subject, $body, $from, $extra ) {
		global $phpmailer;

		if ( ! $this->pending_email || $this->pending_email['logged'] ) {
			return;
		}

		$duration = microtime( true ) - $this->pending_email['start_time'];
		$status   = $result ? 'success' : 'failed';
		$error    = '';

		if ( ! $result && isset( $phpmailer->ErrorInfo ) ) {
			$error = $phpmailer->ErrorInfo;
		}

		$this->log_to_db( $status, $error, $duration );
	}

	/**
	 * Log email failed hook.
	 *
	 * @param \WP_Error $wp_error
	 */
	public function log_wp_mail_failed( $wp_error ) {
		if ( ! $this->pending_email || $this->pending_email['logged'] ) {
			// If already logged, update the error message if the DB response is empty.
			if ( $this->last_inserted_id ) {
				$database = Plugin::get_instance()->get_database();
				$log      = $database->get_log( $this->last_inserted_id );
				if ( $log && empty( $log->response ) ) {
					$database->update_log(
						$this->last_inserted_id,
						array(
							'response' => $wp_error->get_error_message(),
						)
					);
				}
			}
			return;
		}

		$duration = microtime( true ) - $this->pending_email['start_time'];
		$this->log_to_db( 'failed', $wp_error->get_error_message(), $duration );
	}

	/**
	 * Commit captured log to the database.
	 *
	 * @param string $status   Status ('success' or 'failed').
	 * @param string $error    Error details.
	 * @param float  $duration Send duration.
	 */
	private function log_to_db( $status, $error, $duration ) {
		$settings = Settings::get_all();

		// Format recipient.
		$recipient = '';
		if ( is_array( $this->pending_email['to'] ) ) {
			$recipient = implode( ', ', $this->pending_email['to'] );
		} else {
			$recipient = $this->pending_email['to'];
		}

		// Clean up attachments list for database storage.
		$attachments_list = array();
		if ( ! empty( $this->pending_email['attachments'] ) ) {
			foreach ( (array) $this->pending_email['attachments'] as $attachment ) {
				$attachments_list[] = basename( $attachment );
			}
		}

		// Body retention privacy filter.
		$body = '';
		if ( $settings['log_email_body'] ) {
			$body = $this->pending_email['message'];
		} else {
			$body = __( '[Email body logging disabled for privacy]', 'mail-inspector' );
		}

		// Format headers.
		$headers = $this->pending_email['headers'];
		if ( is_array( $headers ) ) {
			$headers = implode( "\n", $headers );
		}

		// Automatic Retry Queue allocation.
		$retry_status = 'none';
		$next_retry   = null;

		$is_retry_attempt = ! empty( RetryQueue::$active_retry_log_id );

		if ( $is_retry_attempt ) {
			$original_id = RetryQueue::$active_retry_log_id;
			$this->pending_email['source'] = sprintf( __( 'Retry of Log #%d', 'mail-inspector' ), $original_id );

			// Update original parent log.
			global $wpdb;
			$table_name = Database::get_table_name();
			$original_log = $wpdb->get_row( $wpdb->prepare( "SELECT retry_count, retry_status FROM {$table_name} WHERE id = %d", $original_id ) );

			if ( $original_log ) {
				$new_count = $original_log->retry_count + 1;

				if ( 'success' === $status ) {
					$wpdb->update(
						$table_name,
						array(
							'status'        => 'success',
							'retry_status'  => 'success',
							'retry_count'   => $new_count,
							'last_retry_at' => current_time( 'mysql' ),
							'next_retry_at' => null,
						),
						array( 'id' => $original_id ),
						array( '%s', '%s', '%d', '%s', '%s' ),
						array( '%d' )
					);
				} else {
					$max_retries = (int) $settings['max_retries'];
					$new_status  = ( $new_count >= $max_retries ) ? 'exhausted' : 'queued';

					// Exponential backoff.
					$delay    = 300 * pow( 2, $new_count - 1 );
					$next_run = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) + $delay );

					$wpdb->update(
						$table_name,
						array(
							'retry_status'  => $new_status,
							'retry_count'   => $new_count,
							'last_retry_at' => current_time( 'mysql' ),
							'next_retry_at' => 'queued' === $new_status ? $next_run : null,
							'response'      => $error,
						),
						array( 'id' => $original_id ),
						array( '%s', '%d', '%s', '%s', '%s' ),
						array( '%d' )
					);
				}
			}

			// Mark as logged and return early to bypass duplicate logging of retry sends
			$this->pending_email['logged'] = true;
			return;
		} else {
			// Only queue automatic retries if it's a real email fail (not test/internal inspector sends).
			if ( 'failed' === $status && $settings['max_retries'] > 0 && strpos( $this->pending_email['source'], 'Mail Inspector' ) === false ) {
				$retry_status = 'queued';
				// Delay first retry by 5 minutes.
				$next_retry = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) + 300 );
			}
		}

		$raw_payload = array(
			'to'           => $this->pending_email['to'],
			'subject'      => $this->pending_email['subject'],
			'message'      => $this->pending_email['message'],
			'headers'      => $this->pending_email['headers'],
			'attachments'  => $this->pending_email['attachments'],
			'content_type' => isset( $this->pending_email['content_type'] ) ? $this->pending_email['content_type'] : 'text/plain',
		);

		$db_data = array(
			'created_at'     => current_time( 'mysql' ),
			'recipient'      => $recipient,
			'subject'        => $this->pending_email['subject'],
			'status'         => $status,
			'mailer'         => $settings['mailer'],
			'response'       => $error,
			'execution_time' => $duration,
			'source'         => $this->pending_email['source'],
			'retry_count'    => 0,
			'last_retry_at'  => null,
			'next_retry_at'  => $next_retry,
			'retry_status'   => $retry_status,
			'raw_data'       => $raw_payload,
		);

		$database = Plugin::get_instance()->get_database();
		$this->last_inserted_id = $database->log_email( $db_data );

		$this->pending_email['logged'] = true;
	}

	/**
	 * Backtrace search to identify which plugin generated the email.
	 *
	 * @return string Component/Plugin name.
	 */
	private function detect_source() {
		$backtrace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS );

		foreach ( $backtrace as $step ) {
			if ( isset( $step['file'] ) ) {
				$file = wp_normalize_path( $step['file'] );

				// Check if it's in a plugin.
				if ( strpos( $file, '/wp-content/plugins/' ) !== false ) {
					$parts = explode( '/wp-content/plugins/', $file );
					if ( isset( $parts[1] ) ) {
						$plugin_parts = explode( '/', $parts[1] );
						$plugin_slug  = $plugin_parts[0];

						// Skip our own plugin helper files when tracing.
						if ( 'mail-inspector' === $plugin_slug ) {
							continue;
						}

						return $this->get_plugin_name( $plugin_slug );
					}
				}
				// Check if it's in a theme.
				elseif ( strpos( $file, '/wp-content/themes/' ) !== false ) {
					$parts = explode( '/wp-content/themes/', $file );
					if ( isset( $parts[1] ) ) {
						$theme_parts = explode( '/', $parts[1] );
						return 'Theme: ' . ucfirst( $theme_parts[0] );
					}
				}
				// Check if it's WP Core.
				elseif ( strpos( $file, '/wp-includes/' ) !== false ) {
					if ( strpos( $file, 'pluggable.php' ) !== false ) {
						continue;
					}
					return 'WordPress Core';
				}
			}
		}

		return 'Unknown';
	}

	/**
	 * Retrieve friendly plugin name from slug.
	 *
	 * @param string $slug Plugin directory slug.
	 * @return string Friendly name.
	 */
	private function get_plugin_name( $slug ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();

		foreach ( $plugins as $file => $data ) {
			if ( strpos( $file, $slug . '/' ) === 0 || $file === $slug ) {
				return $data['Name'];
			}
		}

		return ucwords( str_replace( '-', ' ', $slug ) );
	}
}
