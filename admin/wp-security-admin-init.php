<?php
/**
 * Inits the admin dashboard side of things.
 * Main admin file which loads all settings panels and sets up admin menus.
 */
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

class LN_Security_Admin_Init {

	/**
	 * Whether the page is admin dashboard page.
	 *
	 * @var boolean
	 */
	private $is_admin_dashboard_page;

	/**
	 * Whether the page is admin LaunchNest page.
	 *
	 * @var boolean
	 */
	private $is_ln_admin_page;

	/**
	 * An array of submenu items
	 *
	 * @var array
	 */
	private $menu_items = array();

	/**
	 * Used in the premium plugin to add submenus
	 *
	 * @var string
	 */
	public $main_menu_page;

	/**
	 * Includes admin dependencies and hook admin actions.
	 *
	 * @return void
	 */
	public function __construct() {
		// This class is only initialized if is_admin() is true

		if (LN_Security_Utility_Permissions::has_manage_cap()) {
			$this->admin_includes();
			add_action('admin_menu', array($this, 'setup_menu_items'));
			add_action('admin_menu', array($this, 'create_admin_menus'));
			add_action('admin_menu', array($this, 'premium_upgrade_submenu'), 40);

			// Legacy LaunchNest onboarding redirect disabled — LaunchNest welcome handles first-run UX.
		}

		add_action('admin_init', array($this, 'hook_admin_notices'));

		// Make sure we are on our plugin's menu pages
		if ($this->is_ln_admin_page()) {
			add_action('admin_enqueue_scripts', array($this, 'admin_menu_page_scripts'));
			add_action('admin_enqueue_scripts', array($this, 'admin_menu_page_styles'));
			add_action('init', array($this, 'init_hook_handler_for_admin_side'));

			if (class_exists('LN_PREMIUM')) {
				add_filter('admin_footer_text', array($this, 'display_footer_review_message'));
			}
		}
	}

	/**
	 * Sets up the menu items array which is used to build admin menus
	 *
	 * @return void
	 */
	public function setup_menu_items() {
		$menu_items = array(
			array(
				'page_title' => __('Dashboard', 'launchnest-security'),
				'menu_title' => __('Dashboard', 'launchnest-security'),
				'menu_slug' => LNSEC_MAIN_MENU_SLUG,
				'render_callback' => array($this, 'handle_dashboard_menu_rendering'),
				'icon' => 'dashboard',
				'order' => 10,
			),
			array(
				'page_title' => __('Setup Wizard', 'launchnest-security'),
				'menu_title' => __('Setup Wizard', 'launchnest-security'),
				'menu_slug' => 'lnsec_setup',
				'render_callback' => array($this, 'handle_ln_setup_menu_rendering'),
				'icon' => 'settings',
				'order' => 15,
			),
			array(
				'page_title' => __('Firewall', 'launchnest-security'),
				'menu_title' => __('Firewall', 'launchnest-security'),
				'menu_slug' => LNSEC_FIREWALL_MENU_SLUG,
				'render_callback' => array($this, 'handle_firewall_menu_rendering'),
				'icon' => 'firewall',
				'order' => 20,
			),
			array(
				'page_title' => __('User Security', 'launchnest-security'),
				'menu_title' => __('User Security', 'launchnest-security'),
				'menu_slug' => LNSEC_USER_SECURITY_MENU_SLUG,
				'render_callback' => array($this, 'handle_user_security_menu_rendering'),
				'icon' => 'user_security',
				'order' => 30,
			),
			array(
				'page_title' => __('Brute Force', 'launchnest-security'),
				'menu_title' => __('Brute Force', 'launchnest-security'),
				'menu_slug' => LNSEC_BRUTE_FORCE_MENU_SLUG,
				'render_callback' => array($this, 'handle_brute_force_menu_rendering'),
				'icon' => 'brute_force',
				'order' => 40,
			),
			array(
				'page_title' => __('Spam Prevention', 'launchnest-security'),
				'menu_title' => __('Spam Prevention', 'launchnest-security'),
				'menu_slug' => LNSEC_SPAM_MENU_SLUG,
				'render_callback' => array($this, 'handle_spam_menu_rendering'),
				'icon' => 'spam_prevention',
				'order' => 50,
			),
			array(
				'page_title' => __('Scanner', 'launchnest-security'),
				'menu_title' => __('Scanner', 'launchnest-security'),
				'menu_slug' => LNSEC_FILESCAN_MENU_SLUG,
				'render_callback' => array($this, 'handle_filescan_menu_rendering'),
				'icon' => 'scanner',
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
				'order' => 60,
			),
			array(
				'page_title' => __('File Security', 'launchnest-security'),
				'menu_title' => __('File Security', 'launchnest-security'),
				'menu_slug' => LNSEC_FILESYSTEM_MENU_SLUG,
				'render_callback' => array($this, 'handle_filesystem_menu_rendering'),
				'icon' => 'filesystem_security',
				'order' => 70,
			),
			array(
				'page_title' => __('Database Security', 'launchnest-security'),
				'menu_title' => __('Database Security', 'launchnest-security'),
				'menu_slug' => LNSEC_DB_SEC_MENU_SLUG,
				'render_callback' => array($this, 'handle_database_menu_rendering'),
				'icon' => 'database_security',
				'display_condition_callback' => 'is_super_admin',
				'order' => 80,
			),
			array(
				'page_title' => __('Tools', 'launchnest-security'),
				'menu_title' => __('Tools', 'launchnest-security'),
				'menu_slug' => LNSEC_TOOLS_MENU_SLUG,
				'render_callback' => array($this, 'handle_tools_menu_rendering'),
				'icon' => 'tools',
				'order' => 90,
			),
			array(
				'page_title' => __('Settings', 'launchnest-security'),
				'menu_title' => __('Settings', 'launchnest-security'),
				'menu_slug' => LNSEC_SETTINGS_MENU_SLUG,
				'render_callback' => array($this, 'handle_settings_menu_rendering'),
				'icon' => 'settings',
				'order' => 100,
			),
			array(
				'page_title' => __('Command Center', 'launchnest-security'),
				'menu_title' => __('Command Center', 'launchnest-security'),
				'menu_slug' => LNSEC_ADVANCED_MENU_SLUG,
				'render_callback' => array($this, 'handle_ln_advanced_menu_rendering'),
				'icon' => 'scanner',
				'order' => 110,
			),
		);
		$menu_items = apply_filters('ln_menu_items', $menu_items);
		$this->menu_items = array_filter($menu_items, 'LN_Security_Utility::should_display_item');
	}

	/**
	 * Function to get the menu items array
	 *
	 * @return array
	 */
	public function get_menu_items() {
		return $this->menu_items;
	}

	/**
	 * This function creates and outputs the csv file for download
	 *
	 * @param array  $items       - the content
	 * @param array  $export_keys - the keys for the content
	 * @param string $filename    - the filename
	 *
	 * @return void
	 */
	public static function ln_output_csv($items, $export_keys, $filename = 'data.csv') {
		header("Content-Type: text/csv; charset=utf-8");
		header("Content-Disposition: attachment; filename=".$filename);
		header("Pragma: no-cache");
		header("Expires: 0");
		$output = fopen('php://output', 'w'); //open output stream

		fputcsv($output, $export_keys, ',', '"', '\\'); // let's put column names first

		foreach ($items as $item) {
			$csv_line = array();

			foreach ($export_keys as $key => $value) {
				if (isset($item[$key])) {
					$csv_line[] = ('created' == $key) ? LN_Security_Utility::convert_timestamp($item[$key]) : $item[$key];
				}
			}
			fputcsv($output, $csv_line, ',', '"', '\\');
		}
	}

	/**
	 * Check whether current admin page is All In One WP Security admin page or not.
	 *
	 * @return boolean True if All In One WP Security admin page, Otherwise false.
	 */
	private function is_ln_admin_page() {
		if (isset($this->is_ln_admin_page)) {
			return $this->is_ln_admin_page;
		}
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce on this _GET.
		$this->is_ln_admin_page = (LN_Security_Utility_Permissions::has_manage_cap() && 'admin.php' == $pagenow && isset($_GET['page']) && false !== strpos(sanitize_title(wp_unslash($_GET['page'])), LNSEC_MENU_SLUG_PREFIX));
		return $this->is_ln_admin_page;
	}

	/**
	 * Hook admin notices on admin dashboard page and admin LaunchNest pages.
	 *
	 * @return void
	 */
	public function hook_admin_notices() {
		if (!current_user_can('update_plugins')) {
			return;
		}

		// If none of the admin dashboard page or the LaunchNest page, Then bail
		if (!$this->is_admin_dashboard_page() && !$this->is_ln_admin_page()) {
			return;
		}

		add_action('all_admin_notices', array($this, 'render_admin_notices'));
	}

	/**
	 * Check whether current admin page is Admin Dashboard page or not.
	 *
	 * @return boolean True if Admin Dashboard page, Otherwise false.
	 */
	private function is_admin_dashboard_page() {
		if (isset($this->is_admin_dashboard_page)) {
			return $this->is_admin_dashboard_page;
		}
		global $pagenow;
		$this->is_admin_dashboard_page = 'index.php' == $pagenow;
		return $this->is_admin_dashboard_page;
	}

	/**
	 * Render admin notices.
	 *
	 * @return void
	 */
	public function render_admin_notices() {
		global $ln_security;

		$custom_notice_ids = array_merge(LN_Abstracted_Ids::custom_admin_notice_ids(), LN_Abstracted_Ids::htaccess_to_php_feature_notice_ids());
		foreach ($custom_notice_ids as $custom_admin_notice_id) {
			$ln_security->notices->do_notice($custom_admin_notice_id, $custom_admin_notice_id);
		}

		$installed_at = $ln_security->notices->get_ln_plugin_installed_timestamp();
		$time_now = $ln_security->notices->get_time_now();
		$installed_for = $time_now - $installed_at;

		$dismissed_dash_notice_until = (int) $ln_security->configs->get_value('dismissdashnotice');

		if ($this->is_admin_dashboard_page() && (!LN_Security_Utility_Permissions::is_premium_installed() && $installed_at && $time_now > $dismissed_dash_notice_until && $installed_for > (14 * 86400)) || (defined('LN_SECURITY_FORCE_DASHNOTICE') && LN_SECURITY_FORCE_DASHNOTICE)) {
			$ln_security->include_template('notices/thanks-for-using-main-dash.php');
		} elseif ($this->is_ln_admin_page() && $installed_at && $installed_for > 14*86400) {
			$ln_security->notices->do_notice(false, 'top');
		}
	}

	/**
	 * This function will include any files needed for the admin dashboard
	 *
	 * @return void
	 */
	private function admin_includes() {
		include_once('wp-security-admin-menu.php');
	}

	/**
	 * Enqueue admin JavaScripts.
	 *
	 * @return Void
	 */
	public function admin_menu_page_scripts() {
		if (!LN_Security_Utility_Permissions::has_manage_cap()) {
			return;
		}

		wp_enqueue_script('jquery');
		wp_enqueue_script('postbox');
		wp_enqueue_script('dashboard');
		wp_enqueue_script('thickbox');
		wp_enqueue_script('media-upload');
		wp_enqueue_script('chart-bundle', LN_SECURITY_URL . '/includes/chartjs/Chart.bundle.min.js', array(), LN_SECURITY_VERSION, true);
		wp_enqueue_script('chartjs-gauge', LN_SECURITY_URL . '/includes/chartjs/chartjs-gauge.min.js', array(), LN_SECURITY_VERSION, true);
		wp_register_script('jquery-blockui', LN_SECURITY_URL.'/includes/blockui/jquery.blockUI.js', array('jquery'), LN_SECURITY_VERSION, true);
		wp_enqueue_script('jquery-blockui');
		wp_register_script('lnsec-global-js', LN_SECURITY_URL. '/js/wp-security-global-script.js', array('jquery', 'jquery-ui-tooltip'), LN_SECURITY_VERSION, true);
		wp_enqueue_script('lnsec-global-js');
		wp_register_script('lnsec-admin-js', LN_SECURITY_URL. '/js/wp-security-admin-script.js', array('jquery', 'jquery-ui-tooltip', 'lnsec-global-js'), LN_SECURITY_VERSION, true);
		wp_enqueue_script('lnsec-admin-js');
		$ln_admin_js_version = (defined('WP_DEBUG') && WP_DEBUG) ? time() : filemtime(LN_SECURITY_PATH . '/js/launch-nest-admin.js');
		wp_register_script('ln-security-admin-js', LN_SECURITY_URL . '/js/launch-nest-admin.js', array('jquery', 'lnsec-admin-js'), $ln_admin_js_version, true);
		wp_enqueue_script('ln-security-admin-js');
		wp_localize_script('ln-security-admin-js', 'lnSecurityAdmin', array(
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'wizardNonce' => wp_create_nonce('ln_setup_wizard'),
			'i18n' => array(
				'error' => __('Something went wrong. Please try again.', 'launchnest-security'),
			),
		));
		wp_localize_script('lnsec-global-js',
			'ln_data',
			array(
				'ajax_nonce' => wp_create_nonce('wp-security-ajax-nonce'),
			)
		);
		wp_localize_script('lnsec-global-js',
			'ln_trans',
			array(
				'unexpected_response' => __('Unexpected response:', 'launchnest-security'),
				'copied' => __('Copied', 'launchnest-security'),
				'no_import_file' => __('You have not yet selected a file to import.', 'launchnest-security'),
				'processing' => __('Processing...', 'launchnest-security'),
				'invalid_domain' => __('Enter a valid IP address or domain name.', 'launchnest-security'),
				'logo' => LN_SECURITY_URL.'/images/plugin-logos/ln-logo.svg',
				'saving' => __('Saving...', 'launchnest-security'),
				'deleting' => __('Deleting...', 'launchnest-security'),
				'blocking' => __('Blocking...', 'launchnest-security'),
				'unlocking' => __('Unlocking...', 'launchnest-security'),
				'clearing' => __('Clearing...', 'launchnest-security'),
				'importing' => __('Importing...', 'launchnest-security'),
				'exporting' => __('Exporting...', 'launchnest-security'),
				'refreshing' => __('Refreshing...', 'launchnest-security'),
				'scanning' => __('Scanning...', 'launchnest-security'),
				'verify' => __('Verify', 'launchnest-security'),
				'connect' => __('Connect', 'launchnest-security'),
				'close' => __('Close', 'launchnest-security'),
				'completed' => __('Completed.', 'launchnest-security'),
				'refreshed' => __('Refreshed.', 'launchnest-security'),
				'deleted' => __('Deleted.', 'launchnest-security'),
				'show_info' => __('show more', 'launchnest-security'),
				'hide_info' => __('hide', 'launchnest-security'),
				'show_notices' => __('But the following notices have been raised', 'launchnest-security'),
				'disabling' => __('Disabling...', 'launchnest-security'),
				'setting_up_firewall' => __('Setting up firewall...', 'launchnest-security'),
				'downgrading_firewall' => __('Downgrading firewall...', 'launchnest-security'),
				'maintenance_mode_enabled' => __('Maintenance mode is currently enabled.', 'launchnest-security') . ' ' . __('Remember to disable it when you are done.', 'launchnest-security'),
				'maintenance_mode_disabled' => __('Maintenance mode is currently disabled.', 'launchnest-security'),
				'scan_now' => __('Scan Now', 'launchnest-security'),
				'scan_result_initial' => __('This is your first file change detection scan.', 'launchnest-security') . ' ' . __('The details from this scan will be used for future scans.', 'launchnest-security'),
				'scan_result_no_changes' => __('The scan is complete - There were no file changes detected.', 'launchnest-security'),
				'scan_result_changes' => __('The scan has detected that there was a change in your website\'s files.', 'launchnest-security'),
				'scan_result_view_link' => __('View the file scan results', 'launchnest-security'),
				'scan_result_view_last_link' => __('View last file scan results', 'launchnest-security'),
				'accept_terms' => __('You must agree to the terms and conditions.', 'launchnest-security'),
			)
		);
		wp_register_script('lnsec-pw-tool-js', LN_SECURITY_URL. '/js/password-strength-tool.js', array('jquery', 'zxcvbn-async'), LN_SECURITY_VERSION, true); // We will enqueue this in the user acct menu class
		wp_localize_script('lnsec-pw-tool-js',
			'ln_pwtool_trans',
			array(
				'years'               => __('year(s)', 'launchnest-security'),
				'months'              => __('month(s)', 'launchnest-security'),
				'days'                => __('day(s)', 'launchnest-security'),
				'hours'               => __('hour(s)', 'launchnest-security'),
				'minutes'             => __('minute(s)', 'launchnest-security'),
				'seconds'             => __('second(s)', 'launchnest-security'),
				'centuries'           => __('centuries', 'launchnest-security'),
				'less_than_a_second'  => __('less than a second', 'launchnest-security'),
			)
		);
	}
	
	/**
	 * Enqueue admin styles.
	 *
	 * @return Void
	 */
	public function admin_menu_page_styles() {
		wp_enqueue_style('dashboard');
		wp_enqueue_style('thickbox');
		wp_enqueue_style('global');
		wp_enqueue_style('wp-admin');
		$admin_css_version = (defined('WP_DEBUG') && WP_DEBUG) ? time() : filemtime(LN_SECURITY_PATH. '/css/wp-security-admin-styles.css');
		wp_enqueue_style('lnsec-admin-css', LN_SECURITY_URL. '/css/wp-security-admin-styles.css', array(), $admin_css_version);
		$ln_theme_version = (defined('WP_DEBUG') && WP_DEBUG) ? time() : filemtime(LN_SECURITY_PATH. '/css/launch-nest-theme.css');
		wp_enqueue_style('ln-security-theme', LN_SECURITY_URL. '/css/launch-nest-theme.css', array('lnsec-admin-css'), $ln_theme_version);
	}
	
	/**
	 * Sets up various class and tasks needed for the admin dashboard
	 *
	 * @return void
	 */
	public function init_hook_handler_for_admin_side() {
		$this->initialize_feature_manager();
		$this->do_other_admin_side_init_tasks();
	}

	/**
	 * Show footer review message and link.
	 *
	 * @return string
	 */
	public function display_footer_review_message() {
		$message = sprintf(
		/* translators: 1: is the plugin name, 2: the star rating (HTML), 3: URL for Trustpilot, 4: URL for G2.com. */
			esc_html__('Enjoyed %1$s? Please leave us a %2$s rating on %3$s or %4$s.', 'launchnest-security') . ' ' .
			esc_html__('We really appreciate your support!', 'launchnest-security'),
			'<strong>LaunchNest Security</strong>',
			'<span style="color:#B89421">&starf;&starf;&starf;&starf;&starf;</span>',
			'<a href="https://wordpress.org/support/plugin/launchnest-security/" target="_blank">WordPress.org</a>',
			'<a href="https://github.com/MalikTayyabDev/LaunchNest-Security" target="_blank">GitHub</a>'
		);
		return $message;
	}

	/**
	 * This function checks if the feature manager is initialized and initializes it if it is not then checks the feature status and recalculates the points
	 *
	 * @return void
	 */
	private function initialize_feature_manager() {
		if (!isset($ln_feature_mgr)) {
			$ln_feature_mgr = new LN_Security_Feature_Item_Manager();
			$ln_feature_mgr->check_feature_status_and_recalculate_points();
			$GLOBALS['ln_feature_mgr'] = $ln_feature_mgr;
		}
	}

	/**
	 * Other admin side init tasks.
	 *
	 * @return Void
	 */
	private function do_other_admin_side_init_tasks() {
		global $ln_security;

		//***New Feature improvement for Cookie Based Brute Force Protection***//
		// The old "test cookie" used to be too easy to guess because someone could just read the code and get the value.
		//So now we will drop a more secure test cookie using a 10 digit random string

		if ('1' == $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention')) {
			// This code is for users who had this feature saved using an older release. This will drop the new more secure test cookie to the browser
			$test_cookie_name_saved = $ln_security->configs->get_value('ln_cookie_brute_test');
			if (empty($test_cookie_name_saved)) {
				$random_suffix = LN_Security_Utility::generate_alpha_numeric_random_string(10);
				$test_cookie_name = 'ln_cookie_test_'.$random_suffix;
				$ln_security->configs->set_value('ln_cookie_brute_test', $test_cookie_name, true);
				LN_Security_Utility::set_cookie_value($test_cookie_name, '1');
			}
		}

		// For cookie test form submission case
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- PCP warning. No nonce on this _GET.
		if (isset($_GET['page']) && LNSEC_BRUTE_FORCE_MENU_SLUG == $_GET['page'] && isset($_GET['tab']) && 'cookie-based-brute-force-prevention' == $_GET['tab']) {
			if (isset($_POST['ln_do_cookie_test_for_bfla'])) {
				$random_suffix = LN_Security_Utility::generate_alpha_numeric_random_string(10);
				$test_cookie_name = 'ln_cookie_test_'.$random_suffix;
				$ln_security->configs->set_value('ln_cookie_brute_test', $test_cookie_name, true);
				LN_Security_Utility::set_cookie_value($test_cookie_name, '1');
				$cur_url = "admin.php?page=".LNSEC_BRUTE_FORCE_MENU_SLUG."&tab=cookie-based-brute-force-prevention";
				$redirect_url = LN_Security_Utility::add_query_data_to_url($cur_url, 'ln_cookie_test', "1");
				LN_Security_Utility::redirect_to_url($redirect_url);
			}

			if (isset($_REQUEST['ln_cookie_test'])) {
				$test_cookie = $ln_security->configs->get_value('ln_cookie_brute_test');
				$cookie_val = LN_Security_Utility::get_cookie_value($test_cookie);
				if (empty($cookie_val)) {
					$ln_security->configs->set_value('ln_cookie_test_success', '');
				} else {
					$ln_security->configs->set_value('ln_cookie_test_success', '1');
				}
				$ln_security->configs->save_config();//save the value
			}
		}
	}

	/**
	 * Adds admin menu page and all submenus to the WordPress dashboard
	 *
	 * @return void
	 */
	public function create_admin_menus() {
		$menu_icon_url = LN_SECURITY_URL.'/images/ln-plugin-icon.svg';
		$brand_label = function_exists('ln_security_brand_short') ? ln_security_brand_short() : __('LaunchNest', 'launchnest-security');
		$this->main_menu_page = add_menu_page($brand_label, $brand_label, apply_filters('ln_management_permission', 'manage_options'), LNSEC_MAIN_MENU_SLUG, array($this, 'handle_dashboard_menu_rendering'), $menu_icon_url);

		foreach ($this->menu_items as $menu_item) {
			add_submenu_page(LNSEC_MAIN_MENU_SLUG, $menu_item['page_title'], $menu_item['menu_title'], apply_filters('ln_management_permission', 'manage_options'), $menu_item['menu_slug'], $menu_item['render_callback'], $menu_item['order']);
		}

		do_action('ln_admin_menu_created');
	}

	/**
	 * Premium upgrade submenu intentionally disabled for the LaunchNest branded build.
	 *
	 * @return Void
	 */
	public function premium_upgrade_submenu() {
		// LaunchNest Security ships advanced modules directly instead of upselling premium.
	}

	/**
	 * Renders 'Dashboard' submenu page.
	 *
	 * @return Void
	 */
	public function handle_dashboard_menu_rendering() {
		include_once('wp-security-dashboard-menu.php');
		new LN_Security_Dashboard_Menu();
	}

	/**
	 * Renders 'Settings' submenu page.
	 *
	 * @return Void
	 */
	public function handle_settings_menu_rendering() {
		include_once('wp-security-settings-menu.php');
		new LN_Security_Settings_Menu();
	}

	/**
	 * Renders 'User Security' submenu page.
	 *
	 * @return Void
	 */
	public function handle_user_security_menu_rendering() {
		include_once('wp-security-user-security-menu.php');
		new LN_Security_User_Security_Menu();
	}

	/**
	 * Renders 'Database Security' submenu page.
	 *
	 * @return Void
	 */
	public function handle_database_menu_rendering() {
		include_once('wp-security-database-menu.php');
		new LN_Security_Database_Menu();
	}

	/**
	 * Renders 'Filesystem Security' submenu page.
	 *
	 * @return Void
	 */
	public function handle_filesystem_menu_rendering() {
		include_once('wp-security-filesystem-menu.php');
		new LN_Security_Filesystem_Menu();
	}

	/**
	 * Renders 'Firewall' submenu page.
	 *
	 * @return Void
	 */
	public function handle_firewall_menu_rendering() {
		include_once('wp-security-firewall-menu.php');
		new LN_Security_Firewall_Menu();
	}

	/**
	 * Renders 'Brute Force' submenu page.
	 *
	 * @return Void
	 */
	public function handle_brute_force_menu_rendering() {
		include_once('wp-security-brute-force-menu.php');
		new LN_Security_Brute_Force_Menu();
	}

	/**
	 * Renders 'Spam Prevention' submenu page.
	 *
	 * @return Void
	 */
	public function handle_spam_menu_rendering() {
		include_once('wp-security-spam-menu.php');
		new LN_Security_Spam_Menu();
	}

	/**
	 * Renders 'Scanner' submenu page.
	 *
	 * @return Void
	 */
	public function handle_filescan_menu_rendering() {
		include_once('wp-security-filescan-menu.php');
		new LN_Security_Filescan_Menu();
	}

	/**
	 * Renders LaunchNest 'Advanced Security' submenu page.
	 *
	 * @return Void
	 */
	public function handle_ln_advanced_menu_rendering() {
		include_once('wp-security-ln-advanced-menu.php');
		new LN_Security_LN_Advanced_Menu();
	}

	/**
	 * Renders Setup Wizard submenu page.
	 *
	 * @return Void
	 */
	public function handle_ln_setup_menu_rendering() {
		include_once('wp-security-ln-setup-menu.php');
		new LN_Security_LN_Setup_Menu();
	}

	/**
	 * Renders 'Tools' submenu page.
	 *
	 * @return Void
	 */
	public function handle_tools_menu_rendering() {
		include_once('wp-security-tools-menu.php');
		new LN_Security_Tools_Menu();
	}

} // End of class
