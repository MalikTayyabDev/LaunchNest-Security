<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('Quarantine', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Quarantine suspicious files under wp-content, then restore or permanently delete after review.', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('New item', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Quarantine a file', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="quarantine_file" />
			<div class="ln-field">
				<label class="ln-field__label" for="ln-q-path"><?php esc_html_e('File path', 'launchnest-security'); ?></label>
				<input id="ln-q-path" class="ln-input ln-input--wide" type="text" name="file_path" placeholder="wp-content/uploads/suspicious.php" required />
				<p class="description"><?php esc_html_e('Absolute path or path relative to the WordPress root. Only wp-content files are allowed.', 'launchnest-security'); ?></p>
			</div>
			<div class="ln-field">
				<label class="ln-field__label" for="ln-q-reason"><?php esc_html_e('Reason', 'launchnest-security'); ?></label>
				<input id="ln-q-reason" class="ln-input ln-input--wide" type="text" name="reason" placeholder="<?php esc_attr_e('Suspicious malware pattern', 'launchnest-security'); ?>" />
			</div>
			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary" onclick="return confirm('Quarantine this file now?');"><?php esc_html_e('Quarantine file', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Vault', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Quarantined items', 'launchnest-security'); ?></h2>
		</header>
		<?php if (empty($items)) : ?>
			<section class="ln-notice ln-notice--ok"><p class="ln-notice__text"><?php esc_html_e('No files are currently quarantined.', 'launchnest-security'); ?></p></section>
		<?php else : ?>
			<table class="ln-results-table">
				<thead>
					<tr>
						<th><?php esc_html_e('When', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('File', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('Reason', 'launchnest-security'); ?></th>
						<th><?php esc_html_e('Actions', 'launchnest-security'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($items as $item) : ?>
						<tr>
							<td><?php echo esc_html($item['time']); ?></td>
							<td><code><?php echo esc_html($item['relative']); ?></code></td>
							<td><?php echo esc_html($item['reason']); ?></td>
							<td>
								<div class="ln-toolbar">
									<form method="post">
										<?php wp_nonce_field('ln_security_advanced'); ?>
										<input type="hidden" name="ln_security_action" value="restore_quarantine" />
										<input type="hidden" name="quarantine_id" value="<?php echo esc_attr($item['id']); ?>" />
										<button type="submit" class="ln-btn ln-btn--secondary"><?php esc_html_e('Restore', 'launchnest-security'); ?></button>
									</form>
									<form method="post">
										<?php wp_nonce_field('ln_security_advanced'); ?>
										<input type="hidden" name="ln_security_action" value="delete_quarantine" />
										<input type="hidden" name="quarantine_id" value="<?php echo esc_attr($item['id']); ?>" />
										<button type="submit" class="ln-btn ln-btn--ghost" onclick="return confirm('Permanently delete this quarantined file?');"><?php esc_html_e('Delete', 'launchnest-security'); ?></button>
									</form>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
</div>
