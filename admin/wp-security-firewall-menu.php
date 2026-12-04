<?php

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use LN\Firewall\Allow_List;

class LN_Security_Firewall_Menu extends LN_Security_Admin_Menu {

	/**
	 * Firewall menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_FIREWALL_MENU_SLUG;

	/**
	 * Constructor adds menu for Firewall
	 */
	public function __construct() {
		parent::__construct(__('Firewall', 'launchnest-security'));
	}

	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'php-rules' => array(
				'title' => __('PHP rules', 'launchnest-security'),
				'render_callback' => array($this, 'render_php_rules'),
			),
			'cve-pack' => array(
				'title' => __('CVE Patch Pack', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_cve_pack'),
			),
			'virtual-patch' => array(
				'title' => __('Virtual patching', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_virtual_patch'),
			),
			'request-controls' => array(
				'title' => __('Request controls', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_request_controls'),
			),
			'waf' => array(
				'title' => __('WAF analytics', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_waf'),
			),
			'htaccess-rules' => array(
				'title' => __('.htaccess rules', 'launchnest-security'),
				'render_callback' => array($this, 'render_htaccess_rules'),
				'display_condition_callback' => array('LN_Security_Utility', 'allow_to_write_to_htaccess'),
			),
			'5g-firewall' => array(
				'title' => __('5G legacy rules', 'launchnest-security'),
				'render_callback' => array($this, 'render_5g_firewall'),
				'display_condition_callback' => array('LN_Security_Utility', 'render_5g_legacy_tab'),
			),
			'block-and-allow-lists' => array(
				'title' => __('Block & allow lists', 'launchnest-security'),
				'render_callback' => array($this, 'render_block_and_allow_lists'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'advanced-settings' => array(
				'title' => __('Advanced settings', 'launchnest-security'),
				'render_callback' => array($this, 'render_advanced_settings'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			)
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}

	/**
	 * Renders the PHP Firewall settings tab
	 *
	 * @return void
	 */
	protected function render_php_rules() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();

		$php_firewall_data = $ln_commands->get_php_firewall_data();

		$ln_security->include_template('wp-admin/firewall/php-firewall-rules.php', false, compact('php_firewall_data'));
	}

	/**
	 * Renders the Htaccess Firewall tab
	 *
	 * @return void
	 */
	protected function render_htaccess_rules() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();

		$htaccess_rules_data = $ln_commands->get_htaccess_rules_data();

		$ln_security->include_template('wp-admin/firewall/htaccess-firewall-rules.php', false, compact('htaccess_rules_data'));
	}

	/**
	 * Renders the 5G Blacklist Firewall Rules tab
	 *
	 * @return void
	 */
	protected function render_5g_firewall() {
		global $ln_security;

		$ln_security->include_template('wp-admin/firewall/5g.php');
	}

	/**
	 * Renders the Advanced settings tab.
	 *
	 * @return void
	 */
	protected function render_advanced_settings() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();

		$advanced_settings_data = $ln_commands->get_firewall_advanced_settings_data();

		$ln_security->include_template('wp-admin/firewall/advanced-settings.php', false, compact('advanced_settings_data'));
	}

	/**
	 * Renders ban user tab for blacklist IPs and user agents
	 *
	 * @global $ln_security
	 * @global $ln_feature_mgr
	 *
	 * @return void
	 */
	protected function render_block_and_allow_lists() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();

		$block_allowlist_data = $ln_commands->get_block_allow_lists_data();

		$ln_security->include_template('wp-admin/firewall/block-and-allow-lists.php', false, $block_allowlist_data);
	}

	/**
	 * Validates posted user agent list and set, save as config.
	 *
	 * @global $ln_security
	 * @global $ln_firewall_config
	 *
	 * @param string $banned_user_agents
	 *
	 * @return int
	 */
	private function validate_user_agent_list($banned_user_agents) {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		$submitted_agents = LN_Security_Utility::splitby_newline_trim_filter_empty($banned_user_agents);
		$agents = array_unique(array_filter(array_map('sanitize_text_field', $submitted_agents), 'strlen'));
		$ln_security->configs->set_value('ln_banned_user_agents', implode("\n", $agents));
		$ln_firewall_config->set_value('ln_blacklist_user_agents', $agents);
		$_POST['ln_banned_user_agents'] = ''; // Clear the post variable for the banned address list
		return 1;
	}
}
