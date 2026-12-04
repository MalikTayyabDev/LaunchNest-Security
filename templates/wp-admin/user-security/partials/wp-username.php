<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox aio_hidden" data-template="wp-username">
	<h3 class="hndle"><label for="title"><?php esc_html_e('Change admin username', 'launchnest-security'); ?></label></h3>
	<div class="inside">
		<?php
		if (is_super_admin()) {
			?>
			<div id="user-accounts-change-admin-user-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("user-accounts-change-admin-user"); ?>
			</div>
		<?php
		}
		?>
		<div class="aio_blue_box">
			<?php
			// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- PCP error. Variable is not global.
			echo '<p>'.esc_html__('Depending on how you installed WordPress, you could have a default administrator with the username "admin".', 'launchnest-security').'
			<br>'.esc_html__('Hackers can try to take advantage of this information by attempting "Brute force login attacks" where they repeatedly try to guess the password by using "admin" for username.', 'launchnest-security').'
			<br>'.esc_html__('From a security perspective, changing the username "admin" is one of the first and smartest things you should do on your site.', 'launchnest-security').'
			<br><br>'.esc_html__('This feature will allow you to change your "admin" username to a more secure name of your choosing.', 'launchnest-security').'
			</p>';
			?>
		</div>
		<?php
		// display a list of all administrator accounts for this site
		$postbox_title = __('List of administrator accounts', 'launchnest-security');
		$LN_Security_User_Security_Menu->postbox($postbox_title, $user_accounts);

		if (!is_super_admin()) {
			// Hide config settings if multisite and not super admin.
			LN_Security_Utility::display_multisite_super_admin_message();
		} else {
		?>
			<div id="change-admin-username-content">
				<?php
				$ln_security->include_template('wp-admin/user-security/partials/wp-username-content.php', false);
				?>
			</div>
		<?php
		} // End if statements
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		?>
	</div>
</div>