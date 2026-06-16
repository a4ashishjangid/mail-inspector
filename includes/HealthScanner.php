<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MailInspector\Settings;
use MailInspector\Database;
use MailInspector\DnsResolver;
use MailInspector\ConnectionTester;

/**
 * HealthScanner Class
 *
 * Runs full audits on WordPress settings, SMTP connections, and DNS records.
 */
class HealthScanner {

	/**
	 * Run all diagnostic checks.
	 *
	 * @return array Diagnostic results.
	 */
	public function scan() {
		$results = array(
			'score'      => 100,
			'wp'         => array(),
			'smtp'       => array(),
			'dns'        => array(),
			'criticals'  => array(),
			'warnings'   => array(),
			'passes'     => array(),
			'rec_spf'    => '',
			'rec_dmarc'  => '',
		);

		$score_breakdown = array(
			'smtp'    => 30,
			'spf'     => 20,
			'dkim'    => 15,
			'dmarc'   => 15,
			'ssl'     => 10,
			'success' => 10,
		);

		$deductions = array();

		// Determine website root domain.
		$site_url = site_url();
		$domain   = strtolower( wp_parse_url( $site_url, PHP_URL_HOST ) );
		if ( strpos( $domain, 'www.' ) === 0 ) {
			$domain = substr( $domain, 4 );
		}

		$settings = Settings::get_all();
		$active_mailer = $settings['mailer'];

		// ----------------------------------------------------
		// 1. WordPress Checks
		// ----------------------------------------------------
		// Check wp_mail availability.
		$wp_mail_available = function_exists( 'wp_mail' );
		$results['wp']['wp_mail_available'] = $wp_mail_available;
		if ( $wp_mail_available ) {
			$results['passes'][] = array(
				'label' => __( 'WordPress Mail Function Available', 'mail-inspector' ),
				'desc'  => __( 'The default wp_mail() function is defined and active.', 'mail-inspector' ),
			);
		} else {
			$deductions['smtp'] = $score_breakdown['smtp']; // Lose all SMTP points.
			$results['criticals'][] = array(
				'label' => __( 'wp_mail() is Overwritten', 'mail-inspector' ),
				'desc'  => __( 'Another plugin or theme has completely replaced wp_mail(), which prevents Mail Inspector from functioning.', 'mail-inspector' ),
			);
		}

		// WP Cron status.
		$cron_disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$results['wp']['cron_disabled'] = $cron_disabled;
		if ( ! $cron_disabled ) {
			$results['passes'][] = array(
				'label' => __( 'WordPress Cron Active', 'mail-inspector' ),
				'desc'  => __( 'WordPress Cron is running normally. The retry queue relies on this.', 'mail-inspector' ),
			);
		} else {
			$results['warnings'][] = array(
				'label' => __( 'WordPress Cron Disabled (DISABLE_WP_CRON)', 'mail-inspector' ),
				'desc'  => __( 'WordPress Cron is disabled in wp-config.php. Outgoing email retries will only trigger if cron is executed externally.', 'mail-inspector' ),
			);
		}

		// SSL check.
		$is_ssl = is_ssl();
		$results['wp']['ssl'] = $is_ssl;
		if ( $is_ssl ) {
			$results['passes'][] = array(
				'label' => __( 'SSL Encryption Active on Site', 'mail-inspector' ),
				'desc'  => __( 'Website is loaded securely over HTTPS.', 'mail-inspector' ),
			);
		} else {
			$deductions['ssl'] = $score_breakdown['ssl'];
			$results['criticals'][] = array(
				'label' => __( 'Website Lacks SSL (HTTPS)', 'mail-inspector' ),
				'desc'  => __( 'Your site is running over unencrypted HTTP. SMTP logins and API requests might transmit credentials insecurely.', 'mail-inspector' ),
			);
		}

		// ----------------------------------------------------
		// 2. SMTP Connectivity Checks
		// ----------------------------------------------------
		if ( 'php' === $active_mailer ) {
			$results['smtp']['configured'] = true;
			$results['smtp']['connection'] = true;
			$results['warnings'][] = array(
				'label' => __( 'Default PHP Mailer Active', 'mail-inspector' ),
				'desc'  => __( 'You are using default PHP Mail. We strongly recommend configuring an SMTP service (Gmail, Brevo, SES) for reliable deliverability.', 'mail-inspector' ),
			);
		} else {
			$tester = new ConnectionTester();
			$test_res = $tester->run_test();

			$results['smtp']['configured'] = true;
			$results['smtp']['connection'] = $test_res['success'];

			if ( $test_res['success'] ) {
				$results['passes'][] = array(
					'label' => sprintf( __( 'SMTP Connection Successful (%s)', 'mail-inspector' ), strtoupper( $active_mailer ) ),
					'desc'  => __( 'Successfully connected and authenticated to the SMTP mail server.', 'mail-inspector' ),
				);
			} else {
				$deductions['smtp'] = $score_breakdown['smtp'];
				$results['criticals'][] = array(
					'label' => __( 'SMTP Server Connection Failed', 'mail-inspector' ),
					'desc'  => __( 'Mail Inspector failed to connect to your SMTP server. Check the SMTP Connection Tester for logs.', 'mail-inspector' ),
				);
			}
		}

		// ----------------------------------------------------
		// 3. DNS Domain Checks
		// ----------------------------------------------------
		// SPF Record.
		$spf_records = DnsResolver::resolve_spf( $domain );
		$results['dns']['spf_exists'] = ! empty( $spf_records );
		$results['dns']['spf_record'] = ! empty( $spf_records ) ? $spf_records[0] : '';

		if ( empty( $spf_records ) ) {
			$deductions['spf'] = $score_breakdown['spf'];
			$results['criticals'][] = array(
				'label' => __( 'Missing SPF Record', 'mail-inspector' ),
				'desc'  => sprintf( __( 'No SPF record was found for domain %s. Spam filters will block or flag your emails.', 'mail-inspector' ), $domain ),
			);
		} elseif ( count( $spf_records ) > 1 ) {
			$deductions['spf'] = $score_breakdown['spf'] / 2;
			$results['criticals'][] = array(
				'label' => __( 'Multiple SPF Records Found', 'mail-inspector' ),
				'desc'  => sprintf( __( 'Found %d SPF records. Domains must have exactly one SPF record. Mail servers will ignore them.', 'mail-inspector' ), count( $spf_records ) ),
			);
		} else {
			$results['passes'][] = array(
				'label' => __( 'SPF Record Active', 'mail-inspector' ),
				'desc'  => sprintf( __( 'SPF record found: %s', 'mail-inspector' ), $spf_records[0] ),
			);
		}

		// DKIM Record.
		// Scan standard selectors: 'default', 'google', 'mail', 'brevo', 'k1', 'k2', 'amazonses'
		$dkim_selectors = array( 'default', 'google', 'mail', 'brevo', 'k1', 'k2', 'amazonses' );
		$dkim_found = false;
		$dkim_record = '';
		$dkim_selector_found = '';

		foreach ( $dkim_selectors as $sel ) {
			$dkim_res = DnsResolver::resolve_dkim( $domain, $sel );
			if ( $dkim_res ) {
				$dkim_found = true;
				$dkim_record = $dkim_res;
				$dkim_selector_found = $sel;
				break;
			}
		}

		$results['dns']['dkim_exists'] = $dkim_found;
		$results['dns']['dkim_record'] = $dkim_record;

		if ( $dkim_found ) {
			$results['passes'][] = array(
				'label' => sprintf( __( 'DKIM Record Active (Selector: %s)', 'mail-inspector' ), $dkim_selector_found ),
				'desc'  => sprintf( __( 'DKIM record found: %s', 'mail-inspector' ), substr( $dkim_record, 0, 50 ) . '...' ),
			);
		} else {
			$deductions['dkim'] = $score_breakdown['dkim'];
			$results['warnings'][] = array(
				'label' => __( 'Missing DKIM Record', 'mail-inspector' ),
				'desc'  => sprintf( __( 'No DKIM records found on common selectors. Make sure DKIM is set up in your mail server console.', 'mail-inspector' ), $domain ),
			);
		}

		// DMARC Record.
		$dmarc_records = DnsResolver::resolve_dmarc( $domain );
		$results['dns']['dmarc_exists'] = ! empty( $dmarc_records );
		$results['dns']['dmarc_record'] = ! empty( $dmarc_records ) ? $dmarc_records[0] : '';

		if ( empty( $dmarc_records ) ) {
			$deductions['dmarc'] = $score_breakdown['dmarc'];
			$results['criticals'][] = array(
				'label' => __( 'Missing DMARC Record', 'mail-inspector' ),
				'desc'  => sprintf( __( 'DMARC is not configured for %s. It protects your domain against phishing and unauthorized use.', 'mail-inspector' ), $domain ),
			);
		} else {
			$dmarc_rec = $dmarc_records[0];
			$policy    = 'none';

			if ( strpos( strtolower( $dmarc_rec ), 'p=quarantine' ) !== false ) {
				$policy = 'quarantine';
			} elseif ( strpos( strtolower( $dmarc_rec ), 'p=reject' ) !== false ) {
				$policy = 'reject';
			}

			if ( 'none' === $policy ) {
				$results['warnings'][] = array(
					'label' => __( 'DMARC Policy is set to "none"', 'mail-inspector' ),
					'desc'  => __( 'DMARC record exists but policy is p=none. This is great for testing but offers no enforcement protection.', 'mail-inspector' ),
				);
			} else {
				$results['passes'][] = array(
					'label' => sprintf( __( 'DMARC Active (Policy: %s)', 'mail-inspector' ), $policy ),
					'desc'  => sprintf( __( 'DMARC record found: %s', 'mail-inspector' ), $dmarc_rec ),
				);
			}
		}

		// MX Records.
		$mx_servers = DnsResolver::resolve_mx( $domain );
		$results['dns']['mx_exists'] = ! empty( $mx_servers);

		if ( ! empty( $mx_servers ) ) {
			$results['passes'][] = array(
				'label' => __( 'MX Records Active', 'mail-inspector' ),
				'desc'  => sprintf( __( 'Found %d mail exchange servers. Primary server: %s', 'mail-inspector' ), count( $mx_servers ), $mx_servers[0]['host'] ),
			);
		} else {
			$results['criticals'][] = array(
				'label' => __( 'Missing MX Records', 'mail-inspector' ),
				'desc'  => sprintf( __( 'No MX records found for domain %s. Your domain cannot receive return bounces or incoming emails.', 'mail-inspector' ), $domain ),
			);
		}

		// ----------------------------------------------------
		// 4. Success Rate scoring
		// ----------------------------------------------------
		$db = Plugin::get_instance()->get_database();
		$stats = $db->get_stats();
		
		$results['success_rate'] = $stats['success_rate'];

		if ( $stats['total_sent'] > 0 ) {
			if ( $stats['success_rate'] < 50 ) {
				$deductions['success'] = $score_breakdown['success'];
				$results['criticals'][] = array(
					'label' => sprintf( __( 'High Email Failure Rate (%d%%)', 'mail-inspector' ), 100 - $stats['success_rate'] ),
					'desc'  => __( 'More than half of the emails sent through this site in the logs are failing to dispatch.', 'mail-inspector' ),
				);
			} elseif ( $stats['success_rate'] < 95 ) {
				$deductions['success'] = $score_breakdown['success'] / 2;
				$results['warnings'][] = array(
					'label' => sprintf( __( 'Moderate Email Failure Rate (%d%%)', 'mail-inspector' ), 100 - $stats['success_rate'] ),
					'desc'  => __( 'Some emails are failing. Verify logs to diagnose issues.', 'mail-inspector' ),
				);
			} else {
				$results['passes'][] = array(
					'label' => __( 'High Send Success Rate', 'mail-inspector' ),
					'desc'  => sprintf( __( 'Success rate is %d%% of total logged outbound emails.', 'mail-inspector' ), $stats['success_rate'] ),
				);
			}
		} else {
			$results['passes'][] = array(
				'label' => __( 'Success Rate is 100% (No emails sent yet)', 'mail-inspector' ),
				'desc'  => __( 'No emails have been processed by the log yet.', 'mail-inspector' ),
			);
		}

		// ----------------------------------------------------
		// Calculate final score
		// ----------------------------------------------------
		$final_score = 100;
		foreach ( $score_breakdown as $key => $max_score ) {
			if ( isset( $deductions[ $key ] ) ) {
				$final_score -= $deductions[ $key ];
			}
		}
		$results['score'] = max( 0, min( 100, $final_score ) );

		// ----------------------------------------------------
		// DNS Recommendations generator
		// ----------------------------------------------------
		// SPF Recommendation.
		$rec_spf_val = '';
		switch ( $active_mailer ) {
			case 'gmail':
				$rec_spf_val = 'v=spf1 include:_spf.google.com ~all';
				break;
			case 'brevo':
				$rec_spf_val = 'v=spf1 include:spf.sendinblue.com ~all';
				break;
			case 'ses':
				$rec_spf_val = 'v=spf1 include:amazonses.com ~all';
				break;
			case 'php':
			case 'smtp':
			default:
				// Try to get server IP if possible.
				$server_ip = isset( $_SERVER['SERVER_ADDR'] ) ? $_SERVER['SERVER_ADDR'] : '';
				if ( ! empty( $server_ip ) && filter_var( $server_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
					$rec_spf_val = 'v=spf1 ip4:' . $server_ip . ' ~all';
				} else {
					$rec_spf_val = 'v=spf1 include:_spf.yourprovider.com ~all';
				}
				break;
		}
		$results['rec_spf'] = $rec_spf_val;

		// DMARC Recommendation.
		$admin_email = get_option( 'admin_email' );
		$results['rec_dmarc'] = 'v=DMARC1; p=none; rua=mailto:' . sanitize_email( $admin_email );

		return $results;
	}
}
