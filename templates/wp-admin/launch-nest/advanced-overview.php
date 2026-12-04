<?php
if (!defined('ABSPATH')) {
	exit;
}

$malware_count = isset($malware['findings']) ? count($malware['findings']) : 0;
$db_count = isset($db['counts']['total']) ? (int) $db['counts']['total'] : 0;
$critical_alerts = LN_Security_Alerts::critical_count();
$waf_total = isset($waf_stats['total']) ? (int) $waf_stats['total'] : 0;
?>
<div class="ln-advanced-grid">
	<div class="ln-card">
		<p class="ln-card__eyebrow"><?php esc_html_e('Availability', 'launchnest-security'); ?></p>
		<h3 class="ln-card__title"><?php esc_html_e('Safe Mode', 'launchnest-security'); ?></h3>
		<p class="ln-card__body"><?php esc_html_e('Emergency unlock URL and temporary protection relaxation so the site never bricks admins.', 'launchnest-security'); ?></p>
		<div class="ln-card__meta">
			<span class="ln-pill <?php echo !empty($safe_mode_active) ? 'ln-pill--warn' : 'ln-pill--ok'; ?>">
				<?php echo esc_html(!empty($safe_mode_active) ? __('Active now', 'launchnest-security') : __('Standby', 'launchnest-security')); ?>
			</span>
		</div>
	</div>
	<div class="ln-card">
		<p class="ln-card__eyebrow"><?php esc_html_e('Automation', 'launchnest-security'); ?></p>
		<h3 class="ln-card__title"><?php esc_html_e('Scheduled Scans', 'launchnest-security'); ?></h3>
		<p class="ln-card__body">
			<?php
			echo esc_html(
				!empty($scheduler['last_run'])
					? sprintf(__('Last run: %s', 'launchnest-security'), $scheduler['last_run'])
					: __('No scheduled run completed yet.', 'launchnest-security')
			);
			?>
		</p>
		<div class="ln-card__meta">
			<span class="ln-pill <?php echo empty($scheduler['enabled']) ? 'ln-pill--warn' : 'ln-pill--ok'; ?>">
				<?php echo esc_html(empty($scheduler['enabled']) ? __('Disabled', 'launchnest-security') : __('Enabled', 'launchnest-security')); ?>
			</span>
		</div>
	</div>
	<div class="ln-card">
		<p class="ln-card__eyebrow"><?php esc_html_e('Protection', 'launchnest-security'); ?></p>
		<h3 class="ln-card__title"><?php esc_html_e('Malware & Integrity', 'launchnest-security'); ?></h3>
		<p class="ln-card__body"><?php esc_html_e('Detect suspicious PHP patterns and verify sampled WordPress core files.', 'launchnest-security'); ?></p>
		<div class="ln-card__meta">
			<span class="ln-pill <?php echo $malware_count ? 'ln-pill--danger' : 'ln-pill--ok'; ?>">
				<?php echo esc_html($malware_count ? sprintf(_n('%d finding', '%d findings', $malware_count, 'launchnest-security'), $malware_count) : __('Clean', 'launchnest-security')); ?>
			</span>
		</div>
	</div>
	<div class="ln-card">
		<p class="ln-card__eyebrow"><?php esc_html_e('Traffic', 'launchnest-security'); ?></p>
		<h3 class="ln-card__title"><?php esc_html_e('WAF Analytics', 'launchnest-security'); ?></h3>
		<p class="ln-card__body"><?php esc_html_e('Blocked probes, rate-limit hits, and auto-block decisions.', 'launchnest-security'); ?></p>
		<div class="ln-card__meta">
			<span class="ln-pill"><?php echo esc_html(sprintf(_n('%d event', '%d events', $waf_total, 'launchnest-security'), $waf_total)); ?></span>
		</div>
	</div>
	<div class="ln-card">
		<p class="ln-card__eyebrow"><?php esc_html_e('Accounts', 'launchnest-security'); ?></p>
		<h3 class="ln-card__title"><?php esc_html_e('Admin Monitor', 'launchnest-security'); ?></h3>
		<p class="ln-card__body"><?php echo esc_html(isset($admin['message']) ? $admin['message'] : ''); ?></p>
		<div class="ln-card__meta">
			<span class="ln-pill <?php echo (!empty($admin['unexpected'])) ? 'ln-pill--danger' : 'ln-pill--ok'; ?>">
				<?php echo esc_html(!empty($admin['unexpected']) ? __('Unexpected admins', 'launchnest-security') : __('Baseline OK', 'launchnest-security')); ?>
			</span>
		</div>
	</div>
	<div class="ln-card">
		<p class="ln-card__eyebrow"><?php esc_html_e('Content', 'launchnest-security'); ?></p>
		<h3 class="ln-card__title"><?php esc_html_e('Database Scan', 'launchnest-security'); ?></h3>
		<p class="ln-card__body"><?php esc_html_e('Find injected redirects, scripts, and suspicious option values.', 'launchnest-security'); ?></p>
		<div class="ln-card__meta">
			<span class="ln-pill <?php echo $db_count ? 'ln-pill--warn' : 'ln-pill--ok'; ?>">
				<?php echo esc_html($db_count ? sprintf(_n('%d match', '%d matches', $db_count, 'launchnest-security'), $db_count) : __('No matches', 'launchnest-security')); ?>
			</span>
		</div>
	</div>
</div>

<div class="ln-advanced-grid">
	<div class="ln-panel">
		<h3 class="ln-panel__title"><?php esc_html_e('Security actions', 'launchnest-security'); ?></h3>
		<div class="ln-action-list">
			<a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG . '&tab=malware')); ?>">
				<span><?php esc_html_e('Run malware scan', 'launchnest-security'); ?></span>
				<span aria-hidden="true">›</span>
			</a>
			<a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG . '&tab=supply-chain')); ?>">
				<span><?php esc_html_e('Check supply-chain checksums', 'launchnest-security'); ?></span>
				<span aria-hidden="true">›</span>
			</a>
			<a class="is-danger" href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG . '&tab=safe-mode')); ?>">
				<span><?php esc_html_e('Open Safe Mode', 'launchnest-security'); ?></span>
				<span aria-hidden="true">›</span>
			</a>
		</div>
	</div>
	<div class="ln-panel" style="background:linear-gradient(160deg,#0B1F3A 0%,#132A4D 100%);color:#fff;border:0;">
		<p class="ln-card__eyebrow" style="color:#C9A227;"><?php esc_html_e('LaunchNest', 'launchnest-security'); ?></p>
		<h3 class="ln-panel__title" style="color:#fff;"><?php esc_html_e('Protect · Prove · Recover', 'launchnest-security'); ?></h3>
		<p style="margin:0;color:rgba(255,255,255,0.75);font-size:13px;line-height:1.5;">
			<?php esc_html_e('CVE patches, supply-chain scans, WAF analytics, and evidence-backed alerts — all in one console.', 'launchnest-security'); ?>
		</p>
	</div>
</div>

<div class="ln-card">
	<p class="ln-card__eyebrow"><?php esc_html_e('Alerts', 'launchnest-security'); ?></p>
	<h3 class="ln-card__title"><?php esc_html_e('Recent security alerts', 'launchnest-security'); ?></h3>
	<p class="ln-card__body">
		<?php
		echo esc_html(
			$critical_alerts
				? sprintf(_n('%d critical alert needs review.', '%d critical alerts need review.', $critical_alerts, 'launchnest-security'), $critical_alerts)
				: __('No critical alerts right now.', 'launchnest-security')
		);
		?>
	</p>
	<?php if (!empty($alerts)) : ?>
		<?php foreach (array_slice($alerts, 0, 5) as $alert) : ?>
			<div class="ln-alert-item <?php echo ('critical' === $alert['severity']) ? 'ln-alert-item--critical' : ''; ?>">
				<p class="ln-alert-item__title"><?php echo esc_html($alert['title']); ?></p>
				<p class="ln-alert-item__evidence"><strong><?php esc_html_e('Evidence:', 'launchnest-security'); ?></strong> <?php echo esc_html($alert['evidence']); ?></p>
				<p class="ln-alert-item__action"><strong><?php esc_html_e('Recommended action:', 'launchnest-security'); ?></strong> <?php echo esc_html($alert['action']); ?></p>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
