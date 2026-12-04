<?php
if (!defined('ABSPATH')) {
	exit;//Exit if accessed directly
}

/**
 * Handles all cron jobs
 */
class LN_Security_Cronjob_Handler {
	
	/**
	 * Class constructor
	 */
	public function __construct() {
		add_filter('cron_schedules', array('LN_Security_Cronjob_Handler', 'cron_schedules'));

		add_action('ln_15_minutes_cron_event', array($this, 'ln_15_minutes_cron_event'));
		add_action('ln_hourly_cron_event', array($this, 'ln_hourly_cron_event_handler'));
		add_action('ln_daily_cron_event', array($this, 'ln_daily_cron_event_handler'));
		add_action('ln_change_auth_keys_and_salt', 'LN_Security_Utility::change_salt_postfixes');
		add_action('ln_send_lockout_email', array($this, 'send_lockout_email'));
		add_action('ln_update_googlebot_ip_ranges', array($this, 'ln_update_googlebot_ip_ranges'));
		add_action('ln_update_bingbot_ip_ranges', array($this, 'ln_update_bingbot_ip_ranges'));
		add_action('ln_perform_fcd_scan_tasks', array($this, 'ln_scheduled_fcd_scan_handler'));
		add_action('ln_firewall_session_prune', array($this, 'do_firewall_session_prune'));
	}

	/**
	 * Adds a custom cron schedule for every 5 minutes.
	 *
	 * @param array $schedules An array of cron schedules.
	 * @return array Filtered array of cron schedules.
	 */
	public static function cron_schedules($schedules) {
		$schedules['ln-every-15-minutes'] = array(
			'interval' => 900, // 15 * 60
			'display' => __('Every 15 minutes', 'launchnest-security')
		);
		return $schedules;
	}

	/**
	 * Run cron event every 5 minute.
	 *
	 * @return void
	 */
	public function ln_15_minutes_cron_event() {
		global $ln_security;

		if (!class_exists('Updraft_Semaphore_3_0')) {
			require_once(LN_SECURITY_PATH.'/vendor/team-updraft/common-libs/src/updraft-semaphore/class-updraft-semaphore.php');
		}

		$fifteen_minutes_cron_semaphore = new Updraft_Semaphore_3_0('ln_15_minutes_cron_event', 60);

		if ($fifteen_minutes_cron_semaphore->lock(2)) {
			try {
				$ln_security->user_login_obj->send_login_lockout_emails();
			} catch (Exception $e) {
				$log_message = 'Exception ('.get_class($e).') occurred during the 5 minutes cron event action call: '.$e->getMessage().' (Code: '.$e->getCode().', line '.$e->getLine().' in '.$e->getFile().')';
				$ln_security->debug_logger->log_debug($log_message, 4);
			// @codingStandardsIgnoreLine
			} catch (Error $e) {
				$log_message = 'PHP Fatal error ('.get_class($e).') occurred during the the 5 minutes cron event action call. Error Message: '.$e->getMessage().' (Code: '.$e->getCode().', line '.$e->getLine().' in '.$e->getFile().')';
				$ln_security->debug_logger->log_debug($log_message, 4);
			}

			$fifteen_minutes_cron_semaphore->release();
		} else {
			$ln_security->debug_logger->log_debug('The 15 minutes cron event lock could not get the lock.');
		}
	}

	public function ln_hourly_cron_event_handler() {
		//Do stuff that needs checking hourly
		LN_Security_Comment::trash_spam_comments();
		do_action('ln_perform_fcd_scan_tasks');
		do_action('ln_delete_expired_logged_in_users_event');
	}

	/**
	 * Run daily cron event
	 *
	 * @return void
	 */
	public function ln_daily_cron_event_handler() {
		do_action('ln_perform_db_cleanup_tasks');
		do_action('ln_send_lockout_email');
		do_action('ln_perform_update_antibot_keys');
		do_action('ln_update_googlebot_ip_ranges');
		do_action('ln_update_bingbot_ip_ranges');
		do_action('ln_clean_up_old_tasks');
		do_action('ln_firewall_session_prune');
	}

	/**
	 * Send email notification to an user who has flag is_lockout_email_sent is 0.
	 *
	 * @return Void
	 */
	public function send_lockout_email() {
		global $ln_security;
		$ln_security->user_login_obj->send_login_lockout_emails();
	}

	/**
	 * Update Googlebot IP ranges for the firewall configuration.
	 *
	 * This function updates the Googlebot IP ranges in the firewall configuration.
	 * It retrieves the Googlebot IP ranges and validates.
	 * they are saved to the firewall configuration. If there is an error in retrieving
	 * the IP ranges, a debug message is logged.
	 *
	 * @global object $ln_security The main AIO WP Security object.
	 * @global object $ln_firewall_config The AIO WP Security firewall configuration object.
	 *
	 * @return void
	 */
	public function ln_update_googlebot_ip_ranges() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		$validated_ip_list_array = LN_Security_Utility::get_googlebot_ip_ranges();

		if (is_wp_error($validated_ip_list_array)) {
			$ln_security->debug_logger->log_debug('The attempt to save the IP addresses failed, because it was not possible to validate the Googlebot IP addresses: ' . $validated_ip_list_array->get_error_message(), 4);
			return;
		}

		$ln_firewall_config->set_value('ln_googlebot_ip_ranges', $validated_ip_list_array);
	}
	
	/**
	 * Update Bingbot IP ranges for the firewall configuration.
	 *
	 * This function updates the Bingbot IP ranges in the firewall configuration.
	 * It retrieves the Bingbot IP ranges and validates.
	 * They are saved to the firewall configuration.
	 * If there is an error in retrieving, a debug message is logged.
	 *
	 * @global object $ln_security The AIO WP Security object.
	 * @global object $ln_firewall_config The AIO WP Security firewall configuration object.
	 *
	 * @return void
	 */
	public function ln_update_bingbot_ip_ranges() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		
		$validated_ip_list_array = LN_Security_Utility::get_bingbot_ip_ranges();

		if (is_wp_error($validated_ip_list_array)) {
			$ln_security->debug_logger->log_debug('The attempt to save the IP addresses failed, because it was not possible to validate the Bingbot IP addresses: ' . $validated_ip_list_array->get_error_message(), 4);
			return;
		}

		$ln_firewall_config->set_value('ln_bingbot_ip_ranges', $validated_ip_list_array);
	}

	/**
	 * This function is called via the following filter 'ln_perform_fcd_scan_tasks' and will start the file scan
	 *
	 * @return void
	 */
	public function ln_scheduled_fcd_scan_handler() {
		global $ln_security;
		$task_manager = LN_Security_Task_Manager::get_instance();

		if ('1' != $ln_security->configs->get_value('ln_enable_automated_fcd_scan') || $task_manager->fetch_active_task('file_scan')) return;

		$ln_security->debug_logger->log_debug_cron(__METHOD__ . " - Scheduled fcd_scan is enabled. Checking now to see if scan needs to be done...");

		$current_time = time();
		$next_fcd_scan_time = LN_Security_File_Scanner::get_next_scheduled_scan();

		if ($next_fcd_scan_time <= $current_time) {
			$task_name = 'ln_file_scan_' . $task_manager->generate_unique_task_name();
			$task = LN_Security_File_Scan_Task::create_task('file_scan', $task_name, array('anonymous_user_allowed' => true));

			if (!$task) {
				$ln_security->debug_logger->log_debug(__METHOD__ . ' - Scheduled filescan operation failed.', 4);
				return;
			}

			if (!wp_next_scheduled('ln_process_file_scan_tasks')) {
				wp_schedule_single_event(time() - 1, 'ln_process_file_scan_tasks');
			}
			LN_Security_Utility::spawn_cron();

			$ln_security->configs->set_value('ln_last_fcd_scan_time', $current_time, true);
		}
	}

	/**
	 * Prune any session files
	 *
	 * @return void
	 */
	public function do_firewall_session_prune() {
		global $ln_firewall_session;

		if (isset($ln_firewall_session)) $ln_firewall_session->prune();
	}
}
