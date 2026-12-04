<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_blue_box">
	<?php
		echo '<p>'.esc_html__('Setting an expiry period for your administration session is a simple way to protect against unauthorized access to your site from your computer.', 'launchnest-security').'
		<br />'.esc_html__('This feature allows you to specify a time period in minutes after which the admin session will expire and the user will be forced to log back in.', 'launchnest-security').'
		</p>';
	?>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Force user logout options', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="user-login-force-logout-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("user-login-force-logout"); ?>
		</div>
		<form action="" method="POST" id="ln-force-user-logout-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable force user logout', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to force a user to be logged out after a configured amount of time', 'launchnest-security'), 'ln_enable_forced_logout', '1' == $ln_enable_forced_logout); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_logout_time_period"><?php esc_html_e('Logout the user after X minutes', 'launchnest-security'); ?></label>:</th>
					<td><input id="ln_logout_time_period" type="number" min="1" name="ln_logout_time_period" value="<?php echo esc_attr($ln_logout_time_period); ?>" />
					<span class="description"><?php esc_html_e('(Minutes) The user will be forced to log back in after this time period has elapased.', 'launchnest-security'); ?></span>
					</td> 
				</tr>
			</table>
			<?php
				submit_button(esc_html__('Save settings', 'launchnest-security'), 'primary', 'lnsec_save_force_logout_settings');
			?>
		</form>
	</div>
</div>