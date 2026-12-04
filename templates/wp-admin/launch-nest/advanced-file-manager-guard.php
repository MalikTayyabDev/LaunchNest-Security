<?php
if (!defined('ABSPATH')) {
	exit;
}

$custom_blocked = isset($settings['custom_blocked_slugs']) && is_array($settings['custom_blocked_slugs'])
	? implode("\n", $settings['custom_blocked_slugs'])
	: '';
$custom_allow = isset($settings['custom_allow_slugs']) && is_array($settings['custom_allow_slugs'])
	? implode("\n", $settings['custom_allow_slugs'])
	: '';
$default_blocked = class_exists('LN_File_Manager_Guard') ? LN_File_Manager_Guard::default_blocked_slugs() : array();
$installed_blocked = isset($installed_blocked) && is_array($installed_blocked) ? $installed_blocked : array();
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('File Manager protection', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Block File Manager-related plugins from being installed (Add New or ZIP upload) or activated. Other plugins continue to work normally.', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Enforcement', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Protection settings', 'launchnest-security'); ?></h2>
		</header>
		<form method="post" class="ln-form">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="save_file_manager_guard" />

			<div class="ln-field">
				<label class="ln-field__label"><?php esc_html_e('Enable File Manager blocking', 'launchnest-security'); ?></label>
				<label class="ln-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?> /> <span><?php esc_html_e('Enabled', 'launchnest-security'); ?></span></label>
			</div>

			<div class="ln-field">
				<label class="ln-field__label" for="ln-fm-custom-blocked"><?php esc_html_e('Additional blocked plugin slugs', 'launchnest-security'); ?></label>
				<p class="ln-field__help"><?php esc_html_e('One slug per line (folder name under wp-content/plugins). Built-in File Manager slugs are always included while protection is on.', 'launchnest-security'); ?></p>
				<textarea class="ln-input" id="ln-fm-custom-blocked" name="custom_blocked_slugs" rows="6"><?php echo esc_textarea($custom_blocked); ?></textarea>
			</div>

			<div class="ln-field">
				<label class="ln-field__label" for="ln-fm-custom-allow"><?php esc_html_e('Allowlist overrides', 'launchnest-security'); ?></label>
				<p class="ln-field__help"><?php esc_html_e('Optional slugs that must never be blocked (for example a trusted media helper). One per line.', 'launchnest-security'); ?></p>
				<textarea class="ln-input" id="ln-fm-custom-allow" name="custom_allow_slugs" rows="4"><?php echo esc_textarea($custom_allow); ?></textarea>
			</div>

			<div class="ln-toolbar">
				<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Save File Manager protection', 'launchnest-security'); ?></button>
			</div>
		</form>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Built-in rules', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Default blocked slugs', 'launchnest-security'); ?></h2>
		</header>
		<p class="ln-section__text"><?php esc_html_e('These core rules cover WP File Manager, File Manager, File Manager Advanced, Filester, and related variants.', 'launchnest-security'); ?></p>
		<ul class="ln-list">
			<?php foreach ($default_blocked as $slug) : ?>
				<li><code><?php echo esc_html($slug); ?></code></li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Site status', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Installed matches on this site', 'launchnest-security'); ?></h2>
		</header>
		<?php if (empty($installed_blocked)) : ?>
			<p class="ln-section__text"><?php esc_html_e('No installed plugins currently match File Manager block rules.', 'launchnest-security'); ?></p>
		<?php else : ?>
			<ul class="ln-list">
				<?php foreach ($installed_blocked as $plugin_file => $name) : ?>
					<li>
						<strong><?php echo esc_html($name); ?></strong>
						— <code><?php echo esc_html($plugin_file); ?></code>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="ln-section__text"><?php esc_html_e('While protection is enabled, these plugins cannot be activated. If already active, LaunchNest deactivates them automatically.', 'launchnest-security'); ?></p>
		<?php endif; ?>
	</section>
</div>