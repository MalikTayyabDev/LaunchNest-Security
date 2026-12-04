<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
<section class="ln-notice ln-notice--info">
	<h2 class="ln-notice__title"><?php esc_html_e('Supply chain', 'launchnest-security'); ?></h2>
	<p class="ln-notice__text"><?php esc_html_e('Supply-chain protection looks for known malware IOCs from recent plugin compromises, suspicious foothold plugins, and checksum mismatches against public plugin packages.', 'launchnest-security'); ?></p>
</section>

<section class="ln-section">
<header class="ln-section__header">
	<p class="ln-section__eyebrow"><?php esc_html_e('Settings', 'launchnest-security'); ?></p>
	<h2 class="ln-section__title"><?php esc_html_e('Scan options', 'launchnest-security'); ?></h2>
</header>
<form method="post" class="ln-form">
	<?php wp_nonce_field('ln_security_advanced'); ?>
	<input type="hidden" name="ln_security_action" value="save_supply_chain" />
	<table class="form-table">
		<tr>
			<th><?php esc_html_e('Enable supply-chain module', 'launchnest-security'); ?></th>
			<td><label><input type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?> /> <?php esc_html_e('Enabled', 'launchnest-security'); ?></label></td>
		</tr>
		<tr>
			<th><?php esc_html_e('Scan IOC signatures', 'launchnest-security'); ?></th>
			<td><label><input type="checkbox" name="scan_iocs" value="1" <?php checked(!empty($settings['scan_iocs'])); ?> /> <?php esc_html_e('Enabled', 'launchnest-security'); ?></label></td>
		</tr>
		<tr>
			<th><?php esc_html_e('Verify plugin checksums', 'launchnest-security'); ?></th>
			<td><label><input type="checkbox" name="scan_checksums" value="1" <?php checked(!empty($settings['scan_checksums'])); ?> /> <?php esc_html_e('Enabled', 'launchnest-security'); ?></label></td>
		</tr>
		<tr>
			<th><?php esc_html_e('Create alerts on findings', 'launchnest-security'); ?></th>
			<td><label><input type="checkbox" name="alert_on_findings" value="1" <?php checked(!empty($settings['alert_on_findings'])); ?> /> <?php esc_html_e('Enabled', 'launchnest-security'); ?></label></td>
		</tr>
		<tr>
			<th><?php esc_html_e('Max files per IOC pass', 'launchnest-security'); ?></th>
			<td><input type="number" min="100" name="max_files" value="<?php echo esc_attr($settings['max_files']); ?>" /></td>
		</tr>
	</table>
	<div class="ln-toolbar"><button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save supply-chain settings', 'launchnest-security'); ?></button></div>
</form>
</section>

<section class="ln-section ln-section--flush">
<form method="post" class="ln-toolbar">
	<?php wp_nonce_field('ln_security_advanced'); ?>
	<input type="hidden" name="ln_security_action" value="run_supply_chain_scan" />
	<button type="submit" class="ln-btn ln-btn--secondary"><?php esc_html_e('Run supply-chain scan now', 'launchnest-security'); ?></button>
</form>
</section>

<?php if (!empty($result)) : ?>
	<p>
		<?php
		echo esc_html(
			sprintf(
				__('Last scan: %1$s | Findings: %2$d (critical: %3$d)', 'launchnest-security'),
				isset($result['scanned_at']) ? $result['scanned_at'] : '',
				isset($result['counts']['total']) ? (int) $result['counts']['total'] : 0,
				isset($result['counts']['critical']) ? (int) $result['counts']['critical'] : 0
			)
		);
		?>
	</p>

	<?php if (!empty($result['findings'])) : ?>
		<table class="ln-results-table">
			<thead>
				<tr>
					<th><?php esc_html_e('Severity', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Finding', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Reference', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Details / action', 'launchnest-security'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($result['findings'] as $finding) : ?>
					<tr>
						<td><span class="ln-pill <?php echo ('critical' === $finding['severity']) ? 'ln-pill--danger' : 'ln-pill--warn'; ?>"><?php echo esc_html($finding['severity']); ?></span></td>
						<td><?php echo esc_html($finding['title']); ?></td>
						<td><code><?php echo esc_html($finding['ref']); ?></code></td>
						<td>
							<?php echo esc_html($finding['label']); ?><br />
							<small><?php echo esc_html($finding['recommendation']); ?></small>
							<?php if (!empty($finding['ref']) && false !== strpos($finding['ref'], 'wp-content/')) : ?>
								<form method="post" style="margin-top:8px;">
									<?php wp_nonce_field('ln_security_advanced'); ?>
									<input type="hidden" name="ln_security_action" value="quarantine_file" />
									<input type="hidden" name="file_path" value="<?php echo esc_attr($finding['ref']); ?>" />
									<input type="hidden" name="reason" value="<?php echo esc_attr($finding['title']); ?>" />
									<button type="submit" class="button button-secondary" onclick="return confirm('Quarantine this file?');"><?php esc_html_e('Quarantine', 'launchnest-security'); ?></button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<section class="ln-notice ln-notice--ok"><p class="ln-notice__text"><?php esc_html_e('No supply-chain IOCs or suspicious plugin markers found in this pass.', 'launchnest-security'); ?></p></section>
	<?php endif; ?>
<?php endif; ?>
</div>
