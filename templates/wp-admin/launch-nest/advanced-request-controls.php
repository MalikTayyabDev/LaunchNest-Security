<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('Request controls', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Apply configurable rate limits to login, XML-RPC, and REST API endpoints to slow abuse without blocking normal traffic.', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Limits', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Endpoint rate limits', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="save_request_controls" />

			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Enable request controls', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?> /> <span><?php esc_html_e('Enabled', 'launchnest-security'); ?></span></label>
			</div>
			<div class="ln-field-row">
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('Login limit', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="1" name="login_limit" value="<?php echo esc_attr($settings['login_limit']); ?>" />
				</div>
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('Login window (sec)', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="10" name="login_window" value="<?php echo esc_attr($settings['login_window']); ?>" />
				</div>
			</div>
			<div class="ln-field-row">
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('XML-RPC limit', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="1" name="xmlrpc_limit" value="<?php echo esc_attr($settings['xmlrpc_limit']); ?>" />
				</div>
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('XML-RPC window (sec)', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="10" name="xmlrpc_window" value="<?php echo esc_attr($settings['xmlrpc_window']); ?>" />
				</div>
			</div>
			<div class="ln-field-row">
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('REST limit', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="1" name="rest_limit" value="<?php echo esc_attr($settings['rest_limit']); ?>" />
				</div>
				<div class="ln-field">
					<label class="ln-field__label"><?php esc_html_e('REST window (sec)', 'launchnest-security'); ?></label>
					<input class="ln-input" type="number" min="10" name="rest_window" value="<?php echo esc_attr($settings['rest_window']); ?>" />
				</div>
			</div>
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Temporary block duration (seconds)', 'launchnest-security'); ?></label>
				<input class="ln-input" type="number" min="30" name="block_seconds" value="<?php echo esc_attr($settings['block_seconds']); ?>" />
			</div>
			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save request controls', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>
</div>
