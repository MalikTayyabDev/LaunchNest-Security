<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

class LN_Security_Feature_Item_Manager {

	private $feature_list = array();

	public $feature_items = array();

	private $total_points = 0;

	private $total_achievable_points = 0;

	private $feature_point_1 = "5";

	private $feature_point_2 = "10";

	private $feature_point_3 = "15";

	private $feature_point_4 = "20";

	private $sec_level_basic = "1";

	private $sec_level_inter = "2";

	private $sec_level_advanced = "3";

	private $feature_active = "active";

	private $feature_inactive = "inactive";

	private $feature_partial = "partial";

	private $general_feature = 'general';

	private $user_security_feature = 'user_security';

	private $brute_force_feature = 'brute_force';

	private $database_feature = 'database';

	private $filesystem_feature = 'filesystem';

	private $firewall_feature = 'firewall';

	private $spam_feature = 'spam_prevention';

	private $scanner_feature = 'scanner';

	/**
	 * Constructor sets up the feature item manager
	 */
	public function __construct() {
		$this->setup_feature_list();
		$this->initialize_features();
	}

	/**
	 * This function sets up the feature list
	 *
	 * @return void
	 */
	private function setup_feature_list() {

		$feature_list = array(
			// Settings menu features
			'wp-generator-meta-tag' => array(
				'name' => __('Remove WP generator meta tag', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_remove_wp_generator_meta_info'
				),
				'category' => $this->general_feature
			),
			// User Accounts menu features
			'user-accounts-change-admin-user' => array(
				'name' => __('Change admin username', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_basic,
				'options' => array(
					''
				),
				'callback' => array($this, 'check_user_accounts_change_admin_user_feature'),
				'category' => $this->user_security_feature
			),
			'user-accounts-display-name' => array(
				'name' => __('Change display name', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					''
				),
				'callback' => array($this, 'check_user_accounts_display_name_feature'),
				'category' => $this->user_security_feature
			),
			// User Login menu features
			'user-login-login-lockdown' => array(
				'name' => __('Login lockout', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_login_lockdown'
				),
				'category' => $this->user_security_feature
			),
			'user-login-force-logout' => array(
				'name' => __('Force logout', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_forced_logout'
				),
				'category' => $this->user_security_feature
			),
			'hibp' => array(
				'name' => __('HIBP', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_hibp_user_profile_update',
					'ln_http_password_reset',
				),
				'category' => $this->user_security_feature
			),
			'disable-application-password' => array(
				'name' => __('Disable application password', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_disable_application_password'
				),
				'category' => $this->user_security_feature
			),
			'user-login-lockout-ip-whitelisting' => array(
				'name' => __('Login Lockout IP whitelisting', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_lockdown_enable_whitelisting'
				),
				'category' => $this->user_security_feature
			),
			// User Registration menu features
			'manually-approve-registrations' => array(
				'name' => __('Registration approval', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_manual_registration_approval'
				),
				'category' => $this->user_security_feature
			),
			'user-registration-captcha' => array(
				'name' => __('Registration CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_registration_page_captcha'
				),
				'category' => $this->brute_force_feature
			),
			'registration-honeypot' => array(
				'name' => __('Enable registration honeypot', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_enable_registration_honeypot'
				),
				'category' => $this->brute_force_feature
			),
			'http-authentication-admin-frontend' => array(
				'name' => __('HTTP authentication for admin and frontend', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_http_authentication_admin',
					'ln_http_authentication_frontend',
				),
				'category' => $this->user_security_feature
			),
			// Database Security menu features
			'db-security-db-prefix' => array(
				'name' => __('Database prefix', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					''
				),
				'callback' => array($this, 'check_db_security_db_prefix_feature'),
				'category' => $this->database_feature
			),
			// Filesystem Security menu features
			'filesystem-file-permissions' => array(
				'name' => __('File permissions', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_basic,
				'options' => array(
					''
				),
				'callback' => array($this, 'check_filesystem_permissions_feature'),
				'category' => $this->filesystem_feature
			),
			'filesystem-file-editing' => array(
				'name' => __('File editing', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_disable_file_editing'
				),
				'category' => $this->filesystem_feature
			),
			'auto-delete-wp-files' => array(
				'name' => __('WordPress files access', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_auto_delete_default_wp_files'
				),
				'category' => $this->filesystem_feature
			),
			// Blacklist Manager menu features
			'blacklist-manager-ip-user-agent-blacklisting' => array(
				'name' => __('IP and user agent blacklisting', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_enable_blacklisting'
				),
				'category' => $this->firewall_feature
			),
			// Firewall menu features
			'firewall-basic-rules' => array(
				'name' => __('Enable basic firewall', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_basic_firewall'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'allow_to_write_to_htaccess'),
				'category' => $this->firewall_feature
			),
			'firewall-pingback-rules' => array(
				'name' => __('Enable pingback vulnerability protection', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_pingback_firewall'
				),
				'category' => $this->firewall_feature
			),
			'firewall-block-debug-file-access' => array(
				'name' => __('Block access to debug log file', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_block_debug_log_file_access'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'allow_to_write_to_htaccess'),
				'category' => $this->firewall_feature
			),
			'firewall-disable-index-views' => array(
				'name' => __('Disable index views', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_disable_index_views'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'allow_to_write_to_htaccess'),
				'category' => $this->firewall_feature
			),
			'firewall-disable-trace-track' => array(
				'name' => __('Disable trace and track', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_disable_trace_and_track'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'allow_to_write_to_htaccess'),
				'category' => $this->firewall_feature
			),
			'firewall-forbid-proxy-comments' => array(
				'name' => __('Forbid proxy comments', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_forbid_proxy_comments'
				),
				'category' => $this->firewall_feature
			),
			'firewall-deny-bad-queries' => array(
				'name' => __('Deny bad queries', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_deny_bad_query_strings'
				),
				'category' => $this->firewall_feature
			),
			'firewall-advanced-character-string-filter' => array(
				'name' => __('Advanced character string filter', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_advanced_char_string_filter'
				),
				'category' => $this->firewall_feature
			),
			'firewall-enable-6g' => array(
				'name' => __('6G firewall', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_enable_6g_firewall',
				),
				'category' => $this->firewall_feature
			),
			'firewall-block-fake-googlebots' => array(
				'name' => __('Block fake Googlebots', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_block_fake_googlebots'
				),
				'category' => $this->firewall_feature
			),
			'prevent-hotlinking' => array(
				'name' => __('Prevent image hotlinking', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_prevent_hotlinking'
				),
				'category' => $this->filesystem_feature
			),
			'firewall-enable-404-blocking' => array(
				'name' => __('Enable IP blocking for 404 detection', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_enable_404_IP_lockout'
				),
				'category' => $this->firewall_feature
			),
			'firewall-disable-rss-and-atom' => array(
				'name' => __('Disable RSS and ATOM feeds', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_disable_rss_and_atom_feeds'
				),
				'category' => $this->firewall_feature
			),
			'upgrade-unsafe-http-calls' => array(
				'name' => __('Upgrade unsafe HTTP calls', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_upgrade_unsafe_http_calls'
				),
				'category' => $this->firewall_feature
			),
			// Brute Force menu features
			'bf-rename-login-page' => array(
				'name' => __('Enable rename login page', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_enable_rename_login_page'
				),
				'category' => $this->brute_force_feature
			),
			'firewall-enable-brute-force-attack-prevention' => array(
				'name' => __('Enable brute force attack prevention', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_enable_brute_force_attack_prevention'
				),
				'category' => $this->brute_force_feature
			),
			'user-login-captcha' => array(
				'name' => __('Login CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_login_captcha'
				),
				'category' => $this->brute_force_feature
			),
			'lost-password-captcha' => array(
				'name' => __('Lost password CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_lost_password_captcha'
				),
				'category' => $this->brute_force_feature
			),
			'custom-login-captcha' => array(
				'name' => __('Custom login CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_custom_login_captcha'
				),
				'category' => $this->brute_force_feature
			),
			'password_protected-captcha' => array(
				'name' => __('Password-protected CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_password_protected_captcha'
				),
				'category' => $this->brute_force_feature
			),
			'whitelist-manager-ip-login-whitelisting' => array(
				'name' => __('Login IP whitelisting', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_enable_whitelisting'
				),
				'category' => $this->brute_force_feature
			),
			'login-honeypot' => array(
				'name' => __('Enable login honeypot', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_enable_login_honeypot'
				),
				'category' => $this->brute_force_feature
			),
			// Spam Prevention menu features
			'comment-form-captcha' => array(
				'name' => __('Comment CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_comment_captcha'
				),
				'category' => $this->spam_feature
			),
			'detect-spambots' => array(
				'name' => __('Detect spambots', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_spambot_detecting'
				),
				'category' => $this->spam_feature
			),
			'auto-block-spam-ips' => array(
				'name' => __('Auto block spam ips', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_autoblock_spam_ip'
				),
				'category' => $this->spam_feature
			),
			// Scanner menu features
			'scan-file-change-detection' => array(
				'name' => __('File change detection', 'launchnest-security'),
				'points' => $this->feature_point_4,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_enable_automated_fcd_scan'
				),
				'category' => $this->scanner_feature
			),
			// Miscellaneous menu features
			'enable-copy-protection' => array(
				'name' => __('Enable Copy Protection', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_copy_protection'
				),
				'category' => $this->filesystem_feature
			),
			'enable-frame-protection' => array(
				'name' => __('Enable iFrame protection', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_prevent_site_display_inside_frame'
				),
				'category' => $this->filesystem_feature
			),
			'disable-users-enumeration' => array(
				'name' => __('Disable users enumeration', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_prevent_users_enumeration'
				),
				'category' => $this->user_security_feature
			),
			'disallow-unauthorised-requests' => array(
				'name' => __('Disallow unauthorized REST requests', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_disallow_unauthorized_rest_requests'
				),
				'category' => $this->firewall_feature
			),
			'enable-salt-postfix' => array(
				'name' => __('Enable salt postfix', 'launchnest-security'),
				'points' => $this->feature_point_3,
				'level' => $this->sec_level_advanced,
				'options' => array(
					'ln_enable_salt_postfix'
				),
				'category' => $this->user_security_feature
			),
			// conditional features
			'bp-register-captcha' => array(
				'name' => __('BuddyPress registration CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_bp_register_captcha'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'is_buddypress_plugin_active'),
				'category' => $this->brute_force_feature
			),
			'bbp-new-topic-captcha' => array(
				'name' => __('bbPress new topic CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_bbp_new_topic_captcha'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'is_bbpress_plugin_active'),
				'category' => $this->brute_force_feature
			),
			'woo-login-captcha' => array(
				'name' => __('Woo login CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_woo_login_captcha'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'is_woocommerce_plugin_active'),
				'category' => $this->brute_force_feature
			),
			'woo-lostpassword-captcha' => array(
				'name' => __('Woo lost password CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_woo_lostpassword_captcha'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'is_woocommerce_plugin_active'),
				'category' => $this->brute_force_feature
			),
			'woo-register-captcha' => array(
				'name' => __('Woo register CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_woo_register_captcha'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'is_woocommerce_plugin_active'),
				'category' => $this->brute_force_feature
			),
			'woo-checkout-captcha' => array(
				'name' => __('Woo Checkout CAPTCHA', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_woo_checkout_captcha'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'is_woocommerce_plugin_active'),
				'category' => $this->brute_force_feature
			),
			// Ban POST requests with blank user-agent and referer
			'firewall-ban-post-blank-headers' => array(
				'name' => __('Ban POST requests that have blank user-agent and referer headers', 'launchnest-security'),
				'points' => $this->feature_point_2,
				'level' => $this->sec_level_inter,
				'options' => array(
					'ln_ban_post_blank_headers'
				),
				'category' => $this->firewall_feature
			),
			'contact-form-7-captcha' => array(
				/* translators: %s: Plugin name */
				'name' => sprintf(__('%s CAPTCHA', 'launchnest-security'), 'Contact Form 7'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enable_contact_form_7_captcha'
				),
				'feature_condition_callback' => array('LN_Security_Utility', 'is_contact_form_7_plugin_active'),
				'category' => $this->brute_force_feature
			),
			'enforce-strong-password' => array(
				'name' => __('Enforce use of strong passwords by users', 'launchnest-security'),
				'points' => $this->feature_point_1,
				'level' => $this->sec_level_basic,
				'options' => array(
					'ln_enforce_strong_password'
				),
				'category' => $this->user_security_feature
			)
		);

		$feature_list = apply_filters('ln_feature_list', $feature_list);
		$this->feature_list = array_filter($feature_list, array($this, 'should_add_item'));
	}

	/**
	 * This function will create a feature item object for each feature in the feature list
	 *
	 * @return void
	 */
	private function initialize_features() {
		foreach ($this->feature_list as $id => $data) {
			if (!isset($data['category'])) continue;
			$callback = isset($data['callback']) ? $data['callback'] : array($this, 'is_feature_enabled');
			$this->feature_items[$id] = new LN_Security_Feature_Item($id, $data['name'], $data['points'], $data['level'], $data['options'], $callback, $data['category']);
		}
	}

	/**
	 * This function will return the feature item for the passed in ID
	 *
	 * @param string $feature_id - the id of the feature item we want to return
	 *
	 * @return boolean|LN_Security_Feature_Item - returns a feature item or false on coding error
	 */
	public function get_feature_item_by_id($feature_id) {
		if (isset($this->feature_items[$feature_id])) return $this->feature_items[$feature_id];
		error_log("LaunchNest Feature Manager - Feature ID not found (coding error): $feature_id");
		return false;
	}

	/**
	 * Call the callback function associated with the feature item.
	 *
	 * @param mixed $feature_item The feature item object.
	 */
	private function call_feature_callback($feature_item) {
		call_user_func($feature_item->callback, $feature_item);
	}

	/**
	 * This function will output the feature details badge HTML
	 *
	 * @param string $feature_id             - the id of the feature we want to get the badge for
	 * @param bool   $return_instead_of_echo - whether to return the HTML or echo it
	 *
	 * @return string|void
	 */
	public function output_feature_details_badge($feature_id, $return_instead_of_echo = false) {
		// Retrieve the feature item by ID
		$feature_item = $this->get_feature_item_by_id($feature_id);

		if (!$feature_item) return;

		$this->call_feature_callback($feature_item);

		// Prepare HTML for the feature badge
		$max_security_points = max(1, (int) $feature_item->item_points);
		$current_security_points = $feature_item->is_active() ? $max_security_points : 0;
		$security_level = $feature_item->get_security_level_string();
		$is_active = (0 !== $current_security_points);
		$pct = (int) round(($current_security_points / $max_security_points) * 100);

		$tier_slug = 'core';
		if ('2' === (string) $feature_item->security_level) {
			$tier_slug = 'hardened';
		} elseif ('3' === (string) $feature_item->security_level) {
			$tier_slug = 'fortified';
		}

		$state_class = $is_active ? 'is-active' : 'is-inactive';
		$protection_level = $is_active ? 'full' : 'none';

		ob_start();
		?>
		<div class="ln_feature_details_badge ln-feature-badge ln-feature-badge--<?php echo esc_attr($tier_slug); ?> <?php echo esc_attr($state_class); ?>"
			style="--ln-badge-pct: <?php echo esc_attr((string) $pct); ?>;"
			data-tier="<?php echo esc_attr($tier_slug); ?>"
			data-score="<?php echo esc_attr((string) $current_security_points); ?>"
			data-max="<?php echo esc_attr((string) $max_security_points); ?>">
			<span class="ln-feature-badge__accent" aria-hidden="true"></span>
			<span class="ln-feature-badge__orb" aria-hidden="true">
				<span class="ln-feature-badge__orb-ring"></span>
				<span class="ln-feature-badge__orb-icon dashicons <?php echo $is_active ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
			</span>
			<span class="ln-feature-badge__meta">
				<span class="ln-feature-badge__kicker"><?php esc_html_e('Protection tier', 'launchnest-security'); ?></span>
				<span class="ln_feature_details_badge_difficulty ln_feature_protection_<?php echo esc_attr($protection_level); ?> ln-feature-badge__name"><?php echo esc_html($security_level); ?></span>
			</span>
			<span class="ln_feature_details_badge_points ln-feature-badge__points" title="<?php echo esc_attr__('Feature score', 'launchnest-security'); ?>">
				<span class="ln-feature-badge__bar" aria-hidden="true"><i style="width: <?php echo esc_attr((string) $pct); ?>%;"></i></span>
				<span class="ln-feature-badge__nums">
					<strong><?php echo absint($current_security_points); ?></strong>
					<span>/ <?php echo absint($max_security_points); ?></span>
				</span>
			</span>
		</div>
		<?php

		if ($return_instead_of_echo) {
			return ob_get_clean();
		}

		ob_end_flush();
	}

	/**
	 * This function will calculate the total points for the AJAX save function
	 *
	 * @return void
	 */
	public function calculate_total_feature_points() {
		$this->calculate_total_points();
	}
	
	/**
	 * This function will setup the feature status and calculate the total points
	 *
	 * @return void
	 */
	public function check_feature_status_and_recalculate_points() {
		$this->check_and_set_feature_status();
		$this->calculate_total_points();
	}

	/**
	 * This function will calculate the total points for the site
	 *
	 * @return void
	 */
	private function calculate_total_points() {
		$this->total_points = 0;
		foreach ($this->feature_items as $item) {
			if ($item->is_active()) {
				$this->total_points += intval($item->item_points);
			}
		}
	}

	/**
	 * This function will calculate the total achievable points
	 *
	 * @return void
	 */
	private function calculate_total_achievable_points() {
		$this->total_achievable_points = 0;
		foreach ($this->feature_items as $item) {
			$this->total_achievable_points += intval($item->item_points);
		}
	}

	/**
	 * This function will return the total points for the site
	 *
	 * @return int - the total points for the site
	 */
	public function get_total_site_points() {
		$this->calculate_total_points();
		return $this->total_points;
	}

	/**
	 * This function will return the total achievable points
	 *
	 * @return int - the total achievable points
	 */
	public function get_total_achievable_points() {
		$this->calculate_total_achievable_points();
		return $this->total_achievable_points;
	}

	/**
	 * This function will loop over each feature item, checking if it's enabled and setting it's feature status
	 *
	 * @return void
	 */
	private function check_and_set_feature_status() {
		foreach ($this->feature_items as $item) {
			call_user_func($item->callback, $item);
		}
	}

	/**
	 * This function will check if the feature database value is active and set the feature status
	 *
	 * @param LN_Security_Feature_Item $item - the item we want to check is active
	 *
	 * @return void
	 */
	private function is_feature_enabled($item) {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		$enabled = false;
		foreach ($item->feature_options as $option) {
			if ('' === $option || null === $option) {
				continue;
			}
			$fw = $ln_firewall_config ? $ln_firewall_config->get_value($option) : null;
			$cfg = $ln_security->configs->get_value($option);
			if ($this->is_truthy_option($fw) || $this->is_truthy_option($cfg)) {
				$enabled = true;
				break;
			}
		}

		if ($enabled) {
			$item->set_feature_status($this->feature_active);
		} else {
			$item->set_feature_status($this->feature_inactive);
		}
	}

	/**
	 * Treat common truthy stored option shapes as enabled.
	 *
	 * @param mixed $value Option value.
	 * @return bool
	 */
	private function is_truthy_option($value) {
		if (true === $value || 1 === $value || '1' === $value) {
			return true;
		}
		if (is_string($value) && 'true' === strtolower($value)) {
			return true;
		}
		return false;
	}

	/**
	 * This function will check if the default admin user exists and set the feature status
	 *
	 * @param LN_Security_Feature_Item $item - the item we want to check is active
	 *
	 * @return void
	 */
	private function check_user_accounts_change_admin_user_feature($item) {
		if (LN_Security_Utility::check_user_exists('admin')) {
			$item->set_feature_status($this->feature_inactive);
		} else {
			$item->set_feature_status($this->feature_active);
		}
	}

	/**
	 * This function will check if the username and nicknames are identical and set the feature status
	 *
	 * @param LN_Security_Feature_Item $item - the item we want to check is active
	 *
	 * @return void
	 */
	private function check_user_accounts_display_name_feature($item) {
		if (LN_Security_Utility::check_identical_login_and_nick_names()) {
			 $item->set_feature_status($this->feature_inactive);
		} else {
			$item->set_feature_status($this->feature_active);
		}
	}

	/**
	 * This function will check if the default database prefix is in use and set the feature status
	 *
	 * @param LN_Security_Feature_Item $item - the item we want to check is active
	 *
	 * @return void
	 */
	private function check_db_security_db_prefix_feature($item) {
		global $wpdb;
		$site_id = get_current_blog_id();
		$default_prefix = (1 === $site_id) ? 'wp_' : "wp_{$site_id}_";
		if ($default_prefix === $wpdb->prefix) {
			 $item->set_feature_status($this->feature_inactive);
		} else {
			$item->set_feature_status($this->feature_active);
		}
	}

	/**
	 * This function will check the filesystem permissions and set the feature status
	 *
	 * @param LN_Security_Feature_Item $item - the item we want to check is active
	 *
	 * @return void
	 */
	private function check_filesystem_permissions_feature($item) {
		//TODO
		$is_secure = 1;
		$files_dirs_to_check = LN_Security_Utility_File::get_files_and_dirs_to_check();

		foreach ($files_dirs_to_check as $file_or_dir) {
			$actual_perm = LN_Security_Utility_File::get_file_permission($file_or_dir['path']);
			$is_secure = $is_secure*LN_Security_Utility_File::is_file_permission_secure($file_or_dir['permissions'], $actual_perm);
		}

		//Only if all of the files' permissions are deemed secure give this a thumbs up
		if (1 == $is_secure) {
			$item->set_feature_status($this->feature_active);
		} else {
			$item->set_feature_status($this->feature_inactive);
		}
	}

	/**
	 * This function will check if an item should be added to the feature list
	 *
	 * @param  array $item - the item we want to check if it should be added
	 * @return bool
	 */
	public static function should_add_item($item) {
		if (empty($item['feature_condition_callback'])) {
			return true;
		} elseif (is_callable($item['feature_condition_callback'])) {
			return call_user_func($item['feature_condition_callback']);
		} else {
			error_log("Callback function set but not callable (coding error). Feature: " . $item['name']);
			return false;
		}
	}

	/**
	 * Retrieve the feature category types and their respective points.
	 *
	 * This method initializes and returns an array of feature categories with the following attributes:
	 * - 'name': The translated name of the feature category.
	 * - 'achievable_points': The total points that can be achieved in this category.
	 * - 'achieved_points': The points currently achieved within this category.
	 * - 'show_locked_icon' (optional): A boolean flag indicating whether to show a locked icon for the category.
	 *
	 * @return array An associative array of feature categories and their corresponding details.
	 */
	private function get_feature_category_types() {
		$show_locked_icon = !LN_Security_Utility_Permissions::is_premium_installed();

		$categories = array(
			$this->general_feature => array(
				'name' => __('General', 'launchnest-security'),
				'url' => LNSEC_SETTINGS_MENU_SLUG
			),
			$this->user_security_feature => array(
				'name' => __('User security', 'launchnest-security'),
				'url' => LNSEC_USER_SECURITY_MENU_SLUG
			),
			$this->brute_force_feature => array(
				'name' => __('Brute force', 'launchnest-security'),
				'show_locked_icon' => $show_locked_icon,
				'url' => LNSEC_BRUTE_FORCE_MENU_SLUG
			),
			$this->database_feature => array(
				'name' => __('Database', 'launchnest-security'),
				'url' => LNSEC_DB_SEC_MENU_SLUG
			),
			$this->filesystem_feature => array(
				'name' => __('Filesystem', 'launchnest-security'),
				'url' => LNSEC_FILESYSTEM_MENU_SLUG
			),
			$this->firewall_feature => array(
				'name' => __('Firewall', 'launchnest-security'),
				'show_locked_icon' => $show_locked_icon,
				'url' => LNSEC_FIREWALL_MENU_SLUG
			),
			$this->spam_feature => array(
				'name' => __('Spam prevention', 'launchnest-security'),
				'url' => LNSEC_SPAM_MENU_SLUG
			),
			$this->scanner_feature => array(
				'name' => __('Scanner', 'launchnest-security'),
				'url' => LNSEC_FILESCAN_MENU_SLUG
			),
		);

		return $categories;
	}

	/**
	 * Get feature category list with points and achievements.
	 *
	 * This function calculates the total achievable and achieved points for each feature category.
	 * It returns a list of formatted categories, including the name, achieved points and total achievable points.
	 *
	 * @return array[] A list of feature categories
	 */
	public function get_feature_category_points_breakdown() {
		$feature_categories = $this->get_feature_category_types();
		foreach ($this->feature_items as $feature) {
			if (!$feature->category) continue; // If feature does not have a category skip

			if (!isset($feature_categories[$feature->category]['achievable_points'])) $feature_categories[$feature->category]['achievable_points'] = 0;
			if (!isset($feature_categories[$feature->category]['achieved_points'])) $feature_categories[$feature->category]['achieved_points'] = 0;

			// Add points to category totals
			$feature_categories[$feature->category]['achievable_points'] += $feature->item_points;

			// Add achieved points if feature is active
			if ($feature->is_active()) {
				$feature_categories[$feature->category]['achieved_points'] += $feature->item_points;
			}
		}

		return $feature_categories;
	}
	
	/**
	 * Get the critical features.
	 *
	 * @return array
	 */
	public static function get_critical_features() {
		$critical_features = array(
			'user-accounts-change-admin-user' => array(
				'name' => __('Admin username', 'launchnest-security'),
				'url' => LNSEC_USER_SECURITY_MENU_SLUG,
			),
			'user-login-login-lockdown' => array(
				'name' => __('Login lockout', 'launchnest-security'),
				'url' => LNSEC_USER_SECURITY_MENU_SLUG . '&tab=login-lockout',
			),
			'filesystem-file-permissions' => array(
				'name' => __('File permission', 'launchnest-security'),
				'url' => LNSEC_FILESYSTEM_MENU_SLUG,
				'feature_callback' => 'is_main_site'
			),
			'firewall-basic-rules' => array(
				'name' => __('Basic firewall', 'launchnest-security'),
				'url' => LNSEC_FIREWALL_MENU_SLUG . '&tab=htaccess-rules',
				'feature_callback' => array('LN_Security_Utility', 'allow_to_write_to_htaccess')
			),
			'db-security-db-prefix' => array(
				'name' => __('Database prefix', 'launchnest-security'),
				'url' => LNSEC_DB_SEC_MENU_SLUG,
				'feature_callback' => 'is_main_site'
			),
			'filesystem-file-editing' => array(
				'name' => __('PHP file editing', 'launchnest-security'),
				'url' => LNSEC_FILESYSTEM_MENU_SLUG . '&tab=file-protection',
				'feature_callback' => array('LN_Security_Utility_Permissions', 'is_main_site_and_super_admin')
			),
			'bf-rename-login-page' => array(
				'name' => __('Renamed login page', 'launchnest-security'),
				'url' => LNSEC_BRUTE_FORCE_MENU_SLUG,
			),
			'wp-generator-meta-tag' => array(
				'name' => __('Hidden WP meta info', 'launchnest-security'),
				'url' => LNSEC_SETTINGS_MENU_SLUG . '&tab=wp-version-info',
			),
		);

		$critical_features = apply_filters('ln_filter_critical_features_array', $critical_features);
		$critical_features = array_filter($critical_features, array(self::class, 'should_add_feature'));

		return $critical_features;
	}

	/**
	 * Determines whether a security feature should be activated based on its callback.
	 *
	 * This method checks if a feature should be added by evaluating its callback function.
	 * If no callback is set, the feature is added by default. If a callback is set,
	 * it must be callable and return a boolean value.
	 *
	 * @param array $feature An array containing feature details with the following keys:
	 *                       'name'             => (string) Name of the feature
	 *                       'feature_callback' => (callable|null) Optional callback to determine if feature should be added
	 *
	 * @return bool True if the feature should be added, false otherwise
	 */
	public static function should_add_feature($feature) {
		if (empty($feature['feature_callback'])) {
			return true;
		} elseif (is_callable($feature['feature_callback'])) {
			return call_user_func($feature['feature_callback']);
		} else {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Part of internal error reporting system.
			error_log("Callback function set but not callable (coding error). Feature: " . $feature['name']);
			return false;
		}
	}
}
