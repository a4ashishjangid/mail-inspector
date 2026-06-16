<?php
namespace MailInspector\Mailers;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PhpMailMailer Class
 *
 * Implements MailerInterface for default PHP mail delivery.
 */
class PhpMailMailer implements MailerInterface {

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
	 * Dispatch the email using core wp_mail.
	 *
	 * @param array $args Email arguments.
	 * @return bool
	 */
	public function send( array $args ) {
		$this->error     = '';
		$this->debug_log = __( 'Attempting to send using standard WordPress PHP Mail...', 'mail-inspector' ) . "\n";

		// Temporarily bypass any custom SMTP overrides.
		$plugin = \MailInspector\Plugin::get_instance();
		remove_action( 'phpmailer_init', array( $plugin->get_logger(), 'configure_smtp' ) );

		// Hook into failed action to catch standard error.
		add_action( 'wp_mail_failed', array( $this, 'catch_failed_error' ) );

		// Call the native wp_mail function.
		$result = wp_mail( $args['to'], $args['subject'], $args['message'], $args['headers'], $args['attachments'] );

		// Restore SMTP configuration hooks.
		add_action( 'phpmailer_init', array( $plugin->get_logger(), 'configure_smtp' ) );
		remove_action( 'wp_mail_failed', array( $this, 'catch_failed_error' ) );

		if ( $result ) {
			$this->debug_log .= __( 'Email sent successfully via PHP Mail.', 'mail-inspector' );
		} else {
			if ( empty( $this->error ) ) {
				$this->error = __( 'PHP Mail returned false. Check server mail logs or configuration.', 'mail-inspector' );
			}
			$this->debug_log .= __( 'Email sending failed.', 'mail-inspector' ) . "\nError: " . $this->error;
		}

		return $result;
	}

	/**
	 * Callback to catch wp_mail_failed.
	 *
	 * @param \WP_Error $wp_error WordPress error object.
	 */
	public function catch_failed_error( $wp_error ) {
		$this->error = $wp_error->get_error_message();
	}

	/**
	 * Get error.
	 *
	 * @return string
	 */
	public function get_error() {
		return $this->error;
	}

	/**
	 * Get debug log.
	 *
	 * @return string
	 */
	public function get_debug_log() {
		return $this->debug_log;
	}
}
