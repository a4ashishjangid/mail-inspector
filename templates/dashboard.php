<?php
/**
 * Dashboard Overview Template
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php \MailInspector\Admin\AdminController::render_sidebar( 'mail-inspector' ); ?>
<div class="wrap mi-wrap">

	<!-- Stats & Score Grid -->
	<div class="mi-dashboard-grid">
		<!-- Card 1: Health Score -->
		<div class="mi-card">
			<h3 class="mi-card-title"><?php esc_html_e( 'Email Health Score', 'mail-inspector' ); ?></h3>
			<div class="mi-score-container">
				<div class="mi-score-circle">
					<svg width="120" height="120">
						<circle class="bg" cx="60" cy="60" r="50"></circle>
						<?php
						$radius = 50;
						$circumference = 2 * M_PI * $radius;
						$offset = $circumference - ( ( $scan['score'] / 100 ) * $circumference );
						?>
						<circle class="bar" cx="60" cy="60" r="50" 
								stroke-dasharray="<?php echo esc_attr( $circumference ); ?>" 
								stroke-dashoffset="<?php echo esc_attr( $offset ); ?>"></circle>
					</svg>
					<div class="mi-score-value">
						<div class="mi-score-number"><?php echo esc_html( $scan['score'] ); ?></div>
						<div class="mi-score-label"><?php esc_html_e( 'Score', 'mail-inspector' ); ?></div>
					</div>
				</div>
				<?php
				$rating = 'score-good';
				$rating_label = __( 'Excellent', 'mail-inspector' );
				if ( $scan['score'] < 60 ) {
					$rating = 'score-critical';
					$rating_label = __( 'Needs Attention', 'mail-inspector' );
				} elseif ( $scan['score'] < 85 ) {
					$rating = 'score-warning';
					$rating_label = __( 'Fair', 'mail-inspector' );
				}
				?>
				<div class="mi-score-rating <?php echo esc_attr( $rating ); ?>">
					<?php echo esc_html( $rating_label ); ?>
				</div>
			</div>
		</div>

		<!-- Card 2: Monitoring Metrics -->
		<div class="mi-card">
			<h3 class="mi-card-title"><?php esc_html_e( 'Failed Email Monitor', 'mail-inspector' ); ?></h3>
			<div class="mi-stats-grid">
				<div class="mi-stat-item">
					<span class="mi-stat-label"><?php esc_html_e( 'Failed Today', 'mail-inspector' ); ?></span>
					<span class="mi-stat-value"><?php echo esc_html( $stats['failed_today'] ); ?></span>
				</div>
				<div class="mi-stat-item">
					<span class="mi-stat-label"><?php esc_html_e( 'Failed This Week', 'mail-inspector' ); ?></span>
					<span class="mi-stat-value"><?php echo esc_html( $stats['failed_week'] ); ?></span>
				</div>
				<div class="mi-stat-item full-width" style="display:flex; justify-content:space-between; align-items:center; flex-direction:row;">
					<div>
						<span class="mi-stat-label"><?php esc_html_e( 'Success Rate', 'mail-inspector' ); ?></span>
						<span class="mi-stat-value" style="color:var(<?php echo $stats['success_rate'] >= 90 ? '--mi-success' : ( $stats['success_rate'] >= 75 ? '--mi-warning' : '--mi-critical' ); ?>) !important;"><?php echo esc_html( $stats['success_rate'] ); ?>%</span>
					</div>
					<?php if ( $stats['total_failed'] > 0 ) : ?>
						<button id="mi-retry-all-failed-btn" class="mi-btn btn-secondary">
							<span class="mi-spinner"></span>
							<?php esc_html_e( 'Retry Failed Emails', 'mail-inspector' ); ?>
						</button>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<!-- Card 3: Mailer and DNS Quick Status -->
		<div class="mi-card">
			<h3 class="mi-card-title"><?php esc_html_e( 'SMTP & DNS Diagnostics', 'mail-inspector' ); ?></h3>
			<ul class="mi-status-list">
				<li>
					<span class="label"><?php esc_html_e( 'Active Mailer', 'mail-inspector' ); ?></span>
					<span class="mi-status-indicator">
						<span class="mi-status-dot status-<?php echo 'php' === $active_mailer ? 'warning' : 'good'; ?>"></span>
						<?php echo esc_html( strtoupper( $active_mailer ) ); ?>
					</span>
				</li>
				<li>
					<span class="label"><?php esc_html_e( 'SPF Record', 'mail-inspector' ); ?></span>
					<span class="mi-badge badge-<?php echo $scan['dns']['spf_exists'] ? 'success' : 'critical'; ?>">
						<?php echo $scan['dns']['spf_exists'] ? esc_html__( 'Active', 'mail-inspector' ) : esc_html__( 'Missing', 'mail-inspector' ); ?>
					</span>
				</li>
				<li>
					<span class="label"><?php esc_html_e( 'DKIM Record', 'mail-inspector' ); ?></span>
					<span class="mi-badge badge-<?php echo $scan['dns']['dkim_exists'] ? 'success' : 'warning'; ?>">
						<?php echo $scan['dns']['dkim_exists'] ? esc_html__( 'Active', 'mail-inspector' ) : esc_html__( 'Missing', 'mail-inspector' ); ?>
					</span>
				</li>
				<li>
					<span class="label"><?php esc_html_e( 'DMARC Record', 'mail-inspector' ); ?></span>
					<span class="mi-badge badge-<?php echo $scan['dns']['dmarc_exists'] ? 'success' : 'critical'; ?>">
						<?php echo $scan['dns']['dmarc_exists'] ? esc_html__( 'Active', 'mail-inspector' ) : esc_html__( 'Missing', 'mail-inspector' ); ?>
					</span>
				</li>
			</ul>
		</div>
	</div>

	<!-- Dashboard Split Row -->
	<div style="display:grid; grid-template-columns:1fr; gap:24px; align-items:start;" class="mi-split-row">
		<!-- Left Side: Issues Breakdown -->
		<div>
			<div class="mi-card" style="margin-bottom:24px;">
				<h3 class="mi-card-title"><?php esc_html_e( 'Diagnostic Issues & Recommendations', 'mail-inspector' ); ?></h3>
				
				<?php if ( empty( $scan['criticals'] ) && empty( $scan['warnings'] ) ) : ?>
					<div class="mi-issue-section">
						<p style="color:var(--mi-success) !important; font-weight:600; text-align:center; padding:20px 0;">
							<span class="dashicons dashicons-yes-alt" style="font-size:32px; width:32px; height:32px; vertical-align:middle; margin-right:8px;"></span>
							<?php esc_html_e( 'All checks passed! Your email deliverability looks solid.', 'mail-inspector' ); ?>
						</p>
					</div>
				<?php else : ?>
					<!-- Critical Issues -->
					<?php if ( ! empty( $scan['criticals'] ) ) : ?>
						<div class="mi-issue-section">
							<h4 class="mi-issue-title critical">
								<span class="dashicons dashicons-dismiss"></span>
								<?php esc_html_e( 'Critical Issues', 'mail-inspector' ); ?>
							</h4>
							<div class="mi-issue-cards">
								<?php foreach ( $scan['criticals'] as $issue ) : ?>
									<div class="mi-issue-card critical">
										<div class="mi-issue-content">
											<div class="mi-issue-card-label"><?php echo esc_html( $issue['label'] ); ?></div>
											<div class="mi-issue-card-desc"><?php echo wp_kses_post( $issue['desc'] ); ?></div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<!-- Warnings -->
					<?php if ( ! empty( $scan['warnings'] ) ) : ?>
						<div class="mi-issue-section">
							<h4 class="mi-issue-title warning">
								<span class="dashicons dashicons-warning"></span>
								<?php esc_html_e( 'Warnings & Recommendations', 'mail-inspector' ); ?>
							</h4>
							<div class="mi-issue-cards">
								<?php foreach ( $scan['warnings'] as $issue ) : ?>
									<div class="mi-issue-card warning">
										<div class="mi-issue-content">
											<div class="mi-issue-card-label"><?php echo esc_html( $issue['label'] ); ?></div>
											<div class="mi-issue-card-desc"><?php echo wp_kses_post( $issue['desc'] ); ?></div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				<?php endif; ?>

				<!-- DNS Setup copy helpers -->
				<?php if ( ! $scan['dns']['spf_exists'] || ! $scan['dns']['dmarc_exists'] ) : ?>
					<h4 style="margin:24px 0 12px 0; font-size:14px; font-weight:700; border-top:1px solid var(--mi-border); padding-top:20px;">
						<?php esc_html_e( 'DNS Setup Guides', 'mail-inspector' ); ?>
					</h4>
					
					<?php if ( ! $scan['dns']['spf_exists'] ) : ?>
						<div class="mi-rec-card">
							<div class="mi-rec-header">
								<span class="mi-rec-title"><?php esc_html_e( 'Suggested SPF Record TXT', 'mail-inspector' ); ?></span>
								<span style="font-size:10px; background:var(--mi-bg-dark) !important; color:var(--mi-text-muted) !important; border:1px solid var(--mi-border) !important; padding:2px 6px; border-radius:4px; text-transform:uppercase; font-weight:700;"><?php esc_html_e( 'TXT', 'mail-inspector' ); ?></span>
							</div>
							<div class="mi-code-box">
								<code><?php echo esc_html( $scan['rec_spf'] ); ?></code>
								<button class="mi-copy-btn"><?php esc_html_e( 'Copy Record', 'mail-inspector' ); ?></button>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( ! $scan['dns']['dmarc_exists'] ) : ?>
						<div class="mi-rec-card">
							<div class="mi-rec-header">
								<span class="mi-rec-title"><?php esc_html_e( 'Suggested DMARC Record TXT (Host: _dmarc)', 'mail-inspector' ); ?></span>
								<span style="font-size:10px; background:var(--mi-bg-dark) !important; color:var(--mi-text-muted) !important; border:1px solid var(--mi-border) !important; padding:2px 6px; border-radius:4px; text-transform:uppercase; font-weight:700;"><?php esc_html_e( 'TXT', 'mail-inspector' ); ?></span>
							</div>
							<div class="mi-code-box">
								<code><?php echo esc_html( $scan['rec_dmarc'] ); ?></code>
								<button class="mi-copy-btn"><?php esc_html_e( 'Copy Record', 'mail-inspector' ); ?></button>
							</div>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>

		<!-- Recent Activity Logs list -->
		<div>
			<div class="mi-card">
				<h3 class="mi-card-title">
					<?php esc_html_e( 'Recent Email Activity', 'mail-inspector' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=mail-inspector-logs' ) ); ?>" style="font-size:12px; font-weight:normal; text-decoration:none; color:var(--mi-primary);">
						<?php esc_html_e( 'View All Logs', 'mail-inspector' ); ?> &rarr;
					</a>
				</h3>

				<?php if ( empty( $logs ) ) : ?>
					<p style="text-align:center; padding:40px 0; color:var(--mi-text-muted);">
						<?php esc_html_e( 'No email sending activity logged yet.', 'mail-inspector' ); ?>
					</p>
				<?php else : ?>
					<table class="wp-list-table widefat striped" style="box-shadow:none; border:none; background:transparent;">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Date', 'mail-inspector' ); ?></th>
								<th><?php esc_html_e( 'Recipient', 'mail-inspector' ); ?></th>
								<th><?php esc_html_e( 'Subject', 'mail-inspector' ); ?></th>
								<th><?php esc_html_e( 'Status', 'mail-inspector' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'mail-inspector' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $logs as $log ) : ?>
								<tr>
									<td><?php echo esc_html( $log->created_at ); ?></td>
									<td><?php echo esc_html( $log->recipient ); ?></td>
									<td><strong><?php echo esc_html( $log->subject ); ?></strong></td>
									<td>
										<span class="mi-badge badge-<?php echo 'success' === $log->status ? 'success' : 'critical'; ?>">
											<?php echo esc_html( strtoupper( $log->status ) ); ?>
										</span>
									</td>
									<td>
										<a class="mi-action-link view" data-id="<?php echo esc_attr( $log->id ); ?>"><?php esc_html_e( 'Inspect', 'mail-inspector' ); ?></a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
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
