<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<form action="" id="ln-user-accounts-settings-form">
<?php
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- PCP error. Variable is not global.
	$templates = array(
		'wp-username' => array(
			'title' => __('Admin user security', 'launchnest-security'),
			'display_condition_callback' => 'is_super_admin',
		),
		'display-name' => array(
			'title' => __('Display name security', 'launchnest-security')
		),
		'user-enumeration' => array(
			'title' => __('User enumeration settings', 'launchnest-security'),
			'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_subsite_or_super_admin'),
		),
		'enforce-strong-password' => array(
			'title' => __('Password settings', 'launchnest-security'),
			'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_subsite_or_super_admin'),
		)
	);

	$templates = array_filter($templates, function($template) {
		return LN_Security_Utility::apply_callback_filter($template, 'display_condition_callback');
	});

	$template_keys = array_keys($templates);
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce.
	$raw_subtab = isset($_GET['subtab']) ? sanitize_text_field(wp_unslash($_GET['subtab'])) : '';
	$subtab = array_key_exists($raw_subtab, $templates) ? $raw_subtab : $template_keys[0];
?>
	<div class="ln-postbox-container">
		<div class="ln-rules">
			<h3 class="hndle"><?php esc_html_e('Settings', 'launchnest-security'); ?></h3>
			<div id="ln-rule-search">
				<span class="dashicons dashicons-search"></span>
				<input type="text" placeholder="<?php esc_attr_e('Search', 'launchnest-security'); ?>" class="ln-search">
				<span class="dashicons dashicons-no-alt clear-search"></span>
			</div>
			<ul class="ln-rule-list">
				<?php foreach ($templates as $key => $template) { ?>
					<li data-template="<?php echo esc_attr($key); ?>"<?php echo $key === $subtab ? ' class="ln-active"' : ''; ?>>
						<span class="ln-rule-title"><?php echo esc_html($template['title']); ?></span>
					</li>
				<?php } ?>
			</ul>
		</div>
		<div class="ln-settings">
			<?php foreach ($templates as $key => $template) {
				$ln_security->include_template(
					"wp-admin/user-security/partials/$key.php",
					false,
					array(
						'ln_feature_mgr' => $ln_feature_mgr,
						'user_accounts' => $user_accounts,
						'LN_Security_User_Security_Menu' => $LN_Security_User_Security_Menu,
					)
				);
			}
			// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			?>
		</div>
	</div>
	<?php if (LN_Security_Utility_Permissions::is_subsite_or_super_admin()) { ?>
	<div class="ln-actions">
		<input type="submit" name="ln_apply_user_account_settings" value="<?php esc_attr_e('Save user account settings', 'launchnest-security'); ?>" class="button-primary">
	</div>
	<?php } ?>
</form>
