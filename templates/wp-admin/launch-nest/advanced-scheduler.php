<?php
if (!defined('ABSPATH')) {
	exit;
}
$summary = array();
if (!empty($settings['last_summary'])) {
	$decoded = json_decode($settings['last_summary'], true);
	if (is_array($decoded)) {
		$summary = $decoded;
	}
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('Scheduled protection', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Run malware, database, admin-monitor, and supply-chain checks daily, then email a digest so issues are caught without babysitting the dashboard.', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Schedule', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Daily scan settings', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="save_scheduler" />

			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Daily schedule', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?> /> <span><?php esc_html_e('Enabled', 'launchnest-security'); ?></span></label>
			</div>
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Email digest', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="email_enabled" value="1" <?php checked(!empty($settings['email_enabled'])); ?> /> <span><?php esc_html_e('Send email after each run', 'launchnest-security'); ?></span></label>
			</div>
			<div class="ln-field">
				<label class="ln-field__label" for="ln-sched-recipients"><?php esc_html_e('Recipients (comma-separated)', 'launchnest-security'); ?></label>
				<input id="ln-sched-recipients" class="ln-input ln-input--wide" type="text" name="email_recipients" value="<?php echo esc_attr($settings['email_recipients']); ?>" />
			</div>
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Jobs included', 'launchnest-security'); ?></label>
				<div class="ln-check-stack">
					<label class="ln-check"><input type="checkbox" name="run_malware" value="1" <?php checked(!empty($settings['run_malware'])); ?> /> <span><?php esc_html_e('Malware & integrity', 'launchnest-security'); ?></span></label>
					<label class="ln-check"><input type="checkbox" name="run_database" value="1" <?php checked(!empty($settings['run_database'])); ?> /> <span><?php esc_html_e('Database scan', 'launchnest-security'); ?></span></label>
					<label class="ln-check"><input type="checkbox" name="run_admin_monitor" value="1" <?php checked(!empty($settings['run_admin_monitor'])); ?> /> <span><?php esc_html_e('Admin monitor', 'launchnest-security'); ?></span></label>
					<label class="ln-check"><input type="checkbox" name="run_supply_chain" value="1" <?php checked(!empty($settings['run_supply_chain'])); ?> /> <span><?php esc_html_e('Supply chain', 'launchnest-security'); ?></span></label>
				</div>
			</div>
			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save schedule', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Run now', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Manual suite', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-toolbar">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="run_scheduler_now" />
			<button type="submit" class="ln-btn ln-btn--secondary"><?php esc_html_e('Run full scan suite now', 'launchnest-security'); ?></button>
		</form>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Status', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Last & next run', 'launchnest-security'); ?></h2>
		</header>
		<p class="ln-body">
			<?php
			echo esc_html(
				sprintf(
					__('Last run: %1$s | Next run: %2$s', 'launchnest-security'),
					!empty($settings['last_run']) ? $settings['last_run'] : __('Never', 'launchnest-security'),
					$next ? gmdate('Y-m-d H:i:s', $next) . ' UTC' : __('Not scheduled', 'launchnest-security')
				)
			);
			?>
		</p>
		<?php if (!empty($summary)) : ?>
			<ul class="ln-list">
				<li><?php echo esc_html('Malware findings: ' . (isset($summary['malware_findings']) ? $summary['malware_findings'] : 0)); ?></li>
				<li><?php echo esc_html('DB findings: ' . (isset($summary['db_findings']) ? $summary['db_findings'] : 0)); ?></li>
				<li><?php echo esc_html('Admin status: ' . (isset($summary['admin_status']) ? $summary['admin_status'] : '')); ?></li>
				<li><?php echo esc_html('Critical alerts: ' . (isset($summary['critical_alerts']) ? $summary['critical_alerts'] : 0)); ?></li>
			</ul>
		<?php endif; ?>
	</section>
</div>
