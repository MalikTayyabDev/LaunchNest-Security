<?php
/**
 * One-time identity migration: AIOS option keys / table names → LaunchNest.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Identity_Migrate {

	const OPTION_FLAG = 'ln_identity_migrated';
	const TARGET = '1.7.1';

	/**
	 * Boot.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('admin_init', array(__CLASS__, 'maybe_run'), 0);
		add_action('ln_security_activate', array(__CLASS__, 'maybe_run'), 5);
		add_action('ln_activation_complete', array(__CLASS__, 'maybe_run'), 5);
	}

	/**
	 * Run migration when needed.
	 *
	 * @return void
	 */
	public static function maybe_run() {
		if (self::TARGET === get_option(self::OPTION_FLAG)) {
			return;
		}
		self::migrate_options();
		self::migrate_tables();
		self::migrate_firewall_rules_dir();
		self::migrate_firewall_settings_keys();
		update_option(self::OPTION_FLAG, self::TARGET, false);
	}

	/**
	 * Copy configs option and rewrite keys aiowps_/aios_ → ln_.
	 *
	 * @return void
	 */
	private static function migrate_options() {
		$new = get_option('ln_security_configs');
		$old = get_option('aio_wp_security_configs');

		$source = null;
		if (is_array($new) && !empty($new)) {
			$source = $new;
		} elseif (is_array($old) && !empty($old)) {
			$source = $old;
		}

		if (!is_array($source)) {
			return;
		}

		$mapped = array();
		foreach ($source as $key => $value) {
			$mapped[self::map_key((string) $key)] = $value;
		}

		update_option('ln_security_configs', $mapped, false);

		$temp = get_option('aiowps_temp_configs');
		if (false !== $temp && false === get_option('ln_temp_configs')) {
			update_option('ln_temp_configs', $temp, false);
		}
	}

	/**
	 * Map a single config key.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function map_key($key) {
		if (0 === strpos($key, 'aiowps_')) {
			return 'ln_' . substr($key, 7);
		}
		if (0 === strpos($key, 'aios_')) {
			return 'ln_' . substr($key, 5);
		}
		return $key;
	}

	/**
	 * Rename legacy aiowps_* tables to ln_* when needed.
	 *
	 * @return void
	 */
	private static function migrate_tables() {
		global $wpdb;

		$pairs = array(
			$wpdb->prefix . 'aiowps_login_lockdown' => $wpdb->prefix . 'ln_login_lockdown',
			$wpdb->prefix . 'aiowps_failed_logins' => $wpdb->prefix . 'ln_failed_logins',
			$wpdb->prefix . 'aiowps_login_activity' => $wpdb->prefix . 'ln_login_activity',
			$wpdb->prefix . 'aiowps_global_meta' => $wpdb->prefix . 'ln_global_meta',
			$wpdb->prefix . 'aiowps_events' => $wpdb->prefix . 'ln_events',
			$wpdb->prefix . 'aiowps_permanent_block' => $wpdb->prefix . 'ln_permanent_block',
			$wpdb->prefix . 'aiowps_message_store' => $wpdb->prefix . 'ln_message_store',
		);

		$base = is_multisite() ? $wpdb->base_prefix : $wpdb->prefix;
		$pairs[$base . 'aiowps_audit_log'] = $base . 'ln_audit_log';
		$pairs[$base . 'aiowps_debug_log'] = $base . 'ln_debug_log';
		$pairs[$base . 'aiowps_logged_in_users'] = $base . 'ln_logged_in_users';

		foreach ($pairs as $old => $new) {
			self::rename_table_if_needed($old, $new);
		}
	}

	/**
	 * Rename one table if old exists and new does not.
	 *
	 * @param string $old Old table.
	 * @param string $new New table.
	 * @return void
	 */
	private static function rename_table_if_needed($old, $new) {
		global $wpdb;

		$old_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $old));
		if ($old !== $old_exists) {
			return;
		}

		$new_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $new));
		if ($new === $new_exists) {
			return;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query("RENAME TABLE `{$old}` TO `{$new}`");
	}

	/**
	 * Move firewall-rules directory aios → ln when present.
	 *
	 * @return void
	 */
	private static function migrate_firewall_rules_dir() {
		$uploads = wp_upload_dir(null, false);
		if (empty($uploads['basedir'])) {
			return;
		}
		$base = trailingslashit($uploads['basedir']);
		if (!is_main_site()) {
			$base = preg_replace('#/sites/' . get_current_blog_id() . '/?$#', '/', $base);
		}
		$old = $base . 'aios/firewall-rules';
		$new_parent = $base . 'ln';
		$new = $new_parent . '/firewall-rules';
		if (is_dir($old) && !is_dir($new)) {
			if (!is_dir($new_parent)) {
				wp_mkdir_p($new_parent);
			}
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			@rename($old, $new);
		}
	}

	/**
	 * Rewrite firewall settings.php JSON keys aiowps_/aios_ → ln_.
	 *
	 * @return void
	 */
	private static function migrate_firewall_settings_keys() {
		$paths = array();
		if (class_exists('LN_Security_Utility_Firewall')) {
			$paths[] = trailingslashit(LN_Security_Utility_Firewall::get_firewall_rules_path()) . 'settings.php';
		}
		$uploads = wp_upload_dir(null, false);
		if (!empty($uploads['basedir'])) {
			$base = trailingslashit($uploads['basedir']);
			if (!is_main_site()) {
				$base = preg_replace('#/sites/' . get_current_blog_id() . '/?$#', '/', $base);
			}
			$paths[] = $base . 'ln/firewall-rules/settings.php';
			$paths[] = $base . 'aios/firewall-rules/settings.php';
		}
		$paths = array_unique($paths);

		foreach ($paths as $path) {
			if (!is_string($path) || !file_exists($path) || !is_readable($path)) {
				continue;
			}
			$raw = file_get_contents($path); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if (!is_string($raw) || '' === $raw) {
				continue;
			}
			if (!preg_match('/\{.*\}/s', $raw, $matches)) {
				continue;
			}
			$data = json_decode($matches[0], true);
			if (!is_array($data) || empty($data)) {
				continue;
			}
			$mapped = array();
			$changed = false;
			foreach ($data as $key => $value) {
				$new_key = self::map_key((string) $key);
				if ($new_key !== $key) {
					$changed = true;
				}
				$mapped[$new_key] = $value;
			}
			if (!$changed) {
				continue;
			}
			$prefix = "<?php __halt_compiler();\n";
			if (preg_match('/^<\?php __halt_compiler\(\);.*?\*\//s', $raw, $pref)) {
				$prefix = $pref[0] . "\n";
			}
			$out = $prefix . wp_json_encode($mapped);
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents($path, $out);
		}
	}
}
