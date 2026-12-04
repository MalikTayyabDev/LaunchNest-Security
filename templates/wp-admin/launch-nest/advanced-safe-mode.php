<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('Emergency unlock', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Safe Mode is your escape hatch. If protections lock you out, open the secret unlock URL to clear temporary blocks and relax rate limits / virtual patches for a short window.', 'launchnest-security'); ?></p>
	</section>

	<?php if ($is_active) : ?>
		<section class="ln-notice ln-notice--warn">
			<h2 class="ln-notice__title"><?php esc_html_e('Safe Mode is active', 'launchnest-security'); ?></h2>
			<p class="ln-notice__text"><?php esc_html_e('Aggressive LaunchNest controls are temporarily relaxed. Deactivate when you are finished recovering access.', 'launchnest-security'); ?></p>
		</section>
	<?php endif; ?>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Configuration', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Safe Mode settings', 'launchnest-security'); ?></h2>
			<p class="ln-section__desc"><?php esc_html_e('Control the unlock URL and how long Safe Mode stays active.', 'launchnest-security'); ?></p>
		</header>

		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="save_safe_mode" />

			<div class="ln-field">
				<label class="ln-field__label" for="ln-safe-enabled"><?php esc_html_e('Emergency unlock URL', 'launchnest-security'); ?></label>
				<label class="ln-check">
					<input id="ln-safe-enabled" type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?> />
					<span><?php esc_html_e('Enabled', 'launchnest-security'); ?></span>
				</label>
			</div>

			<div class="ln-field">
				<label class="ln-field__label" for="ln-safe-minutes"><?php esc_html_e('Safe Mode duration (minutes)', 'launchnest-security'); ?></label>
				<input id="ln-safe-minutes" class="ln-input ln-input--compact" type="number" min="5" name="safe_mode_minutes" value="<?php echo esc_attr($settings['safe_mode_minutes']); ?>" />
			</div>

			<div class="ln-field">
				<label class="ln-field__label" for="ln-safe-rotate"><?php esc_html_e('Rotate unlock token', 'launchnest-security'); ?></label>
				<label class="ln-check">
					<input id="ln-safe-rotate" type="checkbox" name="rotate_token" value="1" />
					<span><?php esc_html_e('Generate a new token on save', 'launchnest-security'); ?></span>
				</label>
			</div>

			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save Safe Mode settings', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Emergency URL', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Store this privately', 'launchnest-security'); ?></h2>
			<p class="ln-section__desc"><?php esc_html_e('Anyone with this URL can temporarily relax LaunchNest protections. Keep it in a password manager or secure note.', 'launchnest-security'); ?></p>
		</header>
		<div class="ln-codeblock">
			<code><?php echo esc_html($unlock_url); ?></code>
		</div>
	</section>

	<section class="ln-section ln-section--flush">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Actions', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Manual control', 'launchnest-security'); ?></h2>
		</header>
		<div class="ln-toolbar">
			<form method="post">
				<?php wp_nonce_field('ln_security_advanced'); ?>
				<input type="hidden" name="ln_security_action" value="activate_safe_mode" />
				<button type="submit" class="ln-btn ln-btn--secondary"><?php esc_html_e('Activate Safe Mode now', 'launchnest-security'); ?></button>
			</form>
			<form method="post">
				<?php wp_nonce_field('ln_security_advanced'); ?>
				<input type="hidden" name="ln_security_action" value="deactivate_safe_mode" />
				<button type="submit" class="ln-btn ln-btn--ghost"><?php esc_html_e('Deactivate Safe Mode', 'launchnest-security'); ?></button>
			</form>
		</div>
	</section>
</div>
