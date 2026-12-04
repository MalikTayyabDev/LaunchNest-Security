<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<h2><?php esc_html_e('Custom .htaccess rules settings', 'launchnest-security'); ?></h2>
		<form action="" method="POST" id="lnsec-save-custom-rules-settings-form">
			<div class="aio_blue_box">
				<p><?php esc_html_e('This feature can be used to apply your own custom .htaccess rules and directives.', 'launchnest-security'); ?></p>
				<p><?php esc_html_e('It is useful for when you want to tweak our existing firewall rules or when you want to add your own.', 'launchnest-security'); ?></p>
				<p><?php esc_html_e('Note: This feature can only be used if your site is hosted using the Apache webserver, or another that uses .htaccess files.', 'launchnest-security'); ?></p>
			</div>
			<div class="aio_yellow_box">
				<p>
					<strong><?php esc_html_e('Warning:', 'launchnest-security'); ?></strong>
					 <?php esc_html_e('Only use this feature if you know what you are doing.', 'launchnest-security'); ?>
				</p>
				<p><?php esc_html_e('Incorrect .htaccess rules or directives can break or prevent access to your site.', 'launchnest-security'); ?></p>
				<p><?php esc_html_e('It is your responsibility to ensure that you are entering the correct code!', 'launchnest-security'); ?></p>
				<p><?php esc_html_e('If you break your site you will need to access your server via FTP or something similar and then edit your .htaccess file and delete the changes you made.', 'launchnest-security'); ?></p>
			</div>

			<div class="postbox">
				<h3 class="hndle"><?php esc_html_e('Custom .htaccess rules', 'launchnest-security'); ?></h3>
				<div class="inside">
					<table class="form-table">
						<tr valign="top">
							<th scope="row"><?php esc_html_e('Enable custom .htaccess rules', 'launchnest-security'); ?>:</th>
							<td>
								<div class="ln_switch_container">
									<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to activate the custom rules entered in the text box below', 'launchnest-security'), 'ln_enable_custom_rules', '1' == $ln_security->configs->get_value('ln_enable_custom_rules')); ?>
								</div>
							</td>
						</tr>
						<tr valign="top">
							<th scope="row"><?php esc_html_e('Place custom rules at the top', 'launchnest-security');?>:</th>
							<td>
								<div class="ln_switch_container">
									<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to place your custom rules at the beginning of all the rules applied by this plugin', 'launchnest-security'), 'ln_place_custom_rules_at_top', '1' == $ln_security->configs->get_value('ln_place_custom_rules_at_top')); ?>
								</div>
							</td>
						</tr>
						<tr valign="top">
							<th scope="row"><label for="ln_custom_rules"><?php esc_html_e('Enter custom .htaccess rules:', 'launchnest-security'); ?></label></th>
							<td>
								<textarea id="ln_custom_rules" name="ln_custom_rules" rows="35" cols="50"><?php echo esc_html($ln_security->configs->get_value('ln_custom_rules')); ?></textarea>
								<br />
								<span class="description"><?php esc_html_e('Enter your custom .htaccess rules/directives.', 'launchnest-security');?></span>
							</td>
						</tr>
					</table>
				</div></div>
			<input type="submit" name="ln_save_custom_rules_settings" value="<?php esc_html_e('Save custom rules', 'launchnest-security'); ?>" class="button-primary">
		</form>
