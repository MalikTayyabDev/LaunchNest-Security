<?php
/**
 * Safe mode and emergency admin access.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Safe_Mode {

	const OPTION_SETTINGS = 'ln_security_safe_mode';
	const QUERY_VAR = 'ln_emergency';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'token' => '',
			'safe_mode_until' => 0,
			'safe_mode_minutes' => 30,
			'last_used' => '',
		);
	}

	/**
	 * Get settings, generating a token if missing.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$settings = get_option(self::OPTION_SETTINGS, array());
		if (!is_array($settings)) {
			$settings = array();
		}
		$settings = array_merge(self::defaults(), $settings);
		if (empty($settings['token'])) {
			$settings['token'] = self::generate_token();
			update_option(self::OPTION_SETTINGS, $settings, false);
		}
		return $settings;
	}

	/**
	 * Save settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function save_settings($input) {
		$settings = self::get_settings();
		$settings['enabled'] = empty($input['enabled']) ? 0 : 1;
		$settings['safe_mode_minutes'] = max(5, absint(isset($input['safe_mode_minutes']) ? $input['safe_mode_minutes'] : 30));
		if (!empty($input['rotate_token'])) {
			$settings['token'] = self::generate_token();
		}
		update_option(self::OPTION_SETTINGS, $settings, false);
		return $settings;
	}

	/**
	 * Generate a random unlock token.
	 *
	 * @return string
	 */
	public static function generate_token() {
		try {
			return bin2hex(random_bytes(16));
		} catch (Exception $e) {
			return wp_generate_password(32, false, false);
		}
	}

	/**
	 * Emergency unlock URL.
	 *
	 * @return string
	 */
	public static function unlock_url() {
		$settings = self::get_settings();
		return add_query_arg(self::QUERY_VAR, rawurlencode($settings['token']), home_url('/'));
	}

	/**
	 * Whether safe mode is currently active.
	 *
	 * @return bool
	 */
	public static function is_active() {
		$settings = self::get_settings();
		return !empty($settings['safe_mode_until']) && time() < (int) $settings['safe_mode_until'];
	}

	/**
	 * Remaining safe-mode seconds.
	 *
	 * @return int
	 */
	public static function remaining_seconds() {
		$settings = self::get_settings();
		$until = (int) $settings['safe_mode_until'];
		return max(0, $until - time());
	}

	/**
	 * Activate safe mode window.
	 *
	 * @param int|null $minutes Duration override.
	 * @return array
	 */
	public static function activate($minutes = null) {
		$settings = self::get_settings();
		$minutes = null === $minutes ? (int) $settings['safe_mode_minutes'] : max(5, absint($minutes));
		$settings['safe_mode_until'] = time() + ($minutes * MINUTE_IN_SECONDS);
		$settings['last_used'] = current_time('mysql');
		update_option(self::OPTION_SETTINGS, $settings, false);

		self::clear_request_blocks_for_current_ip();

		LN_Security_Alerts::record(
			'warning',
			'Safe mode activated',
			sprintf('Emergency access opened a %d-minute safe window.', $minutes),
			'Finish recovery, then let safe mode expire or disable aggressive rules intentionally.'
		);

		return $settings;
	}

	/**
	 * Deactivate safe mode immediately.
	 *
	 * @return array
	 */
	public static function deactivate() {
		$settings = self::get_settings();
		$settings['safe_mode_until'] = 0;
		update_option(self::OPTION_SETTINGS, $settings, false);
		LN_Security_Alerts::record(
			'info',
			'Safe mode deactivated',
			'The emergency safe window was closed manually.',
			'Confirm login still works and re-enable protections if needed.'
		);
		return $settings;
	}

	/**
	 * Bootstrap early request handling.
	 *
	 * @return void
	 */
	public static function init() {
		// Handle immediately because this class may load after plugins_loaded has already fired.
		self::maybe_handle_emergency();
		add_action('init', array(__CLASS__, 'maybe_handle_emergency'), 0);
		add_action('admin_notices', array(__CLASS__, 'admin_notice'));
	}

	/**
	 * Handle ?ln_emergency=TOKEN requests.
	 *
	 * @return void
	 */
	public static function maybe_handle_emergency() {
		if (empty($_GET[self::QUERY_VAR])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$settings = self::get_settings();
		if (empty($settings['enabled'])) {
			return;
		}

		$ip = self::client_ip();
		$fail_key = 'ln_emergency_fail_' . md5($ip);
		$fails = (int) get_transient($fail_key);
		if ($fails >= 8) {
			status_header(429);
			wp_die(
				esc_html__('Too many invalid emergency unlock attempts. Try again later or use a trusted admin session.', 'launchnest-security'),
				esc_html__('LaunchNest Safe Mode', 'launchnest-security'),
				array('response' => 429)
			);
		}

		$provided = sanitize_text_field(wp_unslash($_GET[self::QUERY_VAR])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = (string) $settings['token'];
		if ('' === $token || !hash_equals($token, $provided)) {
			set_transient($fail_key, $fails + 1, 15 * MINUTE_IN_SECONDS);
			LN_Security_Alerts::record(
				'critical',
				'Invalid emergency unlock attempt',
				'Someone hit the emergency URL with an invalid token from ' . $ip,
				'Rotate the emergency token immediately if this was unexpected.'
			);
			status_header(403);
			return;
		}

		delete_transient($fail_key);
		self::activate();

		$login_url = wp_login_url();
		$redirect = add_query_arg('ln_safe_mode', '1', $login_url);
		wp_safe_redirect($redirect);
		exit;
	}

	/**
	 * Show admin banner while safe mode is on.
	 *
	 * @return void
	 */
	public static function admin_notice() {
		if (!self::is_active() || !current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}
		$mins = max(1, (int) ceil(self::remaining_seconds() / 60));
		echo '<div class="notice notice-warning"><p>';
		echo esc_html(sprintf(
			/* translators: %d: minutes remaining */
			__('LaunchNest Safe Mode is active for about %d more minute(s). REST lockdown, rate limits, and virtual patches are relaxed.', 'launchnest-security'),
			$mins
		));
		if (class_exists('LN_Harden_Guardian') && LN_Harden_Guardian::has_snapshot()) {
			$undo = admin_url('admin.php?page=' . (defined('LNSEC_MAIN_MENU_SLUG') ? LNSEC_MAIN_MENU_SLUG : 'lnsec') . '#ln-security-presets');
			echo ' <a href="' . esc_url($undo) . '">' . esc_html__('Undo Harden', 'launchnest-security') . '</a>';
		}
		echo '</p></div>';
	}

	/**
	 * Clear temporary LN rate-limit blocks for current IP.
	 *
	 * @return void
	 */
	private static function clear_request_blocks_for_current_ip() {
		$ip = self::client_ip();
		$buckets = array('login', 'xmlrpc', 'rest');
		foreach ($buckets as $bucket) {
			delete_transient('ln_rl_block_' . md5($bucket . '|' . $ip));
			delete_transient('ln_rl_count_' . md5($bucket . '|' . $ip));
		}
	}

	/**
	 * Client IP helper.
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
