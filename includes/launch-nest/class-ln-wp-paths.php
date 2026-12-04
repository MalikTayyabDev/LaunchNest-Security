<?php
/**
 * WordPress filesystem awareness helpers for LaunchNest scans.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_WP_Paths {

	/**
	 * Absolute WordPress root (trailing slash normalized).
	 *
	 * @return string
	 */
	public static function abspath() {
		return trailingslashit(wp_normalize_path(ABSPATH));
	}

	/**
	 * wp-content absolute path.
	 *
	 * @return string
	 */
	public static function content_dir() {
		return wp_normalize_path(WP_CONTENT_DIR);
	}

	/**
	 * Map of important WordPress directories.
	 *
	 * @return array<string,string>
	 */
	public static function map() {
		$upload = wp_upload_dir(null, false);
		return array(
			'abspath' => self::abspath(),
			'wp-admin' => self::abspath() . 'wp-admin',
			'wp-includes' => self::abspath() . 'wp-includes',
			'wp-content' => self::content_dir(),
			'plugins' => wp_normalize_path(WP_PLUGIN_DIR),
			'mu-plugins' => wp_normalize_path(WPMU_PLUGIN_DIR),
			'themes' => wp_normalize_path(get_theme_root()),
			'uploads' => isset($upload['basedir']) ? wp_normalize_path($upload['basedir']) : (self::content_dir() . '/uploads'),
			'languages' => self::content_dir() . '/languages',
		);
	}

	/**
	 * Roots that malware / IOC scanners should walk.
	 *
	 * @return array<int,string>
	 */
	public static function scan_roots() {
		$map = self::map();
		$roots = array(
			$map['plugins'],
			$map['themes'],
			$map['uploads'],
			$map['mu-plugins'],
		);
		return array_values(array_filter($roots, 'is_dir'));
	}

	/**
	 * Core sample files used for integrity checks (relative to ABSPATH).
	 *
	 * @return array<int,string>
	 */
	public static function core_sample_files() {
		return array(
			'wp-load.php',
			'wp-login.php',
			'wp-settings.php',
			'wp-includes/version.php',
			'wp-includes/functions.php',
			'wp-admin/admin.php',
			'wp-admin/includes/file.php',
			'wp-admin/includes/plugin.php',
			'wp-includes/class-wp.php',
			'wp-includes/plugin.php',
		);
	}

	/**
	 * Whether a path belongs to this LaunchNest plugin install.
	 *
	 * @param string $path Absolute path.
	 * @return bool
	 */
	public static function is_own_plugin_path($path) {
		$path = wp_normalize_path((string) $path);
		$needles = array(
			'/launchnest-security/',
			'/launchnest-security/',
		);
		if (defined('LN_SECURITY_PATH')) {
			$needles[] = trailingslashit(wp_normalize_path(LN_SECURITY_PATH));
		}
		foreach ($needles as $needle) {
			if ($needle && false !== strpos($path, $needle)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Convert absolute path to site-relative path.
	 *
	 * @param string $path Absolute path.
	 * @return string
	 */
	public static function relative($path) {
		$path = wp_normalize_path((string) $path);
		$abs = self::abspath();
		$content = trailingslashit(self::content_dir());
		if (0 === strpos($path, $abs)) {
			return ltrim(substr($path, strlen($abs)), '/');
		}
		if (0 === strpos($path, $content)) {
			return 'wp-content/' . ltrim(substr($path, strlen($content)), '/');
		}
		return $path;
	}

	/**
	 * Resolve a user-supplied path against WordPress roots safely.
	 *
	 * @param string $path Absolute or ABSPATH-relative path.
	 * @return string Normalized absolute candidate.
	 */
	public static function resolve($path) {
		$path = wp_normalize_path(trim((string) $path));
		if ('' === $path) {
			return '';
		}
		if (preg_match('#^[a-zA-Z]:/#', $path) || 0 === strpos($path, '/')) {
			return $path;
		}
		return self::abspath() . ltrim($path, '/');
	}

	/**
	 * Directory awareness summary for admin UI / diagnostics.
	 *
	 * @return array
	 */
	public static function awareness_report() {
		$map = self::map();
		$report = array(
			'wordpress_version' => get_bloginfo('version'),
			'php_version' => PHP_VERSION,
			'abspath' => $map['abspath'],
			'directories' => array(),
		);
		foreach ($map as $key => $path) {
			$report['directories'][$key] = array(
				'path' => $path,
				'exists' => file_exists($path),
				'is_dir' => is_dir($path),
				'readable' => is_readable($path),
				'writable' => is_writable($path),
			);
		}
		return $report;
	}
}
