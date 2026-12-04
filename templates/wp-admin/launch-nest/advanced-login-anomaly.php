<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('Login anomaly', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Detect logins from new IP addresses, alert the account owner, and record evidence for incident response.', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Detection', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Anomaly settings', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="save_login_anomaly" />
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Enable login anomaly detection', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?> /> <span><?php esc_html_e('Enabled', 'launchnest-security'); ?></span></label>
			</div>
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Alert on new IP', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="alert_on_new_ip" value="1" <?php checked(!empty($settings['alert_on_new_ip'])); ?> /> <span><?php esc_html_e('Create alert + email user', 'launchnest-security'); ?></span></label>
			</div>
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Known IPs retained per user', 'launchnest-security'); ?></label>
				<input class="ln-input" type="number" min="3" name="max_known_ips" value="<?php echo esc_attr($settings['max_known_ips']); ?>" />
			</div>
			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save login anomaly settings', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Evidence', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Recent new-IP logins', 'launchnest-security'); ?></h2>
		</header>
		<?php if (empty($events)) : ?>
			<section class="ln-notice ln-notice--ok"><p class="ln-notice__text"><?php esc_html_e('No login anomalies recorded yet.', 'launchnest-security'); ?></p></section>
		<?php else : ?>
			<table class="ln-results-table">
				<thead>
					<tr>
						<th><?php esc_html_e('Time', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('User', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('IP', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('Device', 'launchnest-security'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($events as $event) : ?>
						<tr>
							<td><?php echo esc_html($event['time']); ?></td>
							<td><?php echo esc_html($event['login']); ?></td>
							<td><code><?php echo esc_html($event['ip']); ?></code></td>
							<td><?php echo esc_html($event['user_agent']); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
</div>
