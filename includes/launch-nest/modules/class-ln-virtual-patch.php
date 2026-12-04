<?php
/**
 * Lightweight virtual patches for common WordPress attack patterns.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Virtual_Patch {

	const OPTION_SETTINGS = 'ln_security_virtual_patch';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'block_author_enum' => 1,
			'block_xmlrpc_multicall' => 1,
			'block_php_in_uploads' => 1,
			'block_sensitive_files' => 1,
			'block_user_login_enum' => 1,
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
		return array_merge(self::defaults(), $stored);
	}

	/**
	 * Save settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function save_settings($input) {
		$clean = self::defaults();
		foreach (array_keys($clean) as $key) {
			$clean[$key] = empty($input[$key]) ? 0 : 1;
		}
		update_option(self::OPTION_SETTINGS, $clean, false);
		return $clean;
	}

	/**
	 * Boot runtime protections.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('init', array(__CLASS__, 'enforce'), 0);
	}

	/**
	 * Enforce enabled virtual patches.
	 *
	 * @return void
	 */
	public static function enforce() {
		if (class_exists('LN_Safe_Mode') && LN_Safe_Mode::is_active()) {
			return;
		}

		$settings = self::get_settings();
		if (empty($settings['enabled'])) {
			return;
		}

		$request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$request_uri = is_string($request_uri) ? $request_uri : '';
		$query_string = isset($_SERVER['QUERY_STRING']) ? wp_unslash($_SERVER['QUERY_STRING']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$query_string = is_string($query_string) ? $query_string : '';

		if (!empty($settings['block_author_enum']) && preg_match('/[?&]author=\d+/i', $request_uri . '&' . $query_string)) {
			self::block_request('author_enumeration', 'Blocked author ID enumeration probe.');
		}

		if (!empty($settings['block_user_login_enum']) && preg_match('/[?&]rest_route=\/wp\/v2\/users/i', $request_uri . '&' . $query_string) && !is_user_logged_in()) {
			self::block_request('rest_user_enumeration', 'Blocked unauthenticated REST user enumeration.');
		}

		if (!empty($settings['block_sensitive_files']) && preg_match('#/(wp-config\.php|\.env|\.git|readme\.html|license\.txt)(/|\?|$)#i', $request_uri)) {
			self::block_request('sensitive_file_probe', 'Blocked sensitive file probe.');
		}

		if (!empty($settings['block_php_in_uploads']) && preg_match('#/wp-content/uploads/.*\.(php|phtml|phar)(\?|$)#i', $request_uri)) {
			self::block_request('php_in_uploads', 'Blocked direct PHP execution under uploads.');
		}

		if (!empty($settings['block_xmlrpc_multicall']) && false !== strpos($request_uri, 'xmlrpc.php')) {
			$self = isset($GLOBALS['HTTP_RAW_POST_DATA']) ? $GLOBALS['HTTP_RAW_POST_DATA'] : file_get_contents('php://input'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if (is_string($self) && false !== stripos($self, 'system.multicall')) {
				self::block_request('xmlrpc_multicall', 'Blocked XML-RPC system.multicall brute-force pattern.');
			}
		}
	}

	/**
	 * Block request, log analytics/alerts, and halt.
	 *
	 * @param string $rule Rule id.
	 * @param string $message Human message.
	 * @param string $source Analytics source key.
	 * @return void
	 */
	public static function block_request($rule, $message, $source = 'virtual_patch') {
		$ip = class_exists('LN_Security_Utility_IP') ? LN_Security_Utility_IP::get_user_ip_address() : '0.0.0.0';

		if (class_exists('LN_WAF_Analytics')) {
			LN_WAF_Analytics::record_event($source, $rule, $ip, $message);
		}

		LN_Security_Alerts::record(
			'warning',
			'Virtual patch triggered',
			$message . ' IP: ' . $ip,
			'Review WAF analytics and CVE Patch Pack hits. Auto-block will engage if this IP repeats.'
		);

		status_header(403);
		nocache_headers();
		wp_die(
			esc_html__('Request blocked by LaunchNest virtual patching.', 'launchnest-security'),
			esc_html__('Forbidden', 'launchnest-security'),
			array('response' => 403)
		);
	}

	/**
	 * Human-readable rule catalogue for UI.
	 *
	 * @return array
	 */
	public static function catalogue() {
		return array(
			'block_author_enum' => 'Block ?author=N user enumeration',
			'block_user_login_enum' => 'Block unauthenticated REST /users enumeration',
			'block_xmlrpc_multicall' => 'Block XML-RPC system.multicall abuse',
			'block_php_in_uploads' => 'Block PHP execution under uploads',
			'block_sensitive_files' => 'Block probes for wp-config/.env/.git and similar',
		);
	}
}
