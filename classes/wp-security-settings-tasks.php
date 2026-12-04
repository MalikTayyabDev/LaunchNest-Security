<?php
if (!defined('ABSPATH')) {
	exit;//Exit if accessed directly
}

/**
 * All settings operation performed from here to use as general for wp cli.
 */
class LN_Security_Settings_Tasks {

	/**
	 * Enable basic firewall rule.
	 *
	 * @return array messages
	 */
	public static function enable_basic_firewall() {
		global $ln_security;
		$msg = array();
		$ln_security->configs->set_value('ln_enable_basic_firewall', '1', true);

		//Now let's write the applicable rules to the .htaccess file
		if (LN_Security_Utility::allow_to_write_to_htaccess()) {
			$res = LN_Security_Utility_Htaccess::write_to_htaccess();
		} else {
			$res = true;
		}

		if ($res) {
			$msg['updated'] = __('Settings were successfully saved.', 'launchnest-security');
		} else {
			/* translators: %s: .htaccess path */
			$msg['error'] = sprintf(__('Could not write to the %s file.', 'launchnest-security'), LN_Security_Utility_File::get_home_path().'.htaccess') . ' ' . __('Please check the file permissions.', 'launchnest-security');
		}
		return $msg;
	}
	
	/**
	 * Disable all security features.
	 *
	 * @return array messages
	 */
	public static function disable_all_security_features() {
		$msg = array();
		LN_Security_Configure_Settings::turn_off_all_security_features();
		
		//Now let's clear the applicable rules from the .htaccess file
		if (LN_Security_Utility::allow_to_write_to_htaccess()) {
			$res = LN_Security_Utility_Htaccess::write_to_htaccess();
		} else {
			$res = true;
		}
		
		//Now let's revert the disable editing setting in the wp-config.php file if necessary
		$res2 = LN_Security_Utility::enable_file_edits();
		
		if ($res) {
			$msg['updated'] = __('All the security features have been disabled successfully.', 'launchnest-security');
		} else {
			/* translators: %s: .htaccess path */
			$msg['error'][] = sprintf(__('Could not write to the %s file.', 'launchnest-security'), LN_Security_Utility_File::get_home_path().'.htaccess') . ' ' . sprintf(__('Please restore it manually using the restore functionality in the "%s" tab.', 'launchnest-security'), '.htaccess ' . __('file', 'launchnest-security'));
		}

		if (!$res2) {
			/* translators: %s: wp-config.php path */
			$msg['error'][] = sprintf(__('Could not write to the %s file.', 'launchnest-security'), LN_Security_Utility_File::get_home_path().'wp-config.php') . ' ' . sprintf(__('Please restore it manually using the restore functionality in the "%s" tab.', 'launchnest-security'), 'wp-config.php ' . __('file', 'launchnest-security'));
		}
		return $msg;
	}
	
	/**
	 * Disable all firewall rules.
	 *
	 * @return array messages
	 */
	public static function disable_all_firewall_rules() {
		$msg = array();
		LN_Security_Configure_Settings::turn_off_firewall_configs();

		//Now let's clear the applicable rules from the .htaccess file
		if (LN_Security_Utility::allow_to_write_to_htaccess()) {
			$res = LN_Security_Utility_Htaccess::write_to_htaccess();
		} else {
			$res = true;
		}

		if ($res) {
			$msg['updated'] = __('All firewall rules have been disabled successfully.', 'launchnest-security');
		} else {
			/* translators: %s: .htaccess path, %s file tab name. */
			$msg['error'] = sprintf(__('Could not write to the %s file.', 'launchnest-security'), LN_Security_Utility_File::get_home_path().'.htaccess') . ' ' . sprintf(__('Please restore it manually using the restore functionality in the "%s" tab.', 'launchnest-security'), '.htaccess ' . __('file', 'launchnest-security'));
		}
		return $msg;
	}
	
	/**
	 * Reset all settings.
	 *
	 * @return array messages
	 */
	public static function reset_all_settings() {
		$msg = array();
		if (!class_exists('LN_Security_Reset_Settings')) {
			include(LN_SECURITY_PATH . '/admin/wp-security-reset-settings.php');
		}
		$reset_option_res = LN_Security_Reset_Settings::reset_options();
		if (LN_Security_Utility::allow_to_write_to_htaccess()) {
			$delete_htaccess = LN_Security_Reset_Settings::delete_htaccess();
		} else {
			$delete_htaccess = true;
		}
		LN_Security_Reset_Settings::reset_db_tables();
		// LaunchNest premium and other plugin related config settings are reset by adding below action.
		do_action('ln_reset_all_settings');
		
		if (false === $reset_option_res && false === $delete_htaccess) {
			$msg['error'] = __('Deletion of ln_security_configs option and .htaccess directives failed.', 'launchnest-security');
		} elseif (false === $reset_option_res) {
			$msg['error'] = __('Reset of ln_security_configs option failed.', 'launchnest-security');
		} elseif (false === $delete_htaccess) {
			$msg['error'] = __('Deletion of .htaccess directives failed.', 'launchnest-security');
		} else {
			$msg['updated'] = __('All settings have been successfully reset.', 'launchnest-security');
		}
		return $msg;
	}
}
