<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

/**
 * LN_Security_Brute_Force_Menu class for brute force prevention.
 *
 * @access public
 */
class LN_Security_Brute_Force_Menu extends LN_Security_Admin_Menu {

	/**
	 * Blacklist menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_BRUTE_FORCE_MENU_SLUG;

	/**
	 * Constructor adds menu for Brute force
	 */
	public function __construct() {
		parent::__construct(__('Brute force', 'launchnest-security'));
	}

	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'rename-login' => array(
				'title' => __('Rename login page', 'launchnest-security'),
				'render_callback' => array($this, 'render_rename_login'),
			),
			'cookie-based-brute-force-prevention' => array(
				'title' => __('Cookie based brute force prevention', 'launchnest-security'),
				'render_callback' => array($this, 'render_cookie_based_brute_force_prevention'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'captcha-settings' => array(
				'title' => __('CAPTCHA settings', 'launchnest-security'),
				'render_callback' => array($this, 'render_captcha_settings'),
			),
			'login-whitelist' => array(
				'title' => __('Login whitelist', 'launchnest-security'),
				'render_callback' => array($this, 'render_login_whitelist'),
			),
			'404-detection' => array(
				'title' => __('404 detection', 'launchnest-security'),
				'render_callback' => array($this, 'render_404_detection'),
			),
			'honeypot' => array(
				'title' => __('Honeypot', 'launchnest-security'),
				'render_callback' => array($this, 'render_honeypot'),
			),
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}

	/**
	 * Rename login page tab.
	 *
	 * @global $ln_security
	 * @global $ln_feature_mgr
	 */
	protected function render_rename_login() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();
		$rename_login_page_settings = $ln_commands->get_rename_login_page_data();

		$ln_security->include_template('wp-admin/brute-force/rename-login.php', false, $rename_login_page_settings);
	}

	/**
	 * Cookie based brute force prevention tab.
	 *
	 * @global $ln_security
	 * @global $ln_feature_mgr
	 *
	 * @return void
	 */
	protected function render_cookie_based_brute_force_prevention() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();
		$cookie_based_brute_force_prevention_data = $ln_commands->get_cookie_based_brute_force_data();

		$ln_security->include_template('wp-admin/brute-force/cookie-based-brute-force-prevention.php', false, $cookie_based_brute_force_prevention_data);
	}

	/**
	 * Login captcha tab.
	 *
	 * @global $ln_security
	 * @global $ln_feature_mgr
	 *
	 * @return void
	 */
	protected function render_captcha_settings() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();

		$captcha_settings_data = $ln_commands->get_captcha_settings_data();

		echo '<div id="ln-invalid-captcha-config-notice">';
		if (!$ln_security->captcha_obj->verify_captcha_configuration($captcha_settings_data['ln_default_captcha'])) {
			echo '<div class="aio_red_box"><p>';
			LN_Security_Captcha::display_invalid_config_message($captcha_settings_data['ln_default_captcha'], 'below');
			echo '</p></div>';
		}
		echo '</div>';

		$ln_security->include_template('wp-admin/brute-force/captcha-settings.php', false, compact('captcha_settings_data'));
	}

	/**
	 * Login whitelist tab.
	 *
	 * @return void
	 * @global $ln_security
	 * @global $ln_feature_mgr
	 */
	protected function render_login_whitelist() {
		global $ln_security, $ln_feature_mgr;
		$ip_v4 = false;
		$your_ip_address = LN_Security_Utility_IP::get_user_ip_address();
		if (filter_var($your_ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) $ip_v4 = true;

		$ln_allowed_ip_addresses = $ln_security->configs->get_value('ln_allowed_ip_addresses');
		$ln_security->include_template('wp-admin/brute-force/login-whitelist.php', false, array('ln_feature_mgr' => $ln_feature_mgr, 'your_ip_address' => $your_ip_address, 'ip_v4' => $ip_v4, 'ln_allowed_ip_addresses' => $ln_allowed_ip_addresses));
	}

	/**
	 * Renders the 404 Detection tab
	 *
	 * @return void
	 */
	protected function render_404_detection() {
		global $ln_security;

		include_once 'wp-security-list-404.php'; // For rendering the LN_Security_List_Table in basic-firewall tab
		$event_list_404 = new LN_Security_List_404(); // For rendering the LN_Security_List_Table in basic-firewall tab

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce available.
		$page = isset($_REQUEST['page']) ? sanitize_text_field(wp_unslash($_REQUEST['page'])) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce available.
		$tab = isset($_REQUEST["tab"]) ? sanitize_text_field(wp_unslash($_REQUEST["tab"])) : '';
		$ln_security->include_template('wp-admin/brute-force/404-detection.php', false, array('event_list_404' => $event_list_404, 'page' => $page, 'tab' => $tab));
	}

	/**
	 * Honeypot tab.
	 *
	 * @global $ln_security
	 * @global $ln_feature_mgr
	 *
	 * @return void
	 */
	protected function render_honeypot() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();
		$honeypot_data = $ln_commands->get_honeypot_data();

		$ln_security->include_template('wp-admin/brute-force/honeypot.php', false, $honeypot_data);
	}
}
