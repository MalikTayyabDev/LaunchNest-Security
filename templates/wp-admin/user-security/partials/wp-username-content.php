<?php
if (!defined('ABSPATH')) die('No direct access.');

if (LN_Security_Utility::check_user_exists('admin') || LN_Security_Utility::check_user_exists('Admin')) {
	echo '<div class="aio_red_box"><p>' . esc_html__('Your site currently has an account which uses the "admin" username.', 'launchnest-security') . ' ' . esc_html__('It is highly recommended that you change this name to something else.', 'launchnest-security') . ' ' . esc_html__('Use the following field to change the admin username.', 'launchnest-security').'</p></div>';
	?>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><label for="ln_new_user_name"><?php esc_html_e('New admin username', 'launchnest-security'); ?>:</label></th>
				<td><input class="ln-actions-ignore" type="text" size="16" id="ln_new_user_name" name="ln_new_user_name" />
					<p class="description"><?php esc_html_e('Choose a new username for admin.', 'launchnest-security'); ?></p>
				</td>
			</tr>
		</table>
		<input type="submit" name="ln_change_admin_username" id="ln-change-admin-username-button" value="<?php esc_attr_e('Change username', 'launchnest-security'); ?>" class="button-primary">
		<div class="aio_spacer_15"></div>
		<p class="description"><?php esc_html_e('Note: If you are currently logged in as "admin" you will be automatically logged out after changing your username and will be required to log back in.', 'launchnest-security'); ?></p>
	<?php
} else {
	echo '<div id="ln_message" class="aio_green_box"><p><strong>';
	esc_html_e('No action required.', 'launchnest-security');
	echo '</strong><br />';
	echo esc_html__('Your site does not have any account which uses the "admin" username.', 'launchnest-security') . ' ';
	esc_html_e('This is good security practice.', 'launchnest-security');
	echo '</p></div>';
}