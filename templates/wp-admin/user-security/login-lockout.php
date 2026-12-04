<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('Login lockout configuration', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<p>
		<?php
		printf(
			/* translators: 1: Opening <strong> tag. 2: Closing </strong> tag. */
			esc_html__('One of the ways hackers try to compromise sites is via a %1$sBrute force login attack%2$s.', 'launchnest-security'),
			'<strong>',
			'</strong>',
		);
		?>
		<?php esc_html_e('This is where attackers use repeated login attempts until they guess the password.', 'launchnest-security'); ?>
		<br>
		<?php esc_html_e('Apart from choosing strong passwords, monitoring and blocking IP addresses which are involved in repeated login failures in a short period of time is a very effective way to stop these types of attacks.', 'launchnest-security'); ?>
		<br>
		<br>
		<?php
			printf(
				/* translators: 1: Opening link tag. 2: Closing link tag. */
				esc_html__('You may also want to checkout our %1$sCookie-based brute force login prevention%2$s feature for another secure way to protect against these types of attacks.', 'launchnest-security'),
				'<a href="admin.php?page='.esc_attr(LNSEC_BRUTE_FORCE_MENU_SLUG).'&tab=cookie-based-brute-force-prevention">',
				'</a>'
			);
		?>
	</p>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Login lockout options', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="user-login-login-lockdown-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("user-login-login-lockdown"); ?>
		</div>
		<form action="" method="POST" id="ln-user-login-lockdown-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable login lockout feature', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to turn on the login lockout feature', 'launchnest-security'), 'ln_enable_login_lockdown', '1' == $user_security_data['ln_enable_login_lockdown']); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Allow unlock requests', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to allow users to generate an automated unlock request link which will unlock their account', 'launchnest-security'), 'ln_allow_unlock_requests', '1' == $user_security_data['ln_allow_unlock_requests']); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_max_login_attempts"><?php esc_html_e('Max login attempts', 'launchnest-security'); ?>:</label></th>
					<td><input id="ln_max_login_attempts" type="number" min="1" name="ln_max_login_attempts" value="<?php echo esc_html($user_security_data['ln_max_login_attempts']); ?>" />
					<span class="description"><?php esc_html_e('Set the value for the maximum login retries before IP address is locked out', 'launchnest-security'); ?></span>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_retry_time_period"><?php esc_html_e('Login retry time period (min)', 'launchnest-security'); ?>:</label></th>
					<td><input id="ln_retry_time_period" type="number" min="1" name="ln_retry_time_period" value="<?php echo esc_html($user_security_data['ln_retry_time_period']); ?>" />
					<span class="description"><?php esc_html_e('If the maximum number of failed login attempts for a particular IP address occur within this time period the plugin will lock out that address', 'launchnest-security'); ?></span>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_lockout_time_length"><?php esc_html_e('Minimum lockout time length', 'launchnest-security'); ?>:</label>
					</th>
					<td>
					<input type="number" min="1" name="ln_lockout_time_length" id="ln_lockout_time_length" value="<?php echo esc_attr($user_security_data['ln_lockout_time_length']); ?>" />
					<span class="description">
						<?php
						echo esc_html__('Set the minimum time period in minutes of lockout.', 'launchnest-security') . ' ' . esc_html__('This failed login lockout time will be tripled on each failed login.', 'launchnest-security');
						?>
					</span>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_max_lockout_time_length"><?php esc_html_e('Maximum lockout time length', 'launchnest-security'); ?>:</label>
					</th>
					<td><input type="number" min="1" name="ln_max_lockout_time_length" id="ln_max_lockout_time_length" value="<?php echo esc_attr($user_security_data['ln_max_lockout_time_length']); ?>" />
					<span class="description">
						<?php
						echo esc_html__('Set the maximum time period in minutes of lockout.', 'launchnest-security') . ' ' . esc_html__('No IP address will be blocked for more than this time period after making a failed login attempt.', 'launchnest-security')
						?>
					</span>
				</tr>
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Display generic error message', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to show a generic error message when a login attempt fails', 'launchnest-security'), 'ln_set_generic_login_msg', '1' == $user_security_data['ln_set_generic_login_msg']); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Instantly lockout invalid usernames', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to instantly lockout login attempts with usernames which do not exist on your system', 'launchnest-security'), 'ln_enable_invalid_username_lockdown', '1' == $user_security_data['ln_enable_invalid_username_lockdown']); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_instantly_lockout_specific_usernames"><?php esc_html_e('Instantly lockout specific usernames', 'launchnest-security'); ?>:</label>
					</th>
					<td>
						<?php
						$instant_lockout_users_list = $user_security_data['ln_instantly_lockout_specific_usernames'];
						if (empty($instant_lockout_users_list)) {
							$instant_lockout_users_list = array();
						}
						?>
						<textarea id="ln_instantly_lockout_specific_usernames" name="ln_instantly_lockout_specific_usernames" cols="50" rows="5"><?php echo esc_textarea(implode("\n", $instant_lockout_users_list)); ?></textarea><br>
						<span class="description"><?php echo esc_html__('Insert one username per line.', 'launchnest-security') . ' ' . esc_html__('Existing usernames are not blocked even if present in the list.', 'launchnest-security'); ?></span>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_email_address"><?php esc_html_e('Notify by email', 'launchnest-security'); ?>:</label>
					</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to receive an email when someone has been locked out due to maximum failed login attempts', 'launchnest-security'), 'ln_enable_email_notify', '1' == $user_security_data['ln_enable_email_notify']); ?>
						</div>
						<br />
						<textarea id="ln_email_address" name="ln_email_address" cols="50" rows="5"><?php echo esc_textarea($user_security_data['ln_email_address']); ?></textarea><br>
						<span class="description"><?php esc_html_e('Fill in one email address per line.', 'launchnest-security'); ?></span>
						<?php
						LN_Security_Utility_UI::tooltip(array(
							__('Each email address must be on a new line.', 'launchnest-security'),
							__('If a valid email address has not been filled in, it will not be saved.', 'launchnest-security'),
							'',
							__('The valid email address format is userid@example.com', 'launchnest-security'),
							'',
							/* translators: %s: Email example. */
							sprintf(__('Example: %s', 'launchnest-security'), 'rick@wordpress.org'),
						));
						?>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<?php esc_html_e('Enable PHP backtrace in email', 'launchnest-security'); ?>:
					</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to include the PHP backtrace in notification emails.', 'launchnest-security'), 'ln_enable_php_backtrace_in_email', '1' == $user_security_data['ln_enable_php_backtrace_in_email']); ?>
						</div>
					</td>
				</tr>
			</table>
			<?php
				submit_button(esc_html__('Save settings', 'launchnest-security'), 'primary', 'ln_login_lockdown');
			?>
		</form>
	</div>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Currently locked out IP address ranges', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div class="aio_blue_box aio_width_80">
			<p>
			<?php
			printf(
				/* translators: 1: Opening link tag 2: closing link tag. */
				esc_html__('To see a list of all locked IP addresses and ranges go to the %1$sLocked IP addresses tab%2$s in the dashboard menu.', 'launchnest-security'),
				'<a href="admin.php?page='.esc_attr(LNSEC_MAIN_MENU_SLUG).'&tab=locked-ip">',
				'</a>'
			);
			?>
			</p>
		</div>
	</div>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Login lockout IP whitelist settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="user-login-lockout-ip-whitelisting-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("user-login-lockout-ip-whitelisting"); ?>
		</div>
		<form action="" method="POST" id="ln-user-login-lockout-whitelist-settings-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><label for="ln_lockdown_enable_whitelisting"><?php esc_html_e('Enable login lockout IP whitelist', 'launchnest-security'); ?></label>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want the whitelisting of selected IP addresses specified in the settings below', 'launchnest-security'), 'ln_lockdown_enable_whitelisting', '1' ==$user_security_data['ln_lockdown_enable_whitelisting']); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<?php
					LN_Security_Utility_UI::ip_input_textarea(__('Enter whitelisted IP addresses:', 'launchnest-security'), 'ln_lockdown_allowed_ip_addresses', $user_security_data['ln_lockdown_allowed_ip_addresses'], __('Enter one or more IP addresses or IP ranges you wish to include in your whitelist.', 'launchnest-security') . ' ' . __('The addresses specified here will never be blocked by the login lockout feature.', 'launchnest-security'));
					?>
				</tr>
			</table>
			<?php
				submit_button(esc_html__('Save settings', 'launchnest-security'), 'primary', 'ln_save_lockdown_whitelist_settings');
			?>
		</form>
	</div>
</div>