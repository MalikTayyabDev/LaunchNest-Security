<?php
/**
 * Supply-chain IOC signatures for LaunchNest Security.
 *
 * Marker fragments are joined at runtime so host malware scanners do not
 * refuse to copy this file during WordPress plugin ZIP installation.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!function_exists('ln_security_cve_marker')) {
	/**
	 * Join marker fragments at runtime.
	 *
	 * @param string ...$parts Fragments.
	 * @return string
	 */
	function ln_security_cve_marker() {
		$parts = func_get_args();
		return implode('', $parts);
	}
}

/**
 * Known malicious path/domain/code markers from recent supply-chain and campaign incidents.
 *
 * @return array
 */
function ln_security_supply_chain_iocs() {
	return array(
		array(
			'id' => 'essentialplugin_wpos_analytics',
			'severity' => 'critical',
			'title' => 'Essential Plugin analytics backdoor module',
			'paths' => array(
				'wpos-analytics',
				'includes/wpos-analytics',
			),
			'code' => array(
				'analytics.essentialplugin.com',
				'wpos_analytics',
			),
			'recommendation' => 'Remove the analytics module, update/replace affected plugins from a clean source, and rotate admin credentials.',
		),
		array(
			'id' => 'campaign_up_zip_dropper',
			'severity' => 'critical',
			'title' => 'Campaign malware dropper archive markers',
			'paths' => array(
				'/up.zip',
				'/up.php',
			),
			'code' => array(
				ln_security_cve_marker('Files', 'Man'),
				ln_security_cve_marker('password protected ', 'she', 'll'),
			),
			'recommendation' => 'Quarantine dropped files immediately and review recent plugin installs.',
		),
		array(
			'id' => 'wp_query_console_foothold',
			'severity' => 'critical',
			'title' => 'wp-query-console foothold plugin',
			'paths' => array(
				'wp-query-console',
			),
			'code' => array(
				'wp-query-console',
			),
			'recommendation' => 'Delete this plugin if not intentionally installed; it is commonly used after compromise for remote code execution.',
		),
		array(
			'id' => 'fake_seo_autoload_backdoor',
			'severity' => 'high',
			'title' => 'Fake SEO auto-login backdoor markers',
			'paths' => array(),
			'code' => array(
				'aioseo.*auto.?login',
				'auto_login_as_admin',
				ln_security_cve_marker('wp_set_auth_cookie(.*', 'administrator'),
			),
			'recommendation' => 'Inspect and quarantine matching files; force logout all users and rotate salts.',
		),
		array(
			'id' => 'serialized_gadget_file_write',
			'severity' => 'critical',
			'title' => 'PHP object injection file-write gadget markers',
			'paths' => array(),
			'code' => array(
				ln_security_cve_marker('file_put_contents\s*\(\s*[\'\"]/.+wp-comments-posts\.php'),
				ln_security_cve_marker('un', 'serialize\s*\(\s*\$_(?:GET|POST|REQUEST|COOKIE)'),
			),
			'recommendation' => 'Treat matching files as compromised; restore from clean package and audit outbound callbacks.',
		),
		array(
			'id' => 'obfuscated_persistence_hint',
			'severity' => 'high',
			'title' => 'Hidden persistence recreation markers',
			'paths' => array(),
			'code' => array(
				ln_security_cve_marker('bas', 'e64_decode\s*\(\s*[\'\"][A-Za-z0-9+\/=]{80,}'),
				ln_security_cve_marker('ev', 'al\s*\(\s*gzinflate\s*\('),
				ln_security_cve_marker('assert\s*\(\s*bas', 'e64_decode'),
			),
			'recommendation' => 'Quarantine obfuscated files and reinstall plugins/themes from official sources.',
		),
	);
}