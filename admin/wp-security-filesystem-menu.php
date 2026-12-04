<?php
if (!defined('ABSPATH')) {
	exit; // Prevent direct access to file
}
class LN_Security_Filesystem_Menu extends LN_Security_Admin_Menu {

	/**
	 * Filesystem menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_FILESYSTEM_MENU_SLUG;
	
	/**
	 * Constructor adds menu for Filesystem security
	 */
	public function __construct() {
		parent::__construct(__('File security', 'launchnest-security'));
		add_action('admin_footer', array($this, 'filesystem_menu_footer_code'));
	}
	
	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'file-permissions' => array(
				'title' => __('File permissions', 'launchnest-security'),
				'render_callback' => array($this, 'render_file_permissions'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'quarantine' => array(
				'title' => __('Quarantine', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_quarantine'),
			),
			'file-protection' => array(
				'title' => __('File protection', 'launchnest-security'),
				'render_callback' => array($this, 'render_file_protection'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'host-system-logs' => array(
				'title' => __('Host system logs', 'launchnest-security'),
				'render_callback' => array($this, 'render_host_system_logs'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'copy-protection' => array(
				'title' => __('Copy protection', 'launchnest-security'),
				'render_callback' => array($this, 'render_copy_protection'),
			),
			'frames' => array(
				'title' => __('Frames', 'launchnest-security'),
				'render_callback' => array($this, 'render_frames'),
			),
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}
	
	/**
	 * Renders the submenu's file permissions tab
	 *
	 * @return Void
	 */
	protected function render_file_permissions() {
		// if this is the case there is no need to display a "fix permissions" button
		global $ln_security, $ln_feature_mgr;
		
		$files_dirs_to_check = LN_Security_Utility_File::get_files_and_dirs_to_check();


		$ln_security->include_template('wp-admin/filesystem-security/file-permissions.php', false, array('ln_feature_mgr' => $ln_feature_mgr, 'files_dirs_to_check' => $files_dirs_to_check, 'file_utility' => new LN_Security_Utility_File()));
	}

	/**
	 * Renders the submenu's 'File protection' tab
	 *
	 * @return void
	 */
	protected function render_file_protection() {
		global $ln_security;

		$show_disallow_file_edit_warning = defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT && '1' != $ln_security->configs->get_value('ln_disable_file_editing');

		$ln_security->include_template('wp-admin/filesystem-security/file-protection.php', false, array('show_disallow_file_edit_warning' => $show_disallow_file_edit_warning));
	}

	/**
	 * Renders the submenu's copy protection tab
	 *
	 * @return Void
	 */
	protected function render_copy_protection() {
		global $ln_security;

		$ln_security->include_template('wp-admin/filesystem-security/copy-protection.php', false, array());
	}

	/**
	 * Renders the submenu's render frames tab
	 *
	 * @return Void
	 */
	protected function render_frames() {
		global $ln_security;

		$ln_security->include_template('wp-admin/filesystem-security/frames.php', false, array());
	}

	/**
	 * Renders the submenu's host system logs tab
	 *
	 * @return Void
	 */
	protected function render_host_system_logs() {
		global $ln_security;
		$sys_log_file = basename($ln_security->configs->get_value('ln_system_log_file'));
		$ln_security->include_template('wp-admin/filesystem-security/host-system-logs.php', false, array('sys_log_file' => $sys_log_file));
	}
	
	/**
	 * Called via filter admin_footer, this adds the needed javascript to page
	 *
	 * @return void
	 */
	public function filesystem_menu_footer_code() {
		?>
		<script type="text/javascript">
			/* <![CDATA[ */
			jQuery(function($) {
					loading_span = $('.ln_loading_1');
					loading_span.hide(); //hide the spinner gif after page has successfully loaded
					$('.search-error-files').on("click",function(){
						loading_span.show();
					});
			});
			
			function set_file_permission_tochange(path, recommended) {
				jQuery('#ln_permission_chg_file').val(path);
				jQuery('#ln_recommended_permissions').val(recommended);
				return true;
			}
			/* ]]> */
		</script>
		 <?php
	}
}
