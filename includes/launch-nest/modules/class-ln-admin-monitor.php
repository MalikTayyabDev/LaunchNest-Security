<?php
/**
 * Administrator account and privilege monitoring.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Admin_Monitor {

	const OPTION_BASELINE = 'ln_security_admin_baseline';
	const OPTION_EVENTS = 'ln_security_admin_events';

	/**
	 * Hook privilege-change listeners.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('set_user_role', array(__CLASS__, 'on_role_change'), 10, 3);
		add_action('add_user_role', array(__CLASS__, 'on_role_added'), 10, 2);
		add_action('user_register', array(__CLASS__, 'on_user_register'), 10, 1);
		add_action('deleted_user', array(__CLASS__, 'on_user_deleted'), 10, 1);
	}

	/**
	 * Snapshot current administrators.
	 *
	 * @return array
	 */
	public static function snapshot_admins() {
		$admins = get_users(array(
			'role' => 'administrator',
			'fields' => array('ID', 'user_login', 'user_email', 'user_registered'),
		));

		$snapshot = array();
		foreach ($admins as $admin) {
			$snapshot[(string) $admin->ID] = array(
				'id' => (int) $admin->ID,
				'login' => $admin->user_login,
				'email' => $admin->user_email,
				'registered' => $admin->user_registered,
			);
		}

		return $snapshot;
	}

	/**
	 * Store baseline administrator set.
	 *
	 * @return array
	 */
	public static function save_baseline() {
		$snapshot = self::snapshot_admins();
		update_option(self::OPTION_BASELINE, array(
			'saved_at' => current_time('mysql'),
			'admins' => $snapshot,
		), false);
		return $snapshot;
	}

	/**
	 * Compare current admins against baseline.
	 *
	 * @param bool $record_alerts Whether to write alerts for unexpected admins.
	 * @return array
	 */
	public static function compare_to_baseline($record_alerts = false) {
		$baseline = get_option(self::OPTION_BASELINE, array());
		$current = self::snapshot_admins();

		if (empty($baseline['admins']) || !is_array($baseline['admins'])) {
			self::save_baseline();
			return array(
				'status' => 'baseline_created',
				'unexpected' => array(),
				'removed' => array(),
				'current' => array_values($current),
				'message' => 'Baseline created from the current administrator list.',
			);
		}

		$unexpected = array_diff_key($current, $baseline['admins']);
		$removed = array_diff_key($baseline['admins'], $current);

		if ($record_alerts && !empty($unexpected)) {
			LN_Security_Alerts::record(
				'critical',
				'Unexpected administrator detected',
				'New administrator account(s): ' . implode(', ', wp_list_pluck($unexpected, 'login')),
				'Verify each account was intentionally created. Remove unknown admins and reset passwords.'
			);
		}

		return array(
			'status' => (empty($unexpected) && empty($removed)) ? 'ok' : 'changes_detected',
			'unexpected' => array_values($unexpected),
			'removed' => array_values($removed),
			'current' => array_values($current),
			'baseline_saved_at' => isset($baseline['saved_at']) ? $baseline['saved_at'] : '',
			'message' => (empty($unexpected) && empty($removed))
				? 'Administrator list matches the trusted baseline.'
				: 'Administrator changes detected against the trusted baseline.',
		);
	}

	/**
	 * Role change callback.
	 *
	 * @param int    $user_id User ID.
	 * @param string $role New role.
	 * @param array  $old_roles Previous roles.
	 * @return void
	 */
	public static function on_role_change($user_id, $role, $old_roles) {
		if ('administrator' !== $role && !in_array('administrator', (array) $old_roles, true)) {
			return;
		}

		$user = get_userdata($user_id);
		self::push_event(array(
			'type' => 'role_change',
			'user_id' => (int) $user_id,
			'login' => $user ? $user->user_login : '',
			'role' => $role,
			'old_roles' => array_values((array) $old_roles),
			'time' => current_time('mysql'),
		));

		if ('administrator' === $role) {
			LN_Security_Alerts::record(
				'critical',
				'User elevated to administrator',
				sprintf('User %s (ID %d) was granted the administrator role.', $user ? $user->user_login : 'unknown', $user_id),
				'Confirm this privilege change was intentional. Revoke access if unexpected.'
			);
		}
	}

	/**
	 * Role added callback.
	 *
	 * @param int    $user_id User ID.
	 * @param string $role Role slug.
	 * @return void
	 */
	public static function on_role_added($user_id, $role) {
		if ('administrator' !== $role) {
			return;
		}
		self::on_role_change($user_id, $role, array());
	}

	/**
	 * New user registration callback.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function on_user_register($user_id) {
		$user = get_userdata($user_id);
		if (!$user || !in_array('administrator', (array) $user->roles, true)) {
			return;
		}

		self::push_event(array(
			'type' => 'admin_registered',
			'user_id' => (int) $user_id,
			'login' => $user->user_login,
			'time' => current_time('mysql'),
		));

		LN_Security_Alerts::record(
			'critical',
			'New administrator registered',
			sprintf('Administrator account %s was created.', $user->user_login),
			'Validate the account owner and secure the registration path.'
		);
	}

	/**
	 * Deleted user callback.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function on_user_deleted($user_id) {
		self::push_event(array(
			'type' => 'user_deleted',
			'user_id' => (int) $user_id,
			'time' => current_time('mysql'),
		));
	}

	/**
	 * Persist a short event trail.
	 *
	 * @param array $event Event payload.
	 * @return void
	 */
	private static function push_event($event) {
		$events = get_option(self::OPTION_EVENTS, array());
		if (!is_array($events)) {
			$events = array();
		}
		array_unshift($events, $event);
		$events = array_slice($events, 0, 50);
		update_option(self::OPTION_EVENTS, $events, false);
	}

	/**
	 * Recent privilege events.
	 *
	 * @return array
	 */
	public static function get_events() {
		$events = get_option(self::OPTION_EVENTS, array());
		return is_array($events) ? $events : array();
	}
}
