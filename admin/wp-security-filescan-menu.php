<?php

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

/**
 * LN_Security_Filescan_Menu class for scanning file changes, maleware and available updates.
 *
 * @access public
 */
class LN_Security_Filescan_Menu extends LN_Security_Admin_Menu {

	/**
	 * File scan menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_FILESCAN_MENU_SLUG;

	/**
	 * Constructor adds menu for Scanner
	 */
	public function __construct() {
		parent::__construct(__('Scanner', 'launchnest-security'));
	}
	
	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'file-change-detect' => array(
				'title' => __('File change detection', 'launchnest-security'),
				'render_callback' => array($this, 'render_file_change_detect'),
			),
			'ln-malware' => array(
				'title' => __('Malware & integrity', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_malware'),
			),
			'supply-chain' => array(
				'title' => __('Supply chain', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_supply_chain'),
			),
			'malware-scan' => array(
				'title' => __('Remote malware scan', 'launchnest-security'),
				'render_callback' => array($this, 'render_malware_scan'),
			),
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}
	
	/**
	 * File change detection on your system files.
	 *
	 * @global $wpdb
	 * @global $ln_security
	 * @global $ln_feature_mgr
	 */
	protected function render_file_change_detect() {
		global $ln_security;

		$scanner_data = LN_Security_Utility_File::get_scanner_data();

		$ln_security->include_template('wp-admin/scanner/file-change-detect.php', false, $scanner_data);
	}
	
	/**
	 * Malware code scan on your system files.
	 *
	 * @return void
	 */
	protected function render_malware_scan() {
		global $ln_security;
		
		$ln_security->include_template('wp-admin/scanner/malware-scan.php', false, array());
	}
}
