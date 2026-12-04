<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('File protection', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<?php
		$ln_info_msg = __('These features help protect your files and assets.', 'launchnest-security');
		echo '<p>'.esc_html($ln_info_msg) . ' ' . esc_html__('Protecting your files and assets can help prevent unauthorized users from accessing sensitive information and using server resources.', 'launchnest-security').'</p>';
	?>
</div>
<div id="ln-file-protection-settings-message" ></div>
<form action="" method="POST" id="ln-file-protection-settings-form">
	<?php
	$templates = array(
		'wp-file-access' => array(
			'title' => __('Delete default WP files', 'launchnest-security')
		),
		'prevent-hotlinks' => array(
			'title' => __('Prevent hotlinking', 'launchnest-security')
		),
		'php-file-editing' => array(
			'title' => __('Disable PHP file editing', 'launchnest-security')
		),
	);
	$templates = apply_filters('ln_modify_file_protection_template', $templates);
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce.
	$subtab = isset($_GET['subtab']) ? sanitize_text_field(wp_unslash($_GET['subtab'])) : '';
	?>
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
					$class = ($key === $subtab || (empty($subtab) && $title === $first_title)) ? 'ln-active' : '';
					echo '<li data-template="'.esc_attr($key).'" class="'.esc_attr($class).'"><span class="ln-rule-title">'.esc_html($title).'</span></li>';
				}
				?>
			</ul>
		</div>
		<div class="ln-settings">
			<?php
			foreach ($templates as $key => $template) {
				$ln_security->include_template('wp-admin/filesystem-security/partials/' . $key . '.php', false, array('show_disallow_file_edit_warning' => $show_disallow_file_edit_warning));
			}
			?>
		</div>
	</div>
	<div class="ln-actions">
		<input type="submit" name="ln_save_file_protection" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>" class="button-primary">
	</div>
</form>

