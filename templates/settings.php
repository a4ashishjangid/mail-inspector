<?php
/**
 * Settings Preset Template
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php \MailInspector\Admin\AdminController::render_sidebar( 'mail-inspector-settings' ); ?>
<div class="wrap mi-wrap">

	<!-- Custom Navigation Tabs -->
	<div class="mi-nav-tabs">
		<div class="mi-nav-tab active" data-tab="mi-tab-mailer"><?php esc_html_e( 'Mailer Configuration', 'mail-inspector' ); ?></div>
		<div class="mi-nav-tab" data-tab="mi-tab-general"><?php esc_html_e( 'General Settings', 'mail-inspector' ); ?></div>
	</div>

	<!-- Settings Form -->
	<form id="mi-settings-form" class="mi-settings-form">
		
		<!-- Tab 1: Mailer Presets -->
		<div id="mi-tab-mailer" class="mi-tab-content active">
			<h3><?php esc_html_e( 'Select Mailer Preset', 'mail-inspector' ); ?></h3>
			<p class="description" style="margin-bottom: 20px;">
				<?php esc_html_e( 'Choose a mailer preset to route your WordPress outgoing emails.', 'mail-inspector' ); ?>
			</p>

			<!-- Mailer cards selection -->
			<div class="mi-mailer-preset-selector">
				<div class="mi-mailer-option <?php echo 'php' === $settings['mailer'] ? 'active' : ''; ?>">
					<input type="radio" name="settings[mailer]" value="php" <?php checked( $settings['mailer'], 'php' ); ?>>
					<span class="dashicons dashicons-wordpress" style="font-size:32px; width:32px; height:32px; color:#21759b;"></span>
					<span class="mi-mailer-option-name"><?php esc_html_e( 'PHP Mail', 'mail-inspector' ); ?></span>
				</div>

				<div class="mi-mailer-option <?php echo 'smtp' === $settings['mailer'] ? 'active' : ''; ?>">
					<input type="radio" name="settings[mailer]" value="smtp" <?php checked( $settings['mailer'], 'smtp' ); ?>>
					<span class="dashicons dashicons-admin-settings" style="font-size:32px; width:32px; height:32px; color:#475569;"></span>
					<span class="mi-mailer-option-name"><?php esc_html_e( 'Custom SMTP', 'mail-inspector' ); ?></span>
				</div>

				<div class="mi-mailer-option <?php echo 'gmail' === $settings['mailer'] ? 'active' : ''; ?>">
					<input type="radio" name="settings[mailer]" value="gmail" <?php checked( $settings['mailer'], 'gmail' ); ?>>
					<span class="dashicons dashicons-google" style="font-size:32px; width:32px; height:32px; color:#ea4335;"></span>
					<span class="mi-mailer-option-name"><?php esc_html_e( 'Gmail SMTP', 'mail-inspector' ); ?></span>
				</div>

				<div class="mi-mailer-option <?php echo 'brevo' === $settings['mailer'] ? 'active' : ''; ?>">
					<input type="radio" name="settings[mailer]" value="brevo" <?php checked( $settings['mailer'], 'brevo' ); ?>>
					<span class="dashicons dashicons-email-alt" style="font-size:32px; width:32px; height:32px; color:#00b2e3;"></span>
					<span class="mi-mailer-option-name"><?php esc_html_e( 'Brevo SMTP', 'mail-inspector' ); ?></span>
				</div>

				<div class="mi-mailer-option <?php echo 'ses' === $settings['mailer'] ? 'active' : ''; ?>">
					<input type="radio" name="settings[mailer]" value="ses" <?php checked( $settings['mailer'], 'ses' ); ?>>
					<span class="dashicons dashicons-cloud" style="font-size:32px; width:32px; height:32px; color:#ff9900;"></span>
					<span class="mi-mailer-option-name"><?php esc_html_e( 'Amazon SES', 'mail-inspector' ); ?></span>
				</div>
			</div>

			<!-- Dynamic Presets Fields -->
			
			<!-- PHP Mail (Default) -->
			<div id="mi-mailer-fields-php" class="mi-mailer-fields" style="display:none;">
				<div class="notice notice-info inline" style="margin-left:0; max-width:650px;">
					<p><?php esc_html_e( 'PHP Mail is the default WordPress mailer. It uses the PHP mail() function directly. Outbound emails sent this way often fail spam validation checks (SPF/DKIM/DMARC) because they lack server headers authentication.', 'mail-inspector' ); ?></p>
				</div>
			</div>

			<!-- Custom SMTP Fields -->
			<div id="mi-mailer-fields-smtp" class="mi-mailer-fields" style="display:none;">
				<div class="mi-form-group">
					<label for="smtp_host"><?php esc_html_e( 'SMTP Host', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="text" id="smtp_host" name="settings[smtp_host]" value="<?php echo esc_attr( $settings['smtp_host'] ); ?>" placeholder="smtp.example.com">
					</div>
				</div>

				<div class="mi-form-group">
					<label for="smtp_encryption"><?php esc_html_e( 'Encryption', 'mail-inspector' ); ?></label>
					<div class="field">
						<select id="smtp_encryption" name="settings[smtp_encryption]">
							<option value="none" <?php selected( $settings['smtp_encryption'], 'none' ); ?>><?php esc_html_e( 'None', 'mail-inspector' ); ?></option>
							<option value="ssl" <?php selected( $settings['smtp_encryption'], 'ssl' ); ?>><?php esc_html_e( 'SSL / Explicit TLS', 'mail-inspector' ); ?></option>
							<option value="tls" <?php selected( $settings['smtp_encryption'], 'tls' ); ?>><?php esc_html_e( 'TLS / STARTTLS', 'mail-inspector' ); ?></option>
						</select>
						<p class="desc"><?php esc_html_e( 'TLS is recommended for Port 587. SSL is recommended for Port 465.', 'mail-inspector' ); ?></p>
					</div>
				</div>

				<div class="mi-form-group">
					<label for="smtp_port"><?php esc_html_e( 'SMTP Port', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="number" id="smtp_port" name="settings[smtp_port]" value="<?php echo esc_attr( $settings['smtp_port'] ); ?>" placeholder="587" style="max-width:120px;">
					</div>
				</div>

				<div class="mi-form-group">
					<label for="smtp_auth"><?php esc_html_e( 'Authentication', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="checkbox" id="smtp_auth" name="settings[smtp_auth]" value="1" <?php checked( $settings['smtp_auth'], 1 ); ?>>
						<span class="description" style="vertical-align:middle;"><?php esc_html_e( 'Require SMTP server authentication login.', 'mail-inspector' ); ?></span>
					</div>
				</div>

				<div class="mi-form-group">
					<label for="smtp_username"><?php esc_html_e( 'SMTP Username', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="text" id="smtp_username" name="settings[smtp_username]" value="<?php echo esc_attr( $settings['smtp_username'] ); ?>">
					</div>
				</div>

				<div class="mi-form-group">
					<label for="smtp_password"><?php esc_html_e( 'SMTP Password', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="password" id="smtp_password" name="settings[smtp_password]" value="" placeholder="••••••••••••">
						<p class="desc"><?php esc_html_e( 'Leave blank to keep current password.', 'mail-inspector' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Gmail SMTP Fields -->
			<div id="mi-mailer-fields-gmail" class="mi-mailer-fields" style="display:none;">
				<div class="notice notice-warning inline" style="margin-left:0; max-width:650px; margin-bottom:16px;">
					<p><?php esc_html_e( 'To connect using Gmail, you must use a Gmail App Password. Standard Google account passwords are blocked by Google for external app authentication.', 'mail-inspector' ); ?></p>
				</div>
				<div class="mi-form-group">
					<label for="gmail_username"><?php esc_html_e( 'Gmail Email Address', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="text" id="gmail_username" name="settings[gmail_username]" value="<?php echo esc_attr( $settings['gmail_username'] ); ?>" placeholder="yourname@gmail.com">
					</div>
				</div>
				<div class="mi-form-group">
					<label for="gmail_password"><?php esc_html_e( 'Gmail App Password', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="password" id="gmail_password" name="settings[gmail_password]" value="" placeholder="•••• •••• •••• ••••">
						<p class="desc"><?php esc_html_e( 'Generate this in Google Account > Security > App passwords. Enter the 16-character code. Leave blank to keep current.', 'mail-inspector' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Brevo SMTP Fields -->
			<div id="mi-mailer-fields-brevo" class="mi-mailer-fields" style="display:none;">
				<div class="mi-form-group">
					<label><?php esc_html_e( 'SMTP Host', 'mail-inspector' ); ?></label>
					<div class="field">
						<strong>smtp-relay.brevo.com</strong>
					</div>
				</div>

				<div class="mi-form-group">
					<label for="brevo_encryption"><?php esc_html_e( 'Encryption', 'mail-inspector' ); ?></label>
					<div class="field">
						<select id="brevo_encryption" name="settings[brevo_encryption]">
							<option value="none" <?php selected( $settings['brevo_encryption'], 'none' ); ?>><?php esc_html_e( 'None', 'mail-inspector' ); ?></option>
							<option value="ssl" <?php selected( $settings['brevo_encryption'], 'ssl' ); ?>><?php esc_html_e( 'SSL / Explicit TLS', 'mail-inspector' ); ?></option>
							<option value="tls" <?php selected( $settings['brevo_encryption'], 'tls' ); ?>><?php esc_html_e( 'TLS / STARTTLS', 'mail-inspector' ); ?></option>
						</select>
					</div>
				</div>

				<div class="mi-form-group">
					<label for="brevo_port"><?php esc_html_e( 'SMTP Port', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="number" id="brevo_port" name="settings[brevo_port]" value="<?php echo esc_attr( $settings['brevo_port'] ); ?>" placeholder="587" style="max-width:120px;">
					</div>
				</div>

				<div class="mi-form-group">
					<label for="brevo_username"><?php esc_html_e( 'SMTP Username (Login email)', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="text" id="brevo_username" name="settings[brevo_username]" value="<?php echo esc_attr( $settings['brevo_username'] ); ?>" placeholder="name@domain.com">
					</div>
				</div>

				<div class="mi-form-group">
					<label for="brevo_password"><?php esc_html_e( 'SMTP Master Password', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="password" id="brevo_password" name="settings[brevo_password]" value="" placeholder="••••••••••••">
						<p class="desc"><?php esc_html_e( 'Your Brevo SMTP Relay key. Generated under SMTP & API in your Brevo Console. Leave blank to keep current.', 'mail-inspector' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Amazon SES Fields -->
			<div id="mi-mailer-fields-ses" class="mi-mailer-fields" style="display:none;">
				<div class="mi-form-group">
					<label for="ses_host"><?php esc_html_e( 'SES SMTP Host', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="text" id="ses_host" name="settings[ses_host]" value="<?php echo esc_attr( $settings['ses_host'] ); ?>" placeholder="email-smtp.us-east-1.amazonaws.com">
						<p class="desc"><?php esc_html_e( 'E.g. email-smtp.us-east-1.amazonaws.com based on your SES account region.', 'mail-inspector' ); ?></p>
					</div>
				</div>

				<div class="mi-form-group">
					<label><?php esc_html_e( 'Encryption & Port', 'mail-inspector' ); ?></label>
					<div class="field">
						<strong>TLS / Port 587 (Standard)</strong>
					</div>
				</div>

				<div class="mi-form-group">
					<label for="ses_username"><?php esc_html_e( 'SES SMTP Username', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="text" id="ses_username" name="settings[ses_username]" value="<?php echo esc_attr( $settings['ses_username'] ); ?>" placeholder="AKIAIOSFODNN7EXAMPLE">
					</div>
				</div>

				<div class="mi-form-group">
					<label for="ses_password"><?php esc_html_e( 'SES SMTP Password', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="password" id="ses_password" name="settings[ses_password]" value="" placeholder="••••••••••••">
						<p class="desc"><?php esc_html_e( 'Your AWS IAM SMTP password generated specifically for SES SMTP relay. Leave blank to keep current.', 'mail-inspector' ); ?></p>
					</div>
				</div>
			</div>
		</div>

		<!-- Tab 2: General & Privacy -->
		<div id="mi-tab-general" class="mi-tab-content">
			<h3><?php esc_html_e( 'General & Deliverability Options', 'mail-inspector' ); ?></h3>

			<div class="mi-form-group">
				<label for="from_email"><?php esc_html_e( 'Force From Email Address', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="text" id="from_email" name="settings[from_email]" value="<?php echo esc_attr( $settings['from_email'] ); ?>" placeholder="sender@yourdomain.com">
					<p class="desc"><?php esc_html_e( 'Overrides default WP core from addresses to ensure alignment with authenticated domains.', 'mail-inspector' ); ?></p>
				</div>
			</div>

			<div class="mi-form-group">
				<label for="from_name"><?php esc_html_e( 'Force From Name', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="text" id="from_name" name="settings[from_name]" value="<?php echo esc_attr( $settings['from_name'] ); ?>" placeholder="My Website">
				</div>
			</div>

			<div class="mi-form-group">
				<label for="force_from"><?php esc_html_e( 'Force Email Overwrite', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="checkbox" id="force_from" name="settings[force_from]" value="1" <?php checked( $settings['force_from'], 1 ); ?>>
					<span class="description" style="vertical-align:middle;"><?php esc_html_e( 'Force this From email/name configuration globally, overriding other plugin header settings.', 'mail-inspector' ); ?></span>
				</div>
			</div>

			<div class="mi-form-group">
				<label for="max_retries"><?php esc_html_e( 'Maximum Queue Retries', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="number" id="max_retries" name="settings[max_retries]" value="<?php echo esc_attr( $settings['max_retries'] ); ?>" style="max-width:80px;" min="0" max="10">
					<p class="desc"><?php esc_html_e( 'Number of times a failed email is retried via WP Cron before marking it as exhausted (0 to disable).', 'mail-inspector' ); ?></p>
				</div>
			</div>

			<div class="mi-form-group">
				<label for="log_retention_days"><?php esc_html_e( 'Log Retention Duration', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="number" id="log_retention_days" name="settings[log_retention_days]" value="<?php echo esc_attr( $settings['log_retention_days'] ); ?>" style="max-width:80px;" min="1">
					<span class="description"><?php esc_html_e( 'days', 'mail-inspector' ); ?></span>
					<p class="desc"><?php esc_html_e( 'Logs older than this threshold will be automatically purged during cleanup cron cycles.', 'mail-inspector' ); ?></p>
				</div>
			</div>

			<div class="mi-form-group">
				<label for="log_email_body"><?php esc_html_e( 'Log Email Message Body', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="checkbox" id="log_email_body" name="settings[log_email_body]" value="1" <?php checked( $settings['log_email_body'], 1 ); ?>>
					<span class="description" style="vertical-align:middle;"><?php esc_html_e( 'Save the full body text in the database logs (uncheck to protect recipient privacy).', 'mail-inspector' ); ?></span>
				</div>
			</div>

			<hr style="border: 0; border-top: 1px solid #30363d; margin: 30px 0;">

			<h3><?php esc_html_e( 'Scheduled Deliverability Digest Reports', 'mail-inspector' ); ?></h3>
			<p class="description" style="margin-bottom: 20px;">
				<?php esc_html_e( 'Receive periodic HTML summary reports showing overall email delivery statistics, health audit checks, and recent fail logs.', 'mail-inspector' ); ?>
			</p>

			<div class="mi-form-group">
				<label for="report_enabled"><?php esc_html_e( 'Enable Scheduled Reports', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="checkbox" id="report_enabled" name="settings[report_enabled]" value="1" <?php checked( $settings['report_enabled'], 1 ); ?>>
					<span class="description" style="vertical-align:middle;"><?php esc_html_e( 'Send deliverability summary reports periodically.', 'mail-inspector' ); ?></span>
				</div>
			</div>

			<div id="mi-report-sub-settings" style="<?php echo empty( $settings['report_enabled'] ) ? 'display: none;' : ''; ?>">
				<div class="mi-form-group">
					<label for="report_frequency"><?php esc_html_e( 'Digest Frequency', 'mail-inspector' ); ?></label>
					<div class="field">
						<select id="report_frequency" name="settings[report_frequency]">
							<option value="daily" <?php selected( $settings['report_frequency'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'mail-inspector' ); ?></option>
							<option value="weekly" <?php selected( $settings['report_frequency'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'mail-inspector' ); ?></option>
							<option value="monthly" <?php selected( $settings['report_frequency'], 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'mail-inspector' ); ?></option>
						</select>
					</div>
				</div>

				<div class="mi-form-group">
					<label for="report_recipients"><?php esc_html_e( 'Recipient Email Addresses', 'mail-inspector' ); ?></label>
					<div class="field">
						<input type="text" id="report_recipients" name="settings[report_recipients]" value="<?php echo esc_attr( $settings['report_recipients'] ); ?>" placeholder="admin@domain.com, alerts@domain.com" style="width: 100%; max-width: 450px;">
						<p class="desc"><?php esc_html_e( 'A comma-separated list of email addresses to receive the periodic deliverability reports. If left empty, it defaults to the site administrator email.', 'mail-inspector' ); ?></p>
					</div>
				</div>
			</div>

			<div class="mi-form-group">
				<label><?php esc_html_e( 'Manual Dispatch', 'mail-inspector' ); ?></label>
				<div class="field">
					<button type="button" id="mi-send-report-now-btn" class="mi-btn btn-secondary">
						<span class="mi-spinner"></span>
						<?php esc_html_e( 'Send Digest Report Now', 'mail-inspector' ); ?>
					</button>
					<p class="desc"><?php esc_html_e( 'Generate and send a deliverability digest immediately.', 'mail-inspector' ); ?></p>
				</div>
			</div>
		</div>

		<!-- Submit button -->
		<div style="margin-top:20px;">
			<button type="submit" class="mi-btn">
				<span class="mi-spinner"></span>
				<?php esc_html_e( 'Save Configuration Presets', 'mail-inspector' ); ?>
			</button>
		</div>
	</form>
</div>
<?php \MailInspector\Admin\AdminController::render_sidebar_footer(); ?>
