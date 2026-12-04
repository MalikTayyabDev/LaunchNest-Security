<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('Virtual patching', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Block common exploit probes immediately — even before you update a vulnerable plugin or theme.', 'launchnest-security'); ?></p>
		<div class="ln-toolbar" style="margin-top:12px;">
			<a class="ln-btn ln-btn--secondary" href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG . '&tab=cve-pack')); ?>">
				<?php esc_html_e('Open CVE Patch Pack', 'launchnest-security'); ?>
			</a>
		</div>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Rules', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Patch catalogue', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="save_virtual_patch" />
			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Enable virtual patching', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?> /> <span><?php esc_html_e('Enabled', 'launchnest-security'); ?></span></label>
			</div>
			<?php foreach ($catalogue as $key => $label) : ?>
				<div class="ln-field">
					<label class="ln-field__label"><?php echo esc_html($label); ?></label>
					<label class="ln-check"><input type="checkbox" name="<?php echo esc_attr($key); ?>" value="1" <?php checked(!empty($settings[$key])); ?> /> <span><?php esc_html_e('Protect', 'launchnest-security'); ?></span></label>
				</div>
			<?php endforeach; ?>
			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save virtual patches', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>
</div>
