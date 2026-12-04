<?php
/**
 * Multi-step LaunchNest setup wizard.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Setup_Wizard {

	const OPTION_STEP = 'ln_security_setup_step';
	const OPTION_DONE = 'ln_security_setup_done';

	/**
	 * Init.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('admin_init', array(__CLASS__, 'maybe_handle'));
		add_action('wp_ajax_ln_setup_wizard', array(__CLASS__, 'ajax_handle'));
	}

	/**
	 * Steps definition.
	 *
	 * @return array
	 */
	public static function steps() {
		return array(
			1 => array(
				'title' => __('Protect logins', 'launchnest-security'),
				'desc' => __('Turn on login lockout essentials so brute-force attempts get blocked.', 'launchnest-security'),
			),
			2 => array(
				'title' => __('Arm the firewall', 'launchnest-security'),
				'desc' => __('Enable basic firewall, CVE pack, and request controls.', 'launchnest-security'),
			),
			3 => array(
				'title' => __('Prove with scans', 'launchnest-security'),
				'desc' => __('Schedule malware + supply-chain checks and save an admin baseline.', 'launchnest-security'),
			),
			4 => array(
				'title' => __('Recover safely', 'launchnest-security'),
				'desc' => __('Enable Safe Mode unlock URL and store it offline.', 'launchnest-security'),
			),
		);
	}

	/**
	 * Current step (1-4) or 0 if done.
	 *
	 * @return int
	 */
	public static function current_step() {
		if (get_option(self::OPTION_DONE)) {
			return 0;
		}
		$step = (int) get_option(self::OPTION_STEP, 1);
		return max(1, min(4, $step));
	}

	/**
	 * Process a wizard action and return a short status message.
	 *
	 * @param string $action apply_step|skip_step|restart.
	 * @return string
	 */
	private static function process_action($action) {
		$step = self::current_step();
		if (!$step) {
			$step = 1;
			delete_option(self::OPTION_DONE);
			update_option(self::OPTION_STEP, 1, false);
		}

		$message = '';

		if ('apply_step' === $action || 'skip_step' === $action) {
			if ('apply_step' === $action) {
				self::apply_step($step);
				$message = __('Step applied.', 'launchnest-security');
			} else {
				$message = __('Step skipped.', 'launchnest-security');
			}
			if ($step >= 4) {
				update_option(self::OPTION_DONE, 1, false);
				delete_option(self::OPTION_STEP);
				if (class_exists('LN_Welcome')) {
					update_option(LN_Welcome::OPTION_DONE, 1, false);
					delete_option(LN_Welcome::OPTION_SHOW);
				}
				$message = __('Setup complete.', 'launchnest-security');
			} else {
				update_option(self::OPTION_STEP, $step + 1, false);
			}
		}

		if ('restart' === $action) {
			delete_option(self::OPTION_DONE);
			update_option(self::OPTION_STEP, 1, false);
			$message = __('Wizard restarted.', 'launchnest-security');
		}

		return $message;
	}

	/**
	 * Handle wizard POST / next (non-AJAX fallback).
	 *
	 * @return void
	 */
	public static function maybe_handle() {
		if (empty($_GET['page']) || 'lnsec_setup' !== $_GET['page']) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if (wp_doing_ajax()) {
			return;
		}
		if (empty($_POST['ln_setup_action']) || empty($_POST['_wpnonce'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'ln_setup_wizard')) {
			return;
		}
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}

		$action = sanitize_text_field(wp_unslash($_POST['ln_setup_action']));
		self::process_action($action);

		wp_safe_redirect(admin_url('admin.php?page=lnsec_setup'));
		exit;
	}

	/**
	 * AJAX wizard step handler — returns refreshed markup.
	 *
	 * @return void
	 */
	public static function ajax_handle() {
		if (!check_ajax_referer('ln_setup_wizard', 'nonce', false)) {
			wp_send_json_error(array('message' => __('Security check failed.', 'launchnest-security')), 403);
		}
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			wp_send_json_error(array('message' => __('Permission denied.', 'launchnest-security')), 403);
		}

		$action = isset($_POST['ln_setup_action']) ? sanitize_text_field(wp_unslash($_POST['ln_setup_action'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ('' === $action) {
			wp_send_json_error(array('message' => __('Missing action.', 'launchnest-security')), 400);
		}

		$message = self::process_action($action);

		ob_start();
		self::render();
		$html = ob_get_clean();

		wp_send_json_success(array(
			'html' => $html,
			'message' => $message,
		));
	}

	/**
	 * Apply protections for a step.
	 *
	 * @param int $step Step number.
	 * @return void
	 */
	private static function apply_step($step) {
		global $ln_security;

		if (1 === $step && $ln_security && !empty($ln_security->configs)) {
			$ln_security->configs->set_value('ln_enable_login_lockdown', '1');
			$ln_security->configs->set_value('ln_allow_unlock_requests', '1');
			$ln_security->configs->save_config();
		}

		if (2 === $step) {
			if ($ln_security && !empty($ln_security->configs)) {
				$ln_security->configs->set_value('ln_enable_basic_firewall', '1');
				$ln_security->configs->save_config();
			}
			if (class_exists('LN_CVE_Patch_Pack')) {
				LN_CVE_Patch_Pack::enable_all_rules();
			}
			if (class_exists('LN_Request_Controls')) {
				$s = LN_Request_Controls::get_settings();
				$s['enabled'] = 1;
				LN_Request_Controls::save_settings($s);
			}
			if (class_exists('LN_Virtual_Patch')) {
				$s = LN_Virtual_Patch::get_settings();
				$s['enabled'] = 1;
				LN_Virtual_Patch::save_settings($s);
			}
		}

		if (3 === $step) {
			if (class_exists('LN_Scheduler')) {
				$s = LN_Scheduler::get_settings();
				$s['enabled'] = 1;
				$s['run_malware'] = 1;
				$s['run_supply_chain'] = 1;
				$s['run_admin_monitor'] = 1;
				LN_Scheduler::save_settings($s);
			}
			if (class_exists('LN_Admin_Monitor')) {
				LN_Admin_Monitor::save_baseline();
			}
			if (class_exists('LN_Supply_Chain')) {
				$s = LN_Supply_Chain::get_settings();
				$s['enabled'] = 1;
				LN_Supply_Chain::save_settings($s);
			}
		}

		if (4 === $step && class_exists('LN_Safe_Mode')) {
			$s = LN_Safe_Mode::get_settings();
			$s['enabled'] = 1;
			LN_Safe_Mode::save_settings($s);
		}
	}

	/**
	 * Render wizard page body.
	 *
	 * @return void
	 */
	public static function render() {
		$steps = self::steps();
		$done = (bool) get_option(self::OPTION_DONE);
		$step = $done ? 0 : self::current_step();
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/setup-wizard.php';
	}
}
