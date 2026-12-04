<?php

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

if (!class_exists('LN_Security')) {

	class LN_Security {

		public $version = '1.7.6';

		public $db_version = '2.1.5';

		public $firewall_version = '1.0.10';

		public $htaccess_version = '1.0.0';

		public $plugin_url;

		public $plugin_path;

		public $configs;

		/**
		 * Notice class object.
		 *
		 * @var object instance of LN_Security_Notices
		 */
		public $notices;

		public $admin_init;

		public $debug_logger;

		public $cron_handler;

		public $user_login_obj;

		public $user_registration_obj;

		public $captcha_obj;

		public $cleanup_obj;

		public $sender_obj;

		public $debug_obj;

		/**
		 * Whether the page is admin dashboard page.
		 *
		 * @var boolean
		 */
		public $is_admin_dashboard_page;

		/**
		 * Whether the page is admin plugin page.
		 *
		 * @var boolean
		 */
		public $is_plugin_admin_page;

		/**
		 * Whether the page is admin LaunchNest page.
		 *
		 * @var boolean
		 */
		public $is_ln_admin_page;

		/**
		 * Whether we are currently on the `CAPTCHA settings` tab.
		 *
		 * @var boolean
		 */
		public $is_ln_captcha_settings_tab;

		/**
		 * Defines constants, loads configs, includes required files and adds actions.
		 *
		 * @return Void
		 */
		public function __construct() {
			// Add management permission filter early before any of the includes try to use it
			add_filter('ln_management_permission', array($this, 'ln_management_permission'), 10, 2);

			$this->define_constants();
			$this->load_configs();
			$this->includes();
			$this->loader_operations();

			add_action('init', array($this, 'wp_security_plugin_init'), 0);
			add_action('wp_loaded', array($this, 'ln_wp_loaded_handler'));

			$add_update_action_prefixes = array(
				'add_option_',
				'update_option_',
			);
			foreach ($add_update_action_prefixes as $add_update_action_prefix) {
				add_action($add_update_action_prefix . '_updraft_interval_database', array($this, 'udp_schedule_db_option_add_update_action_handler'), 10, 2);
			}

			if ('1' == $this->configs->get_site_value('ln_enable_salt_postfix')) {
				add_filter('salt', array($this, 'salt'), 10, 2);
			}
		}

		/**
		 * Return the URL for the plugin directory
		 *
		 * @return String
		 */
		public function plugin_url() {
			if ($this->plugin_url) return $this->plugin_url;
			return $this->plugin_url = plugins_url('', __FILE__);
		}

		public function plugin_path() {
			if ($this->plugin_path) return $this->plugin_path;
			return $this->plugin_path = untrailingslashit(plugin_dir_path(__FILE__));
		}

		public function load_configs() {
			include_once(LN_SECURITY_PATH.'/classes/wp-security-config.php');
			$this->configs = LN_Security_Config::get_instance();
		}

		public function define_constants() {
			define('LN_SECURITY_VERSION', $this->version);
			define('LN_SECURITY_DB_VERSION', $this->db_version);
			define('LN_SECURITY_FIREWALL_VERSION', $this->firewall_version);
			define('LN_SECURITY_PLUGIN_SLUG', plugin_basename(__FILE__));
			define('LN_SECURITY_HTACCESS_VERSION', $this->htaccess_version);
			define('LNSEC_WP_HOME_URL', home_url());
			define('LNSEC_WP_SITE_URL', site_url());
			define('LNSEC_WP_URL', LNSEC_WP_SITE_URL); // for backwards compatibility
			define('LN_SECURITY_URL', $this->plugin_url());
			define('LN_SECURITY_PATH', $this->plugin_path());
			define('LN_SECURITY_BACKUPS_DIR_NAME', 'ln_backups');
			define('LN_SECURITY_BACKUPS_PATH', LN_SECURITY_PATH.'/backups');
			define('LN_SECURITY_LIB_PATH', LN_SECURITY_PATH.'/lib');
			if (!defined('LNSEC_MANAGEMENT_PERMISSION')) { // This will allow the user to define custom capability for this constant in wp-config file
				define('LNSEC_MANAGEMENT_PERMISSION', 'manage_options');
			}
			define('LNSEC_MENU_SLUG_PREFIX', 'lnsec');
			define('LNSEC_MAIN_MENU_SLUG', 'lnsec');
			define('LNSEC_SETTINGS_MENU_SLUG', 'lnsec_settings');
			define('LNSEC_USER_SECURITY_MENU_SLUG', 'lnsec_usersec');
			define('LNSEC_DB_SEC_MENU_SLUG', 'lnsec_database');
			define('LNSEC_FILESYSTEM_MENU_SLUG', 'lnsec_filesystem');
			define('LNSEC_FIREWALL_MENU_SLUG', 'lnsec_firewall');
			define('LNSEC_SPAM_MENU_SLUG', 'lnsec_spam');
			define('LNSEC_FILESCAN_MENU_SLUG', 'lnsec_filescan');
			define('LNSEC_BRUTE_FORCE_MENU_SLUG', 'lnsec_brute_force');
			define('LNSEC_TWO_FACTOR_AUTH_MENU_SLUG', 'lnsec_two_factor_auth');
			define('LNSEC_TOOLS_MENU_SLUG', 'lnsec_tools');
			define('LNSEC_CAPTCHA_SHORTCODE', 'ln_captcha');
			
			if (!defined('LN_TFA_PREMIUM_LATEST_INCOMPATIBLE_VERSION')) define('LN_TFA_PREMIUM_LATEST_INCOMPATIBLE_VERSION', '1.17.0');
			
			if (!defined('LNSEC_PURGE_FAILED_LOGIN_RECORDS_AFTER_DAYS')) define('LNSEC_PURGE_FAILED_LOGIN_RECORDS_AFTER_DAYS', 90);
			if (!defined('LN_PURGE_EVENTS_RECORDS_AFTER_DAYS')) define('LN_PURGE_EVENTS_RECORDS_AFTER_DAYS', 90);
			if (!defined('LN_PURGE_LOGIN_LOCKOUT_RECORDS_AFTER_DAYS')) define('LN_PURGE_LOGIN_LOCKOUT_RECORDS_AFTER_DAYS', 90);
			if (!defined('LN_PURGE_LOGIN_ACTIVITY_RECORDS_AFTER_DAYS')) define('LN_PURGE_LOGIN_ACTIVITY_RECORDS_AFTER_DAYS', 90);
			if (!defined('LN_PURGE_GLOBAL_META_DATA_RECORDS_AFTER_DAYS')) define('LN_PURGE_GLOBAL_META_DATA_RECORDS_AFTER_DAYS', 90);
			if (!defined('LN_DEFAULT_BRUTE_FORCE_FEATURE_SECRET_WORD')) define('LN_DEFAULT_BRUTE_FORCE_FEATURE_SECRET_WORD', 'lnsecret');
			if (!defined('LN_FIREWALL_MAX_FILE_UPLOAD_LIMIT_MB')) define('LN_FIREWALL_MAX_FILE_UPLOAD_LIMIT_MB', 100);
			if (!defined('LN_UPDATE_ANTIBOT_KEYS_AFTER_DAYS')) define('LN_UPDATE_ANTIBOT_KEYS_AFTER_DAYS', 5);
			// Default number of days to retain audit log events.
			if (!defined('LN_AUDIT_LOG_DEFAULT_RETENTION')) define('LN_AUDIT_LOG_DEFAULT_RETENTION', 30);

			global $wpdb;
			define('LNSEC_TBL_LOGIN_LOCKOUT', $wpdb->prefix . 'ln_login_lockdown');
			define('LNSEC_TBL_FAILED_LOGINS', $wpdb->prefix . 'ln_failed_logins');
			define('LNSEC_TBL_USER_LOGIN_ACTIVITY', $wpdb->prefix . 'ln_login_activity');
			define('LNSEC_TBL_GLOBAL_META_DATA', $wpdb->prefix . 'ln_global_meta');
			define('LNSEC_TBL_EVENTS', $wpdb->prefix . 'ln_events');
			define('LNSEC_TBL_PERM_BLOCK', $wpdb->prefix . 'ln_permanent_block');

			$base_prefix = $this->get_table_prefix();
			define('LNSEC_TBL_AUDIT_LOG', $base_prefix . 'ln_audit_log');
			define('LNSEC_TBL_DEBUG_LOG', $base_prefix . 'ln_debug_log');
			define('LNSEC_TBL_LOGGED_IN_USERS', $base_prefix . 'ln_logged_in_users');

			if (!defined('LN_UPDRAFT_CONNECT_URL')) define('LN_UPDRAFT_CONNECT_URL', 'https://launch-nest.com');
		}

		/**
		 * Includes required files.
		 *
		 * @return void
		 */
		public function includes() {
			// Load firewall, if it has not yet been loaded by this point.
			// Also retry when auto_prepend ran but failed to bind resources (legacy aios globals / empty workspace).
			if (!defined('LNSEC_FIREWALL_DONE') || !isset($GLOBALS['ln_firewall_config'])) {
				$this->load_ln_firewall();
			}

			if (self::onboarding_wizard_requirements_met()) {
				include_once(LN_SECURITY_PATH.'/vendor/team-updraft/lib-onboarding-wizard/autoload.php');
				include_once(LN_SECURITY_PATH.'/classes/wp-security-onboarding.php');
			}

			if (!class_exists('Updraft_Tasks_Activation')) {
				include_once LN_SECURITY_PATH.'/vendor/team-updraft/common-libs/src/updraft-tasks/class-updraft-tasks-activation.php';
			}

			// Load common files for everywhere
			if (!class_exists('Updraft_Semaphore_3_0')) {
				include_once LN_SECURITY_PATH.'/vendor/team-updraft/common-libs/src/updraft-semaphore/class-updraft-semaphore.php';
			}
			include_once(LN_SECURITY_PATH.'/classes/wp-security-firewall-resource-unavailable.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-firewall-resource.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-audit-event-handler.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-debug-logger.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-abstract-ids.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-helper.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-htaccess.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-ip-address.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-file.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-permissions.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-ui.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-api.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-general-init-tasks.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-wp-loaded-tasks.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-task-manager.php');

			include_once(LN_SECURITY_PATH.'/classes/wp-security-user-login.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-user-registration.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-captcha.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-cleanup.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-file-scanner.php');
			include_once(LN_SECURITY_PATH.'/classes/tasks/wp-security-file-scan-task.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-checksums.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-comment.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-cronjob-handler.php');
			include_once(LN_SECURITY_PATH.'/classes/grade-system/wp-security-feature-item.php');
			include_once(LN_SECURITY_PATH.'/classes/grade-system/wp-security-feature-item-manager.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-wp-footer-content.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-blocking.php');
			include_once(LN_SECURITY_PATH .'/classes/wp-security-two-factor-login.php');

			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-firewall.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-block-file.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-block-bootstrap.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-block-htaccess.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-block-litespeed.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-block-userini.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-block-wpconfig.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-block-muplugin.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-hibp.php');

			include_once(LN_SECURITY_PATH.'/classes/wp-security-reporting.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-debug.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-sender-service.php');

			// LaunchNest Security branding + advanced modules.
			include_once(LN_SECURITY_PATH.'/includes/launch-nest/bootstrap.php');

			// At this time, sometimes is_admin() can't be populated, It gives the error PHP Fatal error:  Uncaught Error: Class 'LN_Security_Admin_Init' not found.
			// so we should not use is_admin() condition.
			include_once(LN_SECURITY_PATH.'/classes/wp-security-settings-tasks.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-configure-settings.php');
			include_once(LN_SECURITY_PATH.'/classes/wp-security-notices.php');
			require_once(LN_SECURITY_PATH.'/admin/wp-security-admin-init.php');
			include_once(LN_SECURITY_PATH.'/admin/general/wp-security-list-table.php');
			include_once(LN_SECURITY_PATH.'/admin/general/wp-security-ajax-data-table.php');
			include_once(LN_SECURITY_PATH.'/admin/wp-security-firewall-setup-notice.php');
			include_once(LN_SECURITY_PATH.'/classes/updraftcentral.php');
		}

		public function loader_operations() {
			add_action('plugins_loaded', array($this, 'plugins_loaded_handler'));//plugins loaded hook
			add_action('plugins_loaded', array($this, 'set_pagenow_for_renamed_loginpage'));

			$debug_config = $this->configs->get_value('ln_enable_debug');
			$debug_enabled = empty($debug_config) ? false : true;
			$this->debug_logger = new LN_Security_Logger($debug_enabled);

			$this->load_ajax_handler();
		}

		/**
		 * A filter function to get the management permission for LaunchNest
		 *
		 * @param string $permission - the management permission
		 *
		 * @return string - the filtered permission
		 */
		public function ln_management_permission($permission) {
			if (defined('LNSEC_MANAGEMENT_PERMISSION') && LNSEC_MANAGEMENT_PERMISSION) return LNSEC_MANAGEMENT_PERMISSION;
			return $permission;
		}

		/**
		 * Activation handler function.
		 *
		 * @return void
		 */
		public static function activate_handler() {
			// Only runs when the plugin activates
			global $wpdb;// phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- Used for the include below
			include_once(LN_SECURITY_PATH.'/classes/wp-security-installer.php');

			$migrate = LN_SECURITY_PATH . '/includes/launch-nest/class-ln-identity-migrate.php';
			if (file_exists($migrate)) {
				require_once $migrate;
				if (class_exists('LN_Identity_Migrate')) {
					LN_Identity_Migrate::maybe_run();
				}
			}

			$is_first_activation = (false === get_option('lnsec_db_version')); // Needs to be set before run_installer().

			LN_Security_Installer::run_installer(true);
			LN_Security_Installer::set_cron_tasks_upon_activation();

			if ($is_first_activation) {
				if (!class_exists('LN_Welcome')) {
					$ln_welcome = LN_SECURITY_PATH . '/includes/launch-nest/class-ln-welcome.php';
					if (file_exists($ln_welcome)) {
						require_once $ln_welcome;
					}
				}
				if (class_exists('LN_Welcome')) {
					LN_Welcome::activate();
				}
			}

			do_action('ln_security_activate');
		}

		/**
		 * Delete automated backup configs
		 *
		 * @return void
		 */
		public function delete_automated_backup_configs() {
			$automated_config_keys = array(
				'ln_enable_automated_backups',
				'ln_db_backup_frequency',
				'ln_backup_files_stored',
				'ln_send_backup_email_address',
				'ln_backup_email_address',
			);
			foreach ($automated_config_keys as $automated_config_key) {
				$this->configs->delete_value($automated_config_key);
			}
		}

		/**
		 * UpdraftPlus schedule option add/update action handler.
		 *
		 * @param String $option Option name.
		 * @param String $value  Option value.
		 * @return Void
		 */
		public function udp_schedule_db_option_add_update_action_handler($option, $value) {
			// For extra caution
			if ('updraft_interval_database' != $option) {
				return;
			}

			if (empty($value) || 'manual' == $value) {
				return;
			}

			$this->delete_automated_backup_configs();
			$this->configs->save_config();
		}

		/**
		 * Output, or return, the results of running a template (from the 'templates' directory, unless a filter over-rides it). Templates are run with $ln_security and $wpdb set.
		 *
		 * @param String  $path                   - path to the template
		 * @param Boolean $return_instead_of_echo - by default, the template is echo-ed; set this to instead return it
		 * @param Array   $extract_these          - variables to inject into the template's run context
		 *
		 * @return Void|String
		 */
		public function include_template($path, $return_instead_of_echo = false, $extract_these = array()) {
			if ($return_instead_of_echo) ob_start();

			if (!isset($template_file)) $template_file = LN_SECURITY_PATH.'/templates/'.$path;

			$template_file = apply_filters('ln_template', $template_file, $path);

			do_action('ln_before_template', $path, $template_file, $return_instead_of_echo, $extract_these);

			if (!file_exists($template_file)) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Notification for devs so they know they made a mistake..
				error_log("LaunchNest Security: template not found: $template_file");
				echo esc_html__('Error:', 'launchnest-security') . ' ' . esc_html__('template not found', 'launchnest-security') . ' (' . esc_html($template_file) . ')';
			} else {
				extract($extract_these);
				global $wpdb;// phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- Bring variable into the included template's scope
				$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG); // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- Bring variable into the included template's scope
				global $ln_feature_mgr; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- Bring variable into the included template's scope
				$ln_security = $this;// phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- Bring variable into the included template's scope
				include $template_file;
			}

			do_action('ln_after_template', $path, $template_file, $return_instead_of_echo, $extract_these);

			if ($return_instead_of_echo) return ob_get_clean();
		}

		/**
		 * Deactivation LaunchNest plugin.
		 *
		 * @return void
		 */
		public static function deactivation_handler() {
			require_once(LN_SECURITY_PATH.'/classes/wp-security-deactivation-tasks.php');
			LN_Security_Deactivation_Tasks::run();
			do_action('ln_deactivation_complete');
		}

		/**
		 * Unintall LaunchNest plugin.
		 *
		 * @return void
		 */
		public static function uninstall_handler() {
			require_once(LN_SECURITY_PATH.'/classes/wp-security-uninstallation-tasks.php');
			LN_Security_Uninstallation_Tasks::run();
			do_action('ln_uninstallation_complete');
		}

		/**
		 * Firewall configs upgrade.
		 *
		 * @return void.
		 */
		public function firewall_upgrade_handler() {
			if (get_option('lnsec_firewall_version') != LN_SECURITY_FIREWALL_VERSION) {
				LN_Security_Configure_Settings::set_firewall_configs();
			}
		}

		/**
		 * Upgrades the .htaccess file
		 *
		 * @return void.
		 */
		public function htaccess_upgrade_handler() {
			if (LN_Security_Utility::allow_to_write_to_htaccess() && get_option('lnsec_htaccess_version') != LN_SECURITY_HTACCESS_VERSION) {
				LN_Security_Utility_Htaccess::write_to_htaccess(false);
				update_option('lnsec_htaccess_version', LN_SECURITY_HTACCESS_VERSION);
			}
		}
		
		/**
		 * Migrate HTTP authentication password from plain text to hashed. Version 5.4.6 and below store this in plain text
		 *
		 * @return void
		 */
		private function maybe_migrate_http_auth_password() {
			$is_converted = $this->configs->get_value('ln_converted_http_authentication_password');

			if ('1' !== $is_converted) {
				$password = $this->configs->get_value('ln_http_authentication_password');
				$this->configs->set_value('ln_http_authentication_password', wp_hash_password($password));
				$this->configs->set_value('ln_converted_http_authentication_password', '1');
				$this->configs->save_config();
			}
		}

		/**
		 * Upgrades the database.
		 *
		 * @return void
		 */
		public function db_upgrade_handler() {
			$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

			if (get_option('lnsec_db_version') != LN_SECURITY_DB_VERSION) {
				require_once(LN_SECURITY_PATH.'/classes/wp-security-installer.php');
				LN_Security_Installer::run_installer(false);

				/**
				 * Update our config file's header if needed.
				 */
				if (is_main_site()) {
					$ln_firewall_config->update_prefix();
				}
			}
		}


		/**
		 * Loads our firewall
		 *
		 * @return void
		 */
		public function load_ln_firewall() {
			include_once(LN_SECURITY_PATH.'/classes/wp-security-utility-firewall.php');
			$firewall_path = LN_Security_Utility_Firewall::get_firewall_path();

			if (!(@include_once($firewall_path))) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Used for customer support.
				error_log('LaunchNest firewall error: failed to load the firewall. Unable to include wp-security-firewall.php.');
			}

			// auto_prepend may have include_once'd firewall.php already and failed (legacy aios_* globals).
			// Recover from WP context where uploads path resolution works.
			if (!isset($GLOBALS['ln_firewall_config'])) {
				$this->retry_ln_firewall_resources();
			}
		}

		/**
		 * Re-initialise firewall services when bootstrap ran but resources never bound.
		 *
		 * @return void
		 */
		private function retry_ln_firewall_resources() {
			try {
				if (!defined('LN_FIREWALL_DIR')) {
					define('LN_FIREWALL_DIR', LN_SECURITY_PATH . '/classes/firewall');
					define('LN_FIREWALL_DIR_PARENT', dirname(LN_FIREWALL_DIR));
				}

				$loader_path = LN_FIREWALL_DIR . '/wp-security-firewall-loader.php';
				if (!(@include_once $loader_path) || !class_exists('\LN\Firewall\Loader')) {
					return;
				}

				\LN\Firewall\Loader::get_instance()->init();

				if (isset($GLOBALS['ln_firewall_config']) && !defined('LNSEC_FIREWALL_DONE')) {
					define('LNSEC_FIREWALL_DONE', true);
				}
			} catch (\Throwable $e) { // phpcs:ignore PHPCompatibility.Classes.NewClasses.throwableFound
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Used for customer support.
				error_log('LaunchNest firewall error: resource retry failed: ' . $e->getMessage());
			} catch (\Exception $e) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Used for customer support.
				error_log('LaunchNest firewall error: resource retry failed: ' . $e->getMessage());
			}
		}

		/**
		 * Runs when plugins_loaded hook is fired
		 *
		 * @return void
		 */
		public function plugins_loaded_handler() {
			//Runs when plugins_loaded action gets fired
			// DB upgrade handler - run outside admin interface
			$this->db_upgrade_handler();
			$this->firewall_upgrade_handler();
			$this->maybe_migrate_http_auth_password();
			$this->htaccess_upgrade_handler();
			if (is_admin()) {
				//Do plugins_loaded operations for admin side
				$this->admin_init = new LN_Security_Admin_Init();
				$this->notices = new LN_Security_Notices();
			}
			LN_Security_Audit_Event_Handler::instance();
			Updraft_Tasks_Activation::check_updates();
		}

		/**
		 * Initializes the plugin. This is hooked into the inbuilt 'init' action.
		 *
		 * @return Void
		 */
		public function wp_security_plugin_init() {
			//Actions, filters, shortcodes goes here
			if (self::onboarding_wizard_requirements_met()) {
				new LN_Security_Onboarding();
			}
			// LN_Security_Cronjob_Handler __construct runs filter 'cron_schedules' so the object should be initialized here because it uses translations.
			$this->cron_handler = new LN_Security_Cronjob_Handler();
			$this->user_login_obj = new LN_Security_User_Login();//Do the user login operation tasks
			$this->user_registration_obj = new LN_Security_User_Registration();//Do the user login operation tasks
			$this->captcha_obj = new LN_Security_Captcha(); // Do the CAPTCHA tasks
			$this->cleanup_obj = new LN_Security_Cleanup(); // Object to handle cleanup tasks
			$this->sender_obj = new LN_Security_Sender_Service();//Object to handle sending emails
			$this->debug_obj =new LN_Security_Debug();//Object to handle debug tasks
			add_action('wp_footer', array($this, 'ln_footer_content'));

			add_action('wp_login', array('LN_Security_User_Login', 'wp_login_action_handler'), 10, 2);
			// For admin side force log out.
			add_action('admin_init', array($this, 'do_action_force_logout_check'));
			// For front side force log out.
			add_action('template_redirect', array($this, 'do_action_force_logout_check')); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.

			add_filter('udrpc_action', array($this, 'validate_udrpc_format'), 0, 2);

			new LN_Security_General_Init_Tasks();
			new LN_Security_Comment();
			new LN_Security_Reporting();

			$this->redirect_user_after_force_logout();
		}

		public function ln_wp_loaded_handler() {
			new LN_Security_WP_Loaded_Tasks();
		}

		public function ln_footer_content() {
			new LN_Security_WP_Footer_Content();
		}

		/**
		 * Get the installation's base table prefix, optionally allowing the result to be filtered
		 *
		 * @return String
		 */
		public function get_table_prefix() {
			global $wpdb;
			if (is_multisite() && !defined('MULTISITE')) {
				// In this case (which should only be possible on installs upgraded from pre WP 3.0 WPMU), $wpdb->get_blog_prefix() cannot be made to return the right thing. $wpdb->base_prefix is not explicitly marked as public, so we prefer to use get_blog_prefix if we can, for future compatibility.
				$prefix = $wpdb->base_prefix;
			} else {
				$prefix = $wpdb->get_blog_prefix(0);
			}
			return $prefix;
		}

		/**
		 * Redirect user to proper login page after forced logout
		 *
		 * @return void
		 */
		private function redirect_user_after_force_logout() {
			global $ln_security;

			if (isset($_GET['lnsec_do_log_out'])) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce check below.
				$nonce = isset($_GET['_wpnonce']) ? sanitize_key(wp_unslash($_GET['_wpnonce'])) : '';
				// We can not use LN_Security_Utility_Permissions::check_nonce_and_user_cap to check user capabilities = manage_option as subscriber, editor etc users do not have it only administrators will have. If that check is applied it can not force the logout user and creates too many redirect errors.
				if (!wp_verify_nonce($nonce, 'aio_logout')) {
					return;
				}
				wp_logout();
				if (isset($_GET['after_logout'])) { //Redirect to the after logout url directly
					$after_logout_url = esc_url_raw(wp_unslash($_GET['after_logout']));
					LN_Security_Utility::redirect_to_url($after_logout_url);
				}
				$additional_data = isset($_GET['al_additional_data']) ? sanitize_text_field(wp_unslash($_GET['al_additional_data'])) : '';
				if (isset($additional_data)) {
					$login_url = '';

					if (LN_Security_Utility::is_woocommerce_plugin_active()) {
						$login_url = get_permalink(get_option('woocommerce_myaccount_page_id'));
					} elseif ('1' == $ln_security->configs->get_value('ln_enable_rename_login_page')) { //Check if rename login feature enabled.
						if (get_option('permalink_structure')) {
							$home_url = trailingslashit(home_url());
						} else {
							$home_url = trailingslashit(home_url()) . '?';
						}
						$login_url = $home_url.$ln_security->configs->get_value('ln_login_page_slug');
					} else {
						$login_url = wp_login_url();
					}

					//Inspect the payload and do redirect to login page with a msg and redirect url
					$logout_payload = (is_multisite() ? get_site_transient('ln_logout_payload') : get_transient('ln_logout_payload'));
					if (!empty($logout_payload['redirect_to'])) {
						$login_url = LN_Security_Utility::add_query_data_to_url($login_url, 'redirect_to', $logout_payload['redirect_to']);
					}
					if (!empty($logout_payload['msg'])) {
						$login_url .= '&'.$logout_payload['msg'];
					}
					if (!empty($login_url)) {
						LN_Security_Utility::redirect_to_url($login_url);
					}
				}
			}
		}

		/**
		 * Check whether current admin page is Admin Dashboard page or not.
		 *
		 * @return boolean True if Admin Dashboard page, Otherwise false.
		 */
		public function is_admin_dashboard_page() {
			if (isset($this->is_admin_dashboard_page)) {
				return $this->is_admin_dashboard_page;
			}
			global $pagenow;
			$this->is_admin_dashboard_page = 'index.php' == $pagenow;
			return $this->is_admin_dashboard_page;
		}

		/**
		 * Check whether current admin page is plugin page or not.
		 *
		 * @return boolean True if Admin Plugin page, Otherwise false.
		 */
		public function is_plugin_admin_page() {
			if (isset($this->is_plugin_admin_page)) {
				return $this->is_plugin_admin_page;
			}
			global $pagenow;
			$this->is_plugin_admin_page = 'plugins.php' == $pagenow;
			return $this->is_plugin_admin_page;
		}

		/**
		 * Check whether current admin page is All-In-One Security admin page or not.
		 *
		 * @return boolean True if All-In-One Security admin page, Otherwise false.
		 */
		public function is_ln_admin_page() {
			if (isset($this->is_ln_admin_page)) {
				return $this->is_ln_admin_page;
			}
			global $pagenow;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce unavailable.
			$this->is_ln_admin_page = ('admin.php' == $pagenow && isset($_GET['page']) && false !== strpos(sanitize_text_field(wp_unslash($_GET['page'])), LNSEC_MENU_SLUG_PREFIX));
			return $this->is_ln_admin_page;
		}

		/**
		 * Check whether we are currently on the `CAPTCHA settings` tab.
		 *
		 * @return boolean
		 */
		public function is_ln_captcha_settings_tab() {
			if (isset($this->is_ln_captcha_settings_tab)) {
				return $this->is_ln_captcha_settings_tab;
			}
			global $pagenow;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce available.
			$this->is_ln_captcha_settings_tab = ('admin.php' == $pagenow && isset($_GET['page']) && LNSEC_BRUTE_FORCE_MENU_SLUG == $_GET['page'] && isset($_GET['tab']) && 'captcha-settings' == $_GET['tab']);
			return $this->is_ln_captcha_settings_tab;
		}

		/**
		 * Set pagenow global variable to wp-login.php for renamed login page
		 *
		 * @return void
		 */
		public function set_pagenow_for_renamed_loginpage() {
			global $pagenow;
			if ('1' == $this->configs->get_value('ln_enable_rename_login_page')) {
				include_once(LN_SECURITY_PATH . '/classes/wp-security-process-renamed-login-page.php');
				$login_slug = $this->configs->get_value('ln_login_page_slug');
				if (LN_Security_Process_Renamed_Login_Page::is_renamed_login_page_requested($login_slug)) {
					//wp-login.php pagenow variable required in determine_locale method for language change to work by login page dropdown
					$pagenow = 'wp-login.php';
				}
			}
		}

		/**
		 * Invokes all functions attached to action hook ln_force_logout_check
		 *
		 * @return void
		 */
		public function do_action_force_logout_check() {
			do_action('ln_force_logout_check');
		}

		/**
		 * Validates that the specified UDRPC command is permitted for legacy format requests.
		 *
		 * Terminates execution if an unsupported command is received when the
		 * request format version is less than 2.
		 *
		 * @param mixed  $response The response data passed through the filter.
		 * @param string $command  The UDRPC command being processed.
		 *
		 * @return mixed The unmodified response data.
		 */
		public function validate_udrpc_format($response, $command) {
			if ($_POST['format'] < 2 && (!in_array($command, array('ping', 'get_file_status', 'send_chunk', 'upload_complete')))) {
				die('Not permitted.');
			}
			
			return $response;
		}

		/**
		 * Check LN_DISABLE_LOGIN_LOCKOUT constant value
		 *
		 * @return boolean True if the LN_DISABLE_LOGIN_LOCKOUT constant defined with true value, otherwise false.
		 */
		public function is_login_lockdown_by_const() {
			return defined('LN_DISABLE_LOGIN_LOCKOUT') && LN_DISABLE_LOGIN_LOCKOUT;
		}

		/**
		 * Instantiate Ajax handling class
		 */
		private function load_ajax_handler() {
			include_once(LN_SECURITY_PATH.'/classes/wp-security-ajax.php');
			LN_Security_Ajax::get_instance();
		}

		/**
		 * Append salt postfixes.
		 *
		 * @param string $salt   Salt
		 * @param string $scheme Authentication scheme. Values include 'auth', 'secure_auth', 'logged_in', and 'nonce'.
		 * @return new salt
		 */
		public function salt($salt, $scheme) {
			$salt_postfixes = $this->configs->get_site_value('ln_salt_postfixes');
			if (!isset($salt_postfixes[$scheme])) {
				LN_Security_Utility::change_salt_postfixes();
				$salt_postfixes = $this->configs->get_site_value('ln_salt_postfixes');
			}

			if (empty($salt_postfixes[$scheme])) {
				return $salt;
			}

			return $salt.$salt_postfixes[$scheme];
		}

		/**
		 * Checks whether the current environment is compatible with the onboarding wizard.
		 *
		 * @global string $wp_version
		 *
		 * @return bool False if requirements aren't met, or if disabled via LN_DISABLE_SETUP_WIZARD constant.
		 */
		private static function onboarding_wizard_requirements_met() {
			// LaunchNest uses a lightweight custom welcome screen instead of the legacy React wizard.
			return false;
		}

	} // End of class

}//End of class not exists check

$GLOBALS['ln_security'] = new LN_Security();
