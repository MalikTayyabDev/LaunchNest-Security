<?php
/**
 * Security alerts with evidence and recommended actions.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Security_Alerts {

	const OPTION_ALERTS = 'ln_security_alerts';

	/**
	 * Record an alert entry.
	 *
	 * @param string $severity info|warning|critical.
	 * @param string $title Alert title.
	 * @param string $evidence Evidence summary.
	 * @param string $action Recommended action.
	 * @return void
	 */
	public static function record($severity, $title, $evidence, $action) {
		$alerts = self::get_alerts();
		array_unshift($alerts, array(
			'id' => uniqid('ln_', true),
			'severity' => $severity,
			'title' => $title,
			'evidence' => $evidence,
			'action' => $action,
			'time' => current_time('mysql'),
		));
		$alerts = array_slice($alerts, 0, 100);
		update_option(self::OPTION_ALERTS, $alerts, false);

		/**
		 * Fires after a LaunchNest security alert is recorded.
		 *
		 * @param array $alert Alert payload.
		 */
		do_action('ln_security_alert_recorded', $alerts[0]);
	}

	/**
	 * Get stored alerts.
	 *
	 * @return array
	 */
	public static function get_alerts() {
		$alerts = get_option(self::OPTION_ALERTS, array());
		return is_array($alerts) ? $alerts : array();
	}

	/**
	 * Clear all alerts.
	 *
	 * @return void
	 */
	public static function clear() {
		delete_option(self::OPTION_ALERTS);
	}

	/**
	 * Count critical alerts.
	 *
	 * @return int
	 */
	public static function critical_count() {
		return count(array_filter(self::get_alerts(), function ($alert) {
			return isset($alert['severity']) && 'critical' === $alert['severity'];
		}));
	}
}
