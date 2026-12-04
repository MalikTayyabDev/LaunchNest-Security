<?php
/**
 * Database content scanner for injected redirects, scripts, and spam.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Database_Scanner {

	const OPTION_LAST_SCAN = 'ln_security_db_last_scan';

	/**
	 * Run database content checks on posts and options.
	 *
	 * @return array
	 */
	public static function run_scan() {
		global $wpdb;

		$findings = array();

		$post_patterns = array(
			'js_redirect' => array(
				'label' => 'JavaScript redirect in content',
				'like' => '%window.location%',
			),
			'meta_refresh' => array(
				'label' => 'Meta refresh redirect',
				'like' => '%http-equiv%refresh%',
			),
			'inline_eval' => array(
				'label' => 'Inline obfuscated script marker',
				'like' => '%eval(%',
			),
			'suspicious_iframe' => array(
				'label' => 'Hidden or unexpected iframe markup',
				'like' => '%<iframe%',
			),
		);

		foreach ($post_patterns as $key => $pattern) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT ID, post_title, post_type, post_status
					FROM {$wpdb->posts}
					WHERE post_status IN ('publish','draft','private')
					AND (post_content LIKE %s OR post_excerpt LIKE %s)
					ORDER BY post_modified DESC
					LIMIT 20",
					$pattern['like'],
					$pattern['like']
				)
			);

			foreach ((array) $rows as $row) {
				$findings[] = array(
					'severity' => 'medium',
					'source' => 'post',
					'type' => $key,
					'label' => $pattern['label'],
					'ref' => sprintf('#%d %s (%s)', $row->ID, $row->post_title, $row->post_type),
					'recommendation' => 'Open the content editor and remove unexpected redirects/scripts.',
				);
			}
		}

		$option_patterns = array(
			'%<script%',
			'%base64_decode%',
			'%eval(%',
			'%document.write%',
		);

		foreach ($option_patterns as $like) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$options = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT option_name
					FROM {$wpdb->options}
					WHERE option_name NOT LIKE %s
					AND autoload IN ('yes','on','auto','auto-on')
					AND option_value LIKE %s
					LIMIT 25",
					'_transient%',
					$like
				)
			);

			foreach ((array) $options as $option) {
				$findings[] = array(
					'severity' => 'high',
					'source' => 'option',
					'type' => 'suspicious_option',
					'label' => 'Suspicious code pattern in options table',
					'ref' => $option->option_name,
					'recommendation' => 'Inspect this option value and restore a clean copy if it was injected.',
				);
			}
		}

		// Deduplicate by source+ref+type
		$unique = array();
		foreach ($findings as $finding) {
			$key = $finding['source'] . '|' . $finding['type'] . '|' . $finding['ref'];
			$unique[$key] = $finding;
		}
		$findings = array_values($unique);

		$result = array(
			'findings' => $findings,
			'scanned_at' => current_time('mysql'),
			'counts' => array(
				'total' => count($findings),
				'posts' => count(array_filter($findings, function ($item) {
					return 'post' === $item['source'];
				})),
				'options' => count(array_filter($findings, function ($item) {
					return 'option' === $item['source'];
				})),
			),
		);

		update_option(self::OPTION_LAST_SCAN, $result, false);

		LN_Security_Alerts::record(
			empty($findings) ? 'info' : 'critical',
			'Database scan completed',
			sprintf('%d suspicious content match(es) found.', count($findings)),
			empty($findings) ? 'No database injection indicators found in this pass.' : 'Review each finding and clean injected content before it spreads.'
		);

		return $result;
	}

	/**
	 * Last scan results.
	 *
	 * @return array
	 */
	public static function get_last_scan() {
		$result = get_option(self::OPTION_LAST_SCAN, array());
		return is_array($result) ? $result : array();
	}
}
