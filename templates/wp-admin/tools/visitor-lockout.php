<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('General visitor lockout', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form action="" method="POST" id="lnsec-site-lockout-form">
			<div class="aio_blue_box">
				<?php
					echo '<p>'.esc_html__('This feature allows you to put your site into "maintenance mode" by locking down the front-end to all visitors except logged in users with super admin privileges.', 'launchnest-security').'</p>';
					echo '<p>'.esc_html__('Locking your site down to general visitors can be useful if you are investigating some issues on your site or perhaps you might be doing some maintenance and wish to keep out all traffic for security reasons.', 'launchnest-security').'</p>';
				?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable maintenance mode', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want all visitors except those who are logged in as an administrator to be locked out of the front-end of your site.', 'launchnest-security'), 'ln_site_lockout', '1' == $ln_security->configs->get_value('ln_site_lockout')); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_site_lockout_msg_editor_content"><?php esc_html_e('Enter a message:', 'launchnest-security'); ?></label></th>
					<td>
						<?php
							$ln_site_lockout_msg_raw = $ln_security->configs->get_value('ln_site_lockout_msg');
							if (empty($ln_site_lockout_msg_raw)) {
								$ln_site_lockout_msg_raw = 'This site is currently not available. Please try again later.';
							}
							$ln_site_lockout_msg = html_entity_decode($ln_site_lockout_msg_raw, ENT_COMPAT, "UTF-8");
							$ln_site_lockout_msg_settings = array('textarea_name' => 'ln_site_lockout_msg');
							wp_editor($ln_site_lockout_msg, "ln_site_lockout_msg_editor_content", $ln_site_lockout_msg_settings);
						?>
						<br/>
						<span class="description"><?php esc_html_e('Enter a message you wish to display to visitors when your site is in maintenance mode.', 'launchnest-security');?></span>
					</td>
				</tr>
			</table>
			<div class="submit">
				<input type="submit" class="button-primary" name="lnsec_save_site_lockout" value="<?php esc_html_e('Save site lockout settings', 'launchnest-security'); ?>">
			</div>
		</form>
	</div>
</div>