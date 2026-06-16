<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DnsResolver Class
 *
 * Performs DNS record queries and caches the results using WP Transients.
 */
class DnsResolver {

	/**
	 * Perform DNS record lookup with transient caching.
	 *
	 * @param string $host   Domain/host to query.
	 * @param int    $type   DNS record type constant (e.g. DNS_TXT, DNS_MX).
	 * @param string $suffix Cache suffix.
	 * @return array Array of matching records, or empty array.
	 */
	private static function query_dns( $host, $type, $suffix = '' ) {
		if ( ! function_exists( 'dns_get_record' ) ) {
			return array();
		}

		$cache_key = 'mail_inspector_dns_' . md5( $host . '_' . $type . '_' . $suffix );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		// Perform actual DNS resolution.
		$records = @dns_get_record( $host, $type );

		if ( ! is_array( $records ) ) {
			$records = array();
		}

		// Cache for 12 hours.
		set_transient( $cache_key, $records, 12 * HOUR_IN_SECONDS );

		return $records;
	}

	/**
	 * Clear DNS transient cache for a domain.
	 *
	 * @param string $domain Domain name.
	 */
	public static function clear_cache( $domain ) {
		global $wpdb;
		// Delete any transients matching our naming format.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_mail_inspector_dns_%',
				'_transient_timeout_mail_inspector_dns_%'
			)
		);
	}

	/**
	 * Resolve SPF records.
	 *
	 * @param string $domain Domain name.
	 * @return array SPF record details.
	 */
	public static function resolve_spf( $domain ) {
		$records = self::query_dns( $domain, DNS_TXT, 'spf' );
		$spf_records = array();

		foreach ( $records as $record ) {
			if ( isset( $record['txt'] ) && strpos( strtolower( $record['txt'] ), 'v=spf1' ) === 0 ) {
				$spf_records[] = $record['txt'];
			}
		}

		return $spf_records;
	}

	/**
	 * Resolve DKIM records for a given selector.
	 *
	 * @param string $domain   Domain name.
	 * @param string $selector DKIM selector.
	 * @return string|bool The DKIM record string, or false if not found.
	 */
	public static function resolve_dkim( $domain, $selector ) {
		$host = $selector . '._domainkey.' . $domain;
		$records = self::query_dns( $host, DNS_TXT, 'dkim_' . $selector );

		foreach ( $records as $record ) {
			if ( isset( $record['txt'] ) ) {
				// Often contains k=rsa or p=
				if ( strpos( strtolower( $record['txt'] ), 'v=dkim' ) !== false || strpos( strtolower( $record['txt'] ), 'p=' ) !== false ) {
					return $record['txt'];
				}
			}
		}

		return false;
	}

	/**
	 * Resolve DMARC records.
	 *
	 * @param string $domain Domain name.
	 * @return array DMARC record details.
	 */
	public static function resolve_dmarc( $domain ) {
		$host = '_dmarc.' . $domain;
		$records = self::query_dns( $host, DNS_TXT, 'dmarc' );
		$dmarc_records = array();

		foreach ( $records as $record ) {
			if ( isset( $record['txt'] ) && strpos( strtolower( $record['txt'] ), 'v=dmarc1' ) === 0 ) {
				$dmarc_records[] = $record['txt'];
			}
		}

		return $dmarc_records;
	}

	/**
	 * Resolve MX records.
	 *
	 * @param string $domain Domain name.
	 * @return array MX servers list.
	 */
	public static function resolve_mx( $domain ) {
		$records = self::query_dns( $domain, DNS_MX, 'mx' );
		$mx_servers = array();

		foreach ( $records as $record ) {
			if ( isset( $record['target'] ) ) {
				$mx_servers[] = array(
					'host' => $record['target'],
					'pri'  => isset( $record['pri'] ) ? $record['pri'] : 10,
				);
			}
		}

		// Sort by priority.
		usort(
			$mx_servers,
			function( $a, $b ) {
				return $a['pri'] - $b['pri'];
			}
		);

		return $mx_servers;
	}
}
