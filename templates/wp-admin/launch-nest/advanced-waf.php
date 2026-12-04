<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('WAF analytics', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Track blocked probes and rate-limit events. Repeat offenders can be auto-added to the permanent IP block list.', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Settings', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Auto-block', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="save_waf" />
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Auto-block repeat offenders', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="auto_block_enabled" value="1" <?php checked(!empty($settings['auto_block_enabled'])); ?> /> <span><?php esc_html_e('Enabled', 'launchnest-security'); ?></span></label>
			</div>
			<div class="ln-field-row">
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('Event threshold', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="3" name="auto_block_threshold" value="<?php echo esc_attr($settings['auto_block_threshold']); ?>" />
				</div>
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('Window (seconds)', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="60" name="auto_block_window" value="<?php echo esc_attr($settings['auto_block_window']); ?>" />
				</div>
			</div>
			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save WAF settings', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>

	<section class="ln-section ln-section--flush">
		<form method="post" class="ln-toolbar">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="clear_waf_events" />
			<button type="submit" class="ln-btn ln-btn--ghost" onclick="return confirm('Clear all WAF events?');"><?php esc_html_e('Clear events', 'launchnest-security'); ?></button>
		</form>
	</section>

	<div class="ln-advanced-grid">
		<div class="ln-card">
			<p class="ln-card__eyebrow"><?php esc_html_e('Total events', 'launchnest-security'); ?></p>
			<h3 class="ln-card__title"><?php echo esc_html((string) $stats['total']); ?></h3>
		</div>
		<?php foreach ($stats['by_source'] as $source => $count) : ?>
			<div class="ln-card">
				<p class="ln-card__eyebrow"><?php echo esc_html($source); ?></p>
				<h3 class="ln-card__title"><?php echo esc_html((string) $count); ?></h3>
			</div>
		<?php endforeach; ?>
	</div>

	<?php if (!empty($stats['top_ips'])) : ?>
		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php esc_html_e('IPs', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('Top offending IPs', 'launchnest-security'); ?></h2>
			</header>
			<table class="ln-results-table">
				<thead>
					<tr>
						<th><?php esc_html_e('IP', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('Events', 'launchnest-security'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($stats['top_ips'] as $ip => $count) : ?>
						<tr>
							<td><code><?php echo esc_html($ip); ?></code></td>
							<td><?php echo esc_html((string) $count); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
	<?php endif; ?>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Feed', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Recent WAF events', 'launchnest-security'); ?></h2>
		</header>
		<?php if (empty($events)) : ?>
			<section class="ln-notice ln-notice--ok"><p class="ln-notice__text"><?php esc_html_e('No WAF events recorded yet.', 'launchnest-security'); ?></p></section>
		<?php else : ?>
			<table class="ln-results-table">
				<thead>
					<tr>
						<th><?php esc_html_e('Time', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('Source', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('Rule', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('IP', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('Message', 'launchnest-security'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach (array_slice($events, 0, 50) as $event) : ?>
						<tr>
							<td><?php echo esc_html($event['time']); ?></td>
							<td><?php echo esc_html($event['source']); ?></td>
							<td><?php echo esc_html($event['rule']); ?></td>
							<td><code><?php echo esc_html($event['ip']); ?></code></td>
							<td><?php echo esc_html($event['message']); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
</div>
