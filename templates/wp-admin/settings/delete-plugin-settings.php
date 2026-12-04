<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Manage delete plugin tasks', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form action="" id="lnsec-delete-plugin-settings-form">
			<div class="aio_yellow_box">
				<p>
				<?php echo esc_html__('Note: Even if these options are disabled, the plugin settings will still be inactive when the plugin is uninstalled, but they will be remembered for the next time the plugin is installed and activated.', 'launchnest-security'); ?>
				</p>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Delete database tables', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to remove all database tables for this site when uninstalling the plugin.', 'launchnest-security'), 'ln_on_uninstall_delete_db_tables', '1' == $ln_security->configs->get_value('ln_on_uninstall_delete_db_tables')); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Delete settings', 'launchnest-security'); ?>:</th>
					<td>
						<?php
						$delete_configs_description = esc_html__('Enable this to remove all plugin settings for this site when uninstalling the plugin.', 'launchnest-security');

						if (is_main_site()) {
							$delete_configs_description .= ' ' . esc_html__('It will also remove all firewall rules that were added by this plugin.', 'launchnest-security');
						}
						?>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox($delete_configs_description, 'ln_on_uninstall_delete_configs', '1' == $ln_security->configs->get_value('ln_on_uninstall_delete_configs')); ?>
						</div>
					</td>
				</tr>
			</table>
			<div class="submit">
				<input type="submit" class="button-primary" name="lnsec_save_delete_plugin_settings" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>">
			</div>
		</form>
	</div>
</div>