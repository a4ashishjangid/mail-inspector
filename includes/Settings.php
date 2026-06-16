<?php
namespace MailInspector;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings Class
 *
 * Handles plugin configuration storage, defaults, and sanitization.
 */
class Settings {

	/**
	 * Get default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'mailer'             => 'php',
			'from_email'         => '',
			'from_name'          => '',
			'force_from'         => 0,
			'log_retention_days' => 30,
			'log_email_body'     => 1,
			'max_retries'        => 3,
			'report_enabled'     => 0,
			'report_frequency'   => 'weekly',
			'report_recipients'  => '',

			// Custom SMTP.
			'smtp_host'          => '',
			'smtp_port'          => 587,
			'smtp_encryption'    => 'tls',
			'smtp_auth'          => 1,
			'smtp_username'      => '',
			'smtp_password'      => '',

			// Gmail App Password.
			'gmail_username'     => '',
			'gmail_password'     => '',

			// Brevo SMTP.
			'brevo_username'     => '',
			'brevo_password'     => '',
			'brevo_port'         => 587,
			'brevo_encryption'   => 'tls',

			// Amazon SES SMTP.
			'ses_host'           => '',
			'ses_username'       => '',
			'ses_password'       => '',
		);
	}

	/**
	 * Initialize default settings in the database.
	 */
	public static function init_defaults() {
		if ( false === get_option( 'mail_inspector_settings' ) ) {
			update_option( 'mail_inspector_settings', self::get_defaults() );
		}
	}

	/**
	 * Retrieve all settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved    = get_option( 'mail_inspector_settings', array() );
		$defaults = self::get_defaults();

		// Ensure $saved is an array.
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = array_merge( $defaults, $saved );

		// Decrypt passwords if they are stored encrypted.
		$settings['smtp_password']  = self::decrypt( $settings['smtp_password'] );
		$settings['gmail_password'] = self::decrypt( $settings['gmail_password'] );
		$settings['brevo_password'] = self::decrypt( $settings['brevo_password'] );
		$settings['ses_password']   = self::decrypt( $settings['ses_password'] );

		return $settings;
	}

	/**
	 * Retrieve a specific setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value if key is not found.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$settings = self::get_all();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	/**
	 * Validate settings inputs.
	 *
	 * @param array $input Raw settings input.
	 * @return true|array True on success, array of error messages on validation failure.
	 */
	public static function validate( array $input ) {
		$prev_settings = self::get_all();
		$mailer        = isset( $input['mailer'] ) ? sanitize_text_field( $input['mailer'] ) : 'php';
		$errors        = array();

		// Validate common From Email if provided
		if ( ! empty( $input['from_email'] ) && ! is_email( $input['from_email'] ) ) {
			$errors['from_email'] = __( 'From Email must be a valid email address.', 'mail-inspector' );
		}

		if ( 'smtp' === $mailer ) {
			if ( empty( $input['smtp_host'] ) ) {
				$errors['smtp_host'] = __( 'SMTP Host is required for Custom SMTP.', 'mail-inspector' );
			}
			if ( empty( $input['smtp_port'] ) ) {
				$errors['smtp_port'] = __( 'SMTP Port is required for Custom SMTP.', 'mail-inspector' );
			}
			// If authentication is checked
			if ( ! empty( $input['smtp_auth'] ) ) {
				if ( empty( $input['smtp_username'] ) ) {
					$errors['smtp_username'] = __( 'SMTP Username is required when authentication is enabled.', 'mail-inspector' );
				}
				if ( empty( $input['smtp_password'] ) && empty( $prev_settings['smtp_password'] ) ) {
					$errors['smtp_password'] = __( 'SMTP Password is required when authentication is enabled.', 'mail-inspector' );
				}
			}
		} elseif ( 'gmail' === $mailer ) {
			if ( empty( $input['gmail_username'] ) ) {
				$errors['gmail_username'] = __( 'Gmail Email Address is required.', 'mail-inspector' );
			}
			if ( empty( $input['gmail_password'] ) && empty( $prev_settings['gmail_password'] ) ) {
				$errors['gmail_password'] = __( 'Gmail App Password is required.', 'mail-inspector' );
			}
		} elseif ( 'brevo' === $mailer ) {
			if ( empty( $input['brevo_username'] ) ) {
				$errors['brevo_username'] = __( 'Brevo SMTP Username is required.', 'mail-inspector' );
			}
			if ( empty( $input['brevo_port'] ) ) {
				$errors['brevo_port'] = __( 'Brevo Port is required.', 'mail-inspector' );
			}
			if ( empty( $input['brevo_password'] ) && empty( $prev_settings['brevo_password'] ) ) {
				$errors['brevo_password'] = __( 'Brevo SMTP Password is required.', 'mail-inspector' );
			}
		} elseif ( 'ses' === $mailer ) {
			if ( empty( $input['ses_host'] ) ) {
				$errors['ses_host'] = __( 'Amazon SES SMTP Host is required.', 'mail-inspector' );
			}
			if ( empty( $input['ses_username'] ) ) {
				$errors['ses_username'] = __( 'Amazon SES SMTP Username is required.', 'mail-inspector' );
			}
			if ( empty( $input['ses_password'] ) && empty( $prev_settings['ses_password'] ) ) {
				$errors['ses_password'] = __( 'Amazon SES SMTP Password is required.', 'mail-inspector' );
			}
		}

		// Validate scheduled report settings if enabled or if recipients are provided
		if ( ! empty( $input['report_enabled'] ) || ! empty( $input['report_recipients'] ) ) {
			if ( empty( $input['report_recipients'] ) ) {
				$errors['report_recipients'] = __( 'Please specify at least one recipient email address.', 'mail-inspector' );
			} else {
				$emails = explode( ',', $input['report_recipients'] );
				$invalid_emails = array();
				foreach ( $emails as $email ) {
					$email = trim( $email );
					if ( ! empty( $email ) && ! is_email( $email ) ) {
						$invalid_emails[] = $email;
					}
				}
				if ( ! empty( $invalid_emails ) ) {
					$errors['report_recipients'] = sprintf(
						/* translators: %s: invalid email list */
						__( 'The following email addresses are invalid: %s', 'mail-inspector' ),
						implode( ', ', $invalid_emails )
					);
				}
			}

			if ( empty( $input['report_frequency'] ) || ! in_array( $input['report_frequency'], array( 'daily', 'weekly', 'monthly' ), true ) ) {
				$errors['report_frequency'] = __( 'Invalid report frequency selected.', 'mail-inspector' );
			}
		}


		if ( ! empty( $errors ) ) {
			return $errors;
		}

		return true;
	}

	/**
	 * Save settings with proper sanitization and encryption.
	 *
	 * @param array $input Settings values.
	 * @return bool True if option value has changed, false otherwise.
	 */
	public static function save( array $input ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$defaults = self::get_defaults();
		$sanitized = array();

		// Mailer Core Settings.
		$sanitized['mailer']             = in_array( $input['mailer'], array( 'php', 'smtp', 'gmail', 'brevo', 'ses' ), true ) ? $input['mailer'] : 'php';
		$sanitized['from_email']         = ! empty( $input['from_email'] ) ? sanitize_email( $input['from_email'] ) : '';
		$sanitized['from_name']          = ! empty( $input['from_name'] ) ? sanitize_text_field( $input['from_name'] ) : '';
		$sanitized['force_from']         = ! empty( $input['force_from'] ) ? 1 : 0;
		$sanitized['log_retention_days'] = ! empty( $input['log_retention_days'] ) ? max( 1, (int) $input['log_retention_days'] ) : 30;
		$sanitized['log_email_body']     = ! empty( $input['log_email_body'] ) ? 1 : 0;
		$sanitized['max_retries']        = isset( $input['max_retries'] ) ? max( 0, min( 10, (int) $input['max_retries'] ) ) : 3;

		// Scheduled Digest Reports Settings.
		$sanitized['report_enabled']    = ! empty( $input['report_enabled'] ) ? 1 : 0;
		$sanitized['report_frequency']  = isset( $input['report_frequency'] ) && in_array( $input['report_frequency'], array( 'daily', 'weekly', 'monthly' ), true ) ? $input['report_frequency'] : 'weekly';
		
		$recipients = array();
		if ( ! empty( $input['report_recipients'] ) ) {
			$emails = explode( ',', $input['report_recipients'] );
			foreach ( $emails as $email ) {
				$email = trim( $email );
				if ( is_email( $email ) ) {
					$recipients[] = sanitize_email( $email );
				}
			}
		}
		$sanitized['report_recipients'] = implode( ', ', $recipients );


		// Custom SMTP.
		$sanitized['smtp_host']       = ! empty( $input['smtp_host'] ) ? sanitize_text_field( $input['smtp_host'] ) : '';
		$sanitized['smtp_port']       = ! empty( $input['smtp_port'] ) ? (int) $input['smtp_port'] : 587;
		$sanitized['smtp_encryption'] = in_array( $input['smtp_encryption'], array( 'none', 'ssl', 'tls' ), true ) ? $input['smtp_encryption'] : 'tls';
		$sanitized['smtp_auth']       = ! empty( $input['smtp_auth'] ) ? 1 : 0;
		$sanitized['smtp_username']   = ! empty( $input['smtp_username'] ) ? sanitize_text_field( $input['smtp_username'] ) : '';
		
		// If password is not empty, encrypt it. If empty and we have a previous password, keep the previous one.
		$prev_settings = self::get_all();
		if ( ! empty( $input['smtp_password'] ) ) {
			$sanitized['smtp_password'] = self::encrypt( $input['smtp_password'] );
		} else {
			$sanitized['smtp_password'] = self::encrypt( $prev_settings['smtp_password'] );
		}

		// Gmail Presets.
		$sanitized['gmail_username'] = ! empty( $input['gmail_username'] ) ? sanitize_text_field( $input['gmail_username'] ) : '';
		if ( ! empty( $input['gmail_password'] ) ) {
			$sanitized['gmail_password'] = self::encrypt( $input['gmail_password'] );
		} else {
			$sanitized['gmail_password'] = self::encrypt( $prev_settings['gmail_password'] );
		}

		// Brevo Presets.
		$sanitized['brevo_username']   = ! empty( $input['brevo_username'] ) ? sanitize_text_field( $input['brevo_username'] ) : '';
		$sanitized['brevo_port']       = ! empty( $input['brevo_port'] ) ? (int) $input['brevo_port'] : 587;
		$sanitized['brevo_encryption'] = in_array( $input['brevo_encryption'], array( 'none', 'ssl', 'tls' ), true ) ? $input['brevo_encryption'] : 'tls';
		if ( ! empty( $input['brevo_password'] ) ) {
			$sanitized['brevo_password'] = self::encrypt( $input['brevo_password'] );
		} else {
			$sanitized['brevo_password'] = self::encrypt( $prev_settings['brevo_password'] );
		}

		// Amazon SES Presets.
		$sanitized['ses_host']     = ! empty( $input['ses_host'] ) ? sanitize_text_field( $input['ses_host'] ) : '';
		$sanitized['ses_username'] = ! empty( $input['ses_username'] ) ? sanitize_text_field( $input['ses_username'] ) : '';
		if ( ! empty( $input['ses_password'] ) ) {
			$sanitized['ses_password'] = self::encrypt( $input['ses_password'] );
		} else {
			$sanitized['ses_password'] = self::encrypt( $prev_settings['ses_password'] );
		}

		return update_option( 'mail_inspector_settings', $sanitized );
	}

	/**
	 * Simple encryption for passwords.
	 *
	 * @param string $value Decrypted value.
	 * @return string Encrypted base64 value.
	 */
	private static function encrypt( $value ) {
		if ( empty( $value ) ) {
			return '';
		}

		$key = defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : 'mail-inspector-default-salt';
		
		// If openssl is available, use AES encryption.
		if ( function_exists( 'openssl_encrypt' ) ) {
			$method = 'aes-256-cbc';
			$iv_len = openssl_cipher_iv_length( $method );
			$iv     = openssl_random_pseudo_bytes( $iv_len );
			$raw    = openssl_encrypt( $value, $method, substr( hash( 'sha256', $key ), 0, 32 ), 0, $iv );
			return base64_encode( $iv . $raw );
		}

		// Fallback: simple XOR base64 (not highly secure but obfuscates).
		$result = '';
		for ( $i = 0; $i < strlen( $value ); $i++ ) {
			$char    = substr( $value, $i, 1 );
			$keychar = substr( $key, ( $i % strlen( $key ) ) - 1, 1 );
			$char    = chr( ord( $char ) ^ ord( $keychar ) );
			$result .= $char;
		}
		return base64_encode( $result );
	}

	/**
	 * Simple decryption for passwords.
	 *
	 * @param string $value Encrypted base64 value.
	 * @return string Decrypted value.
	 */
	private static function decrypt( $value ) {
		if ( empty( $value ) ) {
			return '';
		}

		$key = defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : 'mail-inspector-default-salt';
		$raw_data = base64_decode( $value );

		if ( false === $raw_data ) {
			return '';
		}

		// Check if it was encrypted with OpenSSL.
		if ( function_exists( 'openssl_decrypt' ) ) {
			$method = 'aes-256-cbc';
			$iv_len = openssl_cipher_iv_length( $method );
			if ( strlen( $raw_data ) > $iv_len ) {
				$iv  = substr( $raw_data, 0, $iv_len );
				$raw = substr( $raw_data, $iv_len );
				$decrypted = openssl_decrypt( $raw, $method, substr( hash( 'sha256', $key ), 0, 32 ), 0, $iv );
				if ( false !== $decrypted ) {
					return $decrypted;
				}
			}
		}

		// Fallback XOR decrypt.
		$result = '';
		for ( $i = 0; $i < strlen( $raw_data ); $i++ ) {
			$char    = substr( $raw_data, $i, 1 );
			$keychar = substr( $key, ( $i % strlen( $key ) ) - 1, 1 );
			$char    = chr( ord( $char ) ^ ord( $keychar ) );
			$result .= $char;
		}
		return $result;
	}
}
