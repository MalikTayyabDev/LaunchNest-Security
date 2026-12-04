<?php
/**
 * LaunchNest Advanced Security admin menu.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Security_LN_Advanced_Menu extends LN_Security_Admin_Menu {

	/**
	 * Menu slug.
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_ADVANCED_MENU_SLUG;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(__('Command Center', 'launchnest-security'));
	}

	/**
	 * Setup tabs.
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'overview' => array(
				'title' => __('Overview', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_overview'),
			),
			'safe-mode' => array(
				'title' => __('Safe Mode', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_safe_mode'),
			),
			'scheduler' => array(
				'title' => __('Scheduled Scans', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_scheduler'),
			),
			'virtual-patch' => array(
				'title' => __('Virtual Patching', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_virtual_patch'),
			),
			'cve-pack' => array(
				'title' => __('CVE Patch Pack', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_cve_pack'),
			),
			'supply-chain' => array(
				'title' => __('Supply Chain', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_supply_chain'),
			),
			'waf' => array(
				'title' => __('WAF Analytics', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_waf'),
			),
			'quarantine' => array(
				'title' => __('Quarantine', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_quarantine'),
			),
			'login-anomaly' => array(
				'title' => __('Login Anomaly', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_login_anomaly'),
			),
			'malware' => array(
				'title' => __('Malware & Integrity', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_malware'),
			),
			'admin-monitor' => array(
				'title' => __('Admin Monitor', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_admin_monitor'),
			),
			'database' => array(
				'title' => __('Database Scan', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_database'),
			),
			'request-controls' => array(
				'title' => __('Request Controls', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_request_controls'),
			),
			'file-manager-block' => array(
				'title' => __('File Manager Block', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_file_manager_guard'),
			),
			'alerts' => array(
				'title' => __('Security Alerts', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_alerts'),
			),
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}

	/**
	 * Handle POST actions for advanced modules.
	 *
	 * @return void
	 */
	private function handle_actions() {
		if (empty($_POST['ln_security_action']) || empty($_POST['_wpnonce'])) {
			return;
		}

		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'ln_security_advanced')) {
			return;
		}

		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}

		$action = sanitize_text_field(wp_unslash($_POST['ln_security_action']));

		switch ($action) {
			case 'run_malware_scan':
				LN_Malware_Scanner::run_scan();
				$this->show_msg_updated(__('Malware and integrity scan completed.', 'launchnest-security'));
				break;
			case 'run_admin_compare':
				LN_Admin_Monitor::compare_to_baseline(true);
				$this->show_msg_updated(__('Administrator baseline comparison completed.', 'launchnest-security'));
				break;
			case 'save_admin_baseline':
				LN_Admin_Monitor::save_baseline();
				$this->show_msg_updated(__('Trusted administrator baseline saved.', 'launchnest-security'));
				break;
			case 'run_db_scan':
				LN_Database_Scanner::run_scan();
				$this->show_msg_updated(__('Database content scan completed.', 'launchnest-security'));
				break;
			case 'save_request_controls':
				LN_Request_Controls::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('Request control settings saved.', 'launchnest-security'));
				break;
			case 'save_file_manager_guard':
				LN_File_Manager_Guard::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('File Manager protection settings saved.', 'launchnest-security'));
				break;
			case 'clear_alerts':
				LN_Security_Alerts::clear();
				$this->show_msg_updated(__('Security alerts cleared.', 'launchnest-security'));
				break;
			case 'save_safe_mode':
				LN_Safe_Mode::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('Safe mode settings saved.', 'launchnest-security'));
				break;
			case 'activate_safe_mode':
				LN_Safe_Mode::activate();
				$this->show_msg_updated(__('Safe mode activated.', 'launchnest-security'));
				break;
			case 'deactivate_safe_mode':
				LN_Safe_Mode::deactivate();
				$this->show_msg_updated(__('Safe mode deactivated.', 'launchnest-security'));
				break;
			case 'save_scheduler':
				LN_Scheduler::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('Scheduled scan settings saved.', 'launchnest-security'));
				break;
			case 'run_scheduler_now':
				LN_Scheduler::run_scheduled_scans();
				$this->show_msg_updated(__('Scheduled scan suite ran successfully.', 'launchnest-security'));
				break;
			case 'save_virtual_patch':
				LN_Virtual_Patch::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('Virtual patch settings saved.', 'launchnest-security'));
				break;
			case 'save_cve_pack':
				LN_CVE_Patch_Pack::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('CVE patch pack settings saved.', 'launchnest-security'));
				break;
			case 'enable_all_cve_rules':
				LN_CVE_Patch_Pack::enable_all_rules();
				$this->show_msg_updated(__('All CVE patch pack rules enabled.', 'launchnest-security'));
				break;
			case 'clear_cve_hits':
				LN_CVE_Patch_Pack::clear_hits();
				$this->show_msg_updated(__('CVE patch hit counters cleared.', 'launchnest-security'));
				break;
			case 'save_supply_chain':
				LN_Supply_Chain::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('Supply-chain settings saved.', 'launchnest-security'));
				break;
			case 'run_supply_chain_scan':
				LN_Supply_Chain::run_scan();
				$this->show_msg_updated(__('Supply-chain scan completed.', 'launchnest-security'));
				break;
			case 'save_waf':
				LN_WAF_Analytics::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('WAF analytics settings saved.', 'launchnest-security'));
				break;
			case 'clear_waf_events':
				LN_WAF_Analytics::clear_events();
				$this->show_msg_updated(__('WAF events cleared.', 'launchnest-security'));
				break;
			case 'quarantine_file':
				$path = isset($_POST['file_path']) ? sanitize_text_field(wp_unslash($_POST['file_path'])) : '';
				$reason = isset($_POST['reason']) ? sanitize_text_field(wp_unslash($_POST['reason'])) : '';
				$result = LN_Quarantine::quarantine_file($path, $reason);
				if (is_wp_error($result)) {
					$this->show_msg_error($result->get_error_message());
				} else {
					$this->show_msg_updated(__('File quarantined successfully.', 'launchnest-security'));
				}
				break;
			case 'restore_quarantine':
				$id = isset($_POST['quarantine_id']) ? sanitize_text_field(wp_unslash($_POST['quarantine_id'])) : '';
				$result = LN_Quarantine::restore($id);
				if (is_wp_error($result)) {
					$this->show_msg_error($result->get_error_message());
				} else {
					$this->show_msg_updated(__('File restored from quarantine.', 'launchnest-security'));
				}
				break;
			case 'delete_quarantine':
				$id = isset($_POST['quarantine_id']) ? sanitize_text_field(wp_unslash($_POST['quarantine_id'])) : '';
				$result = LN_Quarantine::delete_permanent($id);
				if (is_wp_error($result)) {
					$this->show_msg_error($result->get_error_message());
				} else {
					$this->show_msg_updated(__('Quarantined file permanently deleted.', 'launchnest-security'));
				}
				break;
			case 'save_login_anomaly':
				LN_Login_Anomaly::save_settings(wp_unslash($_POST)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$this->show_msg_updated(__('Login anomaly settings saved.', 'launchnest-security'));
				break;
		}
	}

	/**
	 * Overview tab.
	 *
	 * @return void
	 */
	protected function render_overview() {
		$this->handle_actions();
		$malware = LN_Malware_Scanner::get_last_scan();
		$db = LN_Database_Scanner::get_last_scan();
		$admin = LN_Admin_Monitor::compare_to_baseline();
		$alerts = LN_Security_Alerts::get_alerts();
		$settings = LN_Request_Controls::get_settings();
		$safe_mode_active = LN_Safe_Mode::is_active();
		$waf_stats = LN_WAF_Analytics::stats();
		$scheduler = LN_Scheduler::get_settings();

		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-overview.php';
	}

	/**
	 * Safe mode tab.
	 *
	 * @return void
	 */
	protected function render_safe_mode() {
		$this->handle_actions();
		$settings = LN_Safe_Mode::get_settings();
		$unlock_url = LN_Safe_Mode::unlock_url();
		$is_active = LN_Safe_Mode::is_active();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-safe-mode.php';
	}

	/**
	 * Scheduler tab.
	 *
	 * @return void
	 */
	protected function render_scheduler() {
		$this->handle_actions();
		$settings = LN_Scheduler::get_settings();
		$next = wp_next_scheduled(LN_Scheduler::CRON_HOOK);
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-scheduler.php';
	}

	/**
	 * Virtual patch tab.
	 *
	 * @return void
	 */
	protected function render_virtual_patch() {
		$this->handle_actions();
		$settings = LN_Virtual_Patch::get_settings();
		$catalogue = LN_Virtual_Patch::catalogue();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-virtual-patch.php';
	}

	/**
	 * CVE patch pack tab.
	 *
	 * @return void
	 */
	protected function render_cve_pack() {
		$this->handle_actions();
		$settings = LN_CVE_Patch_Pack::get_settings();
		$rules = ln_security_cve_rules();
		$hits = LN_CVE_Patch_Pack::get_hits();
		$meta = LN_CVE_Patch_Pack::pack_meta();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-cve-pack.php';
	}

	/**
	 * Supply-chain tab.
	 *
	 * @return void
	 */
	protected function render_supply_chain() {
		$this->handle_actions();
		$settings = LN_Supply_Chain::get_settings();
		$result = LN_Supply_Chain::get_last_scan();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-supply-chain.php';
	}

	/**
	 * WAF analytics tab.
	 *
	 * @return void
	 */
	protected function render_waf() {
		$this->handle_actions();
		$settings = LN_WAF_Analytics::get_settings();
		$events = LN_WAF_Analytics::get_events();
		$stats = LN_WAF_Analytics::stats();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-waf.php';
	}

	/**
	 * Quarantine tab.
	 *
	 * @return void
	 */
	protected function render_quarantine() {
		$this->handle_actions();
		$items = LN_Quarantine::get_items();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-quarantine.php';
	}

	/**
	 * Login anomaly tab.
	 *
	 * @return void
	 */
	protected function render_login_anomaly() {
		$this->handle_actions();
		$settings = LN_Login_Anomaly::get_settings();
		$events = LN_Login_Anomaly::get_events();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-login-anomaly.php';
	}

	/**
	 * Malware tab.
	 *
	 * @return void
	 */
	protected function render_malware() {
		$this->handle_actions();
		$result = LN_Malware_Scanner::get_last_scan();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-malware.php';
	}

	/**
	 * Admin monitor tab.
	 *
	 * @return void
	 */
	protected function render_admin_monitor() {
		$this->handle_actions();
		$comparison = LN_Admin_Monitor::compare_to_baseline();
		$events = LN_Admin_Monitor::get_events();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-admin-monitor.php';
	}

	/**
	 * Database tab.
	 *
	 * @return void
	 */
	protected function render_database() {
		$this->handle_actions();
		$result = LN_Database_Scanner::get_last_scan();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-database.php';
	}

	/**
	 * Request controls tab.
	 *
	 * @return void
	 */
	protected function render_request_controls() {
		$this->handle_actions();
		$settings = LN_Request_Controls::get_settings();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-request-controls.php';
	}

	/**
	 * Alerts tab.
	 *
	 * @return void
	 */
	protected function render_alerts() {
		$this->handle_actions();
		$alerts = LN_Security_Alerts::get_alerts();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/advanced-alerts.php';
	}
}
