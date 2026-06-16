<?php
namespace MailInspector\Mailers;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MailerInterface
 *
 * Defines the contract for all mail dispatcher drivers.
 */
interface MailerInterface {

	/**
	 * Dispatches the email message.
	 *
	 * @param array $args Mail configuration arguments (to, subject, message, headers, attachments).
	 * @return bool True on success, false on failure.
	 */
	public function send( array $args );

	/**
	 * Retrieves the last error message from the mailer.
	 *
	 * @return string Error message.
	 */
	public function get_error();

	/**
	 * Retrieves verbose execution logs of the email delivery.
	 *
	 * @return string Debug execution log.
	 */
	public function get_debug_log();
}
