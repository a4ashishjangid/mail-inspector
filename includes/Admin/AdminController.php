<?php
namespace MailInspector\Admin;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MailInspector\Plugin;
use MailInspector\Settings;
use MailInspector\Database;
use MailInspector\ConnectionTester;
use MailInspector\HealthScanner;
use MailInspector\WoocommerceDiagnostics;
use MailInspector\RetryQueue;
use MailInspector\Mailers\SmtpMailer;
use MailInspector\Mailers\PhpMailMailer;

/**
 * AdminController Class
 *
 * Manages admin menu routing, assets, and AJAX diagnostic hooks.
 */
class AdminController {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Register menus.
		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );

		// Enqueue admin scripts.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Admin menu icon sizing fix.
		add_action( 'admin_head', array( $this, 'admin_menu_icon_css' ) );

		// Register WP Dashboard widget.
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );

		// Register AJAX endpoints.
		add_action( 'wp_ajax_mail_inspector_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_mail_inspector_send_test_email', array( $this, 'ajax_send_test_email' ) );
		add_action( 'wp_ajax_mail_inspector_get_logs', array( $this, 'ajax_get_logs' ) );
		add_action( 'wp_ajax_mail_inspector_get_log_details', array( $this, 'ajax_get_log_details' ) );
		add_action( 'wp_ajax_mail_inspector_delete_log', array( $this, 'ajax_delete_log' ) );
		add_action( 'wp_ajax_mail_inspector_clear_logs', array( $this, 'ajax_clear_logs' ) );
		add_action( 'wp_ajax_mail_inspector_retry_log', array( $this, 'ajax_retry_log' ) );
		add_action( 'wp_ajax_mail_inspector_bulk_retry', array( $this, 'ajax_bulk_retry' ) );
		add_action( 'wp_ajax_mail_inspector_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_mail_inspector_send_report_now', array( $this, 'ajax_send_report_now' ) );

		// Export CSV hook.
		add_action( 'admin_post_mail_inspector_export_csv', array( $this, 'handle_export_csv' ) );

		// Suppress admin notices on Mail Inspector screens.
		add_action( 'admin_print_styles', array( $this, 'suppress_admin_notices' ), -9999 );
		add_action( 'admin_print_scripts', array( $this, 'suppress_admin_notices' ), -9999 );
		add_action( 'in_admin_header', array( $this, 'suppress_admin_notices' ), -9999 );
	}

	/**
	 * Register admin menu screens.
	 */
	public function add_menu_pages() {
		$capability = 'manage_options';

		// Parent Menu: Dashboard.
		add_menu_page(
			__( 'Mail Inspector', 'mail-inspector' ),
			__( 'Mail Inspector', 'mail-inspector' ),
			$capability,
			'mail-inspector',
			array( $this, 'render_dashboard_page' ),
			MAIL_INSPECTOR_URL . 'assets/images/icon.png',
			65
		);

		// Submenus.
		add_submenu_page(
			'mail-inspector',
			__( 'Dashboard Overview', 'mail-inspector' ),
			__( 'Dashboard', 'mail-inspector' ),
			$capability,
			'mail-inspector',
			array( $this, 'render_dashboard_page' )
		);

		add_submenu_page(
			'mail-inspector',
			__( 'Email Logs', 'mail-inspector' ),
			__( 'Email Logs', 'mail-inspector' ),
			$capability,
			'mail-inspector-logs',
			array( $this, 'render_logs_page' )
		);

		add_submenu_page(
			'mail-inspector',
			__( 'Connection Tester', 'mail-inspector' ),
			__( 'Connection Tester', 'mail-inspector' ),
			$capability,
			'mail-inspector-test',
			array( $this, 'render_test_page' )
		);

		add_submenu_page(
			'mail-inspector',
			__( 'DNS & Health Scanner', 'mail-inspector' ),
			__( 'Health Scanner', 'mail-inspector' ),
			$capability,
			'mail-inspector-health',
			array( $this, 'render_health_page' )
		);

		add_submenu_page(
			'mail-inspector',
			__( 'Settings presets', 'mail-inspector' ),
			__( 'Settings', 'mail-inspector' ),
			$capability,
			'mail-inspector-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue stylesheet and JS only on the plugin admin screens.
	 *
	 * @param string $hook Admin hook identifier.
	 */
	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'mail-inspector' ) === false ) {
			return;
		}

		wp_enqueue_style( 'mail-inspector-admin-css', MAIL_INSPECTOR_URL . 'assets/css/admin.css', array(), MAIL_INSPECTOR_VERSION );
		wp_enqueue_script( 'mail-inspector-admin-js', MAIL_INSPECTOR_URL . 'assets/js/admin.js', array( 'jquery' ), MAIL_INSPECTOR_VERSION, true );

		wp_localize_script(
			'mail-inspector-admin-js',
			'mailInspectorData',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'mail_inspector_admin_nonce' ),
				'strings' => array(
					'confirm_clear'  => __( 'Are you sure you want to delete all logged emails? This action is permanent.', 'mail-inspector' ),
					'confirm_delete' => __( 'Delete this email log?', 'mail-inspector' ),
					'copied'         => __( 'Copied to clipboard!', 'mail-inspector' ),
				),
			)
		);
	}

	/**
	 * Suppress WordPress admin notices and update nags on Mail Inspector screens.
	 */
	public function suppress_admin_notices() {
		$screen = get_current_screen();
		if ( $screen && strpos( $screen->id, 'mail-inspector' ) !== false ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
			remove_all_actions( 'user_admin_notices' );
			remove_all_actions( 'network_admin_notices' );
			remove_action( 'admin_notices', 'update_nag', 3 );
		}
	}

	/**
	 * Renders the left sidebar navigation layout wrapper.
	 *
	 * @param string $active_page Currently active page slug.
	 */
	public static function render_sidebar( $active_page ) {
		$pages = array(
			'mail-inspector'          => array( 'label' => __( 'Dashboard', 'mail-inspector' ), 'icon' => 'dashboard' ),
			'mail-inspector-logs'     => array( 'label' => __( 'Email Logs', 'mail-inspector' ), 'icon' => 'list-view' ),
			'mail-inspector-test'     => array( 'label' => __( 'Connection Tester', 'mail-inspector' ), 'icon' => 'admin-plugins' ),
			'mail-inspector-health'   => array( 'label' => __( 'Health Scanner', 'mail-inspector' ), 'icon' => 'shield' ),
			'mail-inspector-settings' => array( 'label' => __( 'Settings', 'mail-inspector' ), 'icon' => 'admin-settings' ),
		);

		$pages = apply_filters( 'mail_inspector_sidebar_pages', $pages );

		echo '<div class="mi-layout-wrapper">';
		
		// Render Sidebar.
		echo '<div class="mi-sidebar">';
		echo '<div class="mi-sidebar-brand" style="justify-content: center; margin-bottom: 25px;">';
		$logo_url = MAIL_INSPECTOR_URL . 'assets/images/logo.png';
		echo '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr__( 'Mail Inspector', 'mail-inspector' ) . '" style="max-height: 38px; max-width: 100%; height: auto; width: auto; object-fit: contain; display: block;">';
		echo '</div>';
		
		echo '<div class="mi-sidebar-links">';
		foreach ( $pages as $slug => $data ) {
			$active_class = ( $active_page === $slug ) ? 'active' : '';
			echo sprintf(
				'<a href="%s" class="mi-sidebar-link %s"><span class="dashicons dashicons-%s"></span> %s</a>',
				esc_url( admin_url( 'admin.php?page=' . $slug ) ),
				esc_attr( $active_class ),
				esc_attr( $data['icon'] ),
				esc_html( $data['label'] )
			);
		}
		echo '</div>';
		
		echo '<div class="mi-sidebar-footer">';
		echo sprintf(
			'<a href="%s" class="mi-sidebar-exit">%s &rarr;</a>',
			esc_url( admin_url( 'index.php' ) ),
			esc_html__( 'Exit to WordPress', 'mail-inspector' )
		);
		echo '</div>';
		echo '</div>'; // .mi-sidebar
		
		// Open Content Area.
		echo '<div class="mi-content-area">';
	}

	/**
	 * Closes the left sidebar navigation layout wrapper.
	 */
	public static function render_sidebar_footer() {
		echo '</div>'; // .mi-content-area
		echo '</div>'; // .mi-layout-wrapper
	}

	public function render_dashboard_page() {
		$db            = Plugin::get_instance()->get_database();
		$stats         = $db->get_stats();
		$scanner       = new HealthScanner();
		$scan          = $scanner->scan();
		$logs          = $db->get_logs( array( 'limit' => 5 ) );
		$active_mailer = Settings::get( 'mailer', 'php' );

		include MAIL_INSPECTOR_DIR . 'templates/dashboard.php';
	}

	public function render_logs_page() {
		$db       = Plugin::get_instance()->get_database();
		$limit    = isset( $_GET['limit'] ) ? max( 10, min( 500, (int) $_GET['limit'] ) ) : 20;
		$page     = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$offset   = ( $page - 1 ) * $limit;
		
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
		$status   = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
		$mailer   = isset( $_GET['mailer'] ) ? sanitize_text_field( $_GET['mailer'] ) : '';

		$filter_args = array(
			'limit'  => $limit,
			'offset' => $offset,
			'search' => $search,
			'status' => $status,
			'mailer' => $mailer,
		);

		$logs       = $db->get_logs( $filter_args );
		$total_logs = $db->get_logs_count( $filter_args );
		$total_pages = ceil( $total_logs / $limit );

		include MAIL_INSPECTOR_DIR . 'templates/logs.php';
	}

	public function render_test_page() {
		include MAIL_INSPECTOR_DIR . 'templates/test-email.php';
	}

	public function render_health_page() {
		$scanner = new HealthScanner();
		$scan    = $scanner->scan();
		$wc      = WoocommerceDiagnostics::get_diagnostics();

		include MAIL_INSPECTOR_DIR . 'templates/health-scanner.php';
	}

	public function render_settings_page() {
		$settings = Settings::get_all();
		include MAIL_INSPECTOR_DIR . 'templates/settings.php';
	}

	// ----------------------------------------------------
	// AJAX HANDLERS
	// ----------------------------------------------------
	private function verify_security() {
		check_ajax_referer( 'mail_inspector_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access Denied.', 'mail-inspector' ) ) );
		}
	}

	public function ajax_test_connection() {
		$this->verify_security();

		$tester = new ConnectionTester();
		$result = $tester->run_test();

		wp_send_json_success( $result );
	}

	public function ajax_send_test_email() {
		$this->verify_security();

		$to_email = isset( $_POST['to_email'] ) ? sanitize_email( $_POST['to_email'] ) : '';

		if ( ! is_email( $to_email ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid recipient email address.', 'mail-inspector' ) ) );
		}

		$settings = Settings::get_all();
		$active_mailer = $settings['mailer'];

		$start_time = microtime( true );

		// Use PhpMailMailer or SmtpMailer depending on config.
		if ( 'php' === $active_mailer ) {
			$mailer = new PhpMailMailer();
		} else {
			$mailer = new SmtpMailer();
		}

		$site_name = get_bloginfo( 'name' );
		$site_url  = home_url();
		$dashboard_url = admin_url( 'admin.php?page=mail-inspector' );
		$timestamp = current_time( 'Y-m-d H:i:s' );
		$logo_url  = MAIL_INSPECTOR_URL . 'assets/images/logo.png';
		$mailer_name = 'Custom SMTP';
		if ( 'php' === $active_mailer ) {
			$mailer_name = 'PHP Mail (Default)';
		} elseif ( 'gmail' === $active_mailer ) {
			$mailer_name = 'Gmail SMTP';
		} elseif ( 'brevo' === $active_mailer ) {
			$mailer_name = 'Brevo SMTP';
		} elseif ( 'ses' === $active_mailer ) {
			$mailer_name = 'Amazon SES';
		}

		$html_message = '<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>' . esc_html__( 'Mail Inspector Test Email', 'mail-inspector' ) . '</title>
	<style>
		body {
			background-color: #0d1117;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
			margin: 0;
			padding: 0;
			-webkit-font-smoothing: antialiased;
		}
		.email-container {
			max-width: 600px;
			margin: 40px auto;
			background-color: #161b22;
			border: 1px solid #30363d;
			border-radius: 12px;
			overflow: hidden;
			box-shadow: 0 8px 24px rgba(0,0,0,0.4);
		}
		.header {
			background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
			padding: 30px;
			text-align: center;
			border-bottom: 1px solid #30363d;
		}
		.header h1 {
			margin: 0;
			color: #ffffff;
			font-size: 24px;
			font-weight: 700;
			letter-spacing: -0.5px;
		}
		.header p {
			margin: 5px 0 0 0;
			color: #e0e7ff;
			font-size: 14px;
		}
		.content {
			padding: 30px;
			color: #c9d1d9;
			line-height: 1.6;
		}
		.success-badge {
			display: inline-block;
			background-color: rgba(16, 185, 129, 0.15);
			color: #10b981;
			border: 1px solid rgba(16, 185, 129, 0.3);
			border-radius: 20px;
			padding: 6px 16px;
			font-size: 14px;
			font-weight: 600;
			margin-bottom: 20px;
			text-align: center;
		}
		.details-table {
			width: 100%;
			border-collapse: collapse;
			margin: 20px 0;
			background-color: #0d1117;
			border-radius: 8px;
			overflow: hidden;
			border: 1px solid #30363d;
		}
		.details-table td {
			padding: 12px 16px;
			font-size: 14px;
			border-bottom: 1px solid #21262d;
		}
		.details-table td.label {
			color: #8b949e;
			font-weight: 600;
			width: 35%;
		}
		.details-table td.value {
			color: #f0f6fc;
			font-weight: 500;
		}
		.footer {
			background-color: #0d1117;
			padding: 20px;
			text-align: center;
			border-top: 1px solid #21262d;
			font-size: 12px;
			color: #8b949e;
		}
		.footer a {
			color: #58a6ff;
			text-decoration: none;
		}
		.button {
			display: inline-block;
			background-color: #238636;
			color: #ffffff !important;
			padding: 12px 24px;
			font-size: 14px;
			font-weight: 600;
			border-radius: 6px;
			text-decoration: none;
			margin-top: 15px;
		}
	</style>
</head>
<body>
	<div class="email-container">
		<div class="header">
			<img src="' . esc_url( $logo_url ) . '" alt="Mail Inspector Logo" style="max-height: 48px; width: auto; margin-bottom: 12px; display: inline-block; vertical-align: middle;">
			<h1>Mail Inspector</h1>
			<p>' . esc_html__( 'Diagnostic Test Email', 'mail-inspector' ) . '</p>
		</div>
		<div class="content" style="text-align: center;">
			<span class="success-badge">' . esc_html__( '✓ Outgoing Mail Connection Working', 'mail-inspector' ) . '</span>
			
			<p style="font-size: 16px; margin-top: 0; text-align: left;">
				' . esc_html__( 'Hello,', 'mail-inspector' ) . '
			</p>
			<p style="font-size: 15px; text-align: left; color: #c9d1d9;">
				' . esc_html__( 'This email is a diagnostic test automatically dispatched by the Mail Inspector plugin. If you are reading this in your inbox, it confirms that your WordPress email subsystem is properly configured and successfully transmitting outbound messages.', 'mail-inspector' ) . '
			</p>

			<table class="details-table" style="text-align: left;">
				<tr>
					<td class="label">' . esc_html__( 'Sender Site', 'mail-inspector' ) . '</td>
					<td class="value">' . esc_html( $site_name ) . '</td>
				</tr>
				<tr>
					<td class="label">' . esc_html__( 'Site URL', 'mail-inspector' ) . '</td>
					<td class="value"><a href="' . esc_url( $site_url ) . '" style="color: #58a6ff; text-decoration: none;">' . esc_html( $site_url ) . '</a></td>
				</tr>
				<tr>
					<td class="label">' . esc_html__( 'Active Mailer', 'mail-inspector' ) . '</td>
					<td class="value">' . esc_html( $mailer_name ) . '</td>
				</tr>
				<tr>
					<td class="label">' . esc_html__( 'Timestamp', 'mail-inspector' ) . '</td>
					<td class="value">' . esc_html( $timestamp ) . '</td>
				</tr>
			</table>

			<a href="' . esc_url( $dashboard_url ) . '" class="button">' . esc_html__( 'Go to Mail Inspector Dashboard', 'mail-inspector' ) . '</a>
		</div>
		<div class="footer">
			<p>' . sprintf( esc_html__( 'Sent from %s.', 'mail-inspector' ), esc_html( $site_name ) ) . ' Powered by <a href="https://wordpress.org/plugins/mail-inspector/">Mail Inspector</a>.</p>
		</div>
	</div>
</body>
</html>';

		$args = array(
			'to'          => $to_email,
			'subject'     => __( 'Mail Inspector Test Email', 'mail-inspector' ),
			'message'     => $html_message,
			'headers'     => array( 'Content-Type: text/html; charset=UTF-8' ),
			'attachments' => array(),
		);

		// Source Detection will naturally trace this test send.
		$success = $mailer->send( $args );
		$duration = round( microtime( true ) - $start_time, 4 );

		wp_send_json_success(
			array(
				'success'   => $success,
				'error'     => $mailer->get_error(),
				'debug_log' => $mailer->get_debug_log(),
				'duration'  => $duration,
				'mailer'    => strtoupper( $active_mailer ),
			)
		);
	}

	public function ajax_get_log_details() {
		$this->verify_security();

		$log_id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$db     = Plugin::get_instance()->get_database();
		$log    = $db->get_log( $log_id );

		if ( ! $log ) {
			wp_send_json_error( array( 'message' => __( 'Log entry not found.', 'mail-inspector' ) ) );
		}

		// Parse raw data.
		$raw_data = json_decode( $log->raw_data, true );
		$body     = isset( $raw_data['message'] ) ? $raw_data['message'] : '';
		$headers  = isset( $raw_data['headers'] ) ? $raw_data['headers'] : '';
		$attachments = isset( $raw_data['attachments'] ) ? (array) $raw_data['attachments'] : array();

		// Run Failure Analysis if status is failed.
		$analysis = array( 'cause' => '', 'suggestion' => '' );
		if ( 'failed' === $log->status ) {
			$analysis = \MailInspector\FailureAnalyzer::analyze( $log->response );
		}

		wp_send_json_success(
			array(
				'id'             => $log->id,
				'created_at'     => $log->created_at,
				'recipient'      => esc_html( $log->recipient ),
				'subject'        => esc_html( $log->subject ),
				'status'         => $log->status,
				'mailer'         => strtoupper( $log->mailer ),
				'execution_time' => $log->execution_time,
				'source'         => esc_html( $log->source ),
				'retry_count'    => $log->retry_count,
				'retry_status'   => $log->retry_status,
				'next_retry_at'  => $log->next_retry_at,
				'response'       => esc_html( $log->response ),
				'headers'        => esc_html( is_array( $headers ) ? implode( "\n", $headers ) : $headers ),
				'body'           => $body,
				'attachments'    => array_map( 'basename', $attachments ),
				'cause'          => esc_html( $analysis['cause'] ),
				'suggestion'     => esc_html( $analysis['suggestion'] ),
			)
		);
	}

	public function ajax_get_logs() {
		$this->verify_security();

		$limit  = isset( $_POST['limit'] ) ? max( 10, min( 500, (int) $_POST['limit'] ) ) : 20;
		$page   = isset( $_POST['paged'] ) ? max( 1, (int) $_POST['paged'] ) : 1;
		$offset = ( $page - 1 ) * $limit;
		
		$search = isset( $_POST['s'] ) ? sanitize_text_field( $_POST['s'] ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';
		$mailer = isset( $_POST['mailer'] ) ? sanitize_text_field( $_POST['mailer'] ) : '';

		$filter_args = array(
			'limit'  => $limit,
			'offset' => $offset,
			'search' => $search,
			'status' => $status,
			'mailer' => $mailer,
		);

		$db         = Plugin::get_instance()->get_database();
		$logs       = $db->get_logs( $filter_args );
		$total_logs = $db->get_logs_count( $filter_args );
		$total_pages = ceil( $total_logs / $limit );

		// Capture Table Body HTML
		ob_start();
		if ( empty( $logs ) ) {
			?>
			<tr>
				<td colspan="8" style="text-align:center; padding:40px 0; color:var(--mi-text-muted);">
					<?php esc_html_e( 'No email records match the selected filters.', 'mail-inspector' ); ?>
				</td>
			</tr>
			<?php
		} else {
			foreach ( $logs as $log ) {
				?>
				<tr>
					<td style="text-align:center; font-family:monospace;"><?php echo esc_html( $log->id ); ?></td>
					<td><?php echo esc_html( $log->created_at ); ?></td>
					<td>
						<span style="font-family:monospace;"><?php echo esc_html( $log->recipient ); ?></span>
					</td>
					<td>
						<strong><?php echo esc_html( $log->subject ); ?></strong>
					</td>
					<td>
						<span class="mi-badge badge-info" style="font-size:10px;"><?php echo esc_html( $log->source ); ?></span>
					</td>
					<td>
						<span style="font-size:11px; font-weight:600; color:var(--mi-text-muted) !important;"><?php echo esc_html( strtoupper( $log->mailer ) ); ?></span>
					</td>
					<td>
						<span class="mi-badge badge-<?php echo 'success' === $log->status ? 'success' : 'critical'; ?>">
							<?php echo esc_html( strtoupper( $log->status ) ); ?>
						</span>
						<?php if ( 'queued' === $log->retry_status ) : ?>
							<span class="dashicons dashicons-backup" style="font-size:14px; width:14px; height:14px; color:var(--mi-warning); vertical-align:middle;" title="<?php esc_attr_e( 'Queued for automatic retry', 'mail-inspector' ); ?>"></span>
						<?php endif; ?>
					</td>
					<td>
						<a class="mi-action-link view" data-id="<?php echo esc_attr( $log->id ); ?>"><?php esc_html_e( 'Inspect', 'mail-inspector' ); ?></a>
						
						<?php if ( 'failed' === $log->status ) : ?>
							<a class="mi-action-link retry" data-id="<?php echo esc_attr( $log->id ); ?>"><?php esc_html_e( 'Retry', 'mail-inspector' ); ?></a>
						<?php endif; ?>

						<a class="mi-action-link delete" data-id="<?php echo esc_attr( $log->id ); ?>"><?php esc_html_e( 'Delete', 'mail-inspector' ); ?></a>
					</td>
				</tr>
				<?php
			}
		}
		$html = ob_get_clean();

		// Count indicator text
		$total_text = sprintf( _n( '%d Logged Email', '%d Logged Emails', $total_logs, 'mail-inspector' ), $total_logs );

		// Capture Pagination HTML
		ob_start();
		?>
		<span class="displaying-num" style="margin-right:10px; color:var(--mi-text-muted); font-size:11px;">
			<?php echo sprintf( __( 'Page %1$d of %2$d', 'mail-inspector' ), $page, max( 1, $total_pages ) ); ?>
		</span>
		<?php if ( $total_pages > 1 ) : ?>
			<span class="pagination-links" style="display:inline-flex; gap:4px;">
				<button type="button" class="prev-page mi-btn btn-secondary" data-page="<?php echo $page - 1; ?>" style="padding: 4px 10px; font-size: 11px; text-decoration: none; display:inline-flex; align-items:center; height:28px; line-height:1;" <?php disabled( $page <= 1 ); ?>>&lsaquo;</button>
				<button type="button" class="next-page mi-btn btn-secondary" data-page="<?php echo $page + 1; ?>" style="padding: 4px 10px; font-size: 11px; text-decoration: none; display:inline-flex; align-items:center; height:28px; line-height:1;" <?php disabled( $page >= $total_pages ); ?>>&rsaquo;</button>
			</span>
		<?php endif; ?>
		<?php
		$pagination_html = ob_get_clean();

		wp_send_json_success(
			array(
				'html'            => $html,
				'pagination_html' => $pagination_html,
				'total_text'      => $total_text,
				'total_pages'     => $total_pages,
				'page'            => $page,
			)
		);
	}

	public function ajax_delete_log() {
		$this->verify_security();

		$log_id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$db     = Plugin::get_instance()->get_database();
		$result = $db->delete_log( $log_id );

		if ( $result ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to delete log entry.', 'mail-inspector' ) ) );
		}
	}

	public function ajax_clear_logs() {
		$this->verify_security();

		$db     = Plugin::get_instance()->get_database();
		$result = $db->clear_logs();

		if ( $result ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to clear logs.', 'mail-inspector' ) ) );
		}
	}

	public function ajax_retry_log() {
		$this->verify_security();

		$log_id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$db     = Plugin::get_instance()->get_database();
		$log    = $db->get_log( $log_id );

		if ( ! $log ) {
			wp_send_json_error( array( 'message' => __( 'Log entry not found.', 'mail-inspector' ) ) );
		}

		$queue  = Plugin::get_instance()->get_retry_queue();
		$result = $queue->resend_log_entry( $log );

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Email successfully resent.', 'mail-inspector' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Email sending failed again.', 'mail-inspector' ) ) );
		}
	}

	public function ajax_bulk_retry() {
		$this->verify_security();

		global $wpdb;
		$table_name = Database::get_table_name();
		
		// Find all queued failures.
		$queued_logs = $wpdb->get_results(
			"SELECT * FROM {$table_name} WHERE status = 'failed' AND (retry_status = 'queued' OR retry_status = 'failed')"
		);

		if ( empty( $queued_logs ) ) {
			wp_send_json_error( array( 'message' => __( 'No failed emails found in queue to retry.', 'mail-inspector' ) ) );
		}

		$queue = Plugin::get_instance()->get_retry_queue();
		$success_count = 0;

		foreach ( $queued_logs as $log ) {
			if ( $queue->resend_log_entry( $log ) ) {
				$success_count++;
			}
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					__( 'Resent %d of %d failed emails successfully.', 'mail-inspector' ),
					$success_count,
					count( $queued_logs )
				),
			)
		);
	}

	public function ajax_save_settings() {
		$this->verify_security();

		// Check and save settings.
		if ( ! isset( $_POST['settings'] ) || ! is_array( $_POST['settings'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing settings inputs.', 'mail-inspector' ) ) );
		}

		// Validate settings inputs first.
		$validation = Settings::validate( $_POST['settings'] );
		if ( is_array( $validation ) ) {
			wp_send_json_error( array( 'errors' => $validation ) );
		}

		$result = Settings::save( $_POST['settings'] );

		// Clear DNS resolver transient cache on settings save to force clean recheck.
		$site_url = site_url();
		$domain   = strtolower( wp_parse_url( $site_url, PHP_URL_HOST ) );
		$scanner  = new HealthScanner();
		$scanner->scan(); // run a scan
		\MailInspector\DnsResolver::clear_cache( $domain );

		// Reschedule reports cron based on new settings.
		\MailInspector\ReportScheduler::reschedule_report();

		wp_send_json_success( array( 'message' => __( 'Settings saved successfully.', 'mail-inspector' ) ) );
	}

	public function ajax_send_report_now() {
		$this->verify_security();

		if ( ! isset( $_POST['settings'] ) || ! is_array( $_POST['settings'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing settings inputs.', 'mail-inspector' ) ) );
		}

		$settings = $_POST['settings'];

		// If report recipients is empty, default to admin_email.
		$recipients_str = ! empty( $settings['report_recipients'] ) ? $settings['report_recipients'] : get_option( 'admin_email' );

		$emails = explode( ',', $recipients_str );
		$invalid_emails = array();
		$recipients = array();
		foreach ( $emails as $email ) {
			$email = trim( $email );
			if ( ! empty( $email ) ) {
				if ( ! is_email( $email ) ) {
					$invalid_emails[] = $email;
				} else {
					$recipients[] = sanitize_email( $email );
				}
			}
		}

		if ( ! empty( $invalid_emails ) ) {
			wp_send_json_error( array(
				'errors' => array(
					'report_recipients' => sprintf(
						/* translators: %s: invalid email list */
						__( 'The following email addresses are invalid: %s', 'mail-inspector' ),
						implode( ', ', $invalid_emails )
					)
				)
			) );
		}

		if ( empty( $recipients ) ) {
			wp_send_json_error( array( 'errors' => array( 'report_recipients' => __( 'Please specify at least one valid recipient email address.', 'mail-inspector' ) ) ) );
		}

		$frequency = isset( $settings['report_frequency'] ) && in_array( $settings['report_frequency'], array( 'daily', 'weekly', 'monthly' ), true ) ? $settings['report_frequency'] : 'weekly';

		$scheduler = new \MailInspector\ReportScheduler();
		$result = $scheduler->send_digest_report( $recipients, $frequency );

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Digest report successfully sent.', 'mail-inspector' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to send digest report. Check your mailer configuration.', 'mail-inspector' ) ) );
		}
	}


	/**
	 * Post action for exporting logs to CSV.
	 */
	public function handle_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'mail-inspector' ) );
		}

		// Verify security CSRF nonce.
		check_admin_referer( 'mail_inspector_export_csv_action', 'mail_inspector_export_csv_nonce' );

		$db = Plugin::get_instance()->get_database();
		$db->export_csv();
	}

	/**
	 * Inject inline style to restrict custom menu icon sizes in WP sidebar menu.
	 */
	public function admin_menu_icon_css() {
		echo '<style>
			#toplevel_page_mail-inspector .wp-menu-image img {
				max-width: 20px !important;
				max-height: 20px !important;
				width: auto !important;
				height: auto !important;
				box-sizing: content-box !important;
				opacity: 1;
				filter: brightness(0) invert(1) !important;
				transition: opacity 0.15s ease-in-out, filter 0.15s ease-in-out;
			}
			#toplevel_page_mail-inspector:hover .wp-menu-image img,
			#toplevel_page_mail-inspector.wp-has-current-submenu .wp-menu-image img,
			#toplevel_page_mail-inspector.current .wp-menu-image img {
				opacity: 1 !important;
				filter: brightness(0) invert(1) !important;
			}
		</style>';
	}

	/**
	 * Register Mail Inspector dashboard widget.
	 */
	public function register_dashboard_widget() {
		wp_add_dashboard_widget(
			'mail_inspector_dashboard_widget',
			__( 'Mail Inspector Deliverability', 'mail-inspector' ),
			array( $this, 'render_dashboard_widget' )
		);

		// Force the widget to the top of the dashboard normal column list.
		global $wp_meta_boxes;

		if ( isset( $wp_meta_boxes['dashboard']['normal']['core'] ) ) {
			$core_widgets = $wp_meta_boxes['dashboard']['normal']['core'];
			if ( isset( $core_widgets['mail_inspector_dashboard_widget'] ) ) {
				$widget = array( 'mail_inspector_dashboard_widget' => $core_widgets['mail_inspector_dashboard_widget'] );
				unset( $core_widgets['mail_inspector_dashboard_widget'] );
				$wp_meta_boxes['dashboard']['normal']['core'] = array_merge( $widget, $core_widgets );
			}
		}
	}

	/**
	 * Render Mail Inspector dashboard widget contents.
	 */
	public function render_dashboard_widget() {
		$db = Plugin::get_instance()->get_database();
		$stats = $db->get_stats();
		$recent_failures = $db->get_logs( array(
			'limit'  => 5,
			'status' => 'failed',
		) );

		// Get active mailer preset.
		$active_mailer = \MailInspector\Settings::get( 'mailer', 'php' );
		$mailer_labels = array(
			'php'   => 'PHP Mail (Default)',
			'smtp'  => 'Custom SMTP',
			'gmail' => 'Gmail SMTP',
			'brevo' => 'Brevo SMTP',
			'ses'   => 'Amazon SES',
		);
		$mailer_label = isset( $mailer_labels[ $active_mailer ] ) ? $mailer_labels[ $active_mailer ] : strtoupper( $active_mailer );

		// Get Health Score.
		$scanner = new \MailInspector\HealthScanner();
		$scan = $scanner->scan();
		$score = $scan['score'];

		// Calculate colors.
		$success_color = '#10b981'; // green
		$warning_color = '#f59e0b'; // amber
		$critical_color = '#ef4444'; // red

		$score_color = $score >= 90 ? $success_color : ( $score >= 75 ? $warning_color : $critical_color );
		$rate_color = $stats['success_rate'] >= 90 ? $success_color : ( $stats['success_rate'] >= 75 ? $warning_color : $critical_color );

		// Get retry queue count.
		global $wpdb;
		$table_name = \MailInspector\Database::get_table_name();
		$queued_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE retry_status = 'queued'" );

		// Calculate next cron retry run.
		$next_retry_time = wp_next_scheduled( 'mail_inspector_retry_cron' );
		$next_retry_str = '';
		if ( $next_retry_time ) {
			$diff = $next_retry_time - time();
			if ( $diff <= 0 ) {
				$next_retry_str = __( 'Running soon...', 'mail-inspector' );
			} else {
				$mins = ceil( $diff / 60 );
				$next_retry_str = sprintf( _n( 'In %d minute', 'In %d minutes', $mins, 'mail-inspector' ), $mins );
			}
		} else {
			$next_retry_str = __( 'Not scheduled', 'mail-inspector' );
		}
		?>
		<div class="mi-widget-container" style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
			
			<!-- Header Summary Details -->
			<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #f1f5f9; padding-bottom:12px; margin-bottom:16px; font-size:12px; color:#475569;">
				<div>
					<strong><?php esc_html_e( 'Active Mailer:', 'mail-inspector' ); ?></strong>
					<span style="color:#0f172a; font-weight:600;"><?php echo esc_html( $mailer_label ); ?></span>
				</div>
				<div style="display:flex; align-items:center; gap:6px;">
					<strong><?php esc_html_e( 'Health Score:', 'mail-inspector' ); ?></strong>
					<span style="color:#ffffff; background:<?php echo esc_attr( $score_color ); ?>; border-radius:12px; padding:2px 8px; font-weight:700; font-size:11px;">
						<?php echo esc_html( $score ); ?>/100
					</span>
				</div>
			</div>

			<!-- Stats Row -->
			<div style="display:flex; justify-content:space-between; align-items:stretch; gap:10px; margin-bottom:12px;">
				<div style="flex:1; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px; text-align:center;">
					<div style="font-size:10px; text-transform:uppercase; color:#64748b; font-weight:600; letter-spacing:0.5px; margin-bottom:4px;">
						<?php esc_html_e( 'Total Sent', 'mail-inspector' ); ?>
					</div>
					<div style="font-size:18px; font-weight:700; color:#0f172a;">
						<?php echo esc_html( $stats['total_sent'] ); ?>
					</div>
				</div>
				<div style="flex:1; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px; text-align:center;">
					<div style="font-size:10px; text-transform:uppercase; color:#64748b; font-weight:600; letter-spacing:0.5px; margin-bottom:4px;">
						<?php esc_html_e( 'Success Rate', 'mail-inspector' ); ?>
					</div>
					<div style="font-size:18px; font-weight:700; color:<?php echo esc_attr( $rate_color ); ?>;">
						<?php echo esc_html( $stats['success_rate'] ); ?>%
					</div>
				</div>
				<div style="flex:1; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px; text-align:center;">
					<div style="font-size:10px; text-transform:uppercase; color:#64748b; font-weight:600; letter-spacing:0.5px; margin-bottom:4px;">
						<?php esc_html_e( 'Failures', 'mail-inspector' ); ?>
					</div>
					<div style="font-size:18px; font-weight:700; color:<?php echo $stats['total_failed'] > 0 ? esc_attr( $critical_color ) : '#0f172a'; ?>;">
						<?php echo esc_html( $stats['total_failed'] ); ?>
					</div>
				</div>
			</div>

			<!-- Today's Activity banner -->
			<div style="display:flex; justify-content:space-between; gap:10px; margin-bottom:16px; font-size:11px; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 12px;">
				<div>
					<span style="font-weight:600; color:#64748b; text-transform:uppercase; font-size:9px; letter-spacing:0.5px; display:block; margin-bottom:2px;"><?php esc_html_e( 'Sent Today', 'mail-inspector' ); ?></span>
					<span style="font-size:14px; font-weight:700; color:#0f172a;"><?php echo esc_html( $stats['sent_today'] ); ?></span>
				</div>
				<div style="text-align:right;">
					<span style="font-weight:600; color:#64748b; text-transform:uppercase; font-size:9px; letter-spacing:0.5px; display:block; margin-bottom:2px;"><?php esc_html_e( 'Failed Today', 'mail-inspector' ); ?></span>
					<span style="font-size:14px; font-weight:700; color:<?php echo $stats['failed_today'] > 0 ? esc_attr( $critical_color ) : '#0f172a'; ?>;"><?php echo esc_html( $stats['failed_today'] ); ?></span>
				</div>
			</div>

			<!-- DNS & Security Diagnostics Grid -->
			<div style="margin-bottom:16px;">
				<h4 style="font-size:11px; font-weight:600; text-transform:uppercase; color:#475569; letter-spacing:0.5px; margin-top:0; margin-bottom:8px; border-bottom:1px solid #f1f5f9; padding-bottom:6px;">
					<?php esc_html_e( 'Domain Security Checks', 'mail-inspector' ); ?>
				</h4>
				<div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
					<!-- SPF -->
					<div style="display:flex; align-items:center; justify-content:space-between; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px; font-size:11px;">
						<span style="color:#64748b; font-weight:500;">SPF</span>
						<?php if ( $scan['dns']['spf_exists'] ) : ?>
							<span style="color:#10b981; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#10b981; border-radius:50%;"></span><?php esc_html_e( 'Pass', 'mail-inspector' ); ?>
							</span>
						<?php else : ?>
							<span style="color:#ef4444; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#ef4444; border-radius:50%;"></span><?php esc_html_e( 'Fail', 'mail-inspector' ); ?>
							</span>
						<?php endif; ?>
					</div>
					<!-- DKIM -->
					<div style="display:flex; align-items:center; justify-content:space-between; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px; font-size:11px;">
						<span style="color:#64748b; font-weight:500;">DKIM</span>
						<?php if ( $scan['dns']['dkim_exists'] ) : ?>
							<span style="color:#10b981; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#10b981; border-radius:50%;"></span><?php esc_html_e( 'Pass', 'mail-inspector' ); ?>
							</span>
						<?php else : ?>
							<span style="color:#f59e0b; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#f59e0b; border-radius:50%;"></span><?php esc_html_e( 'None', 'mail-inspector' ); ?>
							</span>
						<?php endif; ?>
					</div>
					<!-- DMARC -->
					<div style="display:flex; align-items:center; justify-content:space-between; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px; font-size:11px;">
						<span style="color:#64748b; font-weight:500;">DMARC</span>
						<?php if ( $scan['dns']['dmarc_exists'] ) : ?>
							<span style="color:#10b981; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#10b981; border-radius:50%;"></span><?php esc_html_e( 'Pass', 'mail-inspector' ); ?>
							</span>
						<?php else : ?>
							<span style="color:#f59e0b; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#f59e0b; border-radius:50%;"></span><?php esc_html_e( 'None', 'mail-inspector' ); ?>
							</span>
						<?php endif; ?>
					</div>
					<!-- SSL -->
					<div style="display:flex; align-items:center; justify-content:space-between; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px; font-size:11px;">
						<span style="color:#64748b; font-weight:500;">SSL (HTTPS)</span>
						<?php if ( $scan['wp']['ssl'] ) : ?>
							<span style="color:#10b981; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#10b981; border-radius:50%;"></span><?php esc_html_e( 'Secure', 'mail-inspector' ); ?>
							</span>
						<?php else : ?>
							<span style="color:#ef4444; font-weight:600; display:flex; align-items:center; gap:4px;">
								<span style="display:inline-block; width:6px; height:6px; background:#ef4444; border-radius:50%;"></span><?php esc_html_e( 'Insecure', 'mail-inspector' ); ?>
							</span>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Queued retries warning & interactive controls -->
			<?php if ( $queued_count > 0 ) : ?>
				<div style="background:#fffbeb; border:1px solid #fef3c7; border-radius:8px; padding:12px; font-size:12px; color:#d97706; margin-bottom:16px;">
					<div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:6px;">
						<div style="display:flex; align-items:center; gap:8px;">
							<span style="font-size:16px;">⚠️</span>
							<strong>
								<?php
								printf(
									/* translators: %d: count of queued emails */
									esc_html( _n( '%d failed email in retry queue.', '%d failed emails in retry queue.', $queued_count, 'mail-inspector' ) ),
									$queued_count
								);
								?>
							</strong>
						</div>
						<button id="mi-dashboard-retry-btn" class="button button-small" style="font-size:11px; background:#fff; border-color:#d97706; color:#d97706; padding:0 8px; line-height:22px; height:24px; font-weight:600; text-shadow:none;">
							<?php esc_html_e( 'Retry Now', 'mail-inspector' ); ?>
						</button>
					</div>
					<div style="display:flex; justify-content:space-between; font-size:11px; color:#b45309; border-top:1px dashed rgba(217,119,6,0.2); padding-top:6px;">
						<span><?php esc_html_e( 'Next Automated Retry:', 'mail-inspector' ); ?></span>
						<span style="font-weight:600;"><?php echo esc_html( $next_retry_str ); ?></span>
					</div>
				</div>
			<?php endif; ?>

			<!-- Recent Failures List -->
			<h4 style="font-size:11px; font-weight:600; text-transform:uppercase; color:#475569; letter-spacing:0.5px; margin-top:0; margin-bottom:8px; border-bottom:1px solid #f1f5f9; padding-bottom:6px;">
				<?php esc_html_e( 'Recent Delivery Failures', 'mail-inspector' ); ?>
			</h4>

			<?php if ( empty( $recent_failures ) ) : ?>
				<div style="background:#f0fdf4; border:1px dashed #bbf7d0; border-radius:8px; padding:12px; text-align:center; color:#16a34a; font-size:12px; font-weight:500; margin-bottom:16px;">
					🎉 <?php esc_html_e( 'All clear! No failed emails logged.', 'mail-inspector' ); ?>
				</div>
			<?php else : ?>
				<ul style="list-style:none; padding:0; margin:0 0 16px 0; font-size:12px;">
					<?php foreach ( $recent_failures as $log ) : ?>
						<li style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #f1f5f9; padding:8px 0; gap:10px;">
							<div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; flex:1;">
								<strong style="color:#0f172a;"><?php echo esc_html( $log->recipient ); ?></strong>
								<span style="color:#64748b; display:block; font-size:11px; overflow:hidden; text-overflow:ellipsis;"><?php echo esc_html( $log->subject ); ?></span>
							</div>
							<span style="font-size:11px; color:#ef4444; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); border-radius:12px; padding:2px 8px; font-weight:500; max-width:40%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo esc_attr( $log->response ); ?>">
								<?php echo esc_html( $log->response ); ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<!-- Quick Link Buttons -->
			<div style="display:flex; gap:10px; margin-bottom:8px;">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=mail-inspector' ) ); ?>" class="button button-primary" style="flex:1; justify-content:center; display:inline-flex; align-items:center; text-shadow:none;">
					<?php esc_html_e( 'Open Mail Inspector', 'mail-inspector' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=mail-inspector-logs' ) ); ?>" class="button" style="flex:1; justify-content:center; display:inline-flex; align-items:center;">
					<?php esc_html_e( 'View Delivery Logs', 'mail-inspector' ); ?>
				</a>
			</div>

		</div>

		<script type="text/javascript">
		jQuery(document).ready(function($) {
			$('#mi-dashboard-retry-btn').on('click', function(e) {
				e.preventDefault();
				var $btn = $(this);
				if ($btn.prop('disabled')) return;

				$btn.prop('disabled', true).text('<?php esc_html_e( 'Retrying...', 'mail-inspector' ); ?>');
				
				$.ajax({
					url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
					method: 'POST',
					data: {
						action: 'mail_inspector_bulk_retry',
						nonce: '<?php echo esc_js( wp_create_nonce( 'mail_inspector_admin_nonce' ) ); ?>'
					},
					success: function(response) {
						if (response.success) {
							$btn.text('<?php esc_html_e( 'Success!', 'mail-inspector' ); ?>');
							setTimeout(function() {
								window.location.reload();
							}, 1200);
						} else {
							alert(response.data.message || '<?php esc_html_e( 'Failed to run retry queue.', 'mail-inspector' ); ?>');
							$btn.prop('disabled', false).text('<?php esc_html_e( 'Retry Now', 'mail-inspector' ); ?>');
						}
					},
					error: function() {
						alert('<?php esc_html_e( 'An unexpected error occurred.', 'mail-inspector' ); ?>');
						$btn.prop('disabled', false).text('<?php esc_html_e( 'Retry Now', 'mail-inspector' ); ?>');
					}
				});
			});
		});
		</script>
		<?php
	}
}


