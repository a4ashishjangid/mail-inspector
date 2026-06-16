<?php
/**
 * Email Logs Template
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php \MailInspector\Admin\AdminController::render_sidebar( 'mail-inspector-logs' ); ?>
<div class="wrap mi-wrap">
	<!-- Top Stats and Controls Row -->
	<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
		<h2 style="margin:0; font-size:18px; font-weight:700; color:var(--mi-text-main);">
			<?php esc_html_e( 'Outbound Email Logs', 'mail-inspector' ); ?>
			<span id="mi-logs-total-count" style="font-size:12px; background:var(--mi-border) !important; color:var(--mi-text-muted) !important; padding:3px 10px; border-radius:12px; font-weight:normal; margin-left:10px;"><?php echo sprintf( _n( '%d Logged Email', '%d Logged Emails', $total_logs, 'mail-inspector' ), $total_logs ); ?></span>
		</h2>
		<div style="display:flex; gap:10px;">
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="POST" style="margin:0;">
				<input type="hidden" name="action" value="mail_inspector_export_csv">
				<?php wp_nonce_field( 'mail_inspector_export_csv_action', 'mail_inspector_export_csv_nonce' ); ?>
				<button type="submit" class="mi-btn btn-secondary">
					<span class="dashicons dashicons-download" style="vertical-align:middle; margin-right:4px;"></span>
					<?php esc_html_e( 'Export CSV', 'mail-inspector' ); ?>
				</button>
			</form>
			<button id="mi-clear-logs-btn" class="mi-btn btn-critical">
				<span class="mi-spinner"></span>
				<span class="dashicons dashicons-trash" style="vertical-align:middle; margin-right:4px;"></span>
				<?php esc_html_e( 'Clear All Logs', 'mail-inspector' ); ?>
			</button>
		</div>
	</div>

	<!-- Logs Filter Bar -->
	<div class="mi-filter-bar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
		<!-- Filter Form (Left aligned) -->
		<form id="mi-logs-filter-form" action="#" method="POST" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:0;">
			
			<!-- Search Field -->
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search recipient, subject, source...', 'mail-inspector' ); ?>" style="width:220px;">

			<!-- Status Filter -->
			<select name="status">
				<option value=""><?php esc_html_e( 'All Statuses', 'mail-inspector' ); ?></option>
				<option value="success" <?php selected( $status, 'success' ); ?>><?php esc_html_e( 'Success', 'mail-inspector' ); ?></option>
				<option value="failed" <?php selected( $status, 'failed' ); ?>><?php esc_html_e( 'Failed', 'mail-inspector' ); ?></option>
			</select>

			<!-- Mailer Filter -->
			<select name="mailer">
				<option value=""><?php esc_html_e( 'All Mailers', 'mail-inspector' ); ?></option>
				<option value="php" <?php selected( $mailer, 'php' ); ?>><?php esc_html_e( 'PHP Mail', 'mail-inspector' ); ?></option>
				<option value="smtp" <?php selected( $mailer, 'smtp' ); ?>><?php esc_html_e( 'Custom SMTP', 'mail-inspector' ); ?></option>
				<option value="gmail" <?php selected( $mailer, 'gmail' ); ?>><?php esc_html_e( 'Gmail SMTP', 'mail-inspector' ); ?></option>
				<option value="brevo" <?php selected( $mailer, 'brevo' ); ?>><?php esc_html_e( 'Brevo SMTP', 'mail-inspector' ); ?></option>
				<option value="ses" <?php selected( $mailer, 'ses' ); ?>><?php esc_html_e( 'Amazon SES', 'mail-inspector' ); ?></option>
			</select>

			<button type="submit" class="mi-btn"><?php esc_html_e( 'Filter Logs', 'mail-inspector' ); ?></button>
			<button type="button" id="mi-logs-reset-btn" class="mi-btn btn-secondary" style="display:none;"><?php esc_html_e( 'Reset Filters', 'mail-inspector' ); ?></button>
		</form>

		<!-- Right Side Controls (Limit Selection + Pagination) -->
		<div style="display:flex; align-items:center; gap:16px;">
			<!-- Per Page Limit Dropdown -->
			<div style="display:flex; align-items:center; margin:0;">
				<select id="mi-logs-limit-select" name="limit" style="width:120px;">
					<option value="10" <?php selected( $limit, 10 ); ?>><?php esc_html_e( '10 per page', 'mail-inspector' ); ?></option>
					<option value="20" <?php selected( $limit, 20 ); ?>><?php esc_html_e( '20 per page', 'mail-inspector' ); ?></option>
					<option value="50" <?php selected( $limit, 50 ); ?>><?php esc_html_e( '50 per page', 'mail-inspector' ); ?></option>
					<option value="100" <?php selected( $limit, 100 ); ?>><?php esc_html_e( '100 per page', 'mail-inspector' ); ?></option>
				</select>
			</div>

			<!-- Pagination Indicator -->
			<div id="mi-logs-pagination" class="tablenav-pages" style="margin:0; display:flex; align-items:center;">
				<span class="displaying-num" style="margin-right:10px; color:var(--mi-text-muted); font-size:11px;"><?php echo sprintf( __( 'Page %1$d of %2$d', 'mail-inspector' ), $page, max( 1, $total_pages ) ); ?></span>
				<?php if ( $total_pages > 1 ) : ?>
					<span class="pagination-links" style="display:inline-flex; gap:4px;">
						<button type="button" class="prev-page mi-btn btn-secondary" data-page="<?php echo $page - 1; ?>" style="padding: 4px 10px; font-size: 11px; text-decoration: none; display:inline-flex; align-items:center; height:28px;" <?php disabled( $page <= 1 ); ?>>&lsaquo;</button>
						<button type="button" class="next-page mi-btn btn-secondary" data-page="<?php echo $page + 1; ?>" style="padding: 4px 10px; font-size: 11px; text-decoration: none; display:inline-flex; align-items:center; height:28px;" <?php disabled( $page >= $total_pages ); ?>>&rsaquo;</button>
					</span>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- Logs Table -->
	<div class="mi-card" style="padding:0; overflow:hidden;">
		<table class="wp-list-table widefat striped table-view-list" style="border:none; box-shadow:none; background:transparent;">
			<thead>
				<tr>
					<th style="width: 50px; text-align:center; padding:16px 8px;"><?php esc_html_e( 'ID', 'mail-inspector' ); ?></th>
					<th style="width: 150px; padding:16px 10px;"><?php esc_html_e( 'Date Sent', 'mail-inspector' ); ?></th>
					<th style="width: 200px; padding:16px 10px;"><?php esc_html_e( 'Recipient', 'mail-inspector' ); ?></th>
					<th style="padding:16px 10px;"><?php esc_html_e( 'Subject', 'mail-inspector' ); ?></th>
					<th style="width: 140px; padding:16px 10px;"><?php esc_html_e( 'Source', 'mail-inspector' ); ?></th>
					<th style="width: 100px; padding:16px 10px;"><?php esc_html_e( 'Mailer', 'mail-inspector' ); ?></th>
					<th style="width: 110px; padding:16px 10px;"><?php esc_html_e( 'Status', 'mail-inspector' ); ?></th>
					<th style="width: 120px; padding:16px 10px;"><?php esc_html_e( 'Actions', 'mail-inspector' ); ?></th>
				</tr>
			</thead>
			<tbody id="mi-logs-table-body">
				<?php if ( empty( $logs ) ) : ?>
					<tr>
						<td colspan="8" style="text-align:center; padding:40px 0; color:var(--mi-text-muted);">
							<?php esc_html_e( 'No email records match the selected filters.', 'mail-inspector' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $logs as $log ) : ?>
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
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<!-- Modal Container (loaded globally in wrapper context) -->
<div class="mi-modal" id="mi-log-modal">
	<div class="mi-modal-container">
		<div class="mi-modal-header">
			<h4 class="mi-modal-title"><?php esc_html_e( 'Email Inspection Details', 'mail-inspector' ); ?> <span id="mi-modal-id" style="color:var(--mi-text-muted);"></span></h4>
			<button class="mi-modal-close">&times;</button>
		</div>
		<div class="mi-modal-body">
			<!-- Failure Reason Analyzer box -->
			<div class="mi-log-analyzer-box" id="mi-modal-analyzer-block" style="display:none;">
				<div class="mi-analyzer-section-title" style="color:var(--mi-critical) !important; display:flex; align-items:center; gap:4px;">
					<span class="dashicons dashicons-dismiss" style="font-size:18px;width:18px;height:18px;"></span>
					<?php esc_html_e( 'Failure Reason Analysis', 'mail-inspector' ); ?>
				</div>
				<div style="font-size:12px; margin-top:8px;">
					<strong><?php esc_html_e( 'Raw Server Response:', 'mail-inspector' ); ?></strong>
					<pre id="mi-modal-raw-error" style="background:var(--mi-bg-dark) !important; border:1px solid var(--mi-border) !important; padding:8px; border-radius:4px; font-family:monospace; margin-top:4px; overflow-x:auto; white-space:pre-wrap;"></pre>
				</div>
				<div style="margin-top:12px;">
					<div class="mi-analyzer-section-title"><?php esc_html_e( 'Possible Cause:', 'mail-inspector' ); ?></div>
					<div class="mi-analyzer-section-desc" id="mi-modal-cause"></div>
				</div>
				<div style="margin-top:12px;">
					<div class="mi-analyzer-section-title"><?php esc_html_e( 'Suggested Fix:', 'mail-inspector' ); ?></div>
					<div class="mi-analyzer-section-desc" id="mi-modal-suggestion" style="color:var(--mi-text-main) !important; font-weight:500;"></div>
				</div>
			</div>

			<div class="mi-detail-grid">
				<div class="mi-detail-item">
					<span class="mi-detail-label"><?php esc_html_e( 'Date Sent', 'mail-inspector' ); ?></span>
					<span class="mi-detail-value" id="mi-modal-date"></span>
				</div>
				<div class="mi-detail-item">
					<span class="mi-detail-label"><?php esc_html_e( 'Mailer Used', 'mail-inspector' ); ?></span>
					<span class="mi-detail-value" id="mi-modal-mailer"></span>
				</div>
				<div class="mi-detail-item">
					<span class="mi-detail-label"><?php esc_html_e( 'Status', 'mail-inspector' ); ?></span>
					<div><span class="mi-badge" id="mi-modal-status"></span></div>
				</div>
				<div class="mi-detail-item">
					<span class="mi-detail-label"><?php esc_html_e( 'Send Duration', 'mail-inspector' ); ?></span>
					<span class="mi-detail-value" id="mi-modal-duration"></span>
				</div>
				<div class="mi-detail-item">
					<span class="mi-detail-label"><?php esc_html_e( 'Call Origin Source', 'mail-inspector' ); ?></span>
					<span class="mi-detail-value" id="mi-modal-source" style="font-weight:700; color:var(--mi-primary) !important;"></span>
				</div>
				<div class="mi-detail-item">
					<span class="mi-detail-label"><?php esc_html_e( 'Retry Queue', 'mail-inspector' ); ?></span>
					<span class="mi-detail-value" id="mi-modal-retry-status"></span>
					<span class="desc" style="font-size:11px; color:var(--mi-text-muted); display:none;"><?php esc_html_e( 'Next: ', 'mail-inspector' ); ?><strong id="mi-modal-retry-next"></strong></span>
				</div>
				<div class="mi-detail-item full-width">
					<span class="mi-detail-label"><?php esc_html_e( 'Recipient', 'mail-inspector' ); ?></span>
					<span class="mi-detail-value" id="mi-modal-recipient" style="font-family:monospace; background:var(--mi-bg-dark); border:1px solid var(--mi-border); padding:4px 8px; border-radius:4px;"></span>
				</div>
				<div class="mi-detail-item full-width">
					<span class="mi-detail-label"><?php esc_html_e( 'Subject', 'mail-inspector' ); ?></span>
					<span class="mi-detail-value" id="mi-modal-subject" style="font-weight:700;"></span>
				</div>
				
				<div class="mi-detail-item full-width" id="mi-modal-attachments-block" style="display:none;">
					<span class="mi-detail-label"><?php esc_html_e( 'Attachments', 'mail-inspector' ); ?></span>
					<ul id="mi-modal-attachments-list" style="margin:6px 0 0 0; padding-left:20px; list-style:disc; font-size:12px; color:var(--mi-text-muted);"></ul>
				</div>

				<div class="mi-detail-item full-width">
					<span class="mi-detail-label"><?php esc_html_e( 'Email Headers', 'mail-inspector' ); ?></span>
					<pre id="mi-modal-headers" style="background:var(--mi-bg-dark); border:1px solid var(--mi-border); padding:10px; border-radius:6px; font-family:monospace; font-size:11px; max-height:150px; overflow-y:auto; white-space:pre-wrap; margin-top:6px;"></pre>
				</div>
				<div class="mi-detail-item full-width">
					<span class="mi-detail-label"><?php esc_html_e( 'Email Message Body', 'mail-inspector' ); ?></span>
					<div class="mi-email-preview-container" id="mi-modal-body-preview"></div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php \MailInspector\Admin\AdminController::render_sidebar_footer(); ?>
