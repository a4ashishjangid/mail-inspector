<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MailInspector\Settings;
use MailInspector\Database;
use MailInspector\HealthScanner;

/**
 * SiteHealth Class
 *
 * Registers diagnostic tests in WordPress Site Health (WP 5.2+).
 */
class SiteHealth {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'site_status_tests', array( $this, 'register_tests' ) );
	}

	/**
	 * Register Mail Inspector tests.
	 *
	 * @param array $tests Existing registered tests.
	 * @return array
	 */
	public function register_tests( $tests ) {
		$tests['direct']['mail_inspector_smtp_config'] = array(
			'label' => __( 'SMTP Email Service Configuration', 'mail-inspector' ),
			'test'  => array( $this, 'test_smtp_config' ),
		);

		$tests['direct']['mail_inspector_dns_records'] = array(
			'label' => __( 'Email DNS Deliverability Records', 'mail-inspector' ),
			'test'  => array( $this, 'test_dns_records' ),
		);

		$tests['direct']['mail_inspector_failed_emails'] = array(
			'label' => __( 'Failed Outgoing Emails', 'mail-inspector' ),
			'test'  => array( $this, 'test_failed_emails' ),
		);

		return $tests;
	}

	/**
	 * Test SMTP configuration.
	 */
	public function test_smtp_config() {
		$settings = Settings::get_all();
		$mailer   = $settings['mailer'];

		$result = array(
			'label'       => __( 'Mailer Configuration Status', 'mail-inspector' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Mail Inspector', 'mail-inspector' ),
				'color' => 'blue',
			),
			'description' => '',
			'actions'     => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=mail-inspector-settings' ) ),
				__( 'Manage Mailer Settings', 'mail-inspector' )
			),
		);

		if ( 'php' === $mailer ) {
			$result['status']      = 'recommended';
			$result['description'] = sprintf(
				'<p>%s</p>',
				__( 'Your site is currently using the default PHP mail() configuration. PHP mail has poor deliverability because it is often flagged as spam by mail receivers. We highly recommend configuring an authenticated SMTP preset (Gmail, Brevo, SES).', 'mail-inspector' )
			);
		} else {
			// SMTP connection validation.
			$scanner = new HealthScanner();
			$scan    = $scanner->scan();

			if ( isset( $scan['smtp']['connection'] ) && $scan['smtp']['connection'] ) {
				$result['description'] = sprintf(
					'<p>%s</p>',
					sprintf( __( 'Success: Your site is configured to route emails through an active, authenticated SMTP service (%s).', 'mail-inspector' ), strtoupper( $mailer ) )
				);
			} else {
				$result['status']      = 'critical';
				$result['description'] = sprintf(
					'<p>%s</p>',
					sprintf( __( 'Critical: Outgoing SMTP connections are failing for mailer preset (%s). Check the SMTP Connection Tester for verbose error logs.', 'mail-inspector' ), strtoupper( $mailer ) )
				);
				$result['actions']     = sprintf(
					'<a class="button button-primary" href="%s">%s</a>',
					esc_url( admin_url( 'admin.php?page=mail-inspector-test' ) ),
					__( 'Run SMTP Connection Tester', 'mail-inspector' )
				);
			}
		}

		return $result;
	}

	/**
	 * Test SPF, DKIM, and DMARC record health.
	 */
	public function test_dns_records() {
		$scanner = new HealthScanner();
		$scan    = $scanner->scan();

		$result = array(
			'label'       => __( 'Email Authenticity Records (SPF, DKIM, DMARC)', 'mail-inspector' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Mail Inspector', 'mail-inspector' ),
				'color' => 'blue',
			),
			'description' => '',
			'actions'     => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=mail-inspector' ) ),
				__( 'View Deliverability Score', 'mail-inspector' )
			),
		);

		$issues = array();

		if ( ! $scan['dns']['spf_exists'] ) {
			$issues[] = __( '<strong>Missing SPF record</strong>: Outgoing mail servers cannot authenticate your domain sender.', 'mail-inspector' );
		}

		if ( ! $scan['dns']['dkim_exists'] ) {
			$issues[] = __( '<strong>Missing DKIM record</strong>: Emails lack a cryptographically signed signature verifying origin.', 'mail-inspector' );
		}

		if ( ! $scan['dns']['dmarc_exists'] ) {
			$issues[] = __( '<strong>Missing DMARC record</strong>: Domain lacks spoofing/phishing alignment protection policies.', 'mail-inspector' );
		}

		if ( ! empty( $issues ) ) {
			$result['status']      = count( $issues ) >= 2 ? 'critical' : 'recommended';
			$result['description'] = sprintf(
				'<p>%s</p><ul><li>%s</li></ul>',
				__( 'Deliverability issues were detected in your DNS records:', 'mail-inspector' ),
				implode( '</li><li>', $issues )
			);
		} else {
			$result['description'] = sprintf(
				'<p>%s</p>',
				__( 'Excellent: SPF, DKIM, and DMARC alignment records are correctly set up and detectable in DNS.', 'mail-inspector' )
			);
		}

		return $result;
	}

	/**
	 * Test failed outbound email counts.
	 */
	public function test_failed_emails() {
		$db    = Plugin::get_instance()->get_database();
		$stats = $db->get_stats();

		$result = array(
			'label'       => __( 'Failed Email Log Monitor', 'mail-inspector' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Mail Inspector', 'mail-inspector' ),
				'color' => 'blue',
			),
			'description' => sprintf(
				'<p>%s</p>',
				__( 'No failed outgoing emails have been recorded recently.', 'mail-inspector' )
			),
			'actions'     => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=mail-inspector-logs' ) ),
				__( 'View Email Logs', 'mail-inspector' )
			),
		);

		if ( $stats['failed_today'] > 0 ) {
			$result['status']      = 'critical';
			$result['description'] = sprintf(
				'<p>%s</p>',
				sprintf(
					_n(
						'Warning: <strong>%d email failed</strong> to send today. Check your logs to inspect the failure cause.',
						'Warning: <strong>%d emails failed</strong> to send today. Check your logs to inspect the failure causes.',
						$stats['failed_today'],
						'mail-inspector'
					),
					$stats['failed_today']
				)
			);
		} elseif ( $stats['failed_week'] > 0 ) {
			$result['status']      = 'recommended';
			$result['description'] = sprintf(
				'<p>%s</p>',
				sprintf(
					_n(
						'Warning: <strong>%d email failed</strong> to send this week. Check your logs to inspect the failure cause.',
						'Warning: <strong>%d emails failed</strong> to send this week. Check your logs to inspect the failure causes.',
						$stats['failed_week'],
						'mail-inspector'
					),
					$stats['failed_week']
				)
			);
		}

		return $result;
	}
}
