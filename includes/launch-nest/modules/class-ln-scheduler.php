<?php
/**
 * Scheduled scans and alert delivery.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Scheduler {

	const OPTION_SETTINGS = 'ln_security_scheduler';
	const CRON_HOOK = 'ln_security_daily_scan_event';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'email_enabled' => 1,
			'email_recipients' => '',
			'run_malware' => 1,
			'run_database' => 1,
			'run_admin_monitor' => 1,
			'run_supply_chain' => 1,
			'last_run' => '',
			'last_summary' => '',
		);
	}

	/**
	 * Get settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$stored = get_option(self::OPTION_SETTINGS, array());
		if (!is_array($stored)) {
			$stored = array();
		}
		$settings = array_merge(self::defaults(), $stored);
		if ('' === $settings['email_recipients']) {
			$settings['email_recipients'] = get_option('admin_email');
		}
		return $settings;
	}

	/**
	 * Save settings and reschedule cron.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function save_settings($input) {
		$settings = self::get_settings();
		$settings['enabled'] = empty($input['enabled']) ? 0 : 1;
		$settings['email_enabled'] = empty($input['email_enabled']) ? 0 : 1;
		$settings['run_malware'] = empty($input['run_malware']) ? 0 : 1;
		$settings['run_database'] = empty($input['run_database']) ? 0 : 1;
		$settings['run_admin_monitor'] = empty($input['run_admin_monitor']) ? 0 : 1;
		$settings['run_supply_chain'] = empty($input['run_supply_chain']) ? 0 : 1;
		$recipients = isset($input['email_recipients']) ? sanitize_text_field($input['email_recipients']) : '';
		$settings['email_recipients'] = $recipients ? $recipients : get_option('admin_email');
		update_option(self::OPTION_SETTINGS, $settings, false);
		self::maybe_schedule();
		return $settings;
	}

	/**
	 * Bootstrap cron registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(self::CRON_HOOK, array(__CLASS__, 'run_scheduled_scans'));
		add_action('init', array(__CLASS__, 'maybe_schedule'));
	}

	/**
	 * Ensure daily cron exists when enabled.
	 *
	 * @return void
	 */
	public static function maybe_schedule() {
		$settings = self::get_settings();
		$scheduled = wp_next_scheduled(self::CRON_HOOK);

		if (empty($settings['enabled'])) {
			if ($scheduled) {
				wp_unschedule_event($scheduled, self::CRON_HOOK);
			}
			return;
		}

		if (!$scheduled) {
			wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK);
		}
	}

	/**
	 * Execute scheduled protection jobs.
	 *
	 * @return array
	 */
	public static function run_scheduled_scans() {
		$settings = self::get_settings();
		$summary = array(
			'malware_findings' => 0,
			'db_findings' => 0,
			'supply_chain_findings' => 0,
			'admin_status' => 'skipped',
			'critical_alerts' => 0,
		);

		if (!empty($settings['run_malware']) && class_exists('LN_Malware_Scanner')) {
			$malware = LN_Malware_Scanner::run_scan();
			$summary['malware_findings'] = isset($malware['findings']) ? count($malware['findings']) : 0;
		}

		if (!empty($settings['run_database']) && class_exists('LN_Database_Scanner')) {
			$db = LN_Database_Scanner::run_scan();
			$summary['db_findings'] = isset($db['counts']['total']) ? (int) $db['counts']['total'] : 0;
		}

		if (!empty($settings['run_admin_monitor']) && class_exists('LN_Admin_Monitor')) {
			$admin = LN_Admin_Monitor::compare_to_baseline(true);
			$summary['admin_status'] = isset($admin['status']) ? $admin['status'] : 'unknown';
		}

		if (!empty($settings['run_supply_chain']) && class_exists('LN_Supply_Chain')) {
			$supply = LN_Supply_Chain::run_scan();
			$summary['supply_chain_findings'] = isset($supply['counts']['total']) ? (int) $supply['counts']['total'] : 0;
		}

		$summary['critical_alerts'] = class_exists('LN_Security_Alerts') ? LN_Security_Alerts::critical_count() : 0;

		$settings['last_run'] = current_time('mysql');
		$settings['last_summary'] = wp_json_encode($summary);
		update_option(self::OPTION_SETTINGS, $settings, false);

		LN_Security_Alerts::record(
			($summary['malware_findings'] || $summary['db_findings'] || $summary['supply_chain_findings'] || 'ok' !== $summary['admin_status']) ? 'warning' : 'info',
			'Scheduled security scan completed',
			sprintf(
				'Malware: %d; DB: %d; Supply-chain: %d; Admin: %s; Critical alerts: %d',
				$summary['malware_findings'],
				$summary['db_findings'],
				$summary['supply_chain_findings'],
				$summary['admin_status'],
				$summary['critical_alerts']
			),
			'Review Advanced Security tabs if any counts are above zero.'
		);

		if (!empty($settings['email_enabled'])) {
			self::send_email_digest($settings, $summary);
		}

		return $summary;
	}

	/**
	 * Email digest to configured recipients.
	 *
	 * @param array $settings Settings.
	 * @param array $summary Scan summary.
	 * @return bool
	 */
	private static function send_email_digest($settings, $summary) {
		$recipients = array_filter(array_map('trim', explode(',', $settings['email_recipients'])));
		$recipients = array_filter($recipients, 'is_email');
		if (empty($recipients)) {
			return false;
		}

		$subject = sprintf('[%s] Daily security digest', ln_security_brand_name());
		$body = "LaunchNest Security daily digest for " . home_url() . "\n\n";
		$body .= "Malware findings: {$summary['malware_findings']}\n";
		$body .= "Database findings: {$summary['db_findings']}\n";
		$body .= "Supply-chain findings: {$summary['supply_chain_findings']}\n";
		$body .= "Admin monitor status: {$summary['admin_status']}\n";
		$body .= "Critical alerts: {$summary['critical_alerts']}\n\n";
		$body .= "Open Advanced Security: " . admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG) . "\n";

		$sent = false;
		foreach ($recipients as $email) {
			$sent = wp_mail($email, $subject, $body) || $sent;
		}
		return $sent;
	}
}
