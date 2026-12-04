<?php
/**
 * WAF event analytics and auto-blocklist.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_WAF_Analytics {

	const OPTION_EVENTS = 'ln_security_waf_events';
	const OPTION_SETTINGS = 'ln_security_waf_settings';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'auto_block_enabled' => 1,
			'auto_block_threshold' => 8,
			'auto_block_window' => 600,
		);
	}

	/**
	 * Settings getter.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$stored = get_option(self::OPTION_SETTINGS, array());
		if (!is_array($stored)) {
			$stored = array();
		}
		return array_merge(self::defaults(), $stored);
	}

	/**
	 * Save settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function save_settings($input) {
		$settings = self::defaults();
		$settings['auto_block_enabled'] = empty($input['auto_block_enabled']) ? 0 : 1;
		$settings['auto_block_threshold'] = max(3, absint(isset($input['auto_block_threshold']) ? $input['auto_block_threshold'] : 8));
		$settings['auto_block_window'] = max(60, absint(isset($input['auto_block_window']) ? $input['auto_block_window'] : 600));
		update_option(self::OPTION_SETTINGS, $settings, false);
		return $settings;
	}

	/**
	 * Record a WAF event and maybe auto-block.
	 *
	 * @param string $source Module source.
	 * @param string $rule Rule id.
	 * @param string $ip IP address.
	 * @param string $message Message.
	 * @return void
	 */
	public static function record_event($source, $rule, $ip, $message) {
		$events = self::get_events();
		$event = array(
			'time' => current_time('mysql'),
			'source' => $source,
			'rule' => $rule,
			'ip' => $ip,
			'message' => $message,
		);
		array_unshift($events, $event);
		$events = array_slice($events, 0, 200);
		update_option(self::OPTION_EVENTS, $events, false);

		self::maybe_auto_block($ip);
	}

	/**
	 * Auto-block IP after repeated events.
	 *
	 * @param string $ip IP address.
	 * @return void
	 */
	private static function maybe_auto_block($ip) {
		if (empty($ip) || '0.0.0.0' === $ip) {
			return;
		}

		$settings = self::get_settings();
		if (empty($settings['auto_block_enabled'])) {
			return;
		}

		if (class_exists('LN_Safe_Mode') && LN_Safe_Mode::is_active()) {
			return;
		}

		$window_start = time() - (int) $settings['auto_block_window'];
		$count = 0;
		foreach (self::get_events() as $event) {
			if (!isset($event['ip'], $event['time']) || $event['ip'] !== $ip) {
				continue;
			}
			$ts = strtotime($event['time']);
			if ($ts && $ts >= $window_start) {
				$count++;
			}
		}

		if ($count < (int) $settings['auto_block_threshold']) {
			return;
		}

		if (class_exists('LN_Security_Blocking') && !LN_Security_Blocking::is_ip_blocked($ip)) {
			LN_Security_Blocking::add_ip_to_block_list($ip, 'ln_waf_auto');
			LN_Security_Alerts::record(
				'critical',
				'IP auto-blocked by WAF analytics',
				sprintf('IP %s exceeded %d security events in %d seconds.', $ip, $settings['auto_block_threshold'], $settings['auto_block_window']),
				'Confirm this is not a false positive. Unblock from the permanent block list if needed.'
			);
		}
	}

	/**
	 * Get recent events.
	 *
	 * @return array
	 */
	public static function get_events() {
		$events = get_option(self::OPTION_EVENTS, array());
		return is_array($events) ? $events : array();
	}

	/**
	 * Clear analytics events.
	 *
	 * @return void
	 */
	public static function clear_events() {
		delete_option(self::OPTION_EVENTS);
	}

	/**
	 * Aggregate counts for overview cards.
	 *
	 * @return array
	 */
	public static function stats() {
		$events = self::get_events();
		$by_source = array();
		$by_ip = array();
		foreach ($events as $event) {
			$source = isset($event['source']) ? $event['source'] : 'unknown';
			$ip = isset($event['ip']) ? $event['ip'] : 'unknown';
			$by_source[$source] = isset($by_source[$source]) ? $by_source[$source] + 1 : 1;
			$by_ip[$ip] = isset($by_ip[$ip]) ? $by_ip[$ip] + 1 : 1;
		}
		arsort($by_ip);
		return array(
			'total' => count($events),
			'by_source' => $by_source,
			'top_ips' => array_slice($by_ip, 0, 10, true),
		);
	}
}
