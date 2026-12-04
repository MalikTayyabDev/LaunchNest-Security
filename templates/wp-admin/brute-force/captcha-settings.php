<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<form action="" id="ln-captcha-settings-form">
	<?php
	$templates = array(
		'wordpress-forms' => array(
			'title' => __('Wordpress forms', 'launchnest-security'),
		),
		'woo-captcha' => array(
			'title' => __('Woocommerce forms', 'launchnest-security'),
			'display_condition_callback' => array('LN_Security_Utility', 'is_woocommerce_plugin_active'),
		),
		'other-plugins' => array(
			'title' => __('Other forms', 'launchnest-security'),
			'display_condition_callback' => array('LN_Security_Utility', 'is_other_form_plugins_active'),
		),
	);

	$ln_security->include_template('wp-admin/brute-force/captcha-provider.php', false, $captcha_settings_data);

	$templates = apply_filters('ln_modify_captcha_settings_template', $templates);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce check occurred outside of template.
	$subtab = isset($_GET['subtab']) ? sanitize_text_field(wp_unslash($_GET['subtab'])) : '';
	?>
	<div id="ln-captcha-options" <?php if ('none' === $captcha_settings_data['ln_default_captcha']) echo 'class="aio_hidden"'; ?>>
		<div class="ln-postbox-container">
			<div class="ln-rules">
				<h3 class="hndle"><?php esc_html_e('Settings', 'launchnest-security'); ?></h3>
				<div id="ln-rule-search">
					<span class="dashicons dashicons-search"></span>
					<input type="text" placeholder="<?php esc_html_e('Search', 'launchnest-security'); ?>" class="ln-search">
					<span class="dashicons dashicons-no-alt clear-search"></span>
				</div>
				<ul class="ln-rule-list">
					<?php
					if (empty($templates)) return;
					$first_template = reset($templates);
					$first_title = $first_template['title'];

					foreach ($templates as $key => $template) {
						// Check if the current title is the first title
						$title = $template['title'];
						$active_class = ($key === $subtab || (empty($subtab) && $title === $first_title)) ? "ln-active" : '';
						
						echo '<li data-template="'.esc_attr($key).'" class="ln-template-list-item '.esc_attr($active_class).'"><span class="ln-rule-title">'.esc_html($title).'</span></li>';
					}
					?>
				</ul>
			</div>
			<div class="ln-settings">
				<?php
				foreach ($templates as $key => $template) {
					$ln_security->include_template('wp-admin/brute-force/partials/' . esc_attr($key) . '.php', false, $captcha_settings_data);
				}
				?>
			</div>
		</div>
	</div>
	<div class="ln-actions">
		<?php submit_button(__('Save settings', 'launchnest-security'), 'primary', 'lnsec_save_captcha_settings');?>
	</div>
</form>