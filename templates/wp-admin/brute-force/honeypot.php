<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_blue_box">
<?php
	echo '<p>' . esc_html__('This feature allows you to add a special hidden "honeypot" field on WordPress login and registration pages.', 'launchnest-security'). ' ' . esc_html__('This will only be visible to robots and not humans.', 'launchnest-security') . '<br>' . esc_html__('Since robots usually fill in every input field on a form, they will also submit a value for the special hidden honeypot field.', 'launchnest-security') . '<br>' . esc_html__('The way honeypots work is that a hidden field is placed somewhere inside a form which only robots will submit.', 'launchnest-security') . ' ' .  esc_html__('If that field contains a value when the form is submitted then a robot has most likely submitted the form and it is consequently dealt with.', 'launchnest-security') . '<br>' . esc_html__('Therefore, if the plugin detects that this field has a value when the form is submitted, then the robot which is attempting to submit the form on your site will be redirected to its localhost address - http://127.0.0.1.', 'launchnest-security') . '</p>';
?>
</div>
	<form action="" id="ln-honeypot-settings-form">
	<div class="postbox">
		<h3 class="hndle"><?php esc_html_e('Login form honeypot settings', 'launchnest-security'); ?></h3>
		<div class="inside">
			<div id="login-honeypot-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("login-honeypot"); ?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable honeypot on login page', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want the honeypot feature for the login page', 'launchnest-security'), 'ln_enable_login_honeypot', '1' == $ln_enable_login_honeypot); ?>
						</div>
					</td>
				</tr>
			</table>
		</div>
	</div>
	<div class="postbox">
		<h3 class="hndle"><?php esc_html_e('Registration form honeypot settings', 'launchnest-security'); ?></h3>
		<div class="inside">
			<div id="registration-honeypot-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("registration-honeypot"); ?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable honeypot on registration page', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want the honeypot feature for the registration page', 'launchnest-security'), 'ln_enable_registration_honeypot', '1' == $ln_enable_registration_honeypot); ?>
						</div>
					</td>
				</tr>
			</table>
		</div>
	</div>
	<?php submit_button(esc_html__('Save settings', 'launchnest-security'), 'primary', 'lnsec_save_honeypot_settings');?>
</form>
