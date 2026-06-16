<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FailureAnalyzer Class
 *
 * Parses raw SMTP/PHPMailer error strings and provides friendly diagnostics.
 */
class FailureAnalyzer {

	/**
	 * Analyze a raw error string and return friendly cause and suggestion.
	 *
	 * @param string $error Raw error message.
	 * @return array Array containing 'cause' and 'suggestion'.
	 */
	public static function analyze( $error ) {
		if ( empty( $error ) ) {
			return array(
				'cause'      => __( 'No error details recorded.', 'mail-inspector' ),
				'suggestion' => __( 'No recommendations available.', 'mail-inspector' ),
			);
		}

		$error_lower = strtolower( $error );

		// 1. Authentication failures.
		if (
			strpos( $error_lower, 'auth' ) !== false ||
			strpos( $error_lower, '535' ) !== false ||
			strpos( $error_lower, 'username and password not accepted' ) !== false ||
			strpos( $error_lower, 'credential' ) !== false
		) {
			return array(
				'cause'      => __( 'Incorrect SMTP username or password, or Two-Factor Authentication (2FA) is active on the account.', 'mail-inspector' ),
				'suggestion' => __( 'Verify your SMTP credentials in the settings. If using Gmail, make sure you generated and entered a Gmail App Password rather than your primary Google Account password.', 'mail-inspector' ),
			);
		}

		// 2. Connection errors & timeouts.
		if (
			strpos( $error_lower, 'timeout' ) !== false ||
			strpos( $error_lower, 'timed out' ) !== false ||
			strpos( $error_lower, 'connection refused' ) !== false ||
			strpos( $error_lower, 'could not connect' ) !== false ||
			strpos( $error_lower, 'connect()' ) !== false ||
			strpos( $error_lower, '110' ) !== false ||
			strpos( $error_lower, '111' ) !== false
		) {
			return array(
				'cause'      => __( 'Firewall or hosting provider is blocking outgoing SMTP traffic.', 'mail-inspector' ),
				'suggestion' => __( 'Many hosting providers block port 25 and 587 outbound to prevent spam. Contact your hosting support to request these ports be unblocked, try switching to Port 465 (SSL), or use an alternate SMTP preset.', 'mail-inspector' ),
			);
		}

		// 3. DNS Lookup issues.
		if (
			strpos( $error_lower, 'dns' ) !== false ||
			strpos( $error_lower, 'getaddrinfo' ) !== false ||
			strpos( $error_lower, 'host not found' ) !== false ||
			strpos( $error_lower, 'could not resolve' ) !== false
		) {
			return array(
				'cause'      => __( 'SMTP host domain name could not be resolved.', 'mail-inspector' ),
				'suggestion' => __( 'Verify that the SMTP Host address entered in settings is spelled correctly and that your server has working outbound DNS resolution.', 'mail-inspector' ),
			);
		}

		// 4. SSL/TLS Negotiation failures.
		if (
			strpos( $error_lower, 'starttls' ) !== false ||
			strpos( $error_lower, 'tls' ) !== false ||
			strpos( $error_lower, 'ssl' ) !== false ||
			strpos( $error_lower, 'stream_socket_enable_crypto' ) !== false
		) {
			return array(
				'cause'      => __( 'SSL/TLS encryption handshake failed.', 'mail-inspector' ),
				'suggestion' => __( 'This indicates a mismatch between the encryption method and port. Try changing the Encryption setting to SSL/TLS for Port 465, or TLS/STARTTLS for Port 587. Check if your mail server\'s SSL certificate is valid.', 'mail-inspector' ),
			);
		}

		// 5. Sender Address Rejections.
		if (
			strpos( $error_lower, '550' ) !== false ||
			strpos( $error_lower, 'sender address rejected' ) !== false ||
			strpos( $error_lower, 'not allowed' ) !== false ||
			strpos( $error_lower, 'envelope' ) !== false
		) {
			return array(
				'cause'      => __( 'The mail server rejected the "From" sender email address.', 'mail-inspector' ),
				'suggestion' => __( 'Make sure the "From Email" matches the email address allowed by your SMTP provider. If using Amazon SES or Brevo, ensure that the domain or email address has been fully verified in their developer console.', 'mail-inspector' ),
			);
		}

		// Default fallback.
		return array(
			'cause'      => __( 'General SMTP sending error occurred.', 'mail-inspector' ),
			'suggestion' => __( 'Check the detailed SMTP debug logs in the connection test tool to pinpoint the issue or verify server logs.', 'mail-inspector' ),
		);
	}
}
