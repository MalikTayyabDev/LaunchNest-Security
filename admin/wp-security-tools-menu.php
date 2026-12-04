<?php

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

class LN_Security_Tools_Menu extends LN_Security_Admin_Menu {

	/**
	 * Tools menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_TOOLS_MENU_SLUG;

	/**
	 * Constructor adds menu for Tools
	 */
	public function __construct() {
		parent::__construct(__('Tools', 'launchnest-security'));
	}


	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'safe-mode' => array(
				'title' => __('Safe Mode', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_safe_mode'),
			),
			'scheduler' => array(
				'title' => __('Scheduled scans', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_scheduler'),
			),
			'alerts' => array(
				'title' => __('Security alerts', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_alerts'),
			),
			'site-paths' => array(
				'title' => __('Site paths', 'launchnest-security'),
				'render_callback' => array($this, 'render_site_paths'),
			),
			'password-tool' => array(
				'title' => __('Password tool', 'launchnest-security'),
				'render_callback' => array($this, 'render_password_tool'),
			),
			'whois-lookup' => array(
				'title' => __('WHOIS lookup', 'launchnest-security'),
				'render_callback' => array($this, 'render_whois_lookup_tab'),
			),
			'custom-rules' => array(
				'title' => __('Custom .htaccess rules', 'launchnest-security'),
				'render_callback' => array($this, 'render_custom_rules'),
				'display_condition_callback' => array('LN_Security_Utility', 'allow_to_write_to_htaccess'),
			),
			'visitor-lockout' => array(
				'title' => __('Visitor lockout', 'launchnest-security'),
				'render_callback' => array($this, 'render_visitor_lockout'),
			),
		);
		
		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}

	/**
	 * Render WordPress directory awareness tab.
	 *
	 * @return void
	 */
	protected function render_site_paths() {
		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/site-awareness.php';
	}

	/**
	 * Render the 'Custom (htaccess) rules' tab
	 *
	 * @return void
	 */
	protected function render_custom_rules() {
		global $ln_security;

		$ln_security->include_template('wp-admin/tools/custom-htaccess.php');
	}

	/**
	 * Renders the submenu's password tool tab
	 *
	 * @return Void
	 */
	protected function render_password_tool() {
		global $ln_security;

		wp_enqueue_script('lnsec-pw-tool-js');
		$ln_security->include_template('wp-admin/tools/password-tool.php');
	}

	/**
	 * Renders the submenu's whois-lookup tab body.
	 *
	 * @return Void
	 */
	protected function render_whois_lookup_tab() {
		global $ln_security;

		$ln_security->include_template('wp-admin/tools/whois-lookup.php', false, array());
	}

	/**
	 * Renders the submenu's visitor lockout tab
	 *
	 * @return void
	 */
	protected function render_visitor_lockout() {
		global $ln_security;

		$ln_security->include_template('wp-admin/tools/visitor-lockout.php', false, array());
	}

} // End of class
