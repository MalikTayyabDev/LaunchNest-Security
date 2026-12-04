<?php
/**
 * Setup wizard menu.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Security_LN_Setup_Menu extends LN_Security_Admin_Menu {

	/**
	 * Slug.
	 *
	 * @var string
	 */
	protected $menu_page_slug = 'lnsec_setup';

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(__('Setup Wizard', 'launchnest-security'));
	}

	/**
	 * Tabs.
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$this->menu_tabs = array(
			'wizard' => array(
				'title' => __('Setup', 'launchnest-security'),
				'render_callback' => array($this, 'render_wizard'),
			),
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_wizard() {
		LN_Setup_Wizard::render();
	}
}
