<?php
namespace MailInspector\Mailers;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MailInspector\Settings;

/**
 * SmtpMailer Class
 *
 * Implements MailerInterface for Custom SMTP and presets (Gmail, Brevo, SES).
 */
class SmtpMailer implements MailerInterface {

	/**
	 * Error message.
	 *
	 * @var string
	 */
	private $error = '';

	/**
	 * Debug log.
	 *
	 * @var string
	 */
	private $debug_log = '';

	/**
	 * Dispatch email using configured SMTP options.
	 *
	 * @param array $args Email arguments.
	 * @return bool
	 */
	public function send( array $args ) {
		$this->error     = '';
		$this->debug_log = '';

		// Register hooks to override the mailer.
		add_action( 'phpmailer_init', array( $this, 'configure_phpmailer' ), 999 );
		add_action( 'wp_mail_failed', array( $this, 'catch_failed_error' ) );

		// Execute sending.
		$result = wp_mail( $args['to'], $args['subject'], $args['message'], $args['headers'], $args['attachments'] );

		// Clean up hooks.
		remove_action( 'phpmailer_init', array( $this, 'configure_phpmailer' ), 999 );
		remove_action( 'wp_mail_failed', array( $this, 'catch_failed_error' ) );

		return $result;
	}

	/**
	 * Configure PHPMailer instance dynamically.
	 *
	 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer The PHPMailer instance.
	 */
	public function configure_phpmailer( $phpmailer ) {
		$settings = Settings::get_all();
		$mailer   = $settings['mailer'];

		if ( 'php' === $mailer ) {
			return;
		}

		// Configure SMTP settings based on active mailer.
		$phpmailer->isSMTP();
		$phpmailer->SMTPDebug   = 3; // Verbose debug output
		$phpmailer->Debugoutput = array( $this, 'append_debug_log' );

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

		// Handle SMTPOptions to bypass SSL certificate issues if necessary.
		$phpmailer->SMTPOptions = array(
			'ssl' => array(
				'verify_peer'       => false,
				'verify_peer_name'  => false,
				'allow_self_signed' => true,
			),
		);
	}

	/**
	 * Append raw SMTP logs to our internal debug property.
	 *
	 * @param string $str   Debug content.
	 * @param string $level Log level.
	 */
	public function append_debug_log( $str, $level ) {
		$this->debug_log .= trim( $str ) . "\n";
	}

	/**
	 * Catch wp_mail_failed action errors.
	 *
	 * @param \WP_Error $wp_error The WP Error object.
	 */
	public function catch_failed_error( $wp_error ) {
		$this->error = $wp_error->get_error_message();
	}

	/**
	 * Get the last error.
	 *
	 * @return string
	 */
	public function get_error() {
		return $this->error;
	}

	/**
	 * Get SMTP debug logs.
	 *
	 * @return string
	 */
	public function get_debug_log() {
		return $this->debug_log;
	}
}
