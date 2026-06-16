<?php
/**
 * Test Tools Template
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php \MailInspector\Admin\AdminController::render_sidebar( 'mail-inspector-test' ); ?>
<div class="wrap mi-wrap">

	<!-- Custom Navigation Tabs -->
	<div class="mi-nav-tabs">
		<div class="mi-nav-tab active" data-tab="mi-tab-conn-test"><?php esc_html_e( 'SMTP Connection Tester', 'mail-inspector' ); ?></div>
		<div class="mi-nav-tab" data-tab="mi-tab-send-test"><?php esc_html_e( 'Send Test Email', 'mail-inspector' ); ?></div>
	</div>

	<!-- Tab 1: SMTP Connection Tester -->
	<div id="mi-tab-conn-test" class="mi-tab-content active">
		<h3><?php esc_html_e( 'SMTP Connection Diagnostics', 'mail-inspector' ); ?></h3>
		<p class="description" style="margin-bottom:20px;">
			<?php esc_html_e( 'Perform real-time step-by-step diagnostic checks to confirm server routing and socket status without sending an email.', 'mail-inspector' ); ?>
		</p>

		<!-- Steps Box -->
		<div class="mi-test-steps">
			<!-- Step 1: DNS -->
			<div class="mi-test-step-item" id="mi-step-dns" data-pending-desc="<?php esc_attr_e( 'Check if the SMTP server domain resolves to an IP address.', 'mail-inspector' ); ?>">
				<div class="mi-step-icon pending">•</div>
				<div class="mi-step-name"><?php esc_html_e( 'DNS Resolution', 'mail-inspector' ); ?></div>
				<div class="mi-step-desc"><?php esc_html_e( 'Check if the SMTP server domain resolves to an IP address.', 'mail-inspector' ); ?></div>
				<div class="mi-step-time"></div>
			</div>

			<!-- Step 2: Socket -->
			<div class="mi-test-step-item" id="mi-step-socket" data-pending-desc="<?php esc_attr_e( 'Open TCP socket stream to verify if target port is reachable.', 'mail-inspector' ); ?>">
				<div class="mi-step-icon pending">•</div>
				<div class="mi-step-name"><?php esc_html_e( 'Port Connectivity', 'mail-inspector' ); ?></div>
				<div class="mi-step-desc"><?php esc_html_e( 'Open TCP socket stream to verify if target port is reachable.', 'mail-inspector' ); ?></div>
				<div class="mi-step-time"></div>
			</div>

			<!-- Step 3: TLS -->
			<div class="mi-test-step-item" id="mi-step-tls" data-pending-desc="<?php esc_attr_e( 'Negotiate cryptographic SSL/TLS handshake for encryption.', 'mail-inspector' ); ?>">
				<div class="mi-step-icon pending">•</div>
				<div class="mi-step-name"><?php esc_html_e( 'TLS Negotiation', 'mail-inspector' ); ?></div>
				<div class="mi-step-desc"><?php esc_html_e( 'Negotiate cryptographic SSL/TLS handshake for encryption.', 'mail-inspector' ); ?></div>
				<div class="mi-step-time"></div>
			</div>

			<!-- Step 4: EHLO -->
			<div class="mi-test-step-item" id="mi-step-ehlo" data-pending-desc="<?php esc_attr_e( 'Initiate EHLO protocol handshake command exchange.', 'mail-inspector' ); ?>">
				<div class="mi-step-icon pending">•</div>
				<div class="mi-step-name"><?php esc_html_e( 'SMTP Handshake', 'mail-inspector' ); ?></div>
				<div class="mi-step-desc"><?php esc_html_e( 'Initiate EHLO protocol handshake command exchange.', 'mail-inspector' ); ?></div>
				<div class="mi-step-time"></div>
			</div>

			<!-- Step 5: AUTH -->
			<div class="mi-test-step-item" id="mi-step-auth" data-pending-desc="<?php esc_attr_e( 'Validate SMTP login credentials with the mail server.', 'mail-inspector' ); ?>">
				<div class="mi-step-icon pending">•</div>
				<div class="mi-step-name"><?php esc_html_e( 'Authentication', 'mail-inspector' ); ?></div>
				<div class="mi-step-desc"><?php esc_html_e( 'Validate SMTP login credentials with the mail server.', 'mail-inspector' ); ?></div>
				<div class="mi-step-time"></div>
			</div>
		</div>

		<button id="mi-run-tester-btn" class="mi-btn">
			<span class="mi-spinner"></span>
			<?php esc_html_e( 'Run Connection Diagnostics', 'mail-inspector' ); ?>
		</button>

		<!-- Debug logs display console -->
		<pre id="mi-test-debug-console" class="mi-debug-console" style="display:none;"></pre>
	</div>

	<!-- Tab 2: Send Test Email -->
	<div id="mi-tab-send-test" class="mi-tab-content">
		<h3><?php esc_html_e( 'Send a Test Email', 'mail-inspector' ); ?></h3>
		<p class="description" style="margin-bottom:20px;">
			<?php esc_html_e( 'Dispatches a diagnostic message to verify receipt and capture live SMTP transaction logs.', 'mail-inspector' ); ?>
		</p>

		<form id="mi-send-test-form" class="mi-settings-form">
			<div class="mi-form-group">
				<label for="to_email"><?php esc_html_e( 'Recipient Email Address', 'mail-inspector' ); ?></label>
				<div class="field">
					<input type="text" id="to_email" name="to_email" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" style="max-width:350px;" required>
					<p class="desc"><?php esc_html_e( 'Enter the address to receive the test email.', 'mail-inspector' ); ?></p>
				</div>
			</div>

			<div style="margin-top:20px;">
				<button type="submit" class="mi-btn">
					<span class="mi-spinner"></span>
					<?php esc_html_e( 'Send Test Email', 'mail-inspector' ); ?>
				</button>
			</div>
		</form>

		<!-- Debug logs display console -->
		<pre id="mi-test-email-console" class="mi-debug-console" style="display:none;"></pre>
	</div>
</div>
<?php \MailInspector\Admin\AdminController::render_sidebar_footer(); ?>
