<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_blue_box">
	<p>
		<?php
		esc_html_e('The HTTP authentication feature gives you a way to add a login username and password to your site through the use of the WWW-Authenticate header.', 'launchnest-security');
		echo ' ';
		esc_html_e('Only enable this feature for the frontend of your site if you don\'t want your site to be public.', 'launchnest-security');
		?>
	</p>
	<p>
		<?php esc_html_e('The username and password will only be secure if you\'re enforcing the use of TLS (https) on your site.', 'launchnest-security'); ?>
		<?php if (is_ssl()) { ?>
			<span class="aio_green_box"><?php esc_html_e('Your site is currently using https.', 'launchnest-security'); ?></span>
		<?php } else { ?>
			<span class="aio_red_box"><?php esc_html_e('Your site is currently not using https.', 'launchnest-security'); ?></span>
		<?php } ?>
	</p>
</div>
<?php if (defined('LN_DISABLE_HTTP_AUTHENTICATION') && LN_DISABLE_HTTP_AUTHENTICATION) { ?>
	<div class="error">
		<p>
		<?php esc_html_e('HTTP authentication is currently disabled via the LN_DISABLE_HTTP_AUTHENTICATION constant (which is mostly likely to be defined in your wp-config.php)', 'launchnest-security'); ?>
		</p>
	</div>
<?php } else { ?>
	<div class="aio_grey_box">
		<p>
		<?php
			printf(
				/* Translators: constant name/code */
				esc_html__('If you are locked out by the HTTP authentication feature, define the following constant %s in wp-config.php to disable the feature.', 'launchnest-security'),
				'<strong>define(\'LN_DISABLE_HTTP_AUTHENTICATION\', true);</strong>'
			);
		?>
		</p>
	</div>
<?php } ?>
<?php if (!$ln_security->configs->get_value('ln_http_authentication_admin') && !$ln_security->configs->get_value('ln_http_authentication_frontend')) { ?>
	<?php if ((isset($_SERVER['PHP_AUTH_USER']) && $_SERVER['PHP_AUTH_USER'] != $ln_security->configs->get_value('ln_http_authentication_username')) || (isset($_SERVER['PHP_AUTH_PW']) && ! wp_check_password(wp_unslash($_SERVER['PHP_AUTH_PW']), $ln_security->configs->get_value('ln_http_authentication_password')))) { ?>
		<div class="aio_orange_box">
			<p>
				<?php
				esc_html_e('Your web browser is already sending a username/password.', 'launchnest-security');
				echo ' ';
				esc_html_e('If this is because you previously activated this feature then no action is required.', 'launchnest-security');
				?>
			</p>
			<p><?php esc_html_e('However, if this is because you have HTTP authentication set up elsewhere, such as another plugin or at the webserver level, then this feature either shouldn\'t be activated, or should only be activated with the same username/password.', 'launchnest-security'); ?></p>
		</div>
	<?php } ?>
<?php } ?>
<form id="ln-http-authentication-settings-form" method="post" action="">
	<div class="postbox">
		<h3 class="hndle"><?php esc_html_e('HTTP authentication for WordPress dashboard and frontend', 'launchnest-security'); ?></h3>
		<div class="inside">
			<div id="http-authentication-admin-frontend-badge">
			<?php $ln_feature_mgr->output_feature_details_badge('http-authentication-admin-frontend'); ?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row">
						<label for="ln_http_authentication_admin"><?php esc_html_e('Enable for WordPress dashboard:', 'launchnest-security'); ?></label>
					</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(__('Check this if you want to protect the WordPress dashboard area of your site with HTTP authentication.', 'launchnest-security'), 'ln_http_authentication_admin', '1' == $ln_security->configs->get_value('ln_http_authentication_admin')); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_http_authentication_frontend"><?php esc_html_e('Enable for frontend:', 'launchnest-security'); ?></label>
					</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(__('Check this if you want to protect the frontend of your site with HTTP authentication.', 'launchnest-security'), 'ln_http_authentication_frontend', '1' == $ln_security->configs->get_value('ln_http_authentication_frontend')); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_http_authentication_username"><?php esc_html_e('Username:', 'launchnest-security'); ?></label>
					</th>
					<td>
						<input id="ln_http_authentication_username" type="text" name="ln_http_authentication_username" value="<?php echo esc_attr($ln_security->configs->get_value('ln_http_authentication_username')); ?>" size="15">
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_password_test"><?php esc_html_e('Password:', 'launchnest-security'); ?></label>
					</th>
					<td>
						<input id="ln_password_test" type="text" name="ln_http_authentication_password" value="" size="15">
						<p><?php esc_html_e('The default password is:', 'launchnest-security'); ?> <code>ln_http_password!</code></p>
						<div class="ln_password_meter">
							<div class="ln_meter_bar">
								<div id="ln_meter_fill"></div>
							</div>
						</div>
						<span id="ln_password_crack_info_text">
							<?php
							printf(
								/* Translators: 1: Crack time placeholder e.g. "1 sec" 2: opening link tag 3: closing link tag */
								esc_html__('%1$s to crack by a desktop PC according to the %2$sPassword tool%3$s.', 'launchnest-security'),
								'<span id="ln_password_crack_time_calculation">'.esc_html__('1 sec', 'launchnest-security').'</span>',
								'<a href="admin.php?page='.esc_attr(LNSEC_TOOLS_MENU_SLUG).'&tab=password-tool" target="_blank">',
								'</a>'
							);
							?>
						</span>
						<span id="ln_password_hibp_info_text">
						<?php
							printf(
								/* Translators: "HIPB" link */
								esc_html__('This password has been exposed in a data breach, according to %s.', 'launchnest-security'),
								'<a href="https://haveibeenpwned.com/Passwords" target="_blank">'.esc_html__('HIBP', 'launchnest-security').'</a>'
							);
						?>
						</span>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label><?php esc_html_e('Failure message:', 'launchnest-security'); ?></label>
					</th>
					<td>
						<?php
						$ln_failure_message = $ln_security->configs->get_value('ln_http_authentication_failure_message');
						$ln_failure_message_raw = html_entity_decode($ln_failure_message, ENT_COMPAT, 'UTF-8');
						wp_editor($ln_failure_message_raw, 'ln_http_authentication_failure_message');
						?>
					</td>
				</tr>
			</table>
		</div>
	</div>
	<?php submit_button(__('Save settings', 'launchnest-security'), 'primary', 'ln_save_http_authentication_settings'); ?>
</form>