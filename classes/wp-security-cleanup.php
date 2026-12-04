<?php
if (!defined('ABSPATH')) {
	exit;//Exit if accessed directly
}

/**
 * LN_Security_Cleanup class for clean up database etc.
 *
 * @access public
 */
class LN_Security_Cleanup {
	
	/**
	 * Class constructor added action
	 */
	public function __construct() {
		add_action('ln_perform_db_cleanup_tasks', array($this, 'ln_scheduled_db_cleanup_handler'));
	}
	
	/**
	 * Clean up unnecessary old data from LaunchNest tables.
	 *
	 * @return void
	 */
	public function ln_scheduled_db_cleanup_handler() {
		//Check the events table because this can grow quite large especially when 404 events are being logged
		$events_table_name = LNSEC_TBL_EVENTS;
		$purge_events_records_after_days = LN_PURGE_EVENTS_RECORDS_AFTER_DAYS; //purge older records in the events table
		$purge_events_records_after_days = apply_filters('ln_purge_events_records_after_days', $purge_events_records_after_days);
		LN_Security_Utility::purge_table_records($events_table_name, $purge_events_records_after_days, 'created');

		//Check the login lockout table
		$login_lockout_table_name = LNSEC_TBL_LOGIN_LOCKOUT;
		$purge_login_lockout_records_after_days = LN_PURGE_LOGIN_LOCKOUT_RECORDS_AFTER_DAYS; //purge older records in the events table
		$purge_login_lockout_records_after_days = apply_filters('ln_purge_login_lockout_records_after_days', $purge_login_lockout_records_after_days);
		LN_Security_Utility::purge_table_records($login_lockout_table_name, $purge_login_lockout_records_after_days, 'created');

		//Check the global meta table
		$global_meta_table_name = LNSEC_TBL_GLOBAL_META_DATA;
		$purge_global_meta_records_after_days = LN_PURGE_GLOBAL_META_DATA_RECORDS_AFTER_DAYS; //purge older records in global meta table
		$purge_global_meta_records_after_days = apply_filters('ln_purge_global_meta_records_after_days', $purge_global_meta_records_after_days);
		LN_Security_Utility::purge_table_records($global_meta_table_name, $purge_global_meta_records_after_days, 'created');
		
		//Check the debug log table
		$purge_debug_table_after_days = 90;

		if (defined('LNSEC_PURGE_DEBUG_LOGS_AFTER_DAYS')) {
			$purge_debug_table_after_days = absint(LNSEC_PURGE_DEBUG_LOGS_AFTER_DAYS);
		}
		$purge_debug_table_after_days = empty($purge_debug_table_after_days) ? 90 : $purge_debug_table_after_days;
		
		$debug_table_name = LNSEC_TBL_DEBUG_LOG;
		LN_Security_Utility::purge_table_records($debug_table_name, $purge_debug_table_after_days, 'logtime');

		// Check the audit log table.
		$purge_audit_table_after_days = absint(LN_AUDIT_LOG_DEFAULT_RETENTION);

		if (defined('LNSEC_PURGE_AUDIT_LOGS_AFTER_DAYS')) $purge_audit_table_after_days = LNSEC_PURGE_AUDIT_LOGS_AFTER_DAYS;

		$purge_audit_table_after_days = apply_filters('ln_purge_audit_log_records_after_days', $purge_audit_table_after_days);

		if (!is_int($purge_audit_table_after_days) || $purge_audit_table_after_days < 0 || $purge_audit_table_after_days > 3650) {
			$purge_audit_table_after_days = absint(LN_AUDIT_LOG_DEFAULT_RETENTION);
		}

		// Purge audit logs when retention is not set to "No cleanup" (0).
		if ($purge_audit_table_after_days > 0) {
			$audit_table_name = LNSEC_TBL_AUDIT_LOG;
			LN_Security_Utility::purge_table_records($audit_table_name, $purge_audit_table_after_days, 'created');
		}

		// Delete any expired _ln_captcha_string_info_xxxx option.
		LN_Security_Utility::delete_expired_captcha_options();
		//Keep adding other DB cleanup tasks as they arise...
	}
}
