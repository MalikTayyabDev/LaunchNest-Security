<?php
if (!defined('ABSPATH')) die('No direct access allowed');

if (true === LN_Security_Utility::is_incompatible_tfa_premium_version_active()) return;

if (!class_exists('Simba_Two_Factor_Authentication_1')) require LN_SECURITY_PATH.'/includes/simba-tfa/simba-tfa.php';

/**
 * This parent-child relationship enables the two to be split without affecting backwards compatibility for developers making direct calls
 *
 * This class is for the plugin encapsulation.
 */
class LN_Security_Simba_Two_Factor_Authentication_Plugin extends Simba_Two_Factor_Authentication_1 {

	/**
	 * Whether the TFA plugin is being integrated into the LaunchNest plugin.
	 *
	 * @var boolean
	 */
	public $is_tfa_integrated;

	/**
	 * Stores the current plugin version.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Class constructor
	 *
	 * @uses __FILE__
	 *
	 * @return Void
	 */
	public function __construct() {

		add_filter('ln_setting_tabs', array($this, 'add_two_factor_setting_tab'));
		add_filter('tfa_user_ip_address', array($this, 'ln_set_user_ip_address'));

		if (false !== $this->is_incompatible_plugin_active()) return;

		if (!function_exists('mcrypt_get_iv_size') && !function_exists('openssl_cipher_iv_length')) {
			add_action('all_admin_notices', array($this, 'admin_notice_missing_mcrypt_and_openssl'));
			return;
		}

		$this->is_tfa_integrated = true;

		// Run at a priority ensuring that this will be after LaunchNest has registered its translation domain
		add_action('init', array($this, 'plugin_text_domain_loaded'), 11);
		
		add_action('admin_menu', array($this, 'menu_entry_for_user'), 30);
		$this->version = LN_SECURITY_VERSION;
		$this->set_user_settings_page_slug(LNSEC_TWO_FACTOR_AUTH_MENU_SLUG);
		
		$this->set_plugin_translate_url('https://github.com/MalikTayyabDev/LaunchNest-Security');
		$this->set_site_wide_administration_url(admin_url('admin.php?page=lnsec_settings&tab=two-factor-authentication'));
		$this->set_premium_version_url(defined('LN_SECURITY_BRAND_URL') ? LN_SECURITY_BRAND_URL : 'https://github.com/MalikTayyabDev/LaunchNest-Security');
		$this->set_faq_url('https://github.com/MalikTayyabDev/LaunchNest-Security');
		parent::__construct();
	}
	
	/**
	 * Runs upon the WP action init (once the text domain has been loaded)
	 */
	public function plugin_text_domain_loaded() {
		$this->set_settings_page_heading(__('Two factor authentication - Admin settings', 'launchnest-security'));
	}
	
	/**
	 * Detect plugins that cause us to self-deactivate
	 *
	 * @return Boolean|String
	 */
	private function is_incompatible_plugin_active() {
		
		if (defined('WORDFENCE_LS_VERSION')) return 'Wordfence Login Security';
				
		$active_plugins = $this->get_active_plugins();
		foreach ($active_plugins as $plugin_file_rel_to_plugins_dir) {
			$temp_plugin_file_name = substr($plugin_file_rel_to_plugins_dir, strpos($plugin_file_rel_to_plugins_dir, '/') + 1);
			if ('wordfence-login-security.php' == $temp_plugin_file_name) {
				return 'Wordfence Login Security';
			}
			if ('wordfence.php' == $temp_plugin_file_name) {
				return 'Wordfence';
			}
		}
		return false;
	}
	
	/**
	 * Gets an array of plugins active on either the current site, or site-wide
	 *
	 * @return Array - a list of plugin paths (relative to the plugin directory)
	 */
	private function get_active_plugins() {
		
		// Gets all active plugins on the current site
		$active_plugins = get_option('active_plugins');
		
		if (is_multisite()) {
			$network_active_plugins = get_site_option('active_sitewide_plugins');
			if (!empty($network_active_plugins)) {
				$network_active_plugins = array_keys($network_active_plugins);
				$active_plugins = array_merge($active_plugins, $network_active_plugins);
			}
		}
		
		return $active_plugins;
	}
	
	/**
	 * Runs upon the WP actions admin_menu and network_admin_menu
	 */
	public function menu_entry_for_user() {
		
		global $current_user;
		if ($this->is_activated_for_user($current_user->ID)) {
			if (!LN_Security_Utility_Permissions::has_manage_cap()) {
				$menu_icon_url = LN_SECURITY_URL . '/images/ln-plugin-icon.svg';
				add_menu_page(__('LaunchNest', 'launchnest-security'), __('LaunchNest', 'launchnest-security'), apply_filters('ln_management_permission', 'manage_options'), LNSEC_MAIN_MENU_SLUG, '', $menu_icon_url);
			}
			add_submenu_page(LNSEC_MAIN_MENU_SLUG, __('Two Factor Auth', 'launchnest-security'),  __('Two Factor Auth', 'launchnest-security'), 'read', LNSEC_TWO_FACTOR_AUTH_MENU_SLUG, array($this, 'show_dashboard_user_settings_page'));
		}
	}
	
	/**
	 * LaunchNest settings based user IP address
	 *
	 * @return string IP address
	 */
	public function ln_set_user_ip_address() {
		return LN_Helper::get_user_ip_address();
	}
	
	/**
	 * Builds Two Factor Authentication tab
	 *
	 * @param array $tabs array that contain tab name and call back function
	 * @return array Returns all tabs with callback function name
	 */
	public function add_two_factor_setting_tab($tabs = array()) {
		if (!LN_Security_Utility_Permissions::has_manage_cap()) return;

		$tabs['two-factor-authentication'] = array(
			'title' => __('Two factor authentication', 'launchnest-security'),
			'render_callback' => array($this, 'render_two_factor_authentication'),
			'display_condition_callback' => 'is_main_site',
		);
		return $tabs;
	}

	/**
	 * Display the Two Factor Authentication tab & handle the operations
	 */
	public function render_two_factor_authentication() {
		$plugin = $this->is_incompatible_plugin_active();
		if (false !== $plugin) {
			global $ln_security;
			$ln_security->include_template('admin/incompatible-plugin.php', false, array(
				'incompatible_plugin' => $plugin,
			));
			return;
		}
		
		$this->show_admin_settings_page();
	}
	
	/**
	 * Include the admin settings page code.
	 */
	public function show_admin_settings_page() {

		if (!is_admin() || !LN_Security_Utility_Permissions::has_manage_cap()) return;
		
		// Check if there are any settings errors and display them (this is needed because the forms from this template submit to the TFA options page not LaunchNest, so we need to grab them and output them manually).
		$settings_errors = get_settings_errors();
		foreach ($settings_errors as $error) {
			$type = 'success' == $error['type'] ? 'updated' : 'error';
			$this->show_admin_warning($error['message'], $type);
		}
		
		// The value for totp_controller is already set by versions of the TFA plugin after 3 Oct 2022
		$this->include_template('admin-settings.php', array(
			'totp_controller' => $this->get_controller('totp'),
			'settings_page_heading' => $this->get_settings_page_heading(),
			'admin_settings_links' => array(),
		));
	}

	/**
	 * Runs conditionally on the WP action all_admin_notices.
	 */
	public function admin_notice_missing_mcrypt_and_openssl() {
		$this->show_admin_warning('<strong>'.__('PHP OpenSSL or mcrypt module required', 'launchnest-security').'</strong><br> '.__('LaunchNest Security\'s Two Factor Authentication module requires either the PHP openssl (preferred) or mcrypt module to be installed.', 'launchnest-security') . ' ' . __('Please ask your web hosting company to install one of them.', 'launchnest-security'), 'error');
	}
}

if (false === LN_Security_Utility::is_incompatible_tfa_premium_version_active() && false === LN_Security_Utility::is_tfa_or_self_plugin_activating()) {
	$GLOBALS['simba_two_factor_authentication'] = new LN_Security_Simba_Two_Factor_Authentication_Plugin();
}
