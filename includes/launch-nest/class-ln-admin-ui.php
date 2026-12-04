<?php
/**
 * Shared LaunchNest admin screens + POST actions (usable from any menu).
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Admin_UI {

	/**
	 * Boot global action handler.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('admin_init', array(__CLASS__, 'handle_actions'), 5);
	}

	/**
	 * Flash helper.
	 *
	 * @param string $type success|error.
	 * @param string $message Message.
	 * @return void
	 */
	private static function notice($type, $message) {
		set_transient('ln_security_admin_notice', array('type' => $type, 'message' => $message), 45);
	}

	/**
	 * Print flashed notice once.
	 *
	 * @return void
	 */
	public static function maybe_render_notice() {
		$notice = get_transient('ln_security_admin_notice');
		if (!$notice || empty($notice['message'])) {
			return;
		}
		delete_transient('ln_security_admin_notice');
		$class = ('error' === $notice['type']) ? 'notice notice-error' : 'notice notice-success is-dismissible';
		echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($notice['message']) . '</p></div>';
	}

	/**
	 * Handle POST actions from any LN screen.
	 *
	 * @return void
	 */
	public static function handle_actions() {
		if (empty($_POST['ln_security_action']) || empty($_POST['_wpnonce'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'ln_security_advanced')) {
			return;
		}
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}

		$action = sanitize_text_field(wp_unslash($_POST['ln_security_action']));
		$ok = __('Saved.', 'launchnest-security');

		switch ($action) {
			case 'run_malware_scan':
				LN_Malware_Scanner::run_scan();
				self::notice('success', __('Malware and integrity scan completed.', 'launchnest-security'));
				break;
			case 'run_admin_compare':
				LN_Admin_Monitor::compare_to_baseline(true);
				self::notice('success', __('Administrator baseline comparison completed.', 'launchnest-security'));
				break;
			case 'save_admin_baseline':
				LN_Admin_Monitor::save_baseline();
				self::notice('success', __('Trusted administrator baseline saved.', 'launchnest-security'));
				break;
			case 'run_db_scan':
				LN_Database_Scanner::run_scan();
				self::notice('success', __('Database content scan completed.', 'launchnest-security'));
				break;
			case 'save_request_controls':
				LN_Request_Controls::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('Request control settings saved.', 'launchnest-security'));
				break;
			case 'save_file_manager_guard':
				LN_File_Manager_Guard::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('File Manager protection settings saved.', 'launchnest-security'));
				break;
			case 'clear_alerts':
				LN_Security_Alerts::clear();
				self::notice('success', __('Security alerts cleared.', 'launchnest-security'));
				break;
			case 'save_safe_mode':
				LN_Safe_Mode::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('Safe mode settings saved.', 'launchnest-security'));
				break;
			case 'activate_safe_mode':
				LN_Safe_Mode::activate();
				self::notice('success', __('Safe mode activated.', 'launchnest-security'));
				break;
			case 'deactivate_safe_mode':
				LN_Safe_Mode::deactivate();
				self::notice('success', __('Safe mode deactivated.', 'launchnest-security'));
				break;
			case 'save_scheduler':
				LN_Scheduler::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('Scheduled scan settings saved.', 'launchnest-security'));
				break;
			case 'run_scheduler_now':
				LN_Scheduler::run_scheduled_scans();
				self::notice('success', __('Scheduled scan suite ran successfully.', 'launchnest-security'));
				break;
			case 'save_virtual_patch':
				LN_Virtual_Patch::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('Virtual patch settings saved.', 'launchnest-security'));
				break;
			case 'save_cve_pack':
				LN_CVE_Patch_Pack::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('CVE patch pack settings saved.', 'launchnest-security'));
				break;
			case 'enable_all_cve_rules':
				LN_CVE_Patch_Pack::enable_all_rules();
				self::notice('success', __('All CVE patch pack rules enabled.', 'launchnest-security'));
				break;
			case 'clear_cve_hits':
				LN_CVE_Patch_Pack::clear_hits();
				self::notice('success', __('CVE patch hit counters cleared.', 'launchnest-security'));
				break;
			case 'save_supply_chain':
				LN_Supply_Chain::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('Supply-chain settings saved.', 'launchnest-security'));
				break;
			case 'run_supply_chain_scan':
				LN_Supply_Chain::run_scan();
				self::notice('success', __('Supply-chain scan completed.', 'launchnest-security'));
				break;
			case 'save_waf':
				LN_WAF_Analytics::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('WAF analytics settings saved.', 'launchnest-security'));
				break;
			case 'clear_waf_events':
				LN_WAF_Analytics::clear_events();
				self::notice('success', __('WAF events cleared.', 'launchnest-security'));
				break;
			case 'quarantine_file':
				$path = isset($_POST['file_path']) ? sanitize_text_field(wp_unslash($_POST['file_path'])) : '';
				$reason = isset($_POST['reason']) ? sanitize_text_field(wp_unslash($_POST['reason'])) : '';
				$result = LN_Quarantine::quarantine_file($path, $reason);
				if (is_wp_error($result)) {
					self::notice('error', $result->get_error_message());
				} else {
					self::notice('success', __('File quarantined successfully.', 'launchnest-security'));
				}
				break;
			case 'restore_quarantine':
				$id = isset($_POST['quarantine_id']) ? sanitize_text_field(wp_unslash($_POST['quarantine_id'])) : '';
				$result = LN_Quarantine::restore($id);
				self::notice(is_wp_error($result) ? 'error' : 'success', is_wp_error($result) ? $result->get_error_message() : __('File restored from quarantine.', 'launchnest-security'));
				break;
			case 'delete_quarantine':
				$id = isset($_POST['quarantine_id']) ? sanitize_text_field(wp_unslash($_POST['quarantine_id'])) : '';
				$result = LN_Quarantine::delete_permanent($id);
				self::notice(is_wp_error($result) ? 'error' : 'success', is_wp_error($result) ? $result->get_error_message() : __('Quarantined file permanently deleted.', 'launchnest-security'));
				break;
			case 'save_login_anomaly':
				LN_Login_Anomaly::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				self::notice('success', __('Login anomaly settings saved.', 'launchnest-security'));
				break;
			case 'apply_security_preset':
				$preset_id = isset($_POST['ln_preset_id']) ? sanitize_key(wp_unslash($_POST['ln_preset_id'])) : 'recommended';
				$result = LN_Security_Presets::apply($preset_id);
				if (is_wp_error($result)) {
					self::notice('error', $result->get_error_message());
					$redirect = admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&ln_preset_error=1');
				} else {
					$catalogue = LN_Security_Presets::catalogue();
					$label = isset($catalogue[$preset_id]['label']) ? $catalogue[$preset_id]['label'] : $preset_id;
					$score_bits = '';
					global $ln_feature_mgr;
					if (!empty($ln_feature_mgr) && method_exists($ln_feature_mgr, 'get_total_site_points')) {
						$score_bits = ' ' . sprintf(
							/* translators: 1: points, 2: achievable */
							__('Strength is now %1$s / %2$s.', 'launchnest-security'),
							(string) $ln_feature_mgr->get_total_site_points(),
							(string) $ln_feature_mgr->get_total_achievable_points()
						);
					}
					self::notice(
						'success',
						sprintf(
							/* translators: %s: preset label */
							__('“%s” applied with a restore point. Use Undo Harden anytime if something breaks.', 'launchnest-security'),
							$label
						) . $score_bits
					);
					$redirect = admin_url(
						'admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&ln_preset_applied=' . rawurlencode($preset_id)
					);
				}
				wp_safe_redirect($redirect);
				exit;
			case 'undo_harden':
				$result = LN_Harden_Guardian::undo();
				if (is_wp_error($result)) {
					self::notice('error', $result->get_error_message());
				} else {
					self::notice('success', __('Undo Harden restored your previous security settings.', 'launchnest-security'));
				}
				$redirect = admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&ln_preset_undone=1');
				wp_safe_redirect($redirect);
				exit;
			case 'run_dashboard_scans':
				$summary = array(
					'malware_findings' => 0,
					'db_findings' => 0,
					'supply_chain_findings' => 0,
					'admin_status' => 'skipped',
				);
				if (class_exists('LN_Malware_Scanner')) {
					$malware = LN_Malware_Scanner::run_scan();
					$summary['malware_findings'] = isset($malware['findings']) ? count($malware['findings']) : 0;
				}
				if (class_exists('LN_Database_Scanner')) {
					$db = LN_Database_Scanner::run_scan();
					$summary['db_findings'] = isset($db['counts']['total']) ? (int) $db['counts']['total'] : 0;
				}
				if (class_exists('LN_Supply_Chain')) {
					$supply = LN_Supply_Chain::run_scan();
					$summary['supply_chain_findings'] = isset($supply['counts']['total']) ? (int) $supply['counts']['total'] : 0;
				}
				if (class_exists('LN_Admin_Monitor')) {
					$admin = LN_Admin_Monitor::compare_to_baseline(true);
					$summary['admin_status'] = isset($admin['status']) ? $admin['status'] : 'unknown';
				}
				if (class_exists('LN_Scheduler')) {
					$settings = LN_Scheduler::get_settings();
					$settings['last_run'] = current_time('mysql');
					$settings['last_summary'] = wp_json_encode($summary);
					update_option(LN_Scheduler::OPTION_SETTINGS, $settings, false);
				}
				self::notice(
					'success',
					sprintf(
						/* translators: 1: malware count, 2: db count, 3: supply count, 4: admin status */
						__('Scans finished — malware: %1$d, database: %2$d, supply-chain: %3$d, admin: %4$s.', 'launchnest-security'),
						$summary['malware_findings'],
						$summary['db_findings'],
						$summary['supply_chain_findings'],
						$summary['admin_status']
					)
				);
				wp_safe_redirect(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&ln_scans=1'));
				exit;
			case 'run_daily_digest_now':
				if (class_exists('LN_Scheduler')) {
					LN_Scheduler::run_scheduled_scans();
					self::notice('success', __('Daily security report generated (and emailed if recipients are enabled).', 'launchnest-security'));
				} else {
					self::notice('error', __('Scheduler is unavailable.', 'launchnest-security'));
				}
				wp_safe_redirect(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&ln_digest=1'));
				exit;
			default:
				self::notice('success', $ok);
				break;
		}
	}

	/**
	 * Include a LaunchNest template with extracted vars.
	 *
	 * @param string $slug Template file slug under launch-nest/.
	 * @param array  $vars Variables.
	 * @return void
	 */
	private static function view($slug, $vars = array()) {
		self::maybe_render_notice();
		extract($vars, EXTR_SKIP); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/' . $slug . '.php';
	}

	public static function render_overview() {
		self::view('advanced-overview', array(
			'malware' => LN_Malware_Scanner::get_last_scan(),
			'db' => LN_Database_Scanner::get_last_scan(),
			'admin' => LN_Admin_Monitor::compare_to_baseline(),
			'alerts' => LN_Security_Alerts::get_alerts(),
			'settings' => LN_Request_Controls::get_settings(),
			'safe_mode_active' => LN_Safe_Mode::is_active(),
			'waf_stats' => LN_WAF_Analytics::stats(),
			'scheduler' => LN_Scheduler::get_settings(),
		));
	}

	public static function render_safe_mode() {
		self::view('advanced-safe-mode', array(
			'settings' => LN_Safe_Mode::get_settings(),
			'unlock_url' => LN_Safe_Mode::unlock_url(),
			'is_active' => LN_Safe_Mode::is_active(),
		));
	}

	public static function render_scheduler() {
		self::view('advanced-scheduler', array(
			'settings' => LN_Scheduler::get_settings(),
			'next' => wp_next_scheduled(LN_Scheduler::CRON_HOOK),
		));
	}

	public static function render_virtual_patch() {
		self::view('advanced-virtual-patch', array(
			'settings' => LN_Virtual_Patch::get_settings(),
			'catalogue' => LN_Virtual_Patch::catalogue(),
		));
	}

	public static function render_cve_pack() {
		self::view('advanced-cve-pack', array(
			'settings' => LN_CVE_Patch_Pack::get_settings(),
			'rules' => ln_security_cve_rules(),
			'hits' => LN_CVE_Patch_Pack::get_hits(),
			'meta' => LN_CVE_Patch_Pack::pack_meta(),
		));
	}

	public static function render_supply_chain() {
		self::view('advanced-supply-chain', array(
			'settings' => LN_Supply_Chain::get_settings(),
			'result' => LN_Supply_Chain::get_last_scan(),
		));
	}

	public static function render_waf() {
		self::view('advanced-waf', array(
			'settings' => LN_WAF_Analytics::get_settings(),
			'stats' => LN_WAF_Analytics::stats(),
			'events' => LN_WAF_Analytics::get_events(),
		));
	}

	public static function render_quarantine() {
		self::view('advanced-quarantine', array(
			'items' => LN_Quarantine::get_items(),
		));
	}

	public static function render_login_anomaly() {
		self::view('advanced-login-anomaly', array(
			'settings' => LN_Login_Anomaly::get_settings(),
			'events' => LN_Login_Anomaly::get_events(),
		));
	}

	public static function render_malware() {
		self::view('advanced-malware', array(
			'result' => LN_Malware_Scanner::get_last_scan(),
		));
	}

	public static function render_admin_monitor() {
		self::view('advanced-admin-monitor', array(
			'comparison' => LN_Admin_Monitor::compare_to_baseline(),
			'events' => LN_Admin_Monitor::get_events(),
		));
	}

	public static function render_database() {
		self::view('advanced-database', array(
			'result' => LN_Database_Scanner::get_last_scan(),
		));
	}

	public static function render_request_controls() {
		self::view('advanced-request-controls', array(
			'settings' => LN_Request_Controls::get_settings(),
		));
	}

	public static function render_file_manager_guard() {
		self::view('advanced-file-manager-guard', array(
			'settings' => LN_File_Manager_Guard::get_settings(),
			'installed_blocked' => LN_File_Manager_Guard::get_installed_blocked_plugins(),
		));
	}

	public static function render_alerts() {
		self::view('advanced-alerts', array(
			'alerts' => LN_Security_Alerts::get_alerts(),
		));
	}
}
