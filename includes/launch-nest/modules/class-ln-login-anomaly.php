<?php
/**
 * Login anomaly detection for new IP / device fingerprints.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Login_Anomaly {

	const META_KNOWN_IPS = 'ln_security_known_ips';
	const OPTION_SETTINGS = 'ln_security_login_anomaly';
	const OPTION_EVENTS = 'ln_security_login_anomaly_events';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'alert_on_new_ip' => 1,
			'max_known_ips' => 10,
		);
	}

	/**
	 * Settings.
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
		$settings['enabled'] = empty($input['enabled']) ? 0 : 1;
		$settings['alert_on_new_ip'] = empty($input['alert_on_new_ip']) ? 0 : 1;
		$settings['max_known_ips'] = max(3, absint(isset($input['max_known_ips']) ? $input['max_known_ips'] : 10));
		update_option(self::OPTION_SETTINGS, $settings, false);
		return $settings;
	}

	/**
	 * Hook login success.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('wp_login', array(__CLASS__, 'on_login'), 20, 2);
	}

	/**
	 * Inspect successful login.
	 *
	 * @param string  $user_login Login name.
	 * @param WP_User $user User object.
	 * @return void
	 */
	public static function on_login($user_login, $user) {
		$settings = self::get_settings();
		if (empty($settings['enabled']) || !($user instanceof WP_User)) {
			return;
		}

		$ip = class_exists('LN_Security_Utility_IP') ? LN_Security_Utility_IP::get_user_ip_address() : (isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '');
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 180) : '';
		$known = get_user_meta($user->ID, self::META_KNOWN_IPS, true);
		if (!is_array($known)) {
			$known = array();
		}

		$is_new = !isset($known[$ip]);
		$known[$ip] = array(
			'last_seen' => current_time('mysql'),
			'user_agent' => $ua,
		);

		// Keep newest first / capped.
		uasort($known, function ($a, $b) {
			return strcmp(isset($b['last_seen']) ? $b['last_seen'] : '', isset($a['last_seen']) ? $a['last_seen'] : '');
		});
		$known = array_slice($known, 0, (int) $settings['max_known_ips'], true);
		update_user_meta($user->ID, self::META_KNOWN_IPS, $known);

		if (!$is_new || empty($settings['alert_on_new_ip'])) {
			return;
		}

		$event = array(
			'time' => current_time('mysql'),
			'user_id' => (int) $user->ID,
			'login' => $user_login,
			'ip' => $ip,
			'user_agent' => $ua,
		);
		self::push_event($event);

		LN_Security_Alerts::record(
			'warning',
			'Login from new IP address',
			sprintf('User %s logged in from new IP %s (%s)', $user_login, $ip, $ua ? $ua : 'unknown UA'),
			'Confirm this login with the account owner. Force logout other sessions if unrecognized.'
		);

		if (class_exists('LN_WAF_Analytics')) {
			LN_WAF_Analytics::record_event('login_anomaly', 'new_ip', $ip, 'New IP login for ' . $user_login);
		}

		self::maybe_email_user($user, $ip, $ua);
	}

	/**
	 * Optional email to the user about new IP login.
	 *
	 * @param WP_User $user User.
	 * @param string  $ip IP.
	 * @param string  $ua User agent.
	 * @return void
	 */
	private static function maybe_email_user($user, $ip, $ua) {
		if (empty($user->user_email) || !is_email($user->user_email)) {
			return;
		}
		$subject = sprintf('[%s] New login IP detected', ln_security_brand_short());
		$body = "Hello {$user->user_login},\n\n";
		$body .= "A login to your account was detected from a new IP address.\n\n";
		$body .= "IP: {$ip}\n";
		$body .= "Device: " . ($ua ? $ua : 'unknown') . "\n";
		$body .= "Time: " . current_time('mysql') . "\n\n";
		$body .= "If this wasn't you, reset your password and review active sessions immediately.\n";
		wp_mail($user->user_email, $subject, $body);
	}

	/**
	 * Store recent anomaly events.
	 *
	 * @param array $event Event.
	 * @return void
	 */
	private static function push_event($event) {
		$events = get_option(self::OPTION_EVENTS, array());
		if (!is_array($events)) {
			$events = array();
		}
		array_unshift($events, $event);
		update_option(self::OPTION_EVENTS, array_slice($events, 0, 100), false);
	}

	/**
	 * Recent events.
	 *
	 * @return array
	 */
	public static function get_events() {
		$events = get_option(self::OPTION_EVENTS, array());
		return is_array($events) ? $events : array();
	}
}
