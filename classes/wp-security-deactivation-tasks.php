<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

require_once(LN_SECURITY_PATH.'/classes/wp-security-base-tasks.php');

class LN_Security_Deactivation_Tasks extends LN_Security_Base_Tasks {

	/**
	 * Run deactivation task for a single site.
	 *
	 * This method overrides {@see LN_Security_Base_Tasks::run_for_a_site()}.
	 * It ensures .htaccess rules, firewall, and user login activity
	 * are properly cleaned up during deactivation.
	 *
	 * @return void
	 */
	protected static function run_for_a_site() {
		global $ln_security;

		$ln_security->configs->load_config();

		if (is_main_site()) {
			// Remove all firewall and other .htaccess rules and remove all settings from .htaccess file that were added by this plugin.
			LN_Security_Utility_Htaccess::delete_from_htaccess();

			// Remove user meta info so next activation if force logout on it do not logs user out
			LN_Security_User_Login::remove_login_activity();

			// Deactivate PHP-based firewall.
			LN_Security_Utility_Firewall::remove_firewall();
		}

		self::clear_cron_events();
	}

	/**
	 * Helper function which clears LaunchNest cron events
	 */
	private static function clear_cron_events() {
		wp_clear_scheduled_hook('ln_hourly_cron_event');
		wp_clear_scheduled_hook('ln_daily_cron_event');
		wp_clear_scheduled_hook('ln_15_minutes_cron_event');
	}

}
