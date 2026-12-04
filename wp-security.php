<?php
// @codingStandardsIgnoreStart
/*
Plugin Name: LaunchNest Security – Firewall & Advanced Protection
Version: 1.7.6
Plugin URI: https://github.com/MalikTayyabDev/LaunchNest-Security
Update URI: false
Author: LaunchNest
Author URI: https://github.com/MalikTayyabDev/LaunchNest-Security
Description: LaunchNest Security hardens WordPress with firewall controls, login protection, malware scanning, admin monitoring, database inspection, and advanced request limits.
Text Domain: launchnest-security
Domain Path: /languages
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.en.html
Requires at least: 5.3
Requires PHP: 7.4
Network: true
*/
// @codingStandardsIgnoreEnd

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

global $wp_version;

if (version_compare($wp_version, '5.3', '<')) {
	add_action('all_admin_notices', 'ln_wp_version_notice');
	return;
}

/**
 * The notice to display if the user does not have the required Wordpress version
 *
 * @return void
 */
function ln_wp_version_notice() {
	global $wp_version;

	if (!current_user_can('manage_options')) {
		return;
	}
	
	unset($_GET['activate']);

	?>
	<div class="notice notice-error is-dismissible">
		<p><strong><?php esc_html_e('LaunchNest Security', 'launchnest-security'); ?></strong></p>
		<p><?php esc_html_e('LaunchNest Security plugin has been deactivated.', 'launchnest-security');?></p>
		<?php /* translators: %s: Required WordPress version */ ?>
		<p><?php printf(esc_html__('This plugin requires WordPress version %s.', 'launchnest-security'), '<strong>5.3.0+</strong>'); ?></p>
		<?php /* translators: %s: WordPress version */ ?>
		<p><?php printf(esc_html__('Your current WordPress version is %s.', 'launchnest-security'), '<strong>'.esc_html($wp_version).'</strong>'); ?></p>
		<p><?php esc_html_e('Please update your WordPress version to meet the minimum requirements.', 'launchnest-security'); ?></p>
	</div>
	<?php
	ln_maybe_network_deactivate();
}

if (version_compare(phpversion(), '7.4.0', '<')) {
	add_action('all_admin_notices', 'ln_php_version_notice');
	return;
}

/**
 * The notice to display if the user does not have the required PHP version
 *
 * @return void
 */
function ln_php_version_notice() {

	if (!current_user_can('manage_options')) {
		return;
	}
	?>
	<div class="notice notice-error is-dismissible">
		<p><strong><?php esc_html_e('LaunchNest Security', 'launchnest-security'); ?></strong></p>
		<p><?php esc_html_e('LaunchNest Security plugin has been deactivated.', 'launchnest-security');?></p>
		<?php /* translators: %s: Required PHP version */ ?>
		<p><?php printf(esc_html__('This plugin requires PHP version %s.', 'launchnest-security'), '<strong>7.4+</strong>'); ?></p>
		<?php /* translators: %s: PHP version */ ?>
		<p><?php printf(esc_html__('Your current PHP version is %s.', 'launchnest-security'), '<strong>'.esc_html(phpversion()).'</strong>'); ?></p>
		<p><?php esc_html_e('Contact your web hosting provider to upgrade the PHP version.', 'launchnest-security'); ?></p>
	</div>
	<?php
	ln_maybe_network_deactivate();
}

/**
 * Deactivate the plugin and deactivate the plugin for multisite, if applicable
 *
 * @return void
 */
function ln_maybe_network_deactivate() {
	$plugin = plugin_basename(__FILE__);

	if (is_multisite() && is_plugin_active_for_network($plugin)) {
		deactivate_plugins($plugin, true, true);
	} else {
		deactivate_plugins($plugin, true, false);
	}
}

require_once(__DIR__.'/wp-security-core.php');

register_activation_hook(__FILE__, array('LN_Security', 'activate_handler'));//activation hook
register_deactivation_hook(__FILE__, array('LN_Security', 'deactivation_handler'));// deactivation hook
register_uninstall_hook(__FILE__, array('LN_Security', 'uninstall_handler'));// uninstallation hook

function ln_show_plugin_settings_link($links, $file) {
	if (plugin_basename(__FILE__) == $file) {
		$settings_link = '<a href="admin.php?page=lnsec_settings">' . __('Settings', 'launchnest-security') . '</a>';
		array_unshift($links, $settings_link);
	}
	return $links;
}
add_filter('plugin_action_links', 'ln_show_plugin_settings_link', 10, 2);

function ln_ms_handle_new_site($new_site) {
	global $wpdb;
	$plugin_basename = plugin_basename(__FILE__);
	if (is_plugin_active_for_network($plugin_basename)) {
		if (!class_exists('LN_Security_Installer')) {
			include_once('classes/wp-security-installer.php');
		}
		$old_blog = $wpdb->blogid;
		switch_to_blog($new_site->blog_id);
		LN_Security_Installer::create_db_tables();
		switch_to_blog($old_blog);
	}


}
// The priority is 20 instead of 10 because all subsite's tables are created by `add_action( 'wp_initialize_site', 'wp_initialize_site', 10, 2 );`. We should call  the `ln_ms_handle_new_site` function after all subsite's tables are created because the  `ln_ms_handle_new_site` function adds option in subsite's table.
add_action('wp_initialize_site', 'ln_ms_handle_new_site', 20, 1);
