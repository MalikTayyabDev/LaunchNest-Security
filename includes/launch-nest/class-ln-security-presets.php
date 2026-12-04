<?php
/**
 * One-click security presets: Essential, Recommended, Maximum.
 *
 * Applies scored LaunchNest / core toggles and recalculates strength.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Security_Presets {

	const OPTION_ACTIVE = 'ln_security_active_preset';

	/**
	 * Register handlers.
	 *
	 * @return void
	 */
	public static function init() {
		// Handled via LN_Admin_UI::handle_actions.
	}

	/**
	 * Preset catalogue.
	 *
	 * @return array
	 */
	public static function catalogue() {
		return array(
			'essential' => array(
				'id' => 'essential',
				'label' => __('Essential', 'launchnest-security'),
				'eyebrow' => __('Light touch', 'launchnest-security'),
				'desc' => __('Safe defaults for most sites. Blocks brute force, basic firewall noise, and spam without changing how you work.', 'launchnest-security'),
				'recommended' => false,
			),
			'recommended' => array(
				'id' => 'recommended',
				'label' => __('Recommended', 'launchnest-security'),
				'eyebrow' => __('Best for most sites', 'launchnest-security'),
				'desc' => __('Balanced hardening we advise for production: login lockout, user hardening, firewall, spam controls, CVE pack, and admin baseline monitoring.', 'launchnest-security'),
				'recommended' => true,
				'confirm' => __('Recommended enables REST lockdown for guests (Novamira/wp-abilities stay whitelisted), honeypots, and login hardening. A restore point is saved so you can Undo Harden. Continue?', 'launchnest-security'),
			),
			'maximum' => array(
				'id' => 'maximum',
				'label' => __('Maximum', 'launchnest-security'),
				'eyebrow' => __('Lock it down', 'launchnest-security'),
				'desc' => __('Aggressive posture for high-risk sites. Enables nearly every scored toggle LaunchNest can flip safely. Manual steps (rename admin, DB prefix) still count toward 100%.', 'launchnest-security'),
				'recommended' => false,
				'confirm' => __('Maximum blocks full XML-RPC, enables 6G filters, and can break apps/feeds. LaunchNest will snapshot settings first — use Undo Harden or Safe Mode if anything breaks. Continue?', 'launchnest-security'),
			),
		);
	}

	/**
	 * Soft reset: clear active preset marker only.
	 *
	 * @return void
	 */
	public static function clear_active_marker() {
		delete_option(self::OPTION_ACTIVE);
	}

	/**
	 * Active preset id.
	 *
	 * @return string
	 */
	public static function active() {
		$active = get_option(self::OPTION_ACTIVE, '');
		return is_string($active) ? $active : '';
	}

	/**
	 * Set a configs option to on/off as '1' / ''.
	 *
	 * @param object $configs Config object.
	 * @param string $key Key.
	 * @param bool   $on On/off.
	 * @return void
	 */
	private static function set_cfg($configs, $key, $on) {
		$configs->set_value($key, $on ? '1' : '');
	}

	/**
	 * Set a firewall option (bool) when available.
	 *
	 * @param object|null $firewall Firewall config.
	 * @param string      $key Key.
	 * @param bool        $on On/off.
	 * @return void
	 */
	private static function set_fw($firewall, $key, $on) {
		if ($firewall) {
			$firewall->set_value($key, (bool) $on);
		}
	}

	/**
	 * Apply a named preset.
	 *
	 * @param string $preset_id Preset key.
	 * @return true|WP_Error
	 */
	public static function apply($preset_id) {
		$preset_id = sanitize_key($preset_id);
		$catalogue = self::catalogue();
		if (!isset($catalogue[$preset_id])) {
			return new WP_Error('ln_preset', __('Unknown security preset.', 'launchnest-security'));
		}

		global $ln_security, $ln_feature_mgr;
		if (!$ln_security || empty($ln_security->configs)) {
			return new WP_Error('ln_preset', __('Security configuration is not ready yet.', 'launchnest-security'));
		}

		// Snapshot + preflight before mutating anything (Undo Harden restore point).
		if (class_exists('LN_Harden_Guardian')) {
			LN_Harden_Guardian::preflight($preset_id);
			LN_Harden_Guardian::snapshot(
				sprintf(
					/* translators: %s: preset id */
					__('Before applying preset: %s', 'launchnest-security'),
					$preset_id
				)
			);
		}

		$configs = $ln_security->configs;
		$firewall = class_exists('LN_Firewall_Resource') ? LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG) : null;

		// —— Shared baseline (all presets) ——
		self::set_cfg($configs, 'ln_enable_login_lockdown', true);
		self::set_cfg($configs, 'ln_allow_unlock_requests', true);
		$configs->set_value('ln_lockdown_time_length', '60');
		$configs->set_value('ln_max_login_attempts', '5');
		$configs->set_value('ln_retry_time_period', '5');
		self::set_cfg($configs, 'ln_enable_spambot_detecting', true);
		self::set_cfg($configs, 'ln_spam_comments_should', true);
		self::set_cfg($configs, 'ln_disable_file_editing', true);
		self::set_cfg($configs, 'ln_remove_wp_generator_meta_info', true);
		self::set_cfg($configs, 'ln_enable_basic_firewall', true);
		self::set_cfg($configs, 'ln_prevent_site_display_inside_frame', true);
		self::set_fw($firewall, 'ln_forbid_proxy_comments', true);
		if (class_exists('LN_Security_Utility')) {
			LN_Security_Utility::disable_file_edits();
		}

		if ('essential' === $preset_id) {
			self::set_cfg($configs, 'ln_enable_autoblock_spam_ip', false);
			self::set_cfg($configs, 'ln_prevent_users_enumeration', false);
			self::set_cfg($configs, 'ln_disable_xmlrpc_pingback_methods', true);
			self::set_fw($firewall, 'ln_enable_pingback_firewall', false);
		}

		if ('recommended' === $preset_id || 'maximum' === $preset_id) {
			self::set_cfg($configs, 'ln_prevent_users_enumeration', true);
			self::set_cfg($configs, 'ln_enable_autoblock_spam_ip', true);
			$configs->set_value('ln_spam_ip_min_comments_block', '3');
			self::set_cfg($configs, 'ln_enable_forced_logout', true);
			$configs->set_value('ln_logout_time_period', '60');
			self::set_cfg($configs, 'ln_block_debug_log_file_access', true);
			self::set_cfg($configs, 'ln_disable_index_views', true);
			self::set_cfg($configs, 'ln_forbid_proxy_comments', true);
			self::set_cfg($configs, 'ln_disable_xmlrpc_pingback_methods', true);
			self::set_cfg($configs, 'ln_disable_application_password', true);
			self::set_cfg($configs, 'ln_enable_login_honeypot', true);
			self::set_cfg($configs, 'ln_enable_registration_honeypot', true);
			self::set_cfg($configs, 'ln_disallow_unauthorized_rest_requests', true);
			// Keep WordPress management tooling (Novamira / Abilities API) reachable under REST lockdown.
			$configs->set_value('ln_whitelisted_rest_routes', array('novamira', 'wp-abilities'));
			self::set_cfg($configs, 'ln_auto_delete_default_wp_files', true);
			self::set_cfg($configs, 'ln_enable_404_IP_lockout', true);
			self::set_cfg($configs, 'ln_ban_post_blank_headers', true);
			self::set_cfg($configs, 'ln_upgrade_unsafe_http_calls', true);
			self::set_cfg($configs, 'ln_enable_automated_fcd_scan', true);
			self::set_cfg($configs, 'ln_disable_trace_and_track', true);
			self::set_cfg($configs, 'ln_hibp_user_profile_update', true);
			self::set_cfg($configs, 'ln_http_password_reset', true);

			self::set_fw($firewall, 'ln_forbid_proxy_comments', true);
			self::set_fw($firewall, 'ln_deny_bad_query_strings', true);
			self::set_fw($firewall, 'ln_enable_pingback_firewall', false);
			self::set_fw($firewall, 'ln_ban_post_blank_headers', true);

			if (class_exists('LN_CVE_Patch_Pack')) {
				LN_CVE_Patch_Pack::enable_all_rules();
			}
			if (class_exists('LN_Request_Controls')) {
				$s = LN_Request_Controls::get_settings();
				$s['enabled'] = 1;
				LN_Request_Controls::save_settings($s);
			}
			if (class_exists('LN_Admin_Monitor')) {
				LN_Admin_Monitor::save_baseline();
			}
			if (class_exists('LN_Scheduler')) {
				$s = LN_Scheduler::get_settings();
				$s['enabled'] = 1;
				$s['email_enabled'] = 1;
				$s['run_malware'] = 1;
				$s['run_database'] = 1;
				$s['run_supply_chain'] = 1;
				$s['run_admin_monitor'] = 1;
				if (empty($s['email_recipients'])) {
					$s['email_recipients'] = get_option('admin_email');
				}
				LN_Scheduler::save_settings($s);
				// Seed dashboard evidence immediately (also emails if recipients set).
				LN_Scheduler::run_scheduled_scans();
			}
			if (class_exists('LN_Content_Guard')) {
				LN_Content_Guard::enable_recommended();
			}
			if (class_exists('LN_Login_Anomaly')) {
				$s = LN_Login_Anomaly::get_settings();
				$s['enabled'] = 1;
				LN_Login_Anomaly::save_settings($s);
			}
			if (class_exists('LN_WAF_Analytics')) {
				$s = LN_WAF_Analytics::get_settings();
				$s['enabled'] = 1;
				LN_WAF_Analytics::save_settings($s);
			}
		}

		if ('maximum' === $preset_id) {
			self::set_cfg($configs, 'ln_enforce_strong_password', true);
			self::set_cfg($configs, 'ln_copy_protection', true);
			self::set_cfg($configs, 'ln_prevent_hotlinking', true);
			self::set_cfg($configs, 'ln_block_fake_googlebots', true);
			self::set_cfg($configs, 'ln_disable_rss_and_atom_feeds', true);
			self::set_cfg($configs, 'ln_enable_6g_firewall', true);
			self::set_cfg($configs, 'ln_advanced_char_string_filter', true);
			self::set_cfg($configs, 'ln_deny_bad_query_strings', true);

			self::set_fw($firewall, 'ln_enable_pingback_firewall', true);
			self::set_fw($firewall, 'ln_advanced_char_string_filter', true);
			self::set_fw($firewall, 'ln_deny_bad_query_strings', true);
			self::set_fw($firewall, 'ln_block_fake_googlebots', true);

			// Mirror onboarding 6G method blocks when available.
			if ($firewall && class_exists('LN_Abstracted_Ids')) {
				$methods = array_filter(LN_Abstracted_Ids::get_firewall_block_request_methods(), function ($m) {
					return 'PUT' !== $m;
				});
				$firewall->set_value('ln_6g_block_request_methods', $methods);
				$firewall->set_value('ln_6g_block_query', true);
				$firewall->set_value('ln_6g_block_request', true);
				$firewall->set_value('ln_6g_block_referrers', true);
				$firewall->set_value('ln_6g_block_agents', true);
			}

			if (class_exists('LN_Security_Utility') && method_exists('LN_Security_Utility', 'is_woocommerce_plugin_active') && LN_Security_Utility::is_woocommerce_plugin_active()) {
				self::set_cfg($configs, 'ln_enable_woo_login_captcha', false); // avoid lockout without captcha keys
				self::set_cfg($configs, 'ln_enable_login_honeypot', true);
			}

			if (class_exists('LN_Virtual_Patch')) {
				$s = LN_Virtual_Patch::get_settings();
				$s['enabled'] = 1;
				LN_Virtual_Patch::save_settings($s);
			}
			if (class_exists('LN_Supply_Chain')) {
				$s = LN_Supply_Chain::get_settings();
				$s['enabled'] = 1;
				LN_Supply_Chain::save_settings($s);
			}
			if (class_exists('LN_Content_Guard')) {
				LN_Content_Guard::enable_maximum();
			}
			if (class_exists('LN_Safe_Mode')) {
				$s = LN_Safe_Mode::get_settings();
				$s['enabled'] = 1;
				LN_Safe_Mode::save_settings($s);
			}
		}

		$configs->save_config();
		if (class_exists('LN_Security_Utility_Htaccess')) {
			LN_Security_Utility_Htaccess::write_to_htaccess();
		}

		// Recalculate strength so the dashboard matches what was just enabled.
		if (empty($ln_feature_mgr) || !is_object($ln_feature_mgr)) {
			if (class_exists('LN_Security_Feature_Item_Manager')) {
				$ln_feature_mgr = new LN_Security_Feature_Item_Manager();
			}
		}
		if (!empty($ln_feature_mgr) && method_exists($ln_feature_mgr, 'check_feature_status_and_recalculate_points')) {
			$ln_feature_mgr->check_feature_status_and_recalculate_points();
		}

		update_option(self::OPTION_ACTIVE, $preset_id, false);

		$score_note = '';
		if (!empty($ln_feature_mgr) && method_exists($ln_feature_mgr, 'get_total_site_points')) {
			$score_note = sprintf(
				/* translators: 1: points, 2: achievable */
				__('Strength recalculated to %1$s / %2$s points.', 'launchnest-security'),
				(string) $ln_feature_mgr->get_total_site_points(),
				(string) $ln_feature_mgr->get_total_achievable_points()
			);
		}

		if (class_exists('LN_Security_Alerts')) {
			LN_Security_Alerts::record(
				'info',
				sprintf(
					/* translators: %s: preset name */
					__('Security preset applied: %s', 'launchnest-security'),
					$catalogue[$preset_id]['label']
				),
				$score_note ? $score_note : __('One-click hardening finished.', 'launchnest-security'),
				__('Finish manual steps (rename admin username / DB prefix) for a Perfect score. Keep Safe Mode URL offline.', 'launchnest-security')
			);
		}

		return true;
	}
}
