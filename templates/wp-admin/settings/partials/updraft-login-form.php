<?php if (!defined('ABSPATH')) die('No direct access.'); ?>

<div class="aio_blue_box">
	<p><?php echo esc_html__('Connect a LaunchNest account to enable features that use the LaunchNest cloud.', 'launchnest-security') . ' ' . esc_html__("If you don't have an account yet, one will be created for you.", 'launchnest-security'); ?></p>
</div>
<form action="" method="POST" id="ln-team-updraft-login-form">
	<table class="form-table">
		<tr valign="top" class="ln_updraft_credential_row">
			<th scope="row"><label for="ln_updraft_email"><?php esc_html_e('Email', 'launchnest-security'); ?>:</label></th>
			<td><input id="ln_updraft_email" type="email" name="ln_updraft_email" value="" required/></td>
		</tr>
		<tr valign="top" class="ln_updraft_credential_row">
			<th scope="row"><label for="ln_updraft_password"><?php esc_html_e('Password', 'launchnest-security'); ?>:</label></th>
			<td>
				<input type="password" autocomplete="new-password" id="ln_updraft_password" name="ln_updraft_password" class="input password-input" value="" required>
			</td>
		</tr>
		<tr valign="top" class="ln_updraft_credential_row">
			<th scope="row"><label for="ln_updraft_terms"><?php esc_html_e('Terms and conditions', 'launchnest-security'); ?>:</label></th>
			<td>
				<input id="ln_updraft_terms" type="checkbox" name="ln_updraft_terms" value="1">
				<a href="https://github.com/MalikTayyabDev/LaunchNest-Security" target="_blank" rel="noopener noreferrer"><?php esc_html_e('I consent to the project terms and policies', 'launchnest-security'); ?></a>
			</td>
		</tr>
		<tr valign="top" id="ln_updraft_two_factor_row" style="display: none;">
			<th scope="row"><label for="ln_updraft_two_factor_code"><?php esc_html_e('Two-factor authentication code', 'launchnest-security'); ?>:</label></th>
			<td>
				<input id="ln_updraft_two_factor_code" type="text" name="ln_updraft_two_factor_code" value="" autocomplete="one-time-code" inputmode="numeric">
			</td>
		</tr>
	</table>
	<?php submit_button(__('Connect', 'launchnest-security'), 'primary', 'ln_updraft_login_submit', true, array('id' => 'ln_updraft_login_submit')); ?>
</form>
