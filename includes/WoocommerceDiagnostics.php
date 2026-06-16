<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WoocommerceDiagnostics Class
 *
 * Checks WooCommerce transactional email status and provides deep links.
 */
class WoocommerceDiagnostics {

	/**
	 * Check if WooCommerce is active on the site.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Run diagnostics for WooCommerce core transaction emails.
	 *
	 * @return array Diagnostic results.
	 */
	public static function get_diagnostics() {
		if ( ! self::is_woocommerce_active() ) {
			return array(
				'active' => false,
				'emails' => array(),
			);
		}

		$emails_to_check = array(
			'new_order'                  => array(
				'name' => __( 'New Order Email', 'mail-inspector' ),
				'desc' => __( 'Sent to the admin when a new order is received.', 'mail-inspector' ),
			),
			'customer_processing_order'  => array(
				'name' => __( 'Customer Processing Order Email', 'mail-inspector' ),
				'desc' => __( 'Sent to the customer after payment containing order details.', 'mail-inspector' ),
			),
			'customer_completed_order'   => array(
				'name' => __( 'Customer Completed Order Email', 'mail-inspector' ),
				'desc' => __( 'Sent to the customer when the order is marked completed.', 'mail-inspector' ),
			),
			'customer_invoice'           => array(
				'name' => __( 'Customer Invoice Email', 'mail-inspector' ),
				'desc' => __( 'Sent to the customer containing order info and payment link.', 'mail-inspector' ),
			),
		);

		$results = array();

		foreach ( $emails_to_check as $email_id => $data ) {
			$option_name = 'woocommerce_' . $email_id . '_settings';
			$option_val  = get_option( $option_name );
			
			// Default WooCommerce setting is enabled ('yes') if option not set yet.
			$enabled = true;
			if ( is_array( $option_val ) && isset( $option_val['enabled'] ) ) {
				$enabled = 'yes' === $option_val['enabled'];
			}

			$results[] = array(
				'id'           => $email_id,
				'name'         => $data['name'],
				'desc'         => $data['desc'],
				'enabled'      => $enabled,
				'settings_url' => admin_url( 'admin.php?page=wc-settings&tab=email&section=wc_email_' . $email_id ),
			);
		}

		return array(
			'active' => true,
			'emails' => $results,
		);
	}
}
