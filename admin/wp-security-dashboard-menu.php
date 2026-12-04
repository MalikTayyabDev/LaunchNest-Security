<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

class LN_Security_Dashboard_Menu extends LN_Security_Admin_Menu {
	
	/**
	 * Dashboard menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_MAIN_MENU_SLUG;

	/**
	 * Constructor adds menu for Dashboard
	 */
	public function __construct() {
		parent::__construct(__('Dashboard', 'launchnest-security'));
	}

	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'dashboard' => array(
				'title' => __('Dashboard', 'launchnest-security'),
				'render_callback' => array($this, 'render_dashboard'),
			),
			'locked-ip' => array(
				'title' => __('Locked IP addresses', 'launchnest-security'),
				'render_callback' => array($this, 'render_locked_ip'),
			),
			'permanent-block' => array(
				'title' => __('Permanent block list', 'launchnest-security'),
				'render_callback' => array($this, 'render_permanent_block'),
			),
			'audit-logs' => array(
				'title' => __('Audit logs', 'launchnest-security'),
				'render_callback' => array($this, 'render_audit_logs'),
			),
			'debug-logs' => array(
				'title' => __('Debugging', 'launchnest-security'),
				'render_callback' => array($this, 'render_debug_logs'),
			),
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}

	/**
	 * Renders the submenu's dashboard tab
	 *
	 * @return Void
	 */
	protected function render_dashboard() {
		global $ln_feature_mgr;

		if (!$ln_feature_mgr || !is_object($ln_feature_mgr)) {
			$feature_mgr_file = LN_SECURITY_PATH . '/classes/grade-system/wp-security-feature-item-manager.php';
			if (file_exists($feature_mgr_file)) {
				include_once $feature_mgr_file;
				if (class_exists('LN_Security_Feature_Item_Manager')) {
					$ln_feature_mgr = new LN_Security_Feature_Item_Manager();
					$ln_feature_mgr->check_feature_status_and_recalculate_points();
				}
			}
		}

		$score = 0;
		$achievable = 0;
		$categories = array();
		$manual_gaps = array();
		if ($ln_feature_mgr && is_object($ln_feature_mgr)) {
			// Always refresh so presets / toggles reflect immediately on Dashboard.
			if (method_exists($ln_feature_mgr, 'check_feature_status_and_recalculate_points')) {
				$ln_feature_mgr->check_feature_status_and_recalculate_points();
			}
			$score = (int) $ln_feature_mgr->get_total_site_points();
			$achievable = (int) $ln_feature_mgr->get_total_achievable_points();
			$categories = $ln_feature_mgr->get_feature_category_points_breakdown();

			// High-impact manual items presets cannot auto-complete.
			$admin_item = $ln_feature_mgr->get_feature_item_by_id('user-accounts-change-admin-user');
			if ($admin_item && !$admin_item->is_active()) {
				$manual_gaps[] = array(
					'label' => __('Rename the default “admin” username', 'launchnest-security'),
					'url' => admin_url('admin.php?page=' . LNSEC_USER_SECURITY_MENU_SLUG . '&tab=wp-username'),
					'points' => (int) $admin_item->item_points,
				);
			}
			$prefix_item = $ln_feature_mgr->get_feature_item_by_id('db-security-db-prefix');
			if ($prefix_item && !$prefix_item->is_active()) {
				$manual_gaps[] = array(
					'label' => __('Change the default database table prefix', 'launchnest-security'),
					'url' => admin_url('admin.php?page=' . LNSEC_DB_SEC_MENU_SLUG),
					'points' => (int) $prefix_item->item_points,
				);
			}
			$perm_item = $ln_feature_mgr->get_feature_item_by_id('filesystem-file-permissions');
			if ($perm_item && !$perm_item->is_active()) {
				$manual_gaps[] = array(
					'label' => __('Harden file/folder permissions', 'launchnest-security'),
					'url' => admin_url('admin.php?page=' . LNSEC_FILESYSTEM_MENU_SLUG),
					'points' => (int) $perm_item->item_points,
				);
			}
		}

		$cve_on = class_exists('LN_CVE_Patch_Pack') ? !empty(LN_CVE_Patch_Pack::get_settings()['enabled']) : false;
		$safe_mode_active = class_exists('LN_Safe_Mode') ? LN_Safe_Mode::is_active() : false;
		$alerts = class_exists('LN_Security_Alerts') ? LN_Security_Alerts::get_alerts() : array();
		$active_preset = class_exists('LN_Security_Presets') ? LN_Security_Presets::active() : '';
		$malware_scan = class_exists('LN_Malware_Scanner') ? LN_Malware_Scanner::get_last_scan() : array();
		$db_scan = class_exists('LN_Database_Scanner') ? LN_Database_Scanner::get_last_scan() : array();
		$supply_scan = class_exists('LN_Supply_Chain') ? LN_Supply_Chain::get_last_scan() : array();
		$scheduler = class_exists('LN_Scheduler') ? LN_Scheduler::get_settings() : array();
		$daily_summary = array();
		if (!empty($scheduler['last_summary'])) {
			$decoded = json_decode($scheduler['last_summary'], true);
			if (is_array($decoded)) {
				$daily_summary = $decoded;
			}
		}

		include LN_SECURITY_PATH . '/templates/wp-admin/launch-nest/dashboard-hub.php';
	}

	/**
	 * Renders the submenu's locked IP addresses tab
	 *
	 * @return Void
	 */
	protected function render_locked_ip() {
		global $ln_security;
		include_once 'wp-security-list-locked-ip.php';
		$locked_ip_list = new LN_Security_List_Locked_IP();
		$tab = isset($_REQUEST["tab"]) ? sanitize_text_field(wp_unslash($_REQUEST["tab"])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce for tabs.
		$page = isset($_REQUEST['page']) ? sanitize_text_field(wp_unslash($_REQUEST['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce for page.

		$ln_security->include_template('wp-admin/dashboard/locked-ip.php', false, array('locked_ip_list' => $locked_ip_list, 'page' => $page, 'tab' => $tab));
	}

	/**
	 * Renders the submenu's permanent block tab
	 *
	 * @return Void
	 */
	protected function render_permanent_block() {
		global $ln_security;
		include_once 'wp-security-list-permanent-blocked-ip.php'; // For rendering the LN_Security_List_Table
		$blocked_ip_list = new LN_Security_List_Blocked_IP(); // For rendering the LN_Security_List_Table
		$tab = isset($_REQUEST["tab"]) ? sanitize_text_field(wp_unslash($_REQUEST["tab"])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce for tab.
		$page = isset($_REQUEST['page']) ? sanitize_text_field(wp_unslash($_REQUEST['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce for page.

		$ln_security->include_template('wp-admin/dashboard/permanent-block.php', false, array('blocked_ip_list' => $blocked_ip_list, 'page' => $page, 'tab' => $tab));
	}

	/**
	 * Renders the submenu's audit logs tab
	 *
	 * @return void
	 */
	protected function render_audit_logs() {
		global $ln_security;

		// Needed for rendering the audit log table
		include_once 'wp-security-list-audit.php';
		$data = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- PCP warning. Processing form data without nonce verification. No nonce.
		if (isset($_GET['event-filter'])) $data['event-filter'] = sanitize_text_field(wp_unslash($_GET['event-filter'])); // Failed logins and logins only to show as audit log
		$audit_log_list = new LN_Security_List_Audit_Log($data);
		$tab = isset($_REQUEST["tab"]) ? sanitize_text_field(wp_unslash($_REQUEST["tab"])) : '';
		$page = isset($_REQUEST['page']) ? sanitize_text_field(wp_unslash($_REQUEST['page'])) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended -- PCP warning. Processing form data without nonce verification. No nonce.

		$ln_security->include_template('wp-admin/dashboard/audit-logs.php', false, array('audit_log_list' => $audit_log_list, 'page' => $page, 'tab' => $tab));
	}

	/**
	 * Renders the submenu's debug logs tab
	 *
	 * @return void
	 */
	protected function render_debug_logs() {
		// Needed for rendering the debug log table
		include_once 'wp-security-list-debug.php';
		$debug_log_list = new LN_Security_List_Debug_Log();
		global $ln_security;
		$ln_security->include_template('wp-admin/dashboard/debug-logs.php', false, array('debug_log_list' => $debug_log_list));
	}

	/**
	 * Renders the submenu's premium-upgrade tab body.
	 *
	 * @return Void
	 */
	protected function render_premium_upgrade_tab() {
		global $ln_security;
		$enqueue_version = (defined('WP_DEBUG') && WP_DEBUG) ? LN_SECURITY_VERSION.'.'.time() : LN_SECURITY_VERSION;
		wp_enqueue_style('lnsec-admin-premium-upgrade-css', LN_SECURITY_URL.'/css/wp-security-premium-upgrade.css', array(), $enqueue_version);

		echo '<div class="postbox wpo-tab-postbox">';

		$ln_security->include_template('wp-admin/dashboard/may-also-like.php');

		echo '</div><!-- END .postbox -->';
	}

	/**
	 * Function to customize the layout of the WordPress dashboard.
	 * Organizes meta-boxes into different containers based on screen columns.
	 */
	private function wp_dashboard() {
		$screen = get_current_screen();
		$columns = absint($screen->get_columns());
		$columns_css = '';
		if ($columns) {
			$columns_css = " columns-$columns";
		}

		?>
		<div id="dashboard-widgets" class="metabox-holder<?php echo esc_attr($columns_css); ?>">
			<div id="postbox-container-1" class="postbox-container">
			<?php do_meta_boxes($screen->id, 'normal', ''); ?>
			</div>
			<div id="postbox-container-2" class="postbox-container">
			<?php do_meta_boxes($screen->id, 'side', ''); ?>
			</div>
			<div id="postbox-container-3" class="postbox-container">
			<?php do_meta_boxes($screen->id, 'column3', ''); ?>
			</div>
			<div id="postbox-container-4" class="postbox-container">
			<?php do_meta_boxes($screen->id, 'column4', ''); ?>
			</div>
		</div>

		<?php
		wp_nonce_field('closedpostboxes', 'closedpostboxesnonce', false);
		wp_nonce_field('meta-box-order', 'meta-box-order-nonce', false);
	}

	private function wp_dashboard_setup() {
		global $ln_security, $wp_registered_widgets, $wp_registered_widget_controls, $wp_dashboard_control_callbacks;
		$wp_dashboard_control_callbacks = array();
		get_current_screen();

		// Add widgets
		wp_add_dashboard_widget('security_strength_meter', __('Security strength meter', 'launchnest-security'), array($this, 'widget_security_strength_meter'));
		wp_add_dashboard_widget('security_points_breakdown', __('Security points breakdown', 'launchnest-security'), array($this, 'widget_security_points_breakdown'));
		wp_add_dashboard_widget('spread_the_word', __('Spread the word', 'launchnest-security'), array($this, 'widget_spread_the_word'));
		wp_add_dashboard_widget('know_developers', __('Get to know the developers', 'launchnest-security'), array($this, 'widget_know_developers'));
		wp_add_dashboard_widget('critical_feature_status', __('Critical feature status', 'launchnest-security'), array($this, 'widget_critical_feature_status'));
		wp_add_dashboard_widget('last_5_logins', __('Last 5 login summary', 'launchnest-security'), array($this, 'widget_last_5_logins'));
		wp_add_dashboard_widget('top_5_failed_logins', __('Failed login summary', 'launchnest-security'), array($this, 'widget_top_5_failed_logins'));
		wp_add_dashboard_widget('maintenance_mode_status', __('Maintenance mode status', 'launchnest-security'), array($this, 'widget_maintenance_mode_status'));
		if ('1' == $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention')
			|| '1' == $ln_security->configs->get_value('ln_enable_rename_login_page')
		) {
			wp_add_dashboard_widget('brute_force', __('Brute force prevention login page', 'launchnest-security'), array($this, 'widget_brute_force'));
		}
		wp_add_dashboard_widget('logged_in_users', __('Logged in users', 'launchnest-security'), array($this, 'widget_logged_in_users'));
		wp_add_dashboard_widget('locked_ip_addresses', __('Locked IP addresses', 'launchnest-security'), array($this, 'widget_locked_ip_addresses'));

		do_action('ln_dashboard_setup');
		$dashboard_widgets = apply_filters('ln_dashboard_widgets', array());

		foreach ($dashboard_widgets as $widget_id) {
			$name = empty($wp_registered_widgets[$widget_id]['all_link']) ? $wp_registered_widgets[$widget_id]['name'] : $wp_registered_widgets[$widget_id]['name'] . " <a href='{$wp_registered_widgets[$widget_id]['all_link']}' class='edit-box open-box'>" . __('View all', 'launchnest-security') . '</a>';
			wp_add_dashboard_widget($widget_id, $name, $wp_registered_widgets[$widget_id]['callback'], $wp_registered_widget_controls[$widget_id]['callback']);
		}
	}

	public function widget_security_strength_meter() {
		global $ln_feature_mgr;
		$total_site_security_points = $ln_feature_mgr->get_total_site_points();
		$total_security_points_achievable = $ln_feature_mgr->get_total_achievable_points();
		?>
		<script type='text/javascript'>
			var total_security_points_achievable = <?php echo (int) $total_security_points_achievable; ?>;
			var section = total_security_points_achievable / 8;

			var config = {
				type: 'gauge',
				data: {
					datasets: [{
						value: <?php echo esc_js($total_site_security_points); ?>,
						minValue: 0,
						data: [section, section * 2, section * 3, section * 4, section * 5, section * 6, total_security_points_achievable],
						backgroundColor: ['#26ddfd', '#26ddfd', '#00b0ea', '#00b0ea', '#2680ca', '#2680ca', '#563c82'],
						borderWidth: 2.5
					}]
				},
				options: {
					cutoutPercentage: 75,
					layout: {
						padding: {
							bottom: 20
						}
					},
					needle: {
						radiusPercentage: 5,
						widthPercentage: 6,
						lengthPercentage: 80,
						color: '#3e3e3e'
					},
					valueLabel: {
						display: false
					}
				}
			};

			window.onload = function() {
				var ctx = document.getElementById('chart').getContext('2d');
				window.myGauge = new Chart(ctx, config);
			};
		</script>

		<div id="canvas-holder">
			<canvas id="chart"></canvas>
		</div>

		<h2 id="website-strength-text"><?php echo esc_html__('Website strength:', 'launchnest-security') . ' ' . '<strong>' . esc_html($total_site_security_points) . '</strong>'; ?></h2>

		<div id='security_strength_chart_div'></div>
		<div class="ln_dashboard_widget_footer">
			<?php
			echo esc_html__('Total Achievable Points:', 'launchnest-security') . ' ' . '<strong>' . esc_html($total_security_points_achievable) . '</strong><br />';
			echo esc_html__('Current Score of Your Site:', 'launchnest-security') . ' ' . '<strong>' . esc_html($total_site_security_points) . '</strong>';
			?>
		</div>
		<?php
	}

	/**
	 * Display the security points breakdown widget in the WordPress dashboard.
	 *
	 * This method retrieves the security points breakdown for each feature category and includes
	 * the corresponding template to render the widget on the WordPress dashboard.
	 *
	 * @return void
	 */
	public function widget_security_points_breakdown() {
		global $ln_feature_mgr, $ln_security;
		$categories = $ln_feature_mgr->get_feature_category_points_breakdown();

		$ln_security->include_template('wp-admin/dashboard/partials/widget-points-breakdown.php', false, array('categories' => $categories));
	}

	public function widget_spread_the_word() {
		?>
		<p>
			<?php esc_html_e('We are working hard to make your WordPress site more secure.', 'launchnest-security'); ?>
			<?php esc_html_e('Please support us, here is how:', 'launchnest-security'); ?>
		</p>
		<p><a href="https://x.com/LaunchNestWP" target="_blank"><?php esc_html_e('Follow us on', 'launchnest-security');?> X</a>
		</p>
		<p>
			<a href="https://x.com/intent/tweet?url=https://github.com/MalikTayyabDev/LaunchNest-Security&text=I%20use%20LaunchNest%20Security%20to%20protect%20WordPress."
			target="_blank" class="aio_tweet_link"><?php esc_html_e('Post to X', 'launchnest-security');?></a>
		</p>
		<p>
			<a href="http://wordpress.org/support/view/plugin-reviews/launchnest-security/"
			target="_blank" class="aio_rate_us_link"><?php esc_html_e('Give us a good rating', 'launchnest-security');?></a>
		</p>
		<?php
	}

	public function widget_know_developers() {
		?>
		<p><?php esc_html_e('Wanna know more about the developers behind this plugin?', 'launchnest-security');?></p>
		<p><a href="https://github.com/MalikTayyabDev/LaunchNest-Security" target="_blank" rel="noopener noreferrer">LaunchNest</a></p>
		<?php
	}

	/**
	 * This outputs the critical feature status widget
	 *
	 * @return void
	 */
	public function widget_critical_feature_status() {
		global $ln_feature_mgr;

		$critical_features = LN_Security_Feature_Item_Manager::get_critical_features();

		esc_html_e('Below is the current status of the critical features that you should activate on your site to achieve a minimum level of recommended security', 'launchnest-security');
		echo '<div class="ln_features_grid">';
		foreach ($critical_features as $key => $feature) {
			$feature_item = $ln_feature_mgr->get_feature_item_by_id($key);

			if (!$feature_item) continue;

			echo '<a href="admin.php?page=' . esc_attr($feature['url']) . '" class="ln_critical_feature_link">';
			echo '<div class="ln_critical_feature_status_container">';
			echo '<div class="ln_critical_feature_status_name">' . esc_html($feature['name']) . '</div>';
			echo '<div class="ln_feature_status_circle">';
			if ($feature_item->is_active()) {
				echo '<div class="ln_feature_status_circle_on"></div>';
			} else {
				echo '<div class="ln_feature_status_circle_off"></div>';
			}
			echo '</div>';
			echo '</div>';
			echo '</a>';
		}
		echo "</div>";
	}

	/**
	 * Gets last x days failed login details
	 *
	 * @global $wpdb
	 * @param int $days Number of days
	 *
	 * @return array
	 */
	public static function get_failed_login_data_lastx_days($days) {
		global $wpdb;
		$days_before_time = strtotime('-'.$days.' days', time());
		$audit_log_table = LNSEC_TBL_AUDIT_LOG;
		if (is_super_admin()) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$failed_login_data_lastx_days = $wpdb->get_results($wpdb->prepare("SELECT id,created FROM $audit_log_table WHERE event_type = %s and created > %d", array('failed_login', $days_before_time)), ARRAY_A);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$failed_login_data_lastx_days = $wpdb->get_results($wpdb->prepare("SELECT id,created FROM $audit_log_table WHERE event_type = %s and created > %d and site_id = %d", array('failed_login', $days_before_time, get_current_blog_id())), ARRAY_A);
		}
		return $failed_login_data_lastx_days;
	}
	
	/**
	 * Gets top 5 failed login details by IP
	 *
	 * @global $wpdb
	 *
	 * @return array
	 */
	public static function get_failed_login_by_ip_data() {
		global $wpdb;
		$audit_log_table = LNSEC_TBL_AUDIT_LOG;
		if (is_super_admin()) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$failed_login_by_ip_data = $wpdb->get_results($wpdb->prepare("SELECT ip, count(id) as total FROM $audit_log_table WHERE event_type = %s GROUP BY ip ORDER BY total DESC LIMIT 5", array('failed_login')), ARRAY_A);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$failed_login_by_ip_data = $wpdb->get_results($wpdb->prepare("SELECT ip, count(id) as total FROM $audit_log_table WHERE event_type = %s and site_id = %d GROUP BY ip ORDER BY total DESC LIMIT 5", array('failed_login', get_current_blog_id())), ARRAY_A);
		}
		return $failed_login_by_ip_data;
	}
	
	/**
	 * Gets top 5 failed login details by username
	 *
	 * @global $wpdb
	 *
	 * @return array
	 */
	public static function get_failed_login_summary_data() {
		global $wpdb;
		$audit_log_table = LNSEC_TBL_AUDIT_LOG;
		if (is_super_admin()) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$failed_login_summary_data = $wpdb->get_results($wpdb->prepare("SELECT username, count(id) as total FROM $audit_log_table WHERE event_type = %s GROUP BY username ORDER BY total DESC LIMIT 5", array('failed_login')), ARRAY_A);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$failed_login_summary_data = $wpdb->get_results($wpdb->prepare("SELECT username, count(id) as total FROM $audit_log_table WHERE event_type = %s and site_id = %d GROUP BY username ORDER BY total DESC LIMIT 5", array('failed_login', get_current_blog_id())), ARRAY_A);
		}
		return $failed_login_summary_data;
	}
	
	/**
	 * This outputs the Top failed logins dashboard widget
	 *
	 * @return void
	 */
	public function widget_top_5_failed_logins() {
		//Get the last 7 days failed login records
		$last_days = 7;
		$failed_login_data_lastx_days = self::get_failed_login_data_lastx_days($last_days);
		if (!empty($failed_login_data_lastx_days)) {
			$chart_data = array();
			$chart_data['columns'] = array(
				__('Date', 'launchnest-security'),
				__('Failed logins', 'launchnest-security'),
			);
			$chart_data['data'] = $failed_login_data_lastx_days;
			$chart_data['last_days'] = $last_days;
			$chart_data['id'] = 'failed_logins_last_'.$last_days.'days';
			$this->dashboard_widget_chart($chart_data, 'bar');
		}
		
		$failed_login_by_ip_data = self::get_failed_login_by_ip_data();
		if (!empty($failed_login_by_ip_data)) {
			$failed_login_by_ip_summary_table_data = array();
			$failed_login_by_ip_summary_table_data['title'] = __('Top failed logins by IP', 'launchnest-security');
			$failed_login_by_ip_summary_table_data['columns'] = array(
				__('IP', 'launchnest-security'),
				__('Total', 'launchnest-security'),
			);
			foreach ($failed_login_by_ip_data as $entry) {
				$failed_login_by_ip_summary_table_data['data'][] = array($entry['ip'], $entry['total']);
			}
			// Filter for premium modules to show the country code.
			$failed_login_by_ip_summary_table_data = apply_filters('ln_failed_login_by_ip_summary', $failed_login_by_ip_summary_table_data, $failed_login_by_ip_data);
			$this->dashboard_widget($failed_login_by_ip_summary_table_data);
		}
		
		$failed_login_summary_data = self::get_failed_login_summary_data();
		if (empty($failed_login_summary_data)) {
			echo '<p>' . esc_html__('There were no failed logins in the last 7 days.', 'launchnest-security') . '</p>';
		} else {
			$failed_login_summary_table_data = array();
			$failed_login_summary_table_data['title'] = __('Top failed logins by username:', 'launchnest-security');
			$failed_login_summary_table_data['columns'] = array(
				__('Username', 'launchnest-security'),
				__('Total', 'launchnest-security'),
			);
			foreach ($failed_login_summary_data as $entry) {
				$failed_login_summary_table_data['data'][] = array($entry['username'], $entry['total']);
			}
			$failed_login_summary_table_data = apply_filters('ln_failed_login_byusername_summary', $failed_login_summary_table_data, $failed_login_summary_data);
			$this->dashboard_widget($failed_login_summary_table_data);
			
			// View all failed login logs
			echo '<p><a class="button" href="' . esc_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&tab=audit-logs&event-filter=failed_login') . '">' . esc_html__('View all', 'launchnest-security') . '</a></p>';
		}
		echo '<div class="aio_clear_float"></div>';
	}
	
	/**
	 * Gets last x days login details
	 *
	 * @global $wpdb
	 * @param int $days Number of days
	 *
	 * @return array
	 */
	public static function get_login_data_lastx_days($days) {
		global $wpdb;
		$days_before_time = strtotime('-'.$days.' days', time());
		$audit_log_table = LNSEC_TBL_AUDIT_LOG;
		if (is_super_admin()) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$login_data_lastx_days = $wpdb->get_results($wpdb->prepare("SELECT id,created FROM $audit_log_table WHERE event_type = %s and created > %d", array('successful_login', $days_before_time)), ARRAY_A);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$login_data_lastx_days = $wpdb->get_results($wpdb->prepare("SELECT id,created FROM $audit_log_table WHERE event_type = %s and created > %d and site_id = %d", array('successful_login', $days_before_time, get_current_blog_id())), ARRAY_A);
		}
		return $login_data_lastx_days;
	}
	
	/**
	 * Gets last 5 login record details
	 *
	 * @global $wpdb
	 * @param int $records Number of records
	 *
	 * @return array
	 */
	public static function get_login_lastx_records($records) {
		global $wpdb;
		$audit_log_table = LNSEC_TBL_AUDIT_LOG;
		if (is_super_admin()) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$login_lastx_records = $wpdb->get_results($wpdb->prepare("SELECT * FROM $audit_log_table WHERE event_type = %s ORDER BY created DESC LIMIT %d", array('successful_login', $records)), ARRAY_A);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $audit_log_table is a plugin-defined constant
			$login_lastx_records = $wpdb->get_results($wpdb->prepare("SELECT * FROM $audit_log_table WHERE event_type = %s and site_id = %d ORDER BY created DESC LIMIT %d", array('successful_login', get_current_blog_id(), $records)), ARRAY_A);
		}
		return $login_lastx_records;
	}
	
	/**
	 * This outputs the latest logins dashboard widget
	 *
	 * @return void
	 */
	public function widget_last_5_logins() {
		$last_days = 7;
		$login_data_lastx_days = self::get_login_data_lastx_days($last_days); // Get the last x days login records
		if (!empty($login_data_lastx_days)) {
			$chart_data = array();
			$chart_data['columns'] = array(__('Date', 'launchnest-security'), __('Logins', 'launchnest-security'));
			$chart_data['data'] = $login_data_lastx_days;
			$chart_data['last_days'] = $last_days;
			$chart_data['id'] = 'logins_last_'.$last_days.'days';
			$this->dashboard_widget_chart($chart_data, 'bar');
		}
		
		$records = 5;
		$login_lastx_records = self::get_login_lastx_records($records); //Get the last 5 login records
		if (null == $login_lastx_records) {
			echo '<p>' . esc_html__('No data found.', 'launchnest-security') . '</p>';
		} else {
			$login_summary_table_data = array();
			$login_summary_table_data['columns'] = array(__('User', 'launchnest-security'), __('Date', 'launchnest-security'), 'IP');
			foreach ($login_lastx_records as $entry) {
				$login_summary_table_data['data'][] = array($entry['username'], gmdate('Y-m-d H:i:s', $entry['created']), $entry['ip']);
			}
			$login_summary_table_data = apply_filters('ln_last5_logins_summary', $login_summary_table_data, $login_lastx_records);
			$this->dashboard_widget($login_summary_table_data);
			
			// View all login logs
			echo '<p><a class="button" href="' . esc_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&tab=audit-logs&event-filter=successful_login') . '">' . esc_html__('View all', 'launchnest-security') . '</a></p>';
		}

		echo '<div class="aio_clear_float"></div>';
	}

	public function widget_maintenance_mode_status() {
		global $ln_security;
		?>
		<p id="lnsec-dashboard-maintenance-mode-status-message">
			<?php
			if ('1' == $ln_security->configs->get_value('ln_site_lockout')) {
				echo esc_html__('Maintenance mode is currently enabled.', 'launchnest-security') . ' ' . esc_html__('Remember to disable it when you are done.', 'launchnest-security');
			} else {
				echo esc_html__('Maintenance mode is currently disabled.', 'launchnest-security');
			}
			?>
		</p>

		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Enable maintenance mode', 'launchnest-security'); ?>:</th>
				<td>
					<div id="lnsec-dashboard-maintenance-mode-switch-container" class="ln_switch_container">
						<?php LN_Security_Utility_UI::setting_checkbox('', 'ln_site_lockout', '1' == $ln_security->configs->get_value('ln_site_lockout')); ?>
					</div>
				</td>
			</tr>
		</table>
		<?php
		echo '<a href="admin.php?page=' . esc_attr(LNSEC_TOOLS_MENU_SLUG) . '&tab=visitor-lockout">' . esc_html__('Configure', 'launchnest-security') . '</a>';
	}

	public function widget_brute_force() {
		global $ln_security;
		if ($ln_security->configs->get_value('ln_enable_brute_force_attack_prevention') == '1') {
			$brute_force_feature_secret_word = $ln_security->configs->get_value('ln_brute_force_secret_word');
			echo '<div class="aio_yellow_box">';
			echo '<p>';
			printf(
				/* translators: 1: opening link tag 2: closing link tag  */
				esc_html__('The %1$sCookie-based brute force feature%2$s is currently active.', 'launchnest-security'),
				'<a href="admin.php?page='.esc_attr(LNSEC_BRUTE_FORCE_MENU_SLUG).'&tab=cookie-based-brute-force-prevention" target="_blank">',
				'</a>'
			);
			echo '</p>';
			echo '<p>' . esc_html__('Your new WordPress login URL is now:', 'launchnest-security') . '</p>';
			echo '<p><strong>' . esc_url(LNSEC_WP_URL) . '/?' . esc_html($brute_force_feature_secret_word) . '=1</strong></p>';
			echo '</div>'; //yellow box div
			echo '<div class="aio_clear_float"></div>';
		}// End if statement for Cookie Based Brute Prevention box

		// Insert Rename Login Page feature box if this feature is active
		if ($ln_security->configs->get_value('ln_enable_rename_login_page') == '1') {
			if (get_option('permalink_structure')) {
				 $home_url = trailingslashit(home_url());
			} else {
				$home_url = trailingslashit(home_url()) . '?';
			}

			echo '<div class="aio_yellow_box">';
			echo '<p>';
			printf(
				/* translators: 1: opening link tag 2: closing link tag  */
				esc_html__('The %1$sRename login page feature%2$s is currently active.', 'launchnest-security'),
				'<a href="admin.php?page='.esc_attr(LNSEC_BRUTE_FORCE_MENU_SLUG).'&tab=rename-login" target="_blank">',
				'</a>'
			);
			echo '</p>';
			echo '<p>' . esc_html__('Your new WordPress login URL is now:', 'launchnest-security') . '</p>';
			echo '<p><strong>' . esc_url($home_url) . esc_html($ln_security->configs->get_value('ln_login_page_slug')) . '</strong></p>';
			echo '</div>'; //yellow box div
			echo '<div class="aio_clear_float"></div>';
		} // End if statement for Rename Login box
	}

	/**
	 * This outputs the logged in users dashboard widget
	 *
	 * @return void
	 */
	public function widget_logged_in_users() {
		// default display messages
		$multiple_users_info_msg = esc_html__('Number of users currently logged into your site (including you) is:', 'launchnest-security');
		$single_user_info_msg = esc_html__('There are no other users currently logged in.', 'launchnest-security');

		if (is_multisite()) {
			$current_blog_id = get_current_blog_id();
			$is_main = is_main_site($current_blog_id);

			if (empty($is_main)) {
				// Subsite - only get logged in users for this blog_id
				$logged_in_users = LN_Security_User_Login::get_logged_in_users(false);
			} else {
				// Main site - get sitewide users
				$logged_in_users = LN_Security_User_Login::get_logged_in_users();

				// If viewing LaunchNest from multisite main network dashboard, then display a different message
				$multiple_users_info_msg = __('Number of users currently logged in site-wide (including you) is:', 'launchnest-security');
				$single_user_info_msg = __('There are no other site-wide users currently logged in.', 'launchnest-security');
			}
		} else {
			$logged_in_users = LN_Security_User_Login::get_logged_in_users();
		}

		if (empty($logged_in_users)) {
			$num_users = 0;
		} else {
			$num_users = count($logged_in_users);
		}
		if ($num_users > 1) {
			echo '<div class="aio_red_box"><p>' . esc_html($multiple_users_info_msg) . ' <strong>' . esc_html($num_users) . '</strong></p>';
			echo '<p>';
			printf(
				/* translators: 1: Opening link tag 2: closing link tag  */
				esc_html__('Go to the %1$sLogged in users%2$s menu to see more details', 'launchnest-security'),
				'<a href="admin.php?page='.esc_attr(LNSEC_USER_SECURITY_MENU_SLUG).'&tab=logged-in-users">',
				'</a>',
			);
			echo '</p></div>';
		} else {
			echo '<div class="aio_green_box"><p>' . esc_html($single_user_info_msg) . '</p></div>';
		}
	}

	public function widget_locked_ip_addresses() {
		
		$locked_ips = LN_Security_Utility::get_locked_ips();
		if (false === $locked_ips) {
			echo '<div class="aio_green_box"><p>' . esc_html__('There are no IP addresses currently locked out.', 'launchnest-security') . '</p></div>';
		} else {
			$num_ips = count($locked_ips);
			echo '<div class="aio_red_box"><p>' . esc_html__('Number of temporarily locked out IP addresses:', 'launchnest-security') . ' ' . ' <strong>' . esc_html($num_ips) . '</strong></p>';
			echo '<p>';
			printf(
				/* translators: 1: opening link tag 2: closing link tag */
				esc_html__('Go to the %1$sLocked IP addresses%2$s menu to see more details', 'launchnest-security'),
				'<a href="admin.php?page=' . esc_attr(LNSEC_MAIN_MENU_SLUG) . '&tab=locked-ip">',
				'</a>'
			);
			
			echo '</p></div>';
		}
	}

	/**
	 * This function creates summary for dashboard widget in table format
	 *
	 * @param array $widget_data title, column names and row data
	 *
	 * @return void
	 */
	private function dashboard_widget($widget_data) {
		global $ln_security;
		$ln_security->include_template('wp-admin/dashboard/widget-summary.php', false, array('widget_data' => $widget_data));
	}
	
	/**
	 * This function creates chart for dashboard widget
	 *
	 * @param array  $chart_data column names, chart data, last_days and id
	 * @param string $type       bar chart
	 *
	 * @return void
	 */
	private function dashboard_widget_chart($chart_data, $type = 'bar') {
		global $ln_security;
		$ln_security->include_template('wp-admin/dashboard/widget-'.$type.'-chart.php', false, array('chart_data' => $chart_data));
	}
}
