<?php

if (!defined('ABSPATH')) die('No direct access.');

/**
 * LN_Security_Settings_Menu class for setting configs.
 *
 * @access public
 */
class LN_Security_Settings_Menu extends LN_Security_Admin_Menu {

	/**
	 * Settings menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_SETTINGS_MENU_SLUG;

	/**
	 * Constructor adds menu for Settings
	 */
	public function __construct() {
		parent::__construct(__('Settings', 'launchnest-security'));
	}

	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	public function setup_menu_tabs() {
		$menu_tabs = array(
			'general-settings' => array(
				'title' => __('General settings', 'launchnest-security'),
				'render_callback' => array($this, 'render_general_settings'),
			),
			'htaccess-file-operations' => array(
				'title' => '.htaccess '.__('file', 'launchnest-security'),
				'render_callback' => array($this, 'render_htaccess_file_operations'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'wp-config-file-operations' => array(
				'title' => 'wp-config.php '.__('file', 'launchnest-security'),
				'render_callback' => array($this, 'render_wp_config_file_operations'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'delete-plugin-settings' => array(
				'title' => __('Delete plugin settings', 'launchnest-security'),
				'render_callback' => array($this, 'render_delete_plugin_settings_tab'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_subsite_or_super_admin'),
			),
			'wp-version-info' => array(
				'title' => __('WP version info', 'launchnest-security'),
				'render_callback' => array($this, 'render_wp_version_info'),
			),
			'settings-file-operations' => array(
				'title' => __('Import/Export', 'launchnest-security'),
				'render_callback' => array($this, 'render_settings_file_operations'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_subsite_or_super_admin'),
			),
			'advanced-settings' => array(
				'title' => __('Advanced settings', 'launchnest-security'),
				'render_callback' => array($this, 'render_advanced_settings'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			
			/*
			Hidden until LaunchNest issues long-lived site keys; the current connection tokens expire after five minutes.
			'team-updraft' => array(
				'title' => __('LaunchNest', 'launchnest-security'),
				'render_callback' => array($this, 'render_team_updraft_tab'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin')
			),
			*/
		);

		$menu_tabs = apply_filters('ln_setting_tabs', $menu_tabs);
		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}

	/**
	 * Renders the submenu's general settings tab.
	 *
	 * @return void
	 */
	protected function render_general_settings() {
		global $ln_security;

		$ln_security->include_template('wp-admin/settings/general-settings.php', false, array());
	}

	/**
	 * Renders the submenu's htaccess file operations tab.
	 *
	 * @return void
	 */
	protected function render_htaccess_file_operations() {
		global $ln_security;

		$ln_security->include_template('wp-admin/settings/htaccess-file-operations.php', false, array());
	}

	/**
	 * Renders the submenu's wp config file operations tab.
	 *
	 * @return void
	 */
	protected function render_wp_config_file_operations() {
		global $ln_security;
		$wp_config_file_details = LN_Security_Utility_File::get_file_permission_details('wp-config.php');
		$settings = compact('wp_config_file_details');
		$ln_security->include_template('wp-admin/settings/wp-config-file-operations.php', false, $settings);
	}

	/**
	 * Renders the submenu's delete plugin settings tab.
	 *
	 * @return void
	 */
	protected function render_delete_plugin_settings_tab() {
		global $ln_security;

		$ln_security->include_template('wp-admin/settings/delete-plugin-settings.php', false, array());
	}

	/**
	 * Renders the submenu's wp version info tab.
	 *
	 * @return void
	 */
	protected function render_wp_version_info() {
		global $ln_security, $ln_feature_mgr;

		$ln_security->include_template('wp-admin/settings/wp-version-info.php', false, array('ln_feature_mgr' => $ln_feature_mgr));
	}

	/**
	 * Renders the submenu's settings file operations tab.
	 *
	 * @return void
	 */
	protected function render_settings_file_operations() {
		global $ln_security;

		$events_table_name = LNSEC_TBL_EVENTS;
		LN_Security_Utility::cleanup_table($events_table_name, 500);

		$ln_security->include_template('wp-admin/settings/settings-file-operations.php', false, array());
	}

	/**
	 * Renders advanced settings tab.
	 *
	 * @return void
	 */
	protected function render_advanced_settings() {
		if (!is_main_site()) {
			return;
		}

		global $ln_security;

		$ln_commands = new LN_Security_Commands();

		$advanced_settings_data = $ln_commands->get_ip_address_detection_data();

		$ln_security->include_template('wp-admin/settings/advanced-settings.php', false, $advanced_settings_data);
	}

	/**
	 * Renders the submenu's LaunchNest tab.
	 *
	 * @return void
	 */
	protected function render_team_updraft_tab() {
		global $ln_security;

		if (!class_exists('LN_Security_Updraft_Connect')) require_once(LN_SECURITY_PATH . '/classes/includes/wp-security-updraft-connect.php');

		$updraft_redirect_token = $ln_security->configs->get_value(LN_Security_Updraft_Connect::TOKEN_OPTION_KEY);
		$updraft_connected_email = $ln_security->configs->get_value(LN_Security_Updraft_Connect::EMAIL_OPTION_KEY);

		$ln_security->include_template('wp-admin/settings/team-updraft.php', false, array(
			'updraft_redirect_token'  => $updraft_redirect_token,
			'updraft_connected_email' => $updraft_connected_email,
		));
	}
}
