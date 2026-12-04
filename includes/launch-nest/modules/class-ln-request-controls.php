<?php
/**
 * Configurable request rate limits and endpoint restrictions.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Request_Controls {

	const OPTION_SETTINGS = 'ln_security_request_controls';
	const TRANSIENT_PREFIX = 'ln_rl_';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'login_limit' => 10,
			'login_window' => 60,
			'xmlrpc_limit' => 20,
			'xmlrpc_window' => 60,
			'rest_limit' => 60,
			'rest_window' => 60,
			'block_seconds' => 300,
		);
	}

	/**
	 * Get merged settings.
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
	 * Persist settings.
	 *
	 * @param array $settings Settings payload.
	 * @return array
	 */
	public static function save_settings($settings) {
		$clean = self::defaults();
		$clean['enabled'] = empty($settings['enabled']) ? 0 : 1;
		$clean['login_limit'] = max(1, absint($settings['login_limit']));
		$clean['login_window'] = max(10, absint($settings['login_window']));
		$clean['xmlrpc_limit'] = max(1, absint($settings['xmlrpc_limit']));
		$clean['xmlrpc_window'] = max(10, absint($settings['xmlrpc_window']));
		$clean['rest_limit'] = max(1, absint($settings['rest_limit']));
		$clean['rest_window'] = max(10, absint($settings['rest_window']));
		$clean['block_seconds'] = max(30, absint($settings['block_seconds']));
		update_option(self::OPTION_SETTINGS, $clean, false);
		return $clean;
	}

	/**
	 * Register runtime hooks.
	 *
	 * @return void
	 */
	public static function init() {
		$settings = self::get_settings();
		if (empty($settings['enabled'])) {
			return;
		}

		add_action('init', array(__CLASS__, 'maybe_enforce'), 0);
		add_filter('authenticate', array(__CLASS__, 'throttle_login'), 30, 3);
	}

	/**
	 * Enforce endpoint-specific throttles early.
	 *
	 * @return void
	 */
	public static function maybe_enforce() {
		if (class_exists('LN_Safe_Mode') && LN_Safe_Mode::is_active()) {
			return;
		}

		$settings = self::get_settings();
		$uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$uri = is_string($uri) ? $uri : '';

		if (false !== strpos($uri, 'xmlrpc.php')) {
			self::enforce('xmlrpc', (int) $settings['xmlrpc_limit'], (int) $settings['xmlrpc_window'], (int) $settings['block_seconds']);
		}

		if (false !== strpos($uri, '/wp-json/') || false !== strpos($uri, 'rest_route=')) {
			self::enforce('rest', (int) $settings['rest_limit'], (int) $settings['rest_window'], (int) $settings['block_seconds']);
		}
	}

	/**
	 * Login attempt throttle.
	 *
	 * @param WP_User|WP_Error|null $user User.
	 * @param string                $username Username.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error|null
	 */
	public static function throttle_login($user, $username, $password) {
		if (empty($username) && empty($password)) {
			return $user;
		}

		if (class_exists('LN_Safe_Mode') && LN_Safe_Mode::is_active()) {
			return $user;
		}

		$settings = self::get_settings();
		$blocked = self::enforce('login', (int) $settings['login_limit'], (int) $settings['login_window'], (int) $settings['block_seconds'], false);
		if ($blocked) {
			return new WP_Error(
				'ln_rate_limited',
				__('Too many login attempts from your IP. Please wait and try again.', 'launchnest-security')
			);
		}

		return $user;
	}

	/**
	 * Core rate-limit enforcer.
	 *
	 * @param string $bucket Endpoint bucket.
	 * @param int    $limit Max hits.
	 * @param int    $window Window seconds.
	 * @param int    $block_seconds Block duration.
	 * @param bool   $exit_on_block Whether to halt request.
	 * @return bool True when blocked.
	 */
	private static function enforce($bucket, $limit, $window, $block_seconds, $exit_on_block = true) {
		$ip = self::client_ip();
		$block_key = self::TRANSIENT_PREFIX . 'block_' . md5($bucket . '|' . $ip);
		$count_key = self::TRANSIENT_PREFIX . 'count_' . md5($bucket . '|' . $ip);

		if (get_transient($block_key)) {
			if ($exit_on_block) {
				self::block_response($bucket);
			}
			return true;
		}

		$count = (int) get_transient($count_key);
		$count++;
		set_transient($count_key, $count, $window);

		if ($count > $limit) {
			set_transient($block_key, 1, $block_seconds);
			$message = sprintf('Endpoint bucket "%s" exceeded %d requests in %d seconds from %s.', $bucket, $limit, $window, $ip);
			LN_Security_Alerts::record(
				'warning',
				'Rate limit triggered',
				$message,
				'Confirm legitimate traffic. Tighten limits further if abuse continues.'
			);
			if (class_exists('LN_WAF_Analytics')) {
				LN_WAF_Analytics::record_event('rate_limit', $bucket, $ip, $message);
			}
			if ($exit_on_block) {
				self::block_response($bucket);
			}
			return true;
		}

		return false;
	}

	/**
	 * Emit a 429 response.
	 *
	 * @param string $bucket Endpoint bucket.
	 * @return void
	 */
	private static function block_response($bucket) {
		status_header(429);
		nocache_headers();
		wp_die(
			esc_html(sprintf('Request rate limit exceeded for %s. Try again later.', $bucket)),
			esc_html__('Too Many Requests', 'launchnest-security'),
			array('response' => 429)
		);
	}

	/**
	 * Best-effort client IP.
	 *
	 * @return string
	 */
	private static function client_ip() {
		if (class_exists('LN_Security_Utility_IP')) {
			$ip = LN_Security_Utility_IP::get_user_ip_address();
			if (!empty($ip)) {
				return $ip;
			}
		}
		return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '0.0.0.0';
	}
}
