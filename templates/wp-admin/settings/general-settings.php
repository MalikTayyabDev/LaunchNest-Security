<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_grey_box">
	<p><?php esc_html_e('For information, updates and documentation, please visit', 'launchnest-security'); ?> <a href="https://github.com/MalikTayyabDev/LaunchNest-Security?utm_source=ln-plugin&utm_medium=referral&utm_campaign=paac&utm_content=documentation-from-settings&utm_creative_format=notice" target="_blank"><?php echo esc_html('LaunchNest Security'); ?></a>
<?php
if (!is_super_admin()) {
	// Hide config settings if multisite and not super admin.
	LN_Security_Utility::display_multisite_super_admin_message();
} else {
?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('LaunchNest Security', 'launchnest-security'); ?></h3>
	<div class="inside">
		<p>
			<?php
			esc_html_e('Thank you for using the LaunchNest Security plugin.', 'launchnest-security');
			?>
			<?php
			esc_html_e('There are a lot of security features in this plugin.', 'launchnest-security');
			?>
		</p>
		<p>
			<?php
			esc_html_e('To start, go through each security option and enable the "basic" options.', 'launchnest-security');
			?>
			<?php
			esc_html_e('The more features you enable, the more security points you will achieve.', 'launchnest-security');
			?>
		</p>
		<p><?php esc_html_e('Before doing anything we advise taking a backup of your .htaccess file, database and wp-config.php.', 'launchnest-security'); ?></p>
		<p>
		<ul class="ln_admin_ul_grp1">
			<li><a href="admin.php?page=lnsec_database&tab=database-backup" target="_blank"><?php esc_html_e('Backup your database', 'launchnest-security'); ?></a></li>
			<li><a href="admin.php?page=lnsec_settings&tab=htaccess-file-operations" target="_blank"><?php esc_html_e('Backup .htaccess file', 'launchnest-security'); ?></a></li>
			<li><a href="admin.php?page=lnsec_settings&tab=wp-config-file-operations" target="_blank"><?php esc_html_e('Backup wp-config.php file', 'launchnest-security'); ?></a></li>
		</ul>
		</p>
	</div>
</div> <!-- end postbox-->
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Disable security features', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form method="post" action="" id="lnsec-disable-all-features-form">
			<div class="aio_blue_box">
				<?php
				echo '<p>'.esc_html__('If you think that some plugin functionality on your site is broken due to a security feature you enabled in this plugin, then use the following option to turn off all the security features of this plugin.', 'launchnest-security').'</p>';
				?>
			</div>
			<div class="submit">
				<input type="submit" class="button" name="lnsec_disable_all_features" value="<?php esc_html_e('Disable all security features', 'launchnest-security'); ?>">
			</div>
		</form>
	</div>
</div> <!-- end postbox-->
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Disable all firewall rules', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form method="post" action="" id="lnsec-disable-all-firewall-rules-form">
			<div class="aio_blue_box">
				<?php
				echo '<p>' . esc_html__('This feature will disable all firewall rules which are currently active in this plugin and it will also delete these rules from your .htaccess file.', 'launchnest-security') . ' ' . esc_html__('Use it if you think one of the firewall rules is causing an issue on your site.', 'launchnest-security').'</p>';
				?>
			</div>
			<div class="submit">
				<input type="submit" class="button" name="lnsec_disable_all_firewall_rules" value="<?php esc_html_e('Disable all firewall rules', 'launchnest-security'); ?>">
			</div>
		</form>
	</div>
</div> <!-- end postbox-->
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Reset settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form method="post" action="" id="lnsec-reset-settings-form">
			<div class="aio_blue_box">
				<?php
				echo '<p>' . esc_html__('This feature will delete all of your settings related to the LaunchNest Security plugin.', 'launchnest-security') . '</p>';
				echo '<p>' . esc_html__('This feature will reset/empty all the database tables of the security plugin also.', 'launchnest-security') . '</p>';
				echo '<p>' . esc_html__('Use this feature if you were locked out by the LaunchNest Security plugin and/or you are having issues logging in when that plugin is activated.', 'launchnest-security') . '</p>';
				echo '<p>' . esc_html__('In addition to the settings it will also delete any directives which were added to the .htaccess file by the LaunchNest Security Plugin.', 'launchnest-security') . '</p>';
				/* translators: 1: Open strong tag, 2: Close strong tag.  */
				echo '<p>' . sprintf(esc_html__('%1$sNote: %2$sAfter deleting the settings you will need to re-configure the LaunchNest Security plugin.', 'launchnest-security'), '<strong>', '</strong>') . '</p>';
				?>
			</div>
			<div class="submit">
				<input type="submit" name="ln_reset_settings" value="<?php esc_html_e('Reset settings', 'launchnest-security'); ?>" class="button">
			</div>
		</form>
	</div>
</div> <!-- end postbox-->
<?php
} // End if statements
?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Debug settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form method="post" action="" id="lnsec-save-debug-settings-form">
			<div class="aio_blue_box">
				<?php
				echo '<p>' . esc_html__('This setting allows you to enable/disable debug for this plugin.', 'launchnest-security').'</p>';
				?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable debug', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable debug mode.', 'launchnest-security') . ' ' . esc_html__('You should keep this option disabled after you have finished debugging the issue.', 'launchnest-security'), 'ln_enable_debug', '1' == $ln_security->configs->get_value('ln_enable_debug')); ?>
						</div>
					</td>
				</tr>
			</table>
		</form>
	</div>
</div> <!-- end postbox-->