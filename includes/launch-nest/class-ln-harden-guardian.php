<?php
/**
 * Harden Guardian — snapshot, preflight, and one-click undo.
 *
 * Differentiator: harden without stranding the site. Every preset apply
 * stores a restore point; Safe Mode + Undo Harden bring the site back.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Harden_Guardian {

	const OPTION_SNAPSHOT = 'ln_security_harden_snapshot';
	const OPTION_LAST_PREFLIGHT = 'ln_security_last_preflight';

	/**
	 * Site-breaking toggles inspected before apply.
	 *
	 * @return array
	 */
	public static function impact_map() {
		return array(
			'ln_disallow_unauthorized_rest_requests' => array(
				'severity' => 'high',
				'label' => __('REST API lockdown for guests', 'launchnest-security'),
				'impact' => __('Headless tools, some builders, and app connections may get HTTP 403 unless whitelisted.', 'launchnest-security'),
			),
			'ln_disable_xmlrpc_pingback_methods' => array(
				'severity' => 'medium',
				'label' => __('XML-RPC pingback methods disabled', 'launchnest-security'),
				'impact' => __('Jetpack and some mobile blogging apps may need adjustments.', 'launchnest-security'),
			),
			'ln_enable_pingback_firewall' => array(
				'severity' => 'high',
				'label' => __('XML-RPC / pingback firewall', 'launchnest-security'),
				'impact' => __('Full XML-RPC blocking can break Jetpack and WordPress mobile apps.', 'launchnest-security'),
			),
			'ln_disable_rss_and_atom_feeds' => array(
				'severity' => 'medium',
				'label' => __('RSS / Atom feeds disabled', 'launchnest-security'),
				'impact' => __('Feed readers and some SEO/syndication tools will stop receiving posts.', 'launchnest-security'),
			),
			'ln_disable_application_password' => array(
				'severity' => 'medium',
				'label' => __('Application passwords disabled', 'launchnest-security'),
				'impact' => __('External apps using application passwords will fail authentication.', 'launchnest-security'),
			),
			'ln_enable_6g_firewall' => array(
				'severity' => 'high',
				'label' => __('6G firewall rules', 'launchnest-security'),
				'impact' => __('Aggressive request filters can block legitimate bots, forms, or APIs.', 'launchnest-security'),
			),
			'ln_advanced_char_string_filter' => array(
				'severity' => 'medium',
				'label' => __('Advanced character filter', 'launchnest-security'),
				'impact' => __('Unusual query strings or internationalized URLs may be blocked.', 'launchnest-security'),
			),
			'ln_enable_forced_logout' => array(
				'severity' => 'low',
				'label' => __('Forced idle logout', 'launchnest-security'),
				'impact' => __('Editors may be logged out after inactivity.', 'launchnest-security'),
			),
		);
	}

	/**
	 * Build preflight report for a preset without applying it.
	 *
	 * @param string  $preset_id Preset id.
	 * @param boolean $persist   Store as last preflight report.
	 * @return array
	 */
	public static function preflight($preset_id, $persist = true) {
		$preset_id = sanitize_key($preset_id);
		$catalogue = LN_Security_Presets::catalogue();
		$label = isset($catalogue[$preset_id]['label']) ? $catalogue[$preset_id]['label'] : $preset_id;

		$planned = self::planned_flags_for_preset($preset_id);
		$map = self::impact_map();
		$warnings = array();
		$max_severity = 'none';

		foreach ($planned as $key => $on) {
			if (!$on || !isset($map[$key])) {
				continue;
			}
			$item = $map[$key];
			$warnings[] = $item;
			if ('high' === $item['severity']) {
				$max_severity = 'high';
			} elseif ('medium' === $item['severity'] && 'high' !== $max_severity) {
				$max_severity = 'medium';
			} elseif ('none' === $max_severity) {
				$max_severity = 'low';
			}
		}

		$safe_url = class_exists('LN_Safe_Mode') ? LN_Safe_Mode::unlock_url() : '';
		$can_undo = self::has_snapshot();

		$report = array(
			'preset' => $preset_id,
			'label' => $label,
			'severity' => $max_severity,
			'warnings' => $warnings,
			'warning_count' => count($warnings),
			'safe_mode_url_ready' => ('' !== $safe_url),
			'can_undo_after' => true,
			'had_prior_snapshot' => $can_undo,
			'summary' => self::summary_for_severity($max_severity, $label),
			'generated_at' => current_time('mysql'),
		);

		if ($persist) {
			update_option(self::OPTION_LAST_PREFLIGHT, $report, false);
		}
		return $report;
	}

	/**
	 * Human summary line.
	 *
	 * @param string $severity Severity.
	 * @param string $label Preset label.
	 * @return string
	 */
	private static function summary_for_severity($severity, $label) {
		if ('high' === $severity) {
			return sprintf(
				/* translators: %s: preset label */
				__('%s will enable aggressive protections. LaunchNest will snapshot your settings first so you can Undo Harden in one click.', 'launchnest-security'),
				$label
			);
		}
		if ('medium' === $severity) {
			return sprintf(
				/* translators: %s: preset label */
				__('%s hardens the site with a few compatibility trade-offs. A restore point will be saved automatically.', 'launchnest-security'),
				$label
			);
		}
		return sprintf(
			/* translators: %s: preset label */
			__('%s is a light-touch profile. A restore point will still be saved.', 'launchnest-security'),
			$label
		);
	}

	/**
	 * Flags each preset turns on (for preflight only).
	 *
	 * @param string $preset_id Preset.
	 * @return array
	 */
	private static function planned_flags_for_preset($preset_id) {
		$flags = array(
			'ln_disallow_unauthorized_rest_requests' => false,
			'ln_disable_xmlrpc_pingback_methods' => true,
			'ln_enable_pingback_firewall' => false,
			'ln_disable_rss_and_atom_feeds' => false,
			'ln_disable_application_password' => false,
			'ln_enable_6g_firewall' => false,
			'ln_advanced_char_string_filter' => false,
			'ln_enable_forced_logout' => false,
		);

		if ('recommended' === $preset_id || 'maximum' === $preset_id) {
			$flags['ln_disallow_unauthorized_rest_requests'] = true;
			$flags['ln_disable_application_password'] = true;
			$flags['ln_enable_forced_logout'] = true;
		}

		if ('maximum' === $preset_id) {
			$flags['ln_enable_pingback_firewall'] = true;
			$flags['ln_disable_rss_and_atom_feeds'] = true;
			$flags['ln_enable_6g_firewall'] = true;
			$flags['ln_advanced_char_string_filter'] = true;
		}

		return $flags;
	}

	/**
	 * Snapshot current configs + firewall disk settings.
	 *
	 * @param string $reason Why snapshot was taken.
	 * @return array
	 */
	public static function snapshot($reason = '') {
		global $ln_security;

		$configs = array();
		if ($ln_security && !empty($ln_security->configs) && is_array($ln_security->configs->configs)) {
			$configs = $ln_security->configs->configs;
		} else {
			$opt = get_option('ln_security_configs');
			$configs = is_array($opt) ? $opt : array();
		}

		$firewall = array();
		if (class_exists('LN_Firewall_Resource')) {
			$fw = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
			if ($fw && method_exists($fw, 'get_contents')) {
				$contents = $fw->get_contents();
				if (is_array($contents)) {
					$firewall = $contents;
				}
			}
		}

		$module_opts = array();
		foreach (array(
			'ln_security_request_controls',
			'ln_security_scheduler',
			'ln_security_virtual_patch',
			'ln_security_cve_pack',
			'ln_security_content_guard',
			'ln_security_login_anomaly',
			'ln_security_waf_analytics',
			'ln_security_supply_chain',
		) as $opt_key) {
			$val = get_option($opt_key, null);
			if (null !== $val) {
				$module_opts[$opt_key] = $val;
			}
		}

		$snapshot = array(
			'version' => 1,
			'taken_at' => time(),
			'taken_at_mysql' => current_time('mysql'),
			'reason' => sanitize_text_field($reason),
			'active_preset' => LN_Security_Presets::active(),
			'configs' => $configs,
			'firewall' => $firewall,
			'modules' => $module_opts,
		);

		update_option(self::OPTION_SNAPSHOT, $snapshot, false);
		return $snapshot;
	}

	/**
	 * Whether a restore point exists.
	 *
	 * @return bool
	 */
	public static function has_snapshot() {
		$snap = get_option(self::OPTION_SNAPSHOT, null);
		return is_array($snap) && !empty($snap['configs']);
	}

	/**
	 * Snapshot metadata for UI.
	 *
	 * @return array|null
	 */
	public static function snapshot_meta() {
		$snap = get_option(self::OPTION_SNAPSHOT, null);
		if (!is_array($snap) || empty($snap['configs'])) {
			return null;
		}
		return array(
			'taken_at_mysql' => isset($snap['taken_at_mysql']) ? $snap['taken_at_mysql'] : '',
			'reason' => isset($snap['reason']) ? $snap['reason'] : '',
			'active_preset' => isset($snap['active_preset']) ? $snap['active_preset'] : '',
		);
	}

	/**
	 * Restore last snapshot (Undo Harden).
	 *
	 * @return true|WP_Error
	 */
	public static function undo() {
		global $ln_security;

		$snap = get_option(self::OPTION_SNAPSHOT, null);
		if (!is_array($snap) || empty($snap['configs']) || !is_array($snap['configs'])) {
			return new WP_Error('ln_undo', __('No harden restore point is available yet.', 'launchnest-security'));
		}

		if ($ln_security && !empty($ln_security->configs)) {
			$ln_security->configs->configs = $snap['configs'];
			$ln_security->configs->save_config();
		} else {
			update_option('ln_security_configs', $snap['configs'], false);
		}

		if (!empty($snap['firewall']) && is_array($snap['firewall']) && class_exists('LN_Firewall_Resource')) {
			$fw = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
			if ($fw && method_exists($fw, 'set_contents')) {
				$fw->set_contents($snap['firewall']);
			}
		}

		if (!empty($snap['modules']) && is_array($snap['modules'])) {
			foreach ($snap['modules'] as $opt_key => $val) {
				update_option($opt_key, $val, false);
			}
		}

		if (!empty($snap['active_preset'])) {
			update_option(LN_Security_Presets::OPTION_ACTIVE, $snap['active_preset'], false);
		} else {
			LN_Security_Presets::clear_active_marker();
		}

		if (class_exists('LN_Security_Utility_Htaccess')) {
			LN_Security_Utility_Htaccess::write_to_htaccess();
		}

		global $ln_feature_mgr;
		if (empty($ln_feature_mgr) && class_exists('LN_Security_Feature_Item_Manager')) {
			$ln_feature_mgr = new LN_Security_Feature_Item_Manager();
		}
		if (!empty($ln_feature_mgr) && method_exists($ln_feature_mgr, 'check_feature_status_and_recalculate_points')) {
			$ln_feature_mgr->check_feature_status_and_recalculate_points();
		}

		if (class_exists('LN_Security_Alerts')) {
			LN_Security_Alerts::record(
				'warning',
				__('Undo Harden completed', 'launchnest-security'),
				__('LaunchNest restored the previous security snapshot.', 'launchnest-security'),
				__('Confirm the front end and wp-admin load, then re-apply a lighter preset if needed.', 'launchnest-security')
			);
		}

		return true;
	}

	/**
	 * Last preflight report.
	 *
	 * @return array|null
	 */
	public static function last_preflight() {
		$report = get_option(self::OPTION_LAST_PREFLIGHT, null);
		return is_array($report) ? $report : null;
	}
}
