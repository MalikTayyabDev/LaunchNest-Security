<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<h2><?php esc_html_e('.htaccess firewall settings', 'launchnest-security'); ?></h2>
<form action="" id="ln-htaccess-firewall-settings-form">
	<?php

	$templates = array(
		'basic-firewall-settings' => array(
			'title' => __('Basic firewall settings', 'launchnest-security')
		),
		'block-debug-log' => array(
			'title' => __('Block debug log', 'launchnest-security')
		),
		'listing-directory-contents' => array(
			'title' => __('Listing directory content', 'launchnest-security')
		),
	);

	$templates = apply_filters('ln_modify_htaccess_firewall_rules_template', $templates);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce.
	$subtab = isset($_GET['subtab']) ? sanitize_text_field(wp_unslash($_GET['subtab'])) : '';
	?>
	<div class="ln-postbox-container">
		<div class="ln-rules">
			<h3 class="hndle"><?php esc_html_e('Rules', 'launchnest-security'); ?></h3>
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
					echo '<li data-template="'.esc_attr($key).'" class="'.esc_attr($class).'"><span class="ln-rule-title">'.esc_attr($title).'</span></li>';
				}
				?>
			</ul>
		</div>
		<div class="ln-settings">
			<?php
			foreach ($templates as $key => $template) {
				$ln_security->include_template('wp-admin/firewall/partials/' . $key . '.php', false, $htaccess_rules_data);
			}
			?>
		</div>
	</div>
	<div class="ln-actions">
		<input type="submit" name="ln_apply_htaccess_firewall_settings" value="<?php esc_html_e('Save .htaccess firewall settings', 'launchnest-security'); ?>" class="button-primary">
	</div>
</form>