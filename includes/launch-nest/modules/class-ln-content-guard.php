<?php
/**
 * Content & account guards — stop malware-style user/post/comment injection.
 * Designed to alert and harden without taking the site offline.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Content_Guard {

	const OPTION = 'ln_security_content_guard';

	/**
	 * Boot guards.
	 *
	 * @return void
	 */
	public static function init() {
		$s = self::get_settings();
		if (empty($s['enabled'])) {
			return;
		}

		add_action('user_register', array(__CLASS__, 'on_user_register'), 5, 1);
		add_action('profile_update', array(__CLASS__, 'on_profile_update'), 10, 2);
		add_action('set_user_role', array(__CLASS__, 'on_role_change'), 5, 3);
		add_filter('wp_insert_post_data', array(__CLASS__, 'filter_insert_post'), 20, 2);
		add_filter('preprocess_comment', array(__CLASS__, 'filter_comment'), 5, 1);
		add_action('admin_init', array(__CLASS__, 'check_plugin_integrity'), 40);
		add_filter('map_meta_cap', array(__CLASS__, 'protect_plugin_caps'), 10, 4);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'enabled' => 0,
			'alert_new_admins' => 1,
			'block_untrusted_admin_create' => 0,
			'block_spammy_posts' => 1,
			'block_spammy_comments' => 1,
			'integrity_check' => 1,
			'protect_plugin_files' => 1,
		);
		$saved = get_option(self::OPTION, array());
		if (!is_array($saved)) {
			$saved = array();
		}
		return array_merge($defaults, $saved);
	}

	/**
	 * Persist settings.
	 *
	 * @param array $data Raw.
	 * @return void
	 */
	public static function save_settings($data) {
		$current = self::get_settings();
		$next = array(
			'enabled' => empty($data['enabled']) ? 0 : 1,
			'alert_new_admins' => empty($data['alert_new_admins']) ? 0 : 1,
			'block_untrusted_admin_create' => empty($data['block_untrusted_admin_create']) ? 0 : 1,
			'block_spammy_posts' => empty($data['block_spammy_posts']) ? 0 : 1,
			'block_spammy_comments' => empty($data['block_spammy_comments']) ? 0 : 1,
			'integrity_check' => empty($data['integrity_check']) ? 0 : 1,
			'protect_plugin_files' => empty($data['protect_plugin_files']) ? 0 : 1,
		);
		update_option(self::OPTION, array_merge($current, $next), false);
	}

	/**
	 * Recommended preset defaults.
	 *
	 * @return void
	 */
	public static function enable_recommended() {
		self::save_settings(array(
			'enabled' => 1,
			'alert_new_admins' => 1,
			'block_untrusted_admin_create' => 0,
			'block_spammy_posts' => 1,
			'block_spammy_comments' => 1,
			'integrity_check' => 1,
			'protect_plugin_files' => 1,
		));
	}

	/**
	 * Maximum preset defaults.
	 *
	 * @return void
	 */
	public static function enable_maximum() {
		self::save_settings(array(
			'enabled' => 1,
			'alert_new_admins' => 1,
			'block_untrusted_admin_create' => 1,
			'block_spammy_posts' => 1,
			'block_spammy_comments' => 1,
			'integrity_check' => 1,
			'protect_plugin_files' => 1,
		));
	}

	/**
	 * New user registered.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function on_user_register($user_id) {
		$user = get_userdata($user_id);
		if (!$user) {
			return;
		}
		$s = self::get_settings();
		$is_admin = in_array('administrator', (array) $user->roles, true);
		$actor_ok = current_user_can('create_users') || current_user_can('promote_users');

		if ($is_admin && !empty($s['alert_new_admins'])) {
			LN_Security_Alerts::record(
				'critical',
				__('New administrator account created', 'launchnest-security'),
				sprintf(
					/* translators: 1: login, 2: email */
					__('User %1$s (%2$s) was created with the administrator role.', 'launchnest-security'),
					$user->user_login,
					$user->user_email
				),
				__('Confirm this was intentional. Remove unknown admins, rotate passwords, and refresh the admin baseline.', 'launchnest-security')
			);
		}

		if ($is_admin && !empty($s['block_untrusted_admin_create']) && !$actor_ok) {
			// Demote instead of deleting — safer UX, keeps site online.
			$user->set_role('subscriber');
			LN_Security_Alerts::record(
				'critical',
				__('Blocked untrusted administrator creation', 'launchnest-security'),
				sprintf(
					/* translators: %s: login */
					__('LaunchNest demoted %s to Subscriber because no trusted admin session created the account.', 'launchnest-security'),
					$user->user_login
				),
				__('Investigate how the account was created (plugin exploit, XML-RPC, or compromised form).', 'launchnest-security')
			);
		}
	}

	/**
	 * Profile updates that escalate privilege.
	 *
	 * @param int     $user_id User ID.
	 * @param WP_User $old_user_data Prior.
	 * @return void
	 */
	public static function on_profile_update($user_id, $old_user_data) {
		unset($old_user_data);
		$user = get_userdata($user_id);
		if (!$user || !in_array('administrator', (array) $user->roles, true)) {
			return;
		}
		if (current_user_can('promote_users')) {
			return;
		}
		$s = self::get_settings();
		if (empty($s['alert_new_admins'])) {
			return;
		}
		LN_Security_Alerts::record(
			'critical',
			__('Administrator privilege change outside trusted session', 'launchnest-security'),
			sprintf(
				/* translators: %s: login */
				__('Account %s now has administrator capabilities without a promoting admin session.', 'launchnest-security'),
				$user->user_login
			),
			__('Review users and plugins that can modify roles.', 'launchnest-security')
		);
	}

	/**
	 * Role changes to administrator.
	 *
	 * @param int    $user_id User.
	 * @param string $role Role.
	 * @param array  $old_roles Old.
	 * @return void
	 */
	public static function on_role_change($user_id, $role, $old_roles) {
		unset($old_roles);
		if ('administrator' !== $role) {
			return;
		}
		$s = self::get_settings();
		if (empty($s['alert_new_admins'])) {
			return;
		}
		$user = get_userdata($user_id);
		LN_Security_Alerts::record(
			'warning',
			__('User promoted to administrator', 'launchnest-security'),
			$user ? $user->user_login : ('#' . (int) $user_id),
			__('Confirm the promotion was intentional and update the admin baseline.', 'launchnest-security')
		);
	}

	/**
	 * Soft-block spammy automated posts (marks as draft / pending, never fatal).
	 *
	 * @param array $data Post data.
	 * @param array $postarr Raw.
	 * @return array
	 */
	public static function filter_insert_post($data, $postarr) {
		$s = self::get_settings();
		if (empty($s['block_spammy_posts'])) {
			return $data;
		}
		if (defined('WP_IMPORTING') && WP_IMPORTING) {
			return $data;
		}
		if (is_user_logged_in() && current_user_can('publish_posts')) {
			return $data;
		}

		$content = isset($data['post_content']) ? (string) $data['post_content'] : '';
		$title = isset($data['post_title']) ? (string) $data['post_title'] : '';
		$hay = strtolower($title . ' ' . $content);
		$flags = 0;
		foreach (array('<script', 'eval(', 'base64_decode', 'wp_create_user', '<?php', 'document.cookie') as $needle) {
			if (false !== strpos($hay, strtolower($needle))) {
				$flags++;
			}
		}
		if ($flags > 0 && isset($data['post_status']) && 'publish' === $data['post_status']) {
			$data['post_status'] = 'pending';
			LN_Security_Alerts::record(
				'warning',
				__('Suspicious post held for review', 'launchnest-security'),
				wp_strip_all_tags($title),
				__('A post with risky payload patterns was moved to Pending instead of published.', 'launchnest-security')
			);
		}
		unset($postarr);
		return $data;
	}

	/**
	 * Comment spam hardening.
	 *
	 * @param array $commentdata Comment.
	 * @return array
	 */
	public static function filter_comment($commentdata) {
		$s = self::get_settings();
		if (empty($s['block_spammy_comments'])) {
			return $commentdata;
		}
		$content = isset($commentdata['comment_content']) ? (string) $commentdata['comment_content'] : '';
		$hay = strtolower($content);
		foreach (array('<script', '<?php', 'base64_decode', '[url=', 'viagra', 'casino') as $needle) {
			if (false !== strpos($hay, $needle)) {
				add_filter('pre_comment_approved', function () {
					return 'spam';
				});
				break;
			}
		}
		return $commentdata;
	}

	/**
	 * Lightweight integrity fingerprint of this plugin's PHP entry files.
	 *
	 * @return void
	 */
	public static function check_plugin_integrity() {
		if (!is_admin() || !current_user_can('manage_options')) {
			return;
		}
		$s = self::get_settings();
		if (empty($s['integrity_check']) || !defined('LN_SECURITY_PATH')) {
			return;
		}
		if (get_transient('ln_security_integrity_ok')) {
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
		$stored = get_option('ln_security_plugin_fingerprint', array());
		if (empty($stored) || !is_array($stored)) {
			update_option('ln_security_plugin_fingerprint', $hash, false);
			set_transient('ln_security_integrity_ok', 1, HOUR_IN_SECONDS);
			return;
		}
		$changed = array();
		foreach ($hash as $rel => $md5) {
			if (!isset($stored[$rel]) || $stored[$rel] !== $md5) {
				$changed[] = $rel;
			}
		}
		if ($changed) {
			LN_Security_Alerts::record(
				'critical',
				__('LaunchNest plugin files changed', 'launchnest-security'),
				implode(', ', $changed),
				__('If you did not update the plugin, restore from a clean copy and rotate admin credentials.', 'launchnest-security')
			);
			update_option('ln_security_plugin_fingerprint', $hash, false);
		}
		set_transient('ln_security_integrity_ok', 1, HOUR_IN_SECONDS);
	}

	/**
	 * Soften dangerous caps around editing this plugin when protect is on.
	 *
	 * @param array  $caps Caps.
	 * @param string $cap Cap.
	 * @param int    $user_id User.
	 * @param array  $args Args.
	 * @return array
	 */
	public static function protect_plugin_caps($caps, $cap, $user_id, $args) {
		$s = self::get_settings();
		if (empty($s['protect_plugin_files'])) {
			return $caps;
		}
		if ('edit_plugins' === $cap && defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT) {
			$caps[] = 'do_not_allow';
		}
		unset($user_id, $args);
		return $caps;
	}
}
