<?php
/**
 * Redirect legacy LaunchNest admin slugs (lnsec*) to LaunchNest slugs (lnsec*).
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Slug_Redirect {

	/**
	 * Old → new page slug map.
	 *
	 * @return array
	 */
	public static function map() {
		return array(
			'lnsec' => 'lnsec',
			'lnsec_settings' => 'lnsec_settings',
			'lnsec_usersec' => 'lnsec_usersec',
			'lnsec_database' => 'lnsec_database',
			'lnsec_filesystem' => 'lnsec_filesystem',
			'lnsec_firewall' => 'lnsec_firewall',
			'lnsec_spam' => 'lnsec_spam',
			'lnsec_filescan' => 'lnsec_filescan',
			'lnsec_brute_force' => 'lnsec_brute_force',
			'lnsec_two_factor_auth_user' => 'lnsec_two_factor_auth',
			'lnsec_tools' => 'lnsec_tools',
		);
	}

	/**
	 * Boot.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('admin_init', array(__CLASS__, 'maybe_redirect'), 1);
	}

	/**
	 * Redirect bookmarked / cached LaunchNest URLs.
	 *
	 * @return void
	 */
	public static function maybe_redirect() {
		if (empty($_GET['page']) || !is_admin()) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$page = sanitize_text_field(wp_unslash($_GET['page'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$map = self::map();
		if (!isset($map[$page])) {
			return;
		}
		$target = $map[$page];
		// Never redirect a slug onto itself — that causes too-many-redirects.
		if ($target === $page) {
			return;
		}
		$args = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args['page'] = $target;
		wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
		exit;
	}
}
