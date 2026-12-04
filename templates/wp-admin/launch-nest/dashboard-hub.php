<?php
if (!defined('ABSPATH')) {
	exit;
}
$pct = $achievable > 0 ? min(100, round(($score / $achievable) * 100)) : 0;
if ($pct >= 85) {
	$grade = __('Excellent', 'launchnest-security');
	$grade_class = 'ln-pill--ok';
} elseif ($pct >= 70) {
	$grade = __('Strong', 'launchnest-security');
	$grade_class = 'ln-pill--ok';
} elseif ($pct >= 45) {
	$grade = __('Good', 'launchnest-security');
	$grade_class = 'ln-pill--warn';
} else {
	$grade = __('Needs work', 'launchnest-security');
	$grade_class = 'ln-pill--danger';
}
if (!isset($manual_gaps) || !is_array($manual_gaps)) {
	$manual_gaps = array();
}
if (!isset($active_preset)) {
	$active_preset = '';
}
?>
<div class="ln-page ln-dashboard">
	<?php
	if (class_exists('LN_Admin_UI')) {
		LN_Admin_UI::maybe_render_notice();
	}
	if (class_exists('LN_Welcome')) {
		echo LN_Welcome::render_full_welcome(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>

	<section class="ln-dash-hero">
		<div class="ln-dash-hero__score">
			<div class="ln-meter" style="--ln-meter: <?php echo esc_attr((string) $pct); ?>;">
				<span class="ln-meter__value"><?php echo esc_html((string) $pct); ?>%</span>
				<span class="ln-meter__label"><?php esc_html_e('Strength', 'launchnest-security'); ?></span>
			</div>
			<div class="ln-dash-hero__meta">
				<p class="ln-section__eyebrow"><?php esc_html_e('Security loop', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('Protect · Prove · Recover', 'launchnest-security'); ?></h2>
				<p class="ln-body">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: points, 2: achievable, 3: grade */
							__('Score %1$s / %2$s — %3$s', 'launchnest-security'),
							(string) $score,
							(string) $achievable,
							$grade
						)
					);
					?>
				</p>
				<span class="ln-pill <?php echo esc_attr($grade_class); ?>"><?php echo esc_html($grade); ?></span>
				<?php if ($active_preset) : ?>
					<span class="ln-pill ln-pill--ok"><?php echo esc_html(sprintf(/* translators: %s: preset id */ __('Preset: %s', 'launchnest-security'), ucfirst($active_preset))); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<div class="ln-dash-hero__actions ln-toolbar">
			<a class="ln-btn ln-btn--primary" href="#ln-security-presets"><?php esc_html_e('Apply a preset', 'launchnest-security'); ?></a>
			<a class="ln-btn ln-btn--secondary" href="#ln-scans-report"><?php esc_html_e('Scans & daily report', 'launchnest-security'); ?></a>
			<a class="ln-btn ln-btn--secondary" href="<?php echo esc_url(admin_url('admin.php?page=' . (defined('LNSEC_SETUP_MENU_SLUG') ? LNSEC_SETUP_MENU_SLUG : 'lnsec_setup'))); ?>"><?php esc_html_e('Open setup wizard', 'launchnest-security'); ?></a>
			<a class="ln-btn ln-btn--secondary" href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG)); ?>"><?php esc_html_e('Command Center', 'launchnest-security'); ?></a>
		</div>
	</section>

	<?php if (!empty($manual_gaps)) : ?>
	<section class="ln-section ln-score-gaps">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Finish for a perfect score', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Manual steps remaining', 'launchnest-security'); ?></h2>
			<p class="ln-body"><?php esc_html_e('Presets enable every safe automatic control. These items need a one-time human decision and are why the meter may sit below 100%.', 'launchnest-security'); ?></p>
		</header>
		<ul class="ln-loop-list">
			<?php foreach ($manual_gaps as $gap) : ?>
				<li>
					<a href="<?php echo esc_url($gap['url']); ?>"><?php echo esc_html($gap['label']); ?></a>
					<span class="ln-pill ln-pill--warn"><?php echo esc_html('+' . (int) $gap['points']); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endif; ?>

	<?php
	if (class_exists('LN_Security_Presets')) {
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/partials/security-presets.php';
	}

	if (!isset($malware_scan) || !is_array($malware_scan)) {
		$malware_scan = array();
	}
	if (!isset($db_scan) || !is_array($db_scan)) {
		$db_scan = array();
	}
	if (!isset($supply_scan) || !is_array($supply_scan)) {
		$supply_scan = array();
	}
	if (!isset($scheduler) || !is_array($scheduler)) {
		$scheduler = array();
	}
	if (!isset($daily_summary) || !is_array($daily_summary)) {
		$daily_summary = array();
	}

	$malware_findings = isset($malware_scan['findings']) && is_array($malware_scan['findings']) ? count($malware_scan['findings']) : 0;
	$malware_at = isset($malware_scan['scanned_at']) ? $malware_scan['scanned_at'] : '';
	$db_findings = isset($db_scan['counts']['total']) ? (int) $db_scan['counts']['total'] : (isset($db_scan['findings']) && is_array($db_scan['findings']) ? count($db_scan['findings']) : 0);
	$db_at = isset($db_scan['scanned_at']) ? $db_scan['scanned_at'] : '';
	$supply_findings = isset($supply_scan['counts']['total']) ? (int) $supply_scan['counts']['total'] : (isset($supply_scan['findings']) && is_array($supply_scan['findings']) ? count($supply_scan['findings']) : 0);
	$supply_at = isset($supply_scan['scanned_at']) ? $supply_scan['scanned_at'] : '';
	$digest_at = isset($scheduler['last_run']) ? $scheduler['last_run'] : '';
	$digest_enabled = !empty($scheduler['enabled']);
	$digest_email = !empty($scheduler['email_enabled']);
	?>

	<section class="ln-section ln-dash-evidence" id="ln-scans-report">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Prove', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Scans & daily report', 'launchnest-security'); ?></h2>
			<p class="ln-body"><?php esc_html_e('Latest results live here. Run a full suite now, or generate today’s digest (email goes to the site admin when enabled).', 'launchnest-security'); ?></p>
		</header>

		<div class="ln-dash-evidence__actions ln-toolbar">
			<form method="post" action="">
				<?php wp_nonce_field('ln_security_advanced'); ?>
				<input type="hidden" name="ln_security_action" value="run_dashboard_scans" />
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Run scans now', 'launchnest-security'); ?></button>
			</form>
			<form method="post" action="">
				<?php wp_nonce_field('ln_security_advanced'); ?>
				<input type="hidden" name="ln_security_action" value="run_daily_digest_now" />
				<button type="submit" class="ln-btn ln-btn--secondary"><?php esc_html_e('Generate daily report', 'launchnest-security'); ?></button>
			</form>
			<a class="ln-btn ln-btn--secondary" href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_TOOLS_MENU_SLUG . '&tab=scheduler')); ?>"><?php esc_html_e('Scheduler settings', 'launchnest-security'); ?></a>
		</div>

		<div class="ln-dash-evidence__grid">
			<article class="ln-dash-evidence__card">
				<p class="ln-card__eyebrow"><?php esc_html_e('Malware & integrity', 'launchnest-security'); ?></p>
				<h3 class="ln-card__title">
					<?php
					echo esc_html(
						$malware_at
							? sprintf(
								/* translators: %d: finding count */
								_n('%d finding', '%d findings', $malware_findings, 'launchnest-security'),
								$malware_findings
							)
							: __('Not scanned yet', 'launchnest-security')
					);
					?>
				</h3>
				<p class="ln-body">
					<?php
					echo esc_html(
						$malware_at
							? sprintf(
								/* translators: %s: datetime */
								__('Last run: %s', 'launchnest-security'),
								$malware_at
							)
							: __('Click “Run scans now” to create the first result.', 'launchnest-security')
					);
					?>
				</p>
				<span class="ln-pill <?php echo $malware_findings ? 'ln-pill--danger' : ($malware_at ? 'ln-pill--ok' : 'ln-pill--warn'); ?>">
					<?php echo esc_html($malware_findings ? __('Review', 'launchnest-security') : ($malware_at ? __('Clean', 'launchnest-security') : __('Pending', 'launchnest-security'))); ?>
				</span>
			</article>

			<article class="ln-dash-evidence__card">
				<p class="ln-card__eyebrow"><?php esc_html_e('Database content', 'launchnest-security'); ?></p>
				<h3 class="ln-card__title">
					<?php
					echo esc_html(
						$db_at
							? sprintf(
								/* translators: %d: finding count */
								_n('%d finding', '%d findings', $db_findings, 'launchnest-security'),
								$db_findings
							)
							: __('Not scanned yet', 'launchnest-security')
					);
					?>
				</h3>
				<p class="ln-body">
					<?php
					echo esc_html(
						$db_at
							? sprintf(__('Last run: %s', 'launchnest-security'), $db_at)
							: __('No database scan on record.', 'launchnest-security')
					);
					?>
				</p>
				<span class="ln-pill <?php echo $db_findings ? 'ln-pill--warn' : ($db_at ? 'ln-pill--ok' : 'ln-pill--warn'); ?>">
					<?php echo esc_html($db_findings ? __('Review', 'launchnest-security') : ($db_at ? __('Clean', 'launchnest-security') : __('Pending', 'launchnest-security'))); ?>
				</span>
			</article>

			<article class="ln-dash-evidence__card">
				<p class="ln-card__eyebrow"><?php esc_html_e('Supply chain', 'launchnest-security'); ?></p>
				<h3 class="ln-card__title">
					<?php
					echo esc_html(
						$supply_at
							? sprintf(
								/* translators: %d: finding count */
								_n('%d finding', '%d findings', $supply_findings, 'launchnest-security'),
								$supply_findings
							)
							: __('Not scanned yet', 'launchnest-security')
					);
					?>
				</h3>
				<p class="ln-body">
					<?php
					echo esc_html(
						$supply_at
							? sprintf(__('Last run: %s', 'launchnest-security'), $supply_at)
							: __('No supply-chain scan on record.', 'launchnest-security')
					);
					?>
				</p>
				<span class="ln-pill <?php echo $supply_findings ? 'ln-pill--warn' : ($supply_at ? 'ln-pill--ok' : 'ln-pill--warn'); ?>">
					<?php echo esc_html($supply_findings ? __('Review', 'launchnest-security') : ($supply_at ? __('Clean', 'launchnest-security') : __('Pending', 'launchnest-security'))); ?>
				</span>
			</article>

			<article class="ln-dash-evidence__card ln-dash-evidence__card--digest">
				<p class="ln-card__eyebrow"><?php esc_html_e('Daily report', 'launchnest-security'); ?></p>
				<h3 class="ln-card__title">
					<?php
					echo esc_html(
						$digest_at
							? sprintf(__('Last digest: %s', 'launchnest-security'), $digest_at)
							: __('No daily report yet', 'launchnest-security')
					);
					?>
				</h3>
				<?php if (!empty($daily_summary)) : ?>
					<ul class="ln-dash-evidence__digest-list">
						<li><?php echo esc_html(sprintf(__('Malware: %d', 'launchnest-security'), isset($daily_summary['malware_findings']) ? (int) $daily_summary['malware_findings'] : 0)); ?></li>
						<li><?php echo esc_html(sprintf(__('Database: %d', 'launchnest-security'), isset($daily_summary['db_findings']) ? (int) $daily_summary['db_findings'] : 0)); ?></li>
						<li><?php echo esc_html(sprintf(__('Supply-chain: %d', 'launchnest-security'), isset($daily_summary['supply_chain_findings']) ? (int) $daily_summary['supply_chain_findings'] : 0)); ?></li>
						<li><?php echo esc_html(sprintf(__('Admin monitor: %s', 'launchnest-security'), isset($daily_summary['admin_status']) ? (string) $daily_summary['admin_status'] : '—')); ?></li>
					</ul>
				<?php else : ?>
					<p class="ln-body"><?php esc_html_e('Generate a report now, or wait for the daily schedule after applying Recommended.', 'launchnest-security'); ?></p>
				<?php endif; ?>
				<p class="ln-dash-evidence__meta">
					<span class="ln-pill <?php echo $digest_enabled ? 'ln-pill--ok' : 'ln-pill--warn'; ?>"><?php echo esc_html($digest_enabled ? __('Schedule on', 'launchnest-security') : __('Schedule off', 'launchnest-security')); ?></span>
					<span class="ln-pill <?php echo $digest_email ? 'ln-pill--ok' : 'ln-pill--warn'; ?>"><?php echo esc_html($digest_email ? __('Email on', 'launchnest-security') : __('Email off', 'launchnest-security')); ?></span>
				</p>
			</article>
		</div>
	</section>

	<div class="ln-loop-grid">
		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php esc_html_e('1 · Protect', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('Stop attacks early', 'launchnest-security'); ?></h2>
			</header>
			<ul class="ln-loop-list">
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_FIREWALL_MENU_SLUG . '&tab=cve-pack')); ?>"><?php esc_html_e('CVE Patch Pack', 'launchnest-security'); ?></a> <span class="ln-pill <?php echo !empty($cve_on) ? 'ln-pill--ok' : 'ln-pill--warn'; ?>"><?php echo esc_html(!empty($cve_on) ? __('On', 'launchnest-security') : __('Off', 'launchnest-security')); ?></span></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_FIREWALL_MENU_SLUG . '&tab=virtual-patch')); ?>"><?php esc_html_e('Virtual patching', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_FIREWALL_MENU_SLUG . '&tab=request-controls')); ?>"><?php esc_html_e('Request controls', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_USER_SECURITY_MENU_SLUG . '&tab=login-anomaly')); ?>"><?php esc_html_e('Login anomaly', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_USER_SECURITY_MENU_SLUG . '&tab=login-lockout')); ?>"><?php esc_html_e('Login lockout', 'launchnest-security'); ?></a></li>
			</ul>
		</section>

		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php esc_html_e('2 · Prove', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('Detect & evidence', 'launchnest-security'); ?></h2>
			</header>
			<ul class="ln-loop-list">
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_FILESCAN_MENU_SLUG . '&tab=ln-malware')); ?>"><?php esc_html_e('Malware & integrity', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_FILESCAN_MENU_SLUG . '&tab=supply-chain')); ?>"><?php esc_html_e('Supply chain', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_DB_SEC_MENU_SLUG . '&tab=content-scan')); ?>"><?php esc_html_e('Database content scan', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_FIREWALL_MENU_SLUG . '&tab=waf')); ?>"><?php esc_html_e('WAF analytics', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_USER_SECURITY_MENU_SLUG . '&tab=admin-monitor')); ?>"><?php esc_html_e('Admin monitor', 'launchnest-security'); ?></a></li>
			</ul>
		</section>

		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php esc_html_e('3 · Recover', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('Stay online', 'launchnest-security'); ?></h2>
			</header>
			<ul class="ln-loop-list">
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_TOOLS_MENU_SLUG . '&tab=safe-mode')); ?>"><?php esc_html_e('Safe Mode', 'launchnest-security'); ?></a> <span class="ln-pill <?php echo !empty($safe_mode_active) ? 'ln-pill--warn' : 'ln-pill--ok'; ?>"><?php echo esc_html(!empty($safe_mode_active) ? __('Active', 'launchnest-security') : __('Standby', 'launchnest-security')); ?></span></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_FILESYSTEM_MENU_SLUG . '&tab=quarantine')); ?>"><?php esc_html_e('Quarantine', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_TOOLS_MENU_SLUG . '&tab=scheduler')); ?>"><?php esc_html_e('Scheduled scans', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_TOOLS_MENU_SLUG . '&tab=alerts')); ?>"><?php esc_html_e('Security alerts', 'launchnest-security'); ?></a></li>
				<li><a href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&tab=locked-ip')); ?>"><?php esc_html_e('Locked IPs', 'launchnest-security'); ?></a></li>
			</ul>
		</section>
	</div>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Evidence', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Recent security alerts', 'launchnest-security'); ?></h2>
		</header>
		<?php if (empty($alerts)) : ?>
			<section class="ln-notice ln-notice--ok"><p class="ln-notice__text"><?php esc_html_e('No alerts yet — keep scanning on schedule.', 'launchnest-security'); ?></p></section>
		<?php else : ?>
			<?php foreach (array_slice($alerts, 0, 5) as $alert) : ?>
				<div class="ln-alert-item <?php echo ('critical' === $alert['severity']) ? 'ln-alert-item--critical' : ''; ?>">
					<p class="ln-alert-item__title"><?php echo esc_html($alert['title']); ?></p>
					<p class="ln-alert-item__evidence"><?php echo esc_html($alert['evidence']); ?></p>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</section>

	<?php if (!empty($categories)) : ?>
		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php esc_html_e('Strength meter breakdown', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('Points by area', 'launchnest-security'); ?></h2>
			</header>
			<div class="ln-advanced-grid">
				<?php foreach ($categories as $category_key => $category) : ?>
					<?php
					if (!is_array($category)) {
						continue;
					}
					$cat_label = isset($category['name']) ? $category['name'] : (string) $category_key;
					$achieved = isset($category['achieved_points']) ? (int) $category['achieved_points'] : 0;
					$possible = isset($category['achievable_points']) ? (int) $category['achievable_points'] : 0;
					?>
					<div class="ln-card">
						<p class="ln-card__eyebrow"><?php echo esc_html($cat_label); ?></p>
						<h3 class="ln-card__title"><?php echo esc_html($achieved . ' / ' . $possible); ?></h3>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</div>
