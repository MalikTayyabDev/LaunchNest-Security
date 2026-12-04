<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_blue_box">
	<p><?php esc_html_e('An effective Brute Force prevention technique is to change the default WordPress login page URL.', 'launchnest-security'); ?></p>
	<p><?php esc_html_e('Normally if you wanted to login to WordPress you would type your site\'s home URL followed by wp-login.php.', 'launchnest-security'); ?></p>
	<p>
		<?php
			printf(
				/* translators: %s wp-login.php in bold */
				esc_html__('This feature allows you to change the login URL by setting your own slug and renaming the last portion of the login URL which contains the %s to any string that you like.', 'launchnest-security'),
				'<strong>wp-login.php</strong>'
			);
		?>
	</p>
	<p><?php esc_html_e('By doing this, malicious bots and hackers will not be able to access your login page because they will not know the correct login page URL.', 'launchnest-security');?></p>
	<?php if (!is_multisite() || 1 == get_current_blog_id()) { ?>
	<div class="aio_section_separator_1"></div>
	<p><?php esc_html_e('You may also be interested in the following alternative brute force prevention features:', 'launchnest-security'); ?></p>
	<p>
		<a href="admin.php?page=<?php echo esc_attr(LNSEC_BRUTE_FORCE_MENU_SLUG); ?>&tab=cookie-based-brute-force-prevention" target="_blank">
			<?php esc_html_e('Cookie based brute force prevention', 'launchnest-security'); ?>
		</a>
	</p>
	<p>
		<a href="admin.php?page=<?php echo esc_attr(LNSEC_BRUTE_FORCE_MENU_SLUG); ?>&tab=login-whitelist" target="_blank">
			<?php esc_html_e('Login page white list', 'launchnest-security'); ?>
		</a>
	</p>
	<?php } ?>
</div>
<div id="ln-rename-login-notice">
<?php
$ln_security->include_template('wp-admin/brute-force/partials/rename-login-notice.php', false, array('home_url' => $home_url));
?>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Rename login page settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="bf-rename-login-page-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("bf-rename-login-page"); ?>
		</div>
		<form action="" id="ln-rename-login-page-form">
			<div class="aio_orange_box">
				<?php
				/* translators: %s: Notes URL.  */
				echo '<p>' . esc_html__('This feature can lock you out of admin if it doesn\'t work correctly on your site.', 'launchnest-security') . ' '. sprintf(esc_html__('Before activating this feature, you must read the following %s.', 'launchnest-security'), '<a href="https://github.com/MalikTayyabDev/LaunchNest-Securitydocs/security/how-to/protecting-your-website-against-brute-force-attacks/?utm_source=ln-plugin&utm_medium=referral&utm_campaign=paac&utm_content=you-must-read-this-to-activate-rename-login-feature&utm_creative_format=text#using-intermediate-and-advanced-features" target="_blank">' . esc_html__('message', 'launchnest-security').'</a>') . '</p>';
				echo '<p>' . esc_html__("Note: If you are hosting your site on WPEngine or a provider which performs server caching, you will need to ask the host support people to NOT cache your renamed login page.", 'launchnest-security') . '</p>';
				?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable rename login page feature', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want the rename login page feature', 'launchnest-security'), 'ln_enable_rename_login_page', '1' == $ln_enable_rename_login_page); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_login_page_slug"><?php esc_html_e('Login page URL', 'launchnest-security'); ?>:</label></th>
					<td><code><?php echo esc_url($home_url); ?></code><input id="ln_login_page_slug" type="text" size="15" name="ln_login_page_slug" value="<?php echo esc_attr($ln_login_page_slug); ?>">
					<span class="description"><?php echo esc_html__('Enter a string which will represent your secure login page slug.', 'launchnest-security') . ' ' . esc_html__('You are encouraged to choose something which is hard to guess and only you will remember.', 'launchnest-security'); ?></span>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Redirect wp-admin visitors', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to redirect non-logged-in visitors who try to access wp-admin, instead of showing them a "You do not have permission" message', 'launchnest-security'), 'ln_enable_rename_login_redirect', '1' == $ln_enable_rename_login_redirect); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_rename_login_redirect_slug"><?php esc_html_e('Redirect URL', 'launchnest-security'); ?>:</label></th>
					<td><code><?php echo esc_url($redirect_home_url); ?></code><input id="ln_rename_login_redirect_slug" type="text" size="15" name="ln_rename_login_redirect_slug" value="<?php echo esc_attr($ln_rename_login_redirect_slug); ?>">
					<span class="description"><?php echo esc_html__('Leave blank (or enter just "/") to redirect to your homepage, or enter a path to redirect elsewhere on this site.', 'launchnest-security'); ?></span>
					</td>
				</tr>
			</table>
			<?php submit_button(esc_html__('Save settings', 'launchnest-security'), 'primary', 'ln_save_rename_login_page_settings');?>
		</form>
	</div>
</div>
