<?php

use LN\Firewall\Session_Storage;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

require_once(LN_SECURITY_PATH.'/classes/wp-security-base-tasks.php');

class LN_Security_Uninstallation_Tasks extends LN_Security_Base_Tasks {
	/**
	 * Runs various uninstallation tasks
	 * Handles single and multi-site (NW activation) cases
	 *
	 * @global type $wpdb
	 * @global type $ln_security
	 */
	public static function run() {
		parent::run();
	}

	/**
	 * Run uninstallation task for a single site.
	 *
	 * This method overrides {@see LN_Security_Base_Tasks::run_for_a_site()}.
	 * It drops database tables, deletes options/configs, and removes firewall files when the plugin is uninstalled.
	 *
	 * @return void
	 */
	protected static function run_for_a_site() {
		// Unset the plugin deletion hooks so that we don't try to log to the audit table after it has been removed
		LN_Security_Audit_Events::remove_event_actions();

		// Drop db tables and configs
		self::drop_database_tables_and_configs();
	}

	/**
	 * Function to drop database tables and remove configuration settings
	 *
	 * @return void
	 */
	public static function drop_database_tables_and_configs() {
		global $wpdb, $ln_security;

		$database_tables = array(
			$wpdb->prefix.'ln_login_lockdown',
			$wpdb->prefix.'ln_failed_logins',
			$wpdb->prefix.'ln_login_activity',
			$wpdb->prefix.'ln_global_meta',
			$wpdb->prefix.'ln_events',
			$wpdb->prefix.'ln_permanent_block',
			$wpdb->prefix.'ln_debug_log',
			$wpdb->prefix.'ln_audit_log',
			$wpdb->prefix.'ln_logged_in_users',
		);

		$ln_security->configs->load_config();

		// check and drop database tables
		if ('1' == $ln_security->configs->get_value('ln_on_uninstall_delete_db_tables')) {
			foreach ($database_tables as $table_name) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- PCP warning. Ignore.
				$wpdb->query("DROP TABLE IF EXISTS `$table_name`");
			}
		}

		// check and delete configurations
		if ('1' == $ln_security->configs->get_value('ln_on_uninstall_delete_configs')) {
			if (is_main_site()) {
				$firewall_rules_path = LN_Security_Utility_Firewall::get_firewall_rules_path();
				LN_Security_Utility_File::remove_local_directory($firewall_rules_path);

				global $ln_firewall_session;
				if (isset($ln_firewall_session)) $ln_firewall_session->destroy();
				

				delete_metadata('user', '0', 'ln_account_status', '', true);
				delete_metadata('user', '0', 'ln_registrant_ip', '', true);
			}

			delete_option('ln_security_configs');
			delete_option('lnsec_db_version');
			delete_option('lnsec_firewall_version');
			delete_option('lnsec_htaccess_version');
			delete_option('ln_antibot_key_map_info');
			delete_transient('ln_recaptcha_key_validity');
			delete_transient('ln_turnstile_key_validity');
		}
	}
}
