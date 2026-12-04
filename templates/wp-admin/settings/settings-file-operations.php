<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('Export or import your LaunchNest settings', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<?php
	echo '<p>' . esc_html__('This section allows you to export or import your LaunchNest Security settings.', 'launchnest-security');
	echo '<br />' .esc_html__('This can be handy if you wanted to save time by applying the settings from one site to another site.', 'launchnest-security').'
	<br />'.esc_html__('Note: Before importing, it is your responsibility to know what settings you are trying to import.', 'launchnest-security') . ' ' . esc_html__('Importing settings blindly can cause you to be locked out of your site.', 'launchnest-security').'
	<br />'.esc_html__('For Example: If a settings item relies on the domain URL then it may not work correctly when imported into a site with a different domain.', 'launchnest-security').'
	</p>';
	?>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Export LaunchNest settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form action="" method="POST" id="lnsec-export-settings-form">
			<table class="form-table">
				<tr valign="top">
					<span class="description"><?php echo esc_html__('To export your LaunchNest Security settings press the button below.', 'launchnest-security'); ?></span>
				</tr>
			</table>
			<input type="submit" name="ln_export_settings" value="<?php esc_html_e('Export LaunchNest settings', 'launchnest-security'); ?>" class="button-primary">
		</form>
	</div>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Import LaunchNest settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form id="ln_restore_settings_form" action="" method="POST">
			<table class="form-table">
				<tr valign="top">
					<span class="description"><?php echo esc_html__('Use this section to import your LaunchNest Security settings from a file.', 'launchnest-security'); ?></span>
					<th scope="row">
						<label for="ln_import_settings_file_button"><?php esc_html_e('Settings file to restore from', 'launchnest-security'); ?>:</label>
					</th>
					<td>
						<input type="submit" id="ln_import_settings_file_button" name="ln_import_settings_file_button" class="button button-primary" value="<?php esc_html_e('Select your import settings file', 'launchnest-security'); ?>">
						<input name="ln_import_settings" type="hidden" value="1">
						<input name="ln_import_settings_file" type="file" id="ln_import_settings_file">
						<input name="ln_import_settings_file_contents" type="hidden" id="ln_import_settings_file_contents">
					</td>
				</tr>
				<tr id="import_settings_details" class="aio_hidden">
					<th scope="row">
						&nbsp;
					</th>
					<td>
						<span class="description"><?php esc_html_e('It seems you are importing settings from another site domain.', 'launchnest-security'); ?><br><?php esc_html_e('Please confirm the details.', 'launchnest-security'); ?><br></span>
						<br>
						<div id="site_details_email">
						<strong><?php esc_html_e('Email', 'launchnest-security');?></strong>
						<br>
						<input type="email" id="ln_import_settings_email" name="ln_import_settings_email" value="">
						<br>
						<?php /* translators: %s: Admin email */ ?>
						<span class="description"><?php echo sprintf(esc_html__('Your admin email is %s which should be replaced in the imported settings above.', 'launchnest-security'), esc_html(get_bloginfo('admin_email')));?></span>
						</div>
						<br>
						<div id="site_details_cookie_based_brute_force" class="aio_hidden">
							<strong><?php esc_html_e('Secret word', 'launchnest-security');?></strong>
							<br>
							<input type="text" id="ln_import_settings_brute_force_secret_word" name="ln_import_settings_brute_force_secret_word" value="">
							<br>
							<span class="description"><?php esc_html_e('Cookie-based brute force prevention is enabled; you must use the secret word above to access the login page.', 'launchnest-security');?><br></span>
							<br>
						</div>
						
						<div id="site_details_renamed_login_page" class="aio_hidden">
							<strong><?php esc_html_e('Renamed login page url', 'launchnest-security');?></strong>
							<br>
							<input type="text" id="ln_import_settings_renamed_login_page" name="ln_import_settings_renamed_login_page" value="">
							<br>
						</div>
						<br>
						<div id="site_details_captcha_keys" class="aio_hidden">
							<strong><?php esc_html_e('Default CAPTCHA:', 'launchnest-security');?></strong> <span id="captcha_type" attr_recaptcha="<?php esc_attr_e('Google reCAPTCHA V2', 'launchnest-security');?>" attr_turnstile="<?php esc_attr_e('Cloudflare Turnstile', 'launchnest-security');?>"></span>
							<br>
							<input type="text" id="ln_import_settings_site_key" name="ln_import_settings_site_key" value="" size="50"> <?php esc_html_e('Site key', 'launchnest-security'); ?>
							<br>
							<input type="text" id="ln_import_settings_secret_key" name="ln_import_settings_secret_key" value="" size="50"> <?php esc_html_e('Secret key', 'launchnest-security'); ?>
							<br>
						</div>
						<br>
						<input name="ln_import_settings_confirm" id="ln_import_settings_confirm" type="hidden" value="0">
						<input type="button" id="ln_import_settings_confirm_button" name="ln_import_settings_confirm_button" class="button button-primary" value="<?php esc_html_e('Confirm', 'launchnest-security'); ?>">
					</td>
				</tr>
			</table>
		</form>
	</div>
</div>