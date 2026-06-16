<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MailInspector\Settings;
use MailInspector\FailureAnalyzer;

/**
 * ConnectionTester Class
 *
 * Runs step-by-step diagnostics on SMTP host configurations.
 */
class ConnectionTester {

	/**
	 * Run connection tests on the active mailer settings.
	 *
	 * @return array Test results for each step.
	 */
	public function run_test() {
		$settings = Settings::get_all();
		$mailer   = $settings['mailer'];

		if ( 'php' === $mailer ) {
			return array(
				'success'   => true,
				'message'   => __( 'PHP Mail is selected. No SMTP server connection is required.', 'mail-inspector' ),
				'steps'     => array(),
				'debug_log' => __( 'Standard php mail() relies on the local server configuration. No external socket diagnostics performed.', 'mail-inspector' ),
			);
		}

		// Resolve connection parameters based on presets.
		$host       = '';
		$port       = 587;
		$encryption = 'tls';
		$auth       = true;
		$username   = '';
		$password   = '';

		switch ( $mailer ) {
			case 'gmail':
				$host       = 'smtp.gmail.com';
				$port       = 587;
				$encryption = 'tls';
				$auth       = true;
				$username   = $settings['gmail_username'];
				$password   = $settings['gmail_password'];
				break;

			case 'brevo':
				$host       = 'smtp-relay.brevo.com';
				$port       = (int) $settings['brevo_port'];
				$encryption = $settings['brevo_encryption'];
				$auth       = true;
				$username   = $settings['brevo_username'];
				$password   = $settings['brevo_password'];
				break;

			case 'ses':
				$host       = $settings['ses_host'];
				$port       = 587;
				$encryption = 'tls';
				$auth       = true;
				$username   = $settings['ses_username'];
				$password   = $settings['ses_password'];
				break;

			case 'smtp':
			default:
				$host       = $settings['smtp_host'];
				$port       = (int) $settings['smtp_port'];
				$encryption = $settings['smtp_encryption'];
				$auth       = (bool) $settings['smtp_auth'];
				$username   = $settings['smtp_username'];
				$password   = $settings['smtp_password'];
				break;
		}

		$steps = array(
			'dns'    => array( 'status' => 'pending', 'message' => '', 'time' => 0 ),
			'socket' => array( 'status' => 'pending', 'message' => '', 'time' => 0 ),
			'tls'    => array( 'status' => 'pending', 'message' => '', 'time' => 0 ),
			'ehlo'   => array( 'status' => 'pending', 'message' => '', 'time' => 0 ),
			'auth'   => array( 'status' => 'pending', 'message' => '', 'time' => 0 ),
		);

		$debug_log = '';

		// Ensure we load PHPMailer classes if not loaded.
		if ( ! class_exists( 'PHPMailer\PHPMailer\SMTP' ) ) {
			require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
		}

		// ----------------------------------------------------
		// Step 1: DNS Resolution
		// ----------------------------------------------------
		$dns_start = microtime( true );
		$ip = gethostbyname( $host );
		$dns_time = round( microtime( true ) - $dns_start, 4 );

		if ( $ip === $host ) {
			$steps['dns'] = array(
				'status'  => 'fail',
				'message' => sprintf( __( 'Failed to resolve hostname %s.', 'mail-inspector' ), $host ),
				'time'    => $dns_time,
			);
			return array(
				'success'   => false,
				'steps'     => $steps,
				'debug_log' => sprintf( __( "DNS Error: Could not resolve SMTP Host '%s'. Ensure there are no typos.", 'mail-inspector' ), $host ),
			);
		} else {
			$steps['dns'] = array(
				'status'  => 'pass',
				'message' => sprintf( __( 'Host resolved to IP %s', 'mail-inspector' ), $ip ),
				'time'    => $dns_time,
			);
			$debug_log .= sprintf( "✓ DNS Resolved %s to %s in %ss\n", $host, $ip, $dns_time );
		}

		// ----------------------------------------------------
		// Step 2: Socket Connection
		// ----------------------------------------------------
		$sock_start = microtime( true );
		$socket_timeout = 10;
		$errno = 0;
		$errstr = '';
		
		// If SSL is selected, connect via ssl:// scheme.
		$socket_host = ( 'ssl' === $encryption ) ? 'ssl://' . $host : $host;
		$connection  = @fsockopen( $socket_host, $port, $errno, $errstr, $socket_timeout );
		$sock_time   = round( microtime( true ) - $sock_start, 4 );

		if ( ! $connection ) {
			$steps['socket'] = array(
				'status'  => 'fail',
				'message' => sprintf( __( 'Port %d is unreachable. %s (%d)', 'mail-inspector' ), $port, $errstr, $errno ),
				'time'    => $sock_time,
			);
			$analyzer = FailureAnalyzer::analyze( $errstr . ' could not connect timeout' );
			return array(
				'success'   => false,
				'steps'     => $steps,
				'debug_log' => $debug_log . sprintf( "✗ Socket Connect Failed to %s:%d in %ss.\nError: %s (%d)\n\nPossible Cause:\n%s\n\nSuggested Fix:\n%s", $host, $port, $sock_time, $errstr, $errno, $analyzer['cause'], $analyzer['suggestion'] ),
			);
		} else {
			fclose( $connection );
			$steps['socket'] = array(
				'status'  => 'pass',
				'message' => sprintf( __( 'Port %d is reachable and connection accepted.', 'mail-inspector' ), $port ),
				'time'    => $sock_time,
			);
			$debug_log .= sprintf( "✓ Socket Connected to %s:%d in %ss\n", $host, $port, $sock_time );
		}

		// ----------------------------------------------------
		// Step 3-5: SMTP, TLS Handshake, and Authentication using PHPMailer SMTP
		// ----------------------------------------------------
		$smtp = new \PHPMailer\PHPMailer\SMTP();
		
		// Capture debug logs.
		$smtp_log = '';
		$smtp->Debugoutput = function( $str, $level ) use ( &$smtp_log ) {
			$smtp_log .= $str . "\n";
		};
		$smtp->do_debug = 3;

		$tls_start = microtime( true );
		
		// Set options.
		$options = array(
			'ssl' => array(
				'verify_peer'       => false,
				'verify_peer_name'  => false,
				'allow_self_signed' => true,
			),
		);

		// Connect.
		$connect_success = $smtp->connect( $host, $port, $socket_timeout, $options );
		$connect_time = round( microtime( true ) - $tls_start, 4 );

		if ( ! $connect_success ) {
			$steps['tls'] = array( 'status' => 'fail', 'message' => __( 'Failed to establish SMTP protocol session.', 'mail-inspector' ), 'time' => $connect_time );
			return array(
				'success'   => false,
				'steps'     => $steps,
				'debug_log' => $debug_log . "✗ SMTP connection protocol initiation failed.\n\nSMTP Transcript:\n" . $smtp_log,
			);
		}

		// SMTP Greeting / EHLO.
		$ehlo_start = microtime( true );
		$ehlo_success = $smtp->hello( gethostname() );
		$ehlo_time = round( microtime( true ) - $ehlo_start, 4 );

		if ( ! $ehlo_success ) {
			$steps['ehlo'] = array( 'status' => 'fail', 'message' => __( 'SMTP EHLO failed.', 'mail-inspector' ), 'time' => $ehlo_time );
			$smtp->close();
			return array(
				'success'   => false,
				'steps'     => $steps,
				'debug_log' => $debug_log . "✗ SMTP EHLO/HELO command failed.\n\nSMTP Transcript:\n" . $smtp_log,
			);
		}
		
		$steps['ehlo'] = array(
			'status'  => 'pass',
			'message' => __( 'SMTP EHLO greeting successful.', 'mail-inspector' ),
			'time'    => $ehlo_time,
		);
		$debug_log .= sprintf( "✓ SMTP EHLO handshook in %ss\n", $ehlo_time );

		// Encryption / STARTTLS.
		$crypto_start = microtime( true );
		if ( 'tls' === $encryption ) {
			$smtp_log .= "Starting STARTTLS...\n";
			$crypto_success = $smtp->startTLS();
			$crypto_time = round( microtime( true ) - $crypto_start, 4 );

			if ( ! $crypto_success ) {
				$steps['tls'] = array( 'status' => 'fail', 'message' => __( 'TLS negotiation failed.', 'mail-inspector' ), 'time' => $crypto_time );
				$smtp->close();
				$analyzer = FailureAnalyzer::analyze( 'starttls negotiation failed' );
				return array(
					'success'   => false,
					'steps'     => $steps,
					'debug_log' => $debug_log . sprintf( "✗ STARTTLS Negotiation Failed in %ss.\n\nPossible Cause:\n%s\n\nSuggested Fix:\n%s\n\nSMTP Transcript:\n%s", $crypto_time, $analyzer['cause'], $analyzer['suggestion'], $smtp_log ),
				);
			}

			$steps['tls'] = array(
				'status'  => 'pass',
				'message' => __( 'STARTTLS negotiation successful.', 'mail-inspector' ),
				'time'    => $crypto_time,
			);
			$debug_log .= sprintf( "✓ TLS Encryption negotiated in %ss\n", $crypto_time );

			// Re-send EHLO after TLS upgrade.
			$smtp->hello( gethostname() );
		} else {
			$steps['tls'] = array(
				'status'  => 'skip',
				'message' => ( 'ssl' === $encryption ) ? __( 'SSL active on connect.', 'mail-inspector' ) : __( 'Encryption not configured.', 'mail-inspector' ),
				'time'    => 0,
			);
			$debug_log .= "✓ Encryption: " . strtoupper( $encryption ) . " (SSL or None - verified on connect)\n";
		}

		// Authentication.
		$auth_start = microtime( true );
		if ( $auth ) {
			$auth_success = $smtp->authenticate( $username, $password );
			$auth_time = round( microtime( true ) - $auth_start, 4 );

			if ( ! $auth_success ) {
				$steps['auth'] = array( 'status' => 'fail', 'message' => __( 'SMTP authentication failed.', 'mail-inspector' ), 'time' => $auth_time );
				$smtp->close();
				$analyzer = FailureAnalyzer::analyze( 'smtp authentication 535 failed' );
				return array(
					'success'   => false,
					'steps'     => $steps,
					'debug_log' => $debug_log . sprintf( "✗ SMTP Authentication Failed in %ss.\n\nPossible Cause:\n%s\n\nSuggested Fix:\n%s\n\nSMTP Transcript:\n%s", $auth_time, $analyzer['cause'], $analyzer['suggestion'], $smtp_log ),
				);
			}

			$steps['auth'] = array(
				'status'  => 'pass',
				'message' => __( 'Authentication accepted.', 'mail-inspector' ),
				'time'    => $auth_time,
			);
			$debug_log .= sprintf( "✓ SMTP Authenticated in %ss\n", $auth_time );
		} else {
			$steps['auth'] = array(
				'status'  => 'skip',
				'message' => __( 'Authentication not required.', 'mail-inspector' ),
				'time'    => 0,
			);
			$debug_log .= "✓ Authentication bypassed (disabled in settings)\n";
		}

		$smtp->close();

		return array(
			'success'   => true,
			'steps'     => $steps,
			'debug_log' => $debug_log . "\n✓ SMTP Connection Diagnostics completed successfully. Port is fully open, encrypted, and authenticated!",
		);
	}
}
