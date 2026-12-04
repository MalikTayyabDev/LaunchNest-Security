<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('Login whitelist', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<p>
	<?php esc_html_e('The LaunchNest Security Whitelist feature gives you the option of only allowing certain IP addresses or ranges to have access to your WordPress login page.', 'launchnest-security'); ?>
	<br>
	<?php esc_html_e('This feature will deny login access for all IP addresses which are not in your whitelist as configured in the settings below.', 'launchnest-security'); ?>
	<br>
	<?php esc_html_e('By allowing/blocking IP addresses, you are using the most secure first line of defence because login access will only be granted to whitelisted IP addresses and other addresses will be blocked as soon as they try to access your login page.', 'launchnest-security');?>
	</p>
</div>
<div class="aio_grey_box">
	<p>
	<?php
	printf(
		/* translators: %s: Specific code that should not be translated. */
		esc_html__('If you are locked out by the login whitelist feature and you do not have a static IP address, define the following constant %s in wp-config.php to disable the feature.', 'launchnest-security'),
		'<strong>define(\'LN_DISABLE_LOGIN_WHITELIST\', true);</strong>'
	);
	?>
	</p>
</div>
<div class="aio_yellow_box">
	<p>
	<?php
		printf(
			/* translators: 1: Opening Brute force link, 2: Closing link tag 3: Rename login link 4: Open strong tag, 5: Close strong tag. */
			esc_html__('Attention: If in addition to enabling the white list feature, you also have one of the %1$sCookie-Based brute force login prevention%2$s or %3$sRename login page%2$s features enabled, %4$syou will still need to use your secret word or special slug in the URL when trying to access your WordPress login page%5$s.', 'launchnest-security'),
			'<a href="admin.php?page='.esc_attr(LNSEC_BRUTE_FORCE_MENU_SLUG).'&tab=cookie-based-brute-force-prevention" target="_blank">',
			'</a>',
			'<a href="admin.php?page='.esc_attr(LNSEC_BRUTE_FORCE_MENU_SLUG).'&tab=rename-login" target="_blank">',
			'<strong>',
			'</strong>'
		);
	?>
	<p>
	<?php esc_html_e('These features are NOT functionally related.', 'launchnest-security'); ?>
	<?php esc_html_e('Having both of them enabled on your site means you are creating 2 layers of security.', 'launchnest-security'); ?>
	</p>
</div>
<?php
	if (defined('LN_DISABLE_LOGIN_WHITELIST') && LN_DISABLE_LOGIN_WHITELIST) {
	$ln_security->include_template('notices/disable-login-whitelist.php');
	}
?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Login IP whitelist settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="whitelist-manager-ip-login-whitelisting-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("whitelist-manager-ip-login-whitelisting"); ?>
		</div>
		<form action="" id="ln-login-whitelist-settings-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable IP whitelisting', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want the whitelisting of selected IP addresses specified in the settings below', 'launchnest-security'), 'ln_enable_whitelisting', '1' == $ln_security->configs->get_value('ln_enable_whitelisting')); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_user_ip"><?php esc_html_e('Your current IP address', 'launchnest-security'); ?>:</label></th>
					<td>
					<input id="ln_user_ip" class="copy-to-clipboard" size="40" name="ln_user_ip" type="text" value="<?php echo esc_attr($your_ip_address); ?>" readonly>
					<br />
					<span id="ln-ipify-ip-address"></span>
					<input id="ln_user_ip_maybe_also" class="copy-to-clipboard aio_hidden" size="40" name="ln_user_ip_maybe_also" type="text" value=""  ip_maybe="<?php echo (true == $ip_v4) ? 'v6' : 'v4'; ?>" getting_text="<?php esc_html_e('getting...', 'launchnest-security'); ?>" readonly>
					<br />
					<span class="description"><?php esc_html_e('You can copy and paste the above address(es) in the text box below if you want to include it in your login whitelist.', 'launchnest-security'); ?></span>
					</td>
				</tr>
				<tr valign="top">
					<?php
					LN_Security_Utility_UI::ip_input_textarea(__('Enter whitelisted IP addresses:', 'launchnest-security'), 'ln_allowed_ip_addresses', $ln_allowed_ip_addresses, __('Enter one or more IP addresses or IP ranges you wish to include in your whitelist.', 'launchnest-security') . ' ' . __('Only the addresses specified here will have access to the WordPress login page.', 'launchnest-security'));
					?>
				</tr>
			</table>
			<?php submit_button(esc_html__('Save settings', 'launchnest-security'), 'primary', 'ln_save_whitelist_settings');?>
		</form>
	</div>
</div>