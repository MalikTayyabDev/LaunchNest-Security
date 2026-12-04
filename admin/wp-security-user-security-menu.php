<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

class LN_Security_User_Security_Menu extends LN_Security_Admin_Menu {

	/**
	 * User Security menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_USER_SECURITY_MENU_SLUG;

	/**
	 * Constructor adds menu for User Security
	 */
	public function __construct() {
		parent::__construct(__('User Security', 'launchnest-security'));
	}
	
	/**
	 * Populates $menu_tabs array.
	 *
	 * @return Void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'wp-user_accounts' => array(
				'title' => __('User accounts', 'launchnest-security'),
				'render_callback' => array($this, 'render_wp_user_account'),
			),
			'login-lockout' => array(
				'title' => __('Login lockout', 'launchnest-security'),
				'render_callback' => array($this, 'render_login_lockout'),
			),
			'login-anomaly' => array(
				'title' => __('Login anomaly', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_login_anomaly'),
			),
			'admin-monitor' => array(
				'title' => __('Admin monitor', 'launchnest-security'),
				'render_callback' => array('LN_Admin_UI', 'render_admin_monitor'),
			),
			'force-logout' => array(
				'title' => __('Force logout', 'launchnest-security'),
				'render_callback' => array($this, 'render_force_logout'),
			),
			'logged-in-users' => array(
				'title' => __('Logged in users', 'launchnest-security'),
				'render_callback' => array($this, 'render_logged_in_users'),
			),
			'manual-approval' => array(
				'title' => __('Manual approval', 'launchnest-security'),
				'render_callback' => array($this, 'render_manual_approval'),
				'display_condition_callback' => 'is_super_admin',
			),
			'salt' => array(
				'title' => __('Salt', 'launchnest-security'),
				'render_callback' => array($this, 'render_salt_tab'),
				'display_condition_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin'),
			),
			'http-authentication' => array(
				'title' => __('HTTP authentication', 'launchnest-security'),
				'render_callback' => array($this, 'render_http_authentication'),
			),
			'additional' => array(
				'title' => __('Additional settings', 'launchnest-security'),
				'render_callback' => array($this, 'render_additional'),
			),
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}
	
	/**
	 * Renders the submenu's WP User Account tab
	 *
	 * @return Void
	 */
	protected function render_wp_user_account() {
		global $ln_security, $ln_feature_mgr;

		if (is_multisite()) { // Multi-site: get admin accounts for current site
			$blog_id = get_current_blog_id();
			$user_accounts = $this->get_all_admin_accounts($blog_id);
		} else {
			$user_accounts = $this->get_all_admin_accounts();
		}

		$ln_security->include_template('wp-admin/user-security/user-accounts.php', false, array('ln_feature_mgr' => $ln_feature_mgr, 'user_accounts' => $user_accounts, 'LN_Security_User_Security_Menu' => $this));
	}

	
	/**
	 * This function will retrieve all user accounts which have 'administrator' role and will return html code with results in a table
	 *
	 * @param string $blog_id - the blog we want to get the user account information from
	 *
	 * @return string - the html from the result
	 */
	private function get_all_admin_accounts($blog_id = '') {
		// TODO: Have included the "blog_id" variable for future use for cases where people want to search particular blog (eg, multi-site)
		if ($blog_id) {
			$admin_users = get_users('blog_id='.$blog_id.'&orderby=login&role=administrator');
		} else {
			$admin_users = get_users('orderby=login&role=administrator');
		}
		// now let's put the results in an HTML table
		$account_output = "";
		if (!empty($admin_users)) {
			$account_output .= '<table>';
			$account_output .= '<tr><th>'.esc_html(__('Account login name', 'launchnest-security')).'</th></tr>';
			foreach ($admin_users as $entry) {
				$account_output .= '<tr>';
				if (strtolower($entry->user_login) == 'admin') {
					$account_output .= '<td style="color:red; font-weight: bold;">'.esc_html($entry->user_login).'</td>';
				} else {
					$account_output .= '<td>'.esc_html($entry->user_login).'</td>';
				}
				$user_acct_edit_link = admin_url('user-edit.php?user_id=' . $entry->ID);
				$account_output .= '<td><a href="'.esc_url($user_acct_edit_link).'" target="_blank">'.esc_html(__('Edit user', 'launchnest-security')).'</a></td>';
				$account_output .= '</tr>';
			}
			$account_output .= '</table>';
		}
		return $account_output;
	}

	/**
	 * Login Lockout configuration to set.
	 *
	 * @global LN_Security $ln_security
	 * @global LN_Security_Feature_Item_Manager $ln_feature_mgr
	 *
	 * @return Void
	 */
	protected function render_login_lockout() {
		global $ln_security;

		include_once 'wp-security-list-locked-ip.php'; // For rendering the LN_Security_List_Table in tab1
		$locked_ip_list = new LN_Security_List_Locked_IP(); // For rendering the LN_Security_List_Table in tab1

		$ln_commands = new LN_Security_Commands();

		$user_security_data = $ln_commands->get_user_security_data();

		$ln_security->include_template('wp-admin/user-security/login-lockout.php', false, array('user_security_data' => $user_security_data, 'locked_ip_list' => $locked_ip_list));
	}

	/**
	 * Force logged user to logout after x minutes.
	 *
	 * @global LN_Security                    $ln_security
	 * @global LN_Security_Feature_Item_Manager $ln_feature_mgr
	 * @return void
	 */
	protected function render_force_logout() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();

		$user_security_data = $ln_commands->get_user_security_data();

		$ln_security->include_template('wp-admin/user-security/force-logout.php', false, $user_security_data);
	}

	/**
	 * Logged in users list.
	 *
	 * @global LN_Security $ln_security
	 * @return void
	 */
	protected function render_logged_in_users() {
		global $ln_security;

		include_once 'wp-security-list-logged-in-users.php'; // For rendering the LN_Security_List_Table
		$user_list = new LN_Security_List_Logged_In_Users();

		$ln_security->include_template('wp-admin/user-security/logged-in-users.php', false, array('user_list' => $user_list));
	}

	/**
	 * Renders the submenu's manual approval tab
	 *
	 * @return Void
	 */
	protected function render_manual_approval() {
		global $ln_security, $ln_feature_mgr;

		include_once 'wp-security-list-registered-users.php'; // For rendering the LN_Security_List_Table
		$user_list = new LN_Security_List_Registered_Users();

		$ln_security->include_template('wp-admin/user-security/manual-approval.php', false, array('user_list' => $user_list, 'ln_feature_mgr' => $ln_feature_mgr));
	}

	/**
	 * Renders the submenu's salt tab
	 *
	 * @return Void
	 */
	protected function render_salt_tab() {
		global $ln_security;

		$ln_security->include_template('wp-admin/user-security/salt.php');
	}

	/**
	 * Renders the submenu's http authentication tab.
	 *
	 * @global LN_Security $ln_security
	 *
	 * @return void
	 */
	protected function render_http_authentication() {
		global $ln_security;

		wp_enqueue_script('lnsec-pw-tool-js');

		$ln_security->include_template('wp-admin/user-security/http-authentication.php');
	}

	/**
	 * Shows additional tab and field for the disable application password and saves on submit.
	 *
	 * @global LN_Security $ln_security
	 * @global LN_Security_Feature_Item_Manager $ln_feature_mgr
	 * @return void
	 */
	protected function render_additional() {
		global $ln_security, $ln_feature_mgr;

		$ln_security->include_template('wp-admin/user-security/additional.php', false, array('ln_feature_mgr' => $ln_feature_mgr));
	}
}
