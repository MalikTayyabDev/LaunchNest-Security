<?php
/**
 * Plugin self-protection: keep LaunchNest from being the weak link.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Self_Harden {

	/**
	 * Boot.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter('map_meta_cap', array(__CLASS__, 'block_plugin_file_edit'), 20, 4);
		add_action('admin_init', array(__CLASS__, 'maybe_refresh_fingerprint'), 5);
		if (defined('LN_SECURITY_PLUGIN_SLUG') && LN_SECURITY_PLUGIN_SLUG) {
			add_filter('plugin_action_links_' . LN_SECURITY_PLUGIN_SLUG, array(__CLASS__, 'filter_action_links'), 30);
		}

		// Never allow unauthenticated REST discovery of our private options via generic dumps.
		add_filter('rest_pre_dispatch', array(__CLASS__, 'guard_rest_options'), 10, 3);
	}

	/**
	 * Prevent editing this plugin via the WP plugin editor.
	 *
	 * @param array  $caps Caps.
	 * @param string $cap Cap name.
	 * @param int    $user_id User.
	 * @param array  $args Args.
	 * @return array
	 */
	public static function block_plugin_file_edit($caps, $cap, $user_id, $args) {
		unset($user_id);
		if ('edit_plugins' !== $cap) {
			return $caps;
		}
		if (defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT) {
			$caps[] = 'do_not_allow';
			return $caps;
		}
		// Soft preference: when LaunchNest content guard is on, refuse plugin editor entirely.
		if (class_exists('LN_Content_Guard')) {
			$s = LN_Content_Guard::get_settings();
			if (!empty($s['protect_plugin_files']) && !empty($s['enabled'])) {
				$caps[] = 'do_not_allow';
			}
		}
		unset($args);
		return $caps;
	}

	/**
	 * Refresh integrity fingerprint after version upgrades so update ≠ false alarm.
	 *
	 * @return void
	 */
	public static function maybe_refresh_fingerprint() {
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}
		if (!defined('LN_SECURITY_VERSION') || !defined('LN_SECURITY_PATH')) {
			return;
		}
		$stored_version = get_option('ln_security_fingerprint_version', '');
		if ($stored_version === LN_SECURITY_VERSION) {
			return;
		}
		$files = array(
			'wp-security-core.php',
			'includes/launch-nest/bootstrap.php',
			'includes/launch-nest/brand.php',
		);
		$hash = array();
		foreach ($files as $rel) {
			$path = LN_SECURITY_PATH . '/' . $rel;
			if (is_readable($path)) {
				$hash[$rel] = md5_file($path);
			}
		}
		update_option('ln_security_plugin_fingerprint', $hash, false);
		update_option('ln_security_fingerprint_version', LN_SECURITY_VERSION, false);
	}

	/**
	 * Strip external updater / premium action links if any reappear.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function filter_action_links($links) {
		if (!is_array($links)) {
			return $links;
		}
		foreach ($links as $key => $link) {
			if (!is_string($link)) {
				continue;
			}
			if (false !== stripos($link, 'teamupdraft') || false !== stripos($link, 'aiosplugin') || false !== stripos($link, 'updraft')) {
				unset($links[$key]);
			}
		}
		return $links;
	}

	/**
	 * Block REST reads of LaunchNest private options for non-admins.
	 *
	 * @param mixed           $result Prior.
	 * @param WP_REST_Server  $server Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function guard_rest_options($result, $server, $request) {
		unset($server);
		if (!is_object($request) || !method_exists($request, 'get_route')) {
			return $result;
		}
		$route = (string) $request->get_route();
		if (false === strpos($route, '/settings') && false === strpos($route, '/options')) {
			return $result;
		}
		$params = method_exists($request, 'get_param') ? $request->get_param('options') : null;
		$hay = is_array($params) ? implode(',', $params) : (string) $params . $route;
		if (false === stripos($hay, 'ln_security') && false === stripos($hay, 'ln')) {
			return $result;
		}
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return new WP_Error(
				'ln_rest_forbidden',
				__('LaunchNest security options are not available via REST for this user.', 'launchnest-security'),
				array('status' => 403)
			);
		}
		return $result;
	}
}
