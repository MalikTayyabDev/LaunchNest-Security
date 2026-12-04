<?php
/**
 * Supply-chain integrity + IOC scanner.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

require_once __DIR__ . '/supply-chain-iocs.php';

class LN_Supply_Chain {

	const OPTION_SETTINGS = 'ln_security_supply_chain';
	const OPTION_LAST_SCAN = 'ln_security_supply_chain_last_scan';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'scan_iocs' => 1,
			'scan_checksums' => 1,
			'alert_on_findings' => 1,
			'max_files' => 500,
		);
	}

	/**
	 * Settings getter.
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
		$settings = self::defaults();
		$settings['enabled'] = empty($input['enabled']) ? 0 : 1;
		$settings['scan_iocs'] = empty($input['scan_iocs']) ? 0 : 1;
		$settings['scan_checksums'] = empty($input['scan_checksums']) ? 0 : 1;
		$settings['alert_on_findings'] = empty($input['alert_on_findings']) ? 0 : 1;
		$settings['max_files'] = max(100, absint(isset($input['max_files']) ? $input['max_files'] : 500));
		update_option(self::OPTION_SETTINGS, $settings, false);
		return $settings;
	}

	/**
	 * Run supply-chain scan.
	 *
	 * @return array
	 */
	public static function run_scan() {
		$settings = self::get_settings();
		$findings = array();

		if (!empty($settings['scan_iocs'])) {
			$findings = array_merge($findings, self::scan_iocs((int) $settings['max_files']));
		}

		if (!empty($settings['scan_checksums'])) {
			$findings = array_merge($findings, self::scan_plugin_checksum_mismatches());
		}

		$findings = array_merge($findings, self::detect_unexpected_plugins());

		$result = array(
			'scanned_at' => current_time('mysql'),
			'findings' => $findings,
			'counts' => array(
				'total' => count($findings),
				'critical' => count(array_filter($findings, function ($item) {
					return isset($item['severity']) && 'critical' === $item['severity'];
				})),
			),
		);

		update_option(self::OPTION_LAST_SCAN, $result, false);

		if (!empty($settings['alert_on_findings']) && !empty($findings) && class_exists('LN_Security_Alerts')) {
			LN_Security_Alerts::record(
				$result['counts']['critical'] ? 'critical' : 'warning',
				'Supply-chain scan findings',
				sprintf('%d finding(s); %d critical.', $result['counts']['total'], $result['counts']['critical']),
				'Open Advanced Security → Supply Chain, quarantine suspicious files, and reinstall affected plugins from official sources.'
			);
		}

		return $result;
	}

	/**
	 * Last scan.
	 *
	 * @return array
	 */
	public static function get_last_scan() {
		$result = get_option(self::OPTION_LAST_SCAN, array());
		return is_array($result) ? $result : array();
	}

	/**
	 * Scan plugin/theme/upload trees for IOC path and code markers.
	 *
	 * @param int $max_files Max files.
	 * @return array
	 */
	private static function scan_iocs($max_files) {
		$roots = class_exists('LN_WP_Paths') ? LN_WP_Paths::scan_roots() : array(
			WP_PLUGIN_DIR,
			get_theme_root(),
			WP_CONTENT_DIR . '/uploads',
			WP_CONTENT_DIR . '/mu-plugins',
		);

		$iocs = ln_security_supply_chain_iocs();
		$findings = array();
		$scanned = 0;

		foreach ($roots as $root) {
			if (!is_dir($root)) {
				continue;
			}

			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
				RecursiveIteratorIterator::SELF_FIRST
			);

			foreach ($iterator as $file) {
				if ($scanned >= $max_files) {
					break 2;
				}
				if (!$file->isFile()) {
					continue;
				}

				$path = wp_normalize_path($file->getPathname());
				if (class_exists('LN_WP_Paths') ? LN_WP_Paths::is_own_plugin_path($path) : (false !== strpos($path, '/launchnest-security/') || false !== strpos($path, '/launchnest-security/'))) {
					continue;
				}

				$relative = self::relative_path($path);
				$ext = strtolower($file->getExtension());
				$scanned++;

				foreach ($iocs as $ioc) {
					foreach ((array) $ioc['paths'] as $needle) {
						if ($needle && false !== stripos($relative, $needle)) {
							$findings[] = self::finding('ioc_path', $ioc, $relative, 'Path matched IOC: ' . $needle);
						}
					}
				}

				if (!in_array($ext, array('php', 'phtml', 'js', 'json', 'txt'), true)) {
					continue;
				}

				$contents = @file_get_contents($path); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.NoSilencedErrors.Discouraged
				if (false === $contents || '' === $contents) {
					continue;
				}

				foreach ($iocs as $ioc) {
					foreach ((array) $ioc['code'] as $pattern) {
						if ('' === $pattern) {
							continue;
						}
						$regex = '/' . $pattern . '/i';
						if (@preg_match($regex, $contents)) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
							$findings[] = self::finding('ioc_code', $ioc, $relative, 'Code marker matched: ' . $pattern);
							break;
						}
					}
				}
			}
		}

		return self::unique_findings($findings);
	}

	/**
	 * Compare installed plugins against wordpress.org checksums when available.
	 *
	 * @return array
	 */
	private static function scan_plugin_checksum_mismatches() {
		if (!class_exists('LN_Security_Checksums')) {
			return array();
		}

		if (!function_exists('get_plugins')) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		LN_Security_Checksums::update_checksums();
		$plugins = get_plugins();
		$findings = array();
		$checked = 0;

		foreach ($plugins as $plugin_file => $plugin_data) {
			if ($checked >= 25) {
				break;
			}

			$slug = dirname($plugin_file);
			if ('.' === $slug || false !== strpos($plugin_file, 'launchnest-security')) {
				continue;
			}

			// Premium/custom plugins often have no WP.org checksums.
			$absolute = WP_PLUGIN_DIR . '/' . $plugin_file;
			$result = LN_Security_Checksums::verify_file_checksums($absolute);
			$checked++;

			if (empty($result['success'])) {
				$findings[] = array(
					'type' => 'checksum_mismatch',
					'severity' => 'high',
					'title' => 'Plugin file checksum mismatch',
					'ref' => $plugin_file,
					'label' => isset($plugin_data['Name']) ? $plugin_data['Name'] : $plugin_file,
					'recommendation' => 'Reinstall this plugin from its official source and re-scan. If it is a premium/custom plugin without public checksums, verify the package manually.',
				);
			}
		}

		return $findings;
	}

	/**
	 * Flag recently added plugins that look like campaign footholds.
	 *
	 * @return array
	 */
	private static function detect_unexpected_plugins() {
		if (!function_exists('get_plugins')) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$suspicious_slugs = array(
			'wp-query-console',
			'up',
			'wp-file-manager',
		);

		$findings = array();
		foreach (array_keys(get_plugins()) as $plugin_file) {
			$slug = dirname($plugin_file);
			foreach ($suspicious_slugs as $bad) {
				if (0 === strcasecmp($slug, $bad) || false !== stripos($plugin_file, $bad . '/')) {
					$findings[] = array(
						'type' => 'suspicious_plugin',
						'severity' => 'critical',
						'title' => 'Suspicious plugin slug detected',
						'ref' => $plugin_file,
						'label' => $plugin_file,
						'recommendation' => 'Confirm this plugin was intentionally installed. If not, deactivate/delete and investigate how it was added.',
					);
				}
			}
		}

		return $findings;
	}

	/**
	 * Build finding array.
	 *
	 * @param string $type Type.
	 * @param array  $ioc IOC.
	 * @param string $ref Reference path.
	 * @param string $detail Detail.
	 * @return array
	 */
	private static function finding($type, $ioc, $ref, $detail) {
		return array(
			'type' => $type,
			'severity' => isset($ioc['severity']) ? $ioc['severity'] : 'high',
			'title' => isset($ioc['title']) ? $ioc['title'] : 'Supply-chain IOC',
			'ref' => $ref,
			'label' => $detail,
			'recommendation' => isset($ioc['recommendation']) ? $ioc['recommendation'] : 'Investigate and remediate.',
		);
	}

	/**
	 * Deduplicate findings.
	 *
	 * @param array $findings Findings.
	 * @return array
	 */
	private static function unique_findings($findings) {
		$unique = array();
		foreach ($findings as $finding) {
			$key = $finding['type'] . '|' . $finding['title'] . '|' . $finding['ref'] . '|' . $finding['label'];
			$unique[$key] = $finding;
		}
		return array_values($unique);
	}

	/**
	 * Relative path helper.
	 *
	 * @param string $path Absolute path.
	 * @return string
	 */
	private static function relative_path($path) {
		$abspath = wp_normalize_path(ABSPATH);
		$normalized = wp_normalize_path($path);
		if (0 === strpos($normalized, $abspath)) {
			return ltrim(substr($normalized, strlen($abspath)), '/');
		}
		return $normalized;
	}
}
