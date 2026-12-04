<?php
if (!defined('ABSPATH')) {
	exit;//Exit if accessed directly
}

class LN_Security_General_Init_Tasks {
	public function __construct() {
		// Do init time tasks
		global $ln_security, $pagenow;

		if ('1' == $ln_security->configs->get_value('ln_disable_xmlrpc_pingback_methods')) {
			add_filter('xmlrpc_methods', array($this, 'ln_disable_xmlrpc_pingback_methods'));
			add_filter('wp_headers', array($this, 'ln_remove_x_pingback_header'));
		}

		if ('1' == $ln_security->configs->get_value('ln_disable_rss_and_atom_feeds')) {
			add_action('do_feed', array($this, 'block_feed'), 1);
			add_action('do_feed_rdf', array($this, 'block_feed'), 1);
			add_action('do_feed_rss', array($this, 'block_feed'), 1);
			add_action('do_feed_rss2', array($this, 'block_feed'), 1);
			add_action('do_feed_atom', array($this, 'block_feed'), 1);
			add_action('do_feed_rss2_comments', array($this, 'block_feed'), 1);
			add_action('do_feed_atom_comments', array($this, 'block_feed'), 1);

			remove_action('wp_head', 'feed_links_extra', 3);
			remove_action('wp_head', 'feed_links', 2);
		}

		// Check permanent block list and block if applicable (ie, do PHP blocking)
		if (!is_user_logged_in()) {
			LN_Security_Blocking::check_visitor_ip_and_perform_blocking();
		}
		
		if ('1' == $ln_security->configs->get_value('ln_enable_spambot_detecting') && '0' == $ln_security->configs->get_value('ln_spam_comments_should')) {
			add_action('pre_comment_on_post', array($this, 'spam_detecting_and_process_comments_discard'), 10, 2); //this hook gets fired before comment is added
		}
		
		if ('1' == $ln_security->configs->get_value('ln_enable_spambot_detecting') && '1' == $ln_security->configs->get_value('ln_spam_comments_should')) {
			add_filter('pre_comment_approved', array($this, 'spam_detecting_and_process_comments_mark_spam'), 10, 2); //this hook filters a comments approval status before it is set
		}

		if ('1' == $ln_security->configs->get_value('ln_enable_autoblock_spam_ip')) {
			add_action('comment_post', array($this, 'spam_detect_process_comment_post'), 10, 2); //this hook gets fired just after comment is saved to DB
			add_action('transition_comment_status', array($this, 'process_transition_comment_status'), 10, 3); //this hook gets fired when a comment's status changes
		}

		if ('1' == $ln_security->configs->get_value('ln_enable_rename_login_page')) {
			add_action('widgets_init', array($this, 'remove_standard_wp_meta_widget'));
			add_filter('retrieve_password_message', array($this, 'decode_reset_pw_msg'), 10, 4); //Fix for non decoded html entities in password reset link
			// Gravity form preview exposed renamed login page when called auth_redirect
			add_filter('login_url', array($this, 'login_url_reauth_redirect'), 10, 3);
		}

		if (LN_Security_Utility_Permissions::has_manage_cap() && is_admin()) {
			$default_captcha = $ln_security->configs->get_value('ln_default_captcha');

			if (!$ln_security->captcha_obj->verify_captcha_configuration($default_captcha)) {
				add_action('all_admin_notices', function() use ($default_captcha) {
					$this->display_invalid_captcha_config_notice($default_captcha);
				});
			}

			if (is_main_site() && is_super_admin()) {
				add_action('all_admin_notices', array($this, 'do_firewall_notice'));
				add_action('admin_post_ln_firewall_setup', array(LN_Security_Firewall_Setup_Notice::get_instance(), 'handle_setup_form'));
				add_action('admin_post_ln_firewall_downgrade', array(LN_Security_Firewall_Setup_Notice::get_instance(), 'handle_downgrade_protection_form'));
				add_action('admin_post_ln_firewall_setup_dismiss', array(LN_Security_Firewall_Setup_Notice::get_instance(), 'handle_dismiss_form'));
			}
		}

		/**
		 * Send X-Frame-Options: SAMEORIGIN in HTTP header
		 */
		if ('1' == $ln_security->configs->get_value('ln_prevent_site_display_inside_frame')) {
			add_action('template_redirect', 'send_frame_options_header'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		}

		if ('1' == $ln_security->configs->get_value('ln_remove_wp_generator_meta_info')) {
			add_filter('the_generator', array($this,'remove_wp_generator_meta_info'));
			add_filter('style_loader_src', array($this,'remove_wp_css_js_meta_info'));
			add_filter('script_loader_src', array($this,'remove_wp_css_js_meta_info'));
		}

		// For the cookie based brute force prevention feature
		// Already logged in user should not redirected to brute_force_redirect_url in any case so added condition !is_user_logged_in()
		if ('1' == $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention')) {
			$bfcf_secret_word = $ln_security->configs->get_value('ln_brute_force_secret_word');
			if (isset($_GET[$bfcf_secret_word])) {
				LN_Security_Utility_IP::check_login_whitelist_and_forbid();

				// If URL contains secret word in query param then set cookie and then redirect to the login page
				LN_Security_Utility::set_cookie_value(LN_Security_Utility::get_brute_force_secret_cookie_name(), LN_Helper::get_hash($bfcf_secret_word));
				if ('1' == $ln_security->configs->get_value('ln_enable_rename_login_page') && !is_user_logged_in()) {
					$login_url = home_url((get_option('permalink_structure') ? '' : '?')  . $ln_security->configs->get_value('ln_login_page_slug'));
					LN_Security_Utility::redirect_to_url($login_url);
				} elseif (!is_user_logged_in()) {
					LN_Security_Utility::redirect_to_url(LNSEC_WP_URL.'/wp-admin');
				}
			}
		}
		// Stop users enumeration feature
		if (1 == $ln_security->configs->get_value('ln_prevent_users_enumeration')) {
			include_once(LN_SECURITY_PATH.'/other-includes/wp-security-stop-users-enumeration.php');
			add_filter('rest_request_before_callbacks', array($this, 'rest_request_before_callbacks'), 10, 1);
			add_filter('oembed_response_data', array($this, 'oembed_response_data'), 10, 1);
		}

		// REST API security (skipped while Safe Mode is active so recovery tools keep working).
		$rest_lock = (1 == $ln_security->configs->get_value('ln_disallow_unauthorized_rest_requests'));
		$safe_mode_on = class_exists('LN_Safe_Mode') && LN_Safe_Mode::is_active();
		if ($rest_lock && !$safe_mode_on) {
			add_action('rest_api_init', array($this, 'check_rest_api_requests'), 10, 1);
		}

		// For user unlock request feature
		if (isset($_POST['ln_unlock_request']) || isset($_POST['ln_wp_submit_unlock_request'])) {
			nocache_headers();
			remove_action('wp_head', 'head_addons', 7);
			include_once(LN_SECURITY_PATH.'/other-includes/wp-security-unlock-request.php');
			exit();
		}

		if (!empty($_GET['ln_auth_key'])) {
			// If URL contains unlock key in query param then process the request.
			$unlock_key = sanitize_text_field(wp_unslash($_GET['ln_auth_key']));

			if (preg_match('/^[a-f0-9]{32}$/i', $unlock_key)
				&& !empty($_GET['_wpnonce'])
				&& wp_verify_nonce(sanitize_key(wp_unslash($_GET['_wpnonce'])), 'ln_unlock_request')
			) {
				LN_Security_User_Login::process_unlock_request($unlock_key);
			}
		}

		// For honeypot feature
		if (isset($_POST['aio_special_field'])) {
			$special_field_value = sanitize_text_field($_POST['aio_special_field']);
			if (!empty($special_field_value)) {
				//This means a robot has submitted the login form!
				//Redirect back to its localhost
				LN_Security_Utility::redirect_to_url('http://127.0.0.1', true, true);
			}
		}

		// For 404 IP lockout feature
		if ($ln_security->configs->get_value('ln_enable_404_IP_lockout') == '1') {
			if (!is_user_logged_in() || !current_user_can('administrator')) {
				$this->do_404_lockout_tasks();
			}
		}


		// For login CAPTCHA feature
		if ($ln_security->configs->get_value('ln_enable_login_captcha') == '1') {
			if (!is_user_logged_in()) {
				add_action('login_form', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
				if (LN_Security_Utility::is_memberpress_plugin_active()) {
					add_action('mepr-login-form-before-submit', array($ln_security->captcha_obj, 'add_captcha_script'));
					add_action('mepr-login-form-before-submit', array($ln_security->captcha_obj, 'insert_captcha_question_form')); // for memberpress login form
				}
			}
		}

		// For woo form CAPTCHA features
		if ($ln_security->configs->get_value('ln_enable_woo_login_captcha') == '1') {
			if (!is_user_logged_in()) {
				add_action('woocommerce_login_form', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
			}
			if (isset($_POST['woocommerce-login-nonce'])) {
				add_filter('woocommerce_process_login_errors', array($this, 'ln_validate_woo_login_or_reg_captcha'), 10, 3);
			}
		}

		if ($ln_security->configs->get_value('ln_enable_woo_register_captcha') == '1') {
			if (!is_user_logged_in()) {
				add_action('woocommerce_register_form', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
			}

			if (isset($_POST['woocommerce-register-nonce'])) {
				add_filter('woocommerce_process_registration_errors', array($this, 'ln_validate_woo_login_or_reg_captcha'), 10, 3);
			}
		}
		
		if ('1' == $ln_security->configs->get_value('ln_enable_woo_checkout_captcha') && !is_user_logged_in()) {
			add_action('woocommerce_after_checkout_billing_form', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
			add_action('woocommerce_after_checkout_validation', array($this, 'ln_validate_woo_checkout_captcha'), 10, 2);
		}

		if ($ln_security->configs->get_value('ln_enable_woo_lostpassword_captcha') == '1') {
			if (!is_user_logged_in()) {
				add_action('woocommerce_lostpassword_form', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
			}
			if (isset($_POST['woocommerce-lost-password-nonce'])) {
				add_action('lostpassword_post', array($this, 'process_woo_lost_password_form_post'));
			}
		}

		// For bbPress new topic form CAPTCHA
		if ($ln_security->configs->get_value('ln_enable_bbp_new_topic_captcha') == '1') {
			if (!is_user_logged_in()) {
				add_action('bbp_theme_before_topic_form_submit_wrapper', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
			}
		}

		// For custom login form CAPTCHA feature, ie, when wp_login_form() function is used to generate login form
		if ('1' == $ln_security->configs->get_value('ln_enable_custom_login_captcha') && !is_user_logged_in()) {
			add_filter('login_form_middle', array($ln_security->captcha_obj, 'insert_captcha_custom_login'), 10, 2); //For cases where the WP wp_login_form() function is used
			add_filter('login_form_bottom', array($ln_security->captcha_obj, 'add_captcha_script'), 20);
		}

		// For password protected pages CAPTCHA feature
		if ('1' == $ln_security->configs->get_value('ln_enable_password_protected_captcha')) {
			add_filter('the_password_form', array($ln_security->captcha_obj, 'insert_captcha_password_protected'));
			add_action('login_form_postpass', array($ln_security->captcha_obj, 'validate_password_protected_password_form_with_captcha'));
		}

		// For honeypot feature
		if ($ln_security->configs->get_value('ln_enable_login_honeypot') == '1') {
			if (!is_user_logged_in()) {
				add_action('login_form', array($this, 'insert_honeypot_hidden_field'));
			}
		}

		// For registration honeypot feature
		if ($ln_security->configs->get_value('ln_enable_registration_honeypot') == '1') {
			if (!is_user_logged_in()) {
				add_action('register_form', array($this, 'insert_honeypot_hidden_field'));
			}
		}

		// For disable application password feature hide generate password
		if ('1' == $ln_security->configs->get_value('ln_disable_application_password')) {
			add_filter('wp_is_application_passwords_available', '__return_false');
			add_action('edit_user_profile', array($this, 'show_disabled_application_password_message'));
			add_action('show_user_profile', array($this, 'show_disabled_application_password_message'));

			// Override the wp_die handler for app passwords were disabled.
			if (!empty($_SERVER['SCRIPT_FILENAME']) && ABSPATH . 'wp-admin/authorize-application.php' == $_SERVER['SCRIPT_FILENAME']) {
				add_filter('wp_die_handler', function () {
					return function ($message, $title, $args) {
						if ('Application passwords are not available.' == $message) {
							$message = esc_html__('Application passwords have been disabled by LaunchNest Security.', 'launchnest-security');
						}
						_default_wp_die_handler($message, $title, $args);
					};
				}, 10, 1);
			}
		}
		
		add_filter('upload_size_limit', function($size) {
			global $ln_security;
			if (!empty($ln_security) && !in_array(LN_Security_Utility::get_server_type(), array('-1', 'nginx', 'iis'))) {
				// In Multisite, the firewall applies only to the main site, but .htaccess rules apply to all sites, so use the main site's configuration settings.
				$ln_enable_basic_firewall = $ln_security->configs->get_site_value('ln_enable_basic_firewall');
				$ln_max_file_upload_size = $ln_security->configs->get_site_value('ln_max_file_upload_size');
				if (!empty($ln_enable_basic_firewall) && !empty($ln_max_file_upload_size)) {
					$size = min($size, $ln_max_file_upload_size * 1024 * 1024);
				}
			}
			return $size;
		});

		// For lost password CAPTCHA feature
		if ($ln_security->configs->get_value('ln_enable_lost_password_captcha') == '1') {
			if (!is_user_logged_in()) {
				add_action('lostpassword_form', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
				add_action('lostpassword_post', array($this, 'process_lost_password_form_post'));

				if (LN_Security_Utility::is_memberpress_plugin_active()) {
					add_action('mepr-forgot-password-form', array($ln_security->captcha_obj, 'add_captcha_script'));
					add_action('mepr-forgot-password-form', array($ln_security->captcha_obj, 'insert_captcha_question_form')); // for memberpress forgot password form
					add_filter('mepr-validate-forgot-password', array($ln_security->captcha_obj, 'verify_memberpress_form')); // for memberpress forgot password form
				}
			}
		}

		// For registration manual approval feature
		if ($ln_security->configs->get_value('ln_enable_manual_registration_approval') == '1') {
			add_filter('wp_login_errors', array($this, 'modify_registration_page_messages'), 10, 2);
		}

		// For registration page CAPTCHA feature
		if (is_multisite()) {
			$blog_id = get_current_blog_id();
			switch_to_blog($blog_id);
			if ($ln_security->configs->get_value('ln_enable_registration_page_captcha') == '1') {
				if (!is_user_logged_in()) {
					add_action('signup_extra_fields', array($this, 'insert_captcha_question_form_multi'));
					//add_action('preprocess_signup_form', array($this, 'process_signup_form_multi'));
					add_filter('wpmu_validate_user_signup', array($this, 'process_signup_form_multi'));
				}
			}
			restore_current_blog();
		} else {
			if ($ln_security->configs->get_value('ln_enable_registration_page_captcha') == '1') {
				if (!is_user_logged_in()) {
					add_action('register_form', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
				}
			}
		}

		if ($ln_security->configs->get_value('ln_enable_registration_page_captcha') == '1') {
			if (LN_Security_Utility::is_memberpress_plugin_active()) {
				add_action('mepr-checkout-after-password-fields', array($ln_security->captcha_obj, 'add_captcha_script'));
				add_action('mepr-checkout-after-password-fields', array($ln_security->captcha_obj, 'insert_captcha_question_form')); // for memberpress register form
				add_filter('mepr-validate-signup', array($ln_security->captcha_obj, 'verify_memberpress_form')); // for memberpress register form
			}
		}

		// For comment CAPTCHA feature or custom login form CAPTCHA
		if (is_multisite()) {
			$blog_id = get_current_blog_id();
			switch_to_blog($blog_id);
			if ('1' == $ln_security->configs->get_value('ln_enable_comment_captcha') && !is_user_logged_in()) {
				add_action('comment_form_after_fields', array($ln_security->captcha_obj, 'insert_captcha_question_form'), 1);
				add_action('comment_form_after_fields', array($ln_security->captcha_obj, 'add_captcha_script'), 10);
				add_filter('preprocess_comment', array($this, 'process_comment_post'));
			}
			restore_current_blog();
		} else {
			if ('1' == $ln_security->configs->get_value('ln_enable_comment_captcha') && !is_user_logged_in()) {
				add_action('comment_form_after_fields', array($ln_security->captcha_obj, 'insert_captcha_question_form'), 1);
				add_action('comment_form_after_fields', array($ln_security->captcha_obj, 'add_captcha_script'), 10);
				add_filter('preprocess_comment', array($this, 'process_comment_post'));
			}
		}

		// For BuddyPress registration CAPTCHA feature
		if ('1' == $ln_security->configs->get_value('ln_enable_bp_register_captcha')) {
			add_action('bp_before_registration_submit_buttons', array($ln_security->captcha_obj, 'insert_captcha_question_form'));
			add_action('bp_before_registration_submit_buttons', array($ln_security->captcha_obj, 'add_captcha_script'), 10);
			add_action('bp_signup_validate', array($this, 'buddy_press_signup_validate_captcha'));
		}

		// For 404 event logging
		if ($ln_security->configs->get_value('ln_enable_404_logging') == '1') {
			add_action('template_redirect', array($this, 'check_404_event')); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		}

		// For antibot post page set cookies.
		if ('1' == $ln_security->configs->get_value('ln_enable_spambot_detecting') && !is_user_logged_in()) {
			if ('1' == $ln_security->configs->get_value('ln_spambot_detect_usecookies')) {
				add_action('template_redirect', array($this, 'post_antibot_cookie')); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
			}
			add_filter('comment_form_submit_field', array($this, 'comment_form_submit_field'), 10, 1);
		}

		// For delete readme.html and wp-config-sample.php.
		if ('1' == $ln_security->configs->get_value('ln_auto_delete_default_wp_files')) {
			add_action('upgrader_process_complete', array($this, 'delete_unneeded_files_after_upgrade'), 10, 2);
		}

		// filter php firewall templates array
		add_filter('ln_modify_php_firewall_rules_template', array($this, 'filter_templates'), 10, 1);

		// For HTTP authentication.
		if ('1' == $ln_security->configs->get_value('ln_http_authentication_admin') || '1' == $ln_security->configs->get_value('ln_http_authentication_frontend')) {
			$this->http_authentication();
		}

		// for enforcing strong passwords
		if ('1' == $ln_security->configs->get_value('ln_enforce_strong_password')) {
			wp_register_script('remove-weak-pw', LN_SECURITY_URL.'/js/remove-weak-pw.js', array(), LN_SECURITY_VERSION, true);
			wp_enqueue_script('remove-weak-pw');
		}
		
		// For HIBP.
		if ('1' == $ln_security->configs->get_site_value('ln_hibp_user_profile_update')) {
			add_action('user_profile_update_errors', 'LN_HIBP::user_profile_update_check', 1, 3);
		}

		if ('1' == $ln_security->configs->get_site_value('ln_http_password_reset')) {
			add_action('validate_password_reset', 'LN_HIBP::password_reset_check', 1, 2);
		}

		// For Upgrade unsafe HTTP calls.
		if ('1' == $ln_security->configs->get_site_value('ln_upgrade_unsafe_http_calls')) {
			add_filter('http_request_reject_unsafe_urls', array($this, 'http_request_reject_unsafe_urls'), 10, 2);
		}
		
		// Fix for renamed login page language select with "plain" permalink setting
		$enable_rename_login_page = '1' == $ln_security->configs->get_value('ln_enable_rename_login_page');
		if (!get_option('permalink_structure') && $enable_rename_login_page && 'wp-login.php' === $pagenow) {
			wp_register_script('ln-rename-login-page-language-fix', LN_SECURITY_URL.'/js/login-page-language-fix.js', array(), LN_SECURITY_VERSION, true);
			wp_localize_script('ln-rename-login-page-language-fix', 'ln_login_page', array(
				'slug' => $ln_security->configs->get_value('ln_login_page_slug')
			));
			wp_enqueue_script('ln-rename-login-page-language-fix');
		}

		// Add more tasks that need to be executed at init time

		add_filter('ln_modify_captcha_settings_template', array($this, 'filter_captcha_settings_templates'), 10, 1);
	} // end _construct()

	public function ln_disable_xmlrpc_pingback_methods($methods) {
		unset($methods['pingback.ping']);
		unset($methods['pingback.extensions.getPingbacks']);
		return $methods;
	}

	public function ln_remove_x_pingback_header($headers) {
		unset($headers['X-Pingback']);
		return $headers;
	}

	/**
	 * Blocks feed by redirecting user to home url.
	 *
	 * @return Void
	 */
	public function block_feed() {
		wp_redirect(home_url());
	}
	
	/**
	 * Spam detection and discard comment.
	 *
	 * @param int $comment_post_id
	 *
	 * @return void
	 */
	public function spam_detecting_and_process_comments_discard($comment_post_id) {
		$is_comment_should_not_allowed = LN_Security_Comment::is_comment_spam_detected();
		if ($is_comment_should_not_allowed) {
			$this->spam_discard_auto_block_ip();
			$comments = get_comments(array('number' => '1', 'post_id' => $comment_post_id));
			if ($comments) {
				$loc = get_comment_link($comments[0]->comment_ID);
			} else {
				$loc = get_permalink($comment_post_id) . '#spam-comment-msg';
			}
			wp_safe_redirect($loc);
			exit;
		}
	}

	/**
	 * Block IP for spam discard after minimum comments reached.
	 *
	 * @return void
	 */
	public function spam_discard_auto_block_ip() {
		global $ln_security, $wpdb;
		
		if ('1' != $ln_security->configs->get_value('ln_enable_autoblock_spam_ip')) return;
		
		LN_Security_Utility::event_logger('spam_discard');
		$comment_ip = LN_Security_Utility_IP::get_user_ip_address();
		$spam_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM ".LNSEC_TBL_EVENTS." WHERE ip_or_host = %s AND event_type=%s", $comment_ip, 'spam_discard'));
		$min_comment_before_block = $ln_security->configs->get_value('ln_spam_ip_min_comments_block');
		if (!empty($min_comment_before_block) && $spam_count > $min_comment_before_block) {
			LN_Security_Blocking::add_ip_to_block_list($comment_ip, 'spam_discard');
		}
	}

	/**
	 * Spam detection and mark as spam comment.
	 *
	 * @param string $approved
	 *
	 * @return string status
	 */
	public function spam_detecting_and_process_comments_mark_spam($approved) {
		return LN_Security_Comment::is_comment_spam_detected() ? 'spam' : $approved;
	}

	public function spam_detect_process_comment_post($comment_id, $comment_approved) {
		if ("spam" === $comment_approved) {
			$this->block_comment_ip($comment_id);
		}

	}

	public function process_transition_comment_status($new_status, $old_status, $comment) {
		if ('spam' == $new_status) {
			$this->block_comment_ip($comment->comment_ID);
		}

	}

	/**
	 * Will check auto-spam blocking settings and will add IP to blocked table accordingly
	 *
	 * @param int $comment_id
	 */
	public function block_comment_ip($comment_id) {
		global $ln_security, $wpdb;
		$comment_obj = get_comment($comment_id);
		$comment_ip = $comment_obj->comment_author_IP;
		//Get number of spam comments from this IP
		$sql = $wpdb->prepare("SELECT * FROM $wpdb->comments
				WHERE comment_approved = 'spam'
				AND comment_author_IP = %s
				", $comment_ip);
		$comment_data = $wpdb->get_results($sql, ARRAY_A);
		$spam_count = count($comment_data);
		$min_comment_before_block = $ln_security->configs->get_value('ln_spam_ip_min_comments_block');
		if (!empty($min_comment_before_block) && $spam_count >= ($min_comment_before_block - 1)) {
			LN_Security_Blocking::add_ip_to_block_list($comment_ip, 'spam');
		}
	}

	public function remove_standard_wp_meta_widget() {
		unregister_widget('WP_Widget_Meta');
	}

	public function remove_wp_generator_meta_info() {
		return '';
	}

	/**
	 * This function removes wp meta info from style and script src
	 *
	 * @param string|null $src - the src for the style or script
	 * @return string
	 */
	public function remove_wp_css_js_meta_info($src) {
		global $wp_version;
		static $wp_version_hash = null; // Cache hash value for all function calls

		if (empty($src)) return '';

		// Replace only version number of assets with WP version
		if (strpos($src, 'ver=' . $wp_version) !== false) {
			if (!$wp_version_hash) {
				$wp_version_hash = wp_hash($wp_version);
			}
			// Replace version number with computed hash
			$src = add_query_arg('ver', $wp_version_hash, $src);
		}
		return $src;
	}

	public function do_404_lockout_tasks() {
		global $ln_security;
		$redirect_url = $ln_security->configs->get_value('ln_404_lock_redirect_url'); //This is the redirect URL for blocked users

		$visitor_ip = LN_Security_Utility_IP::get_user_ip_address();

		$is_locked = LN_Security_Utility::check_locked_ip($visitor_ip, '404');

		if ($is_locked) {
			//redirect blocked user to configured URL
			LN_Security_Utility::redirect_to_url($redirect_url, true, true);
		} else {
			//allow through
		}
	}

	public function insert_captcha_question_form_multi() {
		global $ln_security;
		$default_captcha = $ln_security->configs->get_value('ln_default_captcha');
		$ln_security->captcha_obj->display_captcha_form($default_captcha);
	}

	public function process_signup_form_multi($result) {
		global $ln_security;
		// Check if CAPTCHA enabled
		$verify_captcha = $ln_security->captcha_obj->verify_captcha_submit();
		if (false === $verify_captcha) {
			// wrong answer was entered
			$result['errors']->add('generic', __('<strong>ERROR</strong>: Your answer was incorrect - please try again.', 'launchnest-security'));
		}
		return $result;
	}

	/**
	 * This function echos a honeypot hidden field into login or register form
	 *
	 * @return void
	 */
	public function insert_honeypot_hidden_field() {
	?>
		<p style="display: none;">
			<label><?php esc_html_e('Enter something special:', 'launchnest-security'); ?></label>
			<input name="aio_special_field" type="text" class="aio_special_field" value="" />
		</p>
	<?php
	}

	/**
	 * Shows application password disabled message on user edit profile page.
	 * If logged user is admin showing the Change Setting option.
	 *
	 * @return void
	 */
	public function show_disabled_application_password_message() {
		if (is_user_logged_in() && is_admin()) {
			?>
			<h2><?php esc_html_e('Application passwords', 'launchnest-security'); ?></h2>
			<table class="form-table" role="presentation">
				<tbody>
					<tr id="disable-password">
						<th><?php esc_html_e('Disabled', 'launchnest-security'); ?></th>
						<td>
							<?php esc_html_e('Application passwords have been disabled by LaunchNest Security.', 'launchnest-security'); ?>
							<?php if (LN_Security_Utility_Permissions::has_manage_cap()) { ?>
								<p><a href="<?php echo esc_url(admin_url('admin.php?page=lnsec_usersec&tab=additional')); ?>" class="button">
									<?php esc_html_e('Change setting', 'launchnest-security'); ?>
								</a></p>
							<?php } else { ?>
								 <?php esc_html_e('Only the site admin can change this setting.', 'launchnest-security'); ?>
							<?php } ?>
						</td>
					</tr>
				</tbody>
			</table>
		<?php
		}
	}

	public function process_comment_post($comment) {
		global $ln_security;
		if (is_user_logged_in()) {
				return $comment;
		}

		// Don't process CAPTCHA for comment replies inside admin menu
		if (isset($_REQUEST['action']) && 'replyto-comment' == $_REQUEST['action'] && (check_ajax_referer('replyto-comment', '_ajax_nonce', false) || check_ajax_referer('replyto-comment', '_ajax_nonce-replyto-comment', false))) {
			return $comment;
		}

		// Don't do CAPTCHA for pingback/trackback
		if ('' != $comment['comment_type'] && 'comment' != $comment['comment_type'] && 'review' != $comment['comment_type']) {
			return $comment;
		}

		$verify_captcha = $ln_security->captcha_obj->verify_captcha_submit();
		if (false === $verify_captcha) {
			//Wrong answer
			wp_die(esc_html__('Error: You entered an incorrect CAPTCHA answer, please go back and try again.', 'launchnest-security'));
		} else {
			return($comment);
		}
	}

	/**
	 * Process the main Wordpress account lost password login form post
	 * Called by wp hook "lostpassword_post"
	 */
	public function process_lost_password_form_post() {
		global $ln_security;

		// Workaround - the WooCommerce lost password form also uses the same "lostpassword_post" hook.
		// We don't want to process woo forms here so ignore if this is a woo lost password $_POST
		if (!array_key_exists('woocommerce-lost-password-nonce', $_POST)) {
			$verify_captcha = $ln_security->captcha_obj->verify_captcha_submit();
			if (false === $verify_captcha) {
				add_filter('allow_password_reset', array($this, 'add_lostpassword_captcha_error_msg'));
			}
		}
	}

	public function add_lostpassword_captcha_error_msg() {
		//Insert an error just before the password reset process kicks in
		return new WP_Error('ln_captcha_error', __('<strong>ERROR</strong>: Your answer was incorrect - please try again.', 'launchnest-security'));
	}

	/**
	 * Check whether the query a 404 error and log the event accordingly.
	 *
	 * @return void
	 */
	public function check_404_event() {
		if (is_404()) {
			// 404 event should not be logged for genuine search bot google/bing/yahoo
			if (LN_Security_Utility::is_genuine_search_bot()) return;
			// Ignore missing static assets.
			if (LN_Security_Utility::is_static_asset_request()) return;
			//This means a 404 event has occurred - let's log it!
			LN_Security_Utility::event_logger('404');
		}

	}

	/**
	 * Deletes unneeded default WP files if they're regenerated after core upgrade.
	 *
	 * @param WP_Upgrader $upgrader
	 * @param array       $hook_extra
	 *
	 * @return void
	 */
	public function delete_unneeded_files_after_upgrade($upgrader, $hook_extra) {
		if (empty($hook_extra)) {
			return;
		}

		if (isset($hook_extra['action']) && 'update' == $hook_extra['action'] && isset($hook_extra['type']) && 'core' == $hook_extra['type']) {
			LN_Security_Utility::delete_unneeded_default_files();
		}
	}

	/**
	 * Sends WWW-Authenticate header for frontend or admin protection according to user configuration.
	 *
	 * @global LN_Security $ln_security
	 *
	 * @return void
	 */
	private function http_authentication() {
		global $ln_security;

		if (defined('LN_DISABLE_HTTP_AUTHENTICATION') && LN_DISABLE_HTTP_AUTHENTICATION) return;

		$request_uri = isset($_SERVER['REQUEST_URI']) ? wp_parse_url(urldecode($_SERVER['REQUEST_URI'])) : '';

		$request_path = isset($request_uri['path']) ? $request_uri['path'] : '';
		$request_query = isset($request_uri['query']) ? $request_uri['query'] : '';

		$non_logged_in_admin_ajax_request = !is_user_logged_in() && defined('DOING_AJAX') && DOING_AJAX;

		// Can't use defined('REST_REQUEST') && REST_REQUEST because REST_REQUEST isn't defined until after init.
		$logged_in_rest_request = is_user_logged_in() && (1 === preg_match('/^\/'.rest_get_url_prefix().'(?:\/.*)?$/', $request_path) || 1 === preg_match('/^rest_route=.+$/', $request_query));

		$is_login_page = 'wp-login.php' == $GLOBALS['pagenow'];

		if ('cli' == PHP_SAPI || (defined('WP_CLI') && WP_CLI)) {
			// CLI
			return;
		} elseif ((is_admin() && !$non_logged_in_admin_ajax_request) || $logged_in_rest_request || $is_login_page) {
			// Admin
			if ('1' != $ln_security->configs->get_value('ln_http_authentication_admin')) {
				return;
			}
		} else {
			// Frontend
			if ('1' != $ln_security->configs->get_value('ln_http_authentication_frontend')) {
				return;
			}
		}

		$username = $ln_security->configs->get_value('ln_http_authentication_username');
		$password = $ln_security->configs->get_value('ln_http_authentication_password');
		
		$auth_user = isset($_SERVER['PHP_AUTH_USER']) ? sanitize_text_field(wp_unslash($_SERVER['PHP_AUTH_USER'])) : '';
		$auth_pw = isset($_SERVER['PHP_AUTH_PW']) ? wp_unslash($_SERVER['PHP_AUTH_PW']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_text_field would corrupt passwords containing HTML entities.

		if ($auth_user !== $username || !wp_check_password($auth_pw, $password)) {
			nocache_headers();
			//RFC 7617 says it's required to include realm
			header('WWW-Authenticate: Basic realm="' . esc_attr(get_bloginfo('name')) . '" charset="UTF-8"');
			status_header(401);
			// Show failure message when the user clicks on the cancel button of the login prompt.
			$failure_message = $ln_security->configs->get_value('ln_http_authentication_failure_message');
			echo html_entity_decode($failure_message, ENT_COMPAT, 'UTF-8'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content is stored encoded via htmlentities, decoded here for display.
			exit;
		}
	}
	
	/**
	 * Filters whether to pass URLs through wp_http_validate_url() in an HTTP request based on whether the url is in the url exceptions config.
	 *
	 * @global LN_Security $ln_security
	 *
	 * @param bool   $pass_url Whether to pass URLs through wp_http_validate_url(). Default false.
	 * @param string $url      The request URL.
	 *
	 * @return bool
	 */
	public function http_request_reject_unsafe_urls($pass_url, $url) {
		global $ln_security;

		if ($pass_url) {
			return true;
		}

		$parsed_url = parse_url($url); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Using the same function as WordPress in order to not preclude URLs that would be allowed by WordPress.

		if (empty($parsed_url['scheme'])) { // The same weak sanity check used by the WordPress wp_remote_* functions.
			return false;
		}

		if (empty($parsed_url['host']) || in_array($parsed_url['host'], array('localhost', '127.0.0.1', '[::1]'))) {
			return false;
		}

		$upgrade_unsafe_http_calls_url_exceptions = $ln_security->configs->get_site_value('ln_upgrade_unsafe_http_calls_url_exceptions');

		if (!empty($upgrade_unsafe_http_calls_url_exceptions)) {
			foreach (preg_split('/\R/', $upgrade_unsafe_http_calls_url_exceptions) as $exempt_url) {
				$exempt_url = esc_url_raw($exempt_url);

				if (empty($exempt_url)) {
					continue;
				}

				if (0 === strpos($exempt_url, '#')) {
					continue;
				}

				if ($url === $exempt_url) {
					return false;
				}
			}
		}

		return true;
	}

	public function buddy_press_signup_validate_captcha() {
		global $bp, $ln_security;
		// Check CAPTCHA if required
		$verify_captcha = $ln_security->captcha_obj->verify_captcha_submit();
		if (false === $verify_captcha) {
			// wrong answer was entered
			$bp->signup->errors['ln-captcha-answer'] = __('Your CAPTCHA answer was incorrect - please try again.', 'launchnest-security');
		}
		return;
	}

	public function ln_validate_woo_login_or_reg_captcha($errors) {
		global $ln_security;
		$locked = $ln_security->user_login_obj->check_locked_user();
		if (!empty($locked)) {
			$errors->add('authentication_failed', __('<strong>ERROR</strong>: Your IP address is currently locked please contact the administrator!', 'launchnest-security'));
			return $errors;
		}

		$verify_captcha = $ln_security->captcha_obj->verify_captcha_submit();
		if (false === $verify_captcha) {
			// wrong answer was entered
			$errors->add('authentication_failed', __('<strong>ERROR</strong>: Your answer was incorrect - please try again.', 'launchnest-security'));
		}
		return $errors;

	}

	/**
	 * Process the WooCommerce checkout validation
	 * Called by WooCommerce hook "woocommerce_after_checkout_validation"
	 *
	 * @param array    $data   An array of posted data
	 * @param WP_ERROR $errors Validation errors
	 */
	public function ln_validate_woo_checkout_captcha($data, $errors) {
		global $ln_security;
		$locked = $ln_security->user_login_obj->check_locked_user();
		if (!empty($locked)) {
			/* translators: %s: Error notification with strong HTML tag. */
			$errors->add('authentication_failed', sprintf(__('%s: Your IP address is currently locked.', 'launchnest-security') . ' ' . __('Please contact the administrator.', 'launchnest-security'), '<strong>' . __('ERROR', 'launchnest-security') . '</strong>'));
			return $errors;
		}

		$verify_captcha = $ln_security->captcha_obj->verify_captcha_submit();
		if (false === $verify_captcha) {
			// wrong answer was entered
			/* translators: %s: Error notification with strong HTML tag. */
			$errors->add('authentication_failed', sprintf(__('%s: Your answer was incorrect - please try again.', 'launchnest-security'), '<strong>' . __('ERROR', 'launchnest-security') . '</strong>'));
		}
		return $errors;

	}
	
	/**
	 * Process the WooCommerce lost password login form post
	 * Called by wp hook "lostpassword_post"
	 */
	public function process_woo_lost_password_form_post() {
		global $ln_security;

		if (isset($_POST['woocommerce-lost-password-nonce'])) {
			$verify_captcha = $ln_security->captcha_obj->verify_captcha_submit();
			if (false === $verify_captcha) {
				add_filter('allow_password_reset', array($this, 'add_lostpassword_captcha_error_msg'));
			}
		}
	}

	/**
	 * Displays a notice for when a CAPTCHA configuration is invalid.
	 *
	 * @param string $type - The CAPTCHA configuration that is invalid: 'cloudflare-turnstile' or 'google-recaptcha-v2'
	 *
	 * @return void
	 */
	public function display_invalid_captcha_config_notice($type) {
		global $ln_security;

		if (($ln_security->is_admin_dashboard_page() || $ln_security->is_plugin_admin_page() || $ln_security->is_ln_admin_page()) && !$ln_security->is_ln_captcha_settings_tab()) {
			echo '<div class="notice notice-warning"><p>';
			LN_Security_Captcha::display_invalid_config_message($type, 'link');
			echo '</p></div>';
		}
	}

	/**
	 * This is a fix for cases when the password reset URL in the email was not decoding all html entities properly
	 *
	 * @param string $message
	 * @return string
	 */
	public function decode_reset_pw_msg($message) {
		$message = html_entity_decode($message);
		return $message;
	}

	public function modify_registration_page_messages($errors) {
		if (isset($_GET['checkemail']) && 'registered' == $_GET['checkemail']) {
			if (is_wp_error($errors)) {
				$errors->remove('registered');
				$pending_approval_msg = __('Your registration is pending approval.', 'launchnest-security');
				$pending_approval_msg = apply_filters('ln_pending_registration_message', $pending_approval_msg);
				$errors->add('registered', $pending_approval_msg, array('registered' => 'message'));
			}
		}
		return $errors;
	}

	/**
	 * Checks for REST API requests
	 * Below uses the "rest_api_init" action hook to check for REST requests.
	 * It will block "unauthorized" requests whilst allowing genuine requests.
	 * REST route will not be blocked if route is whitelisted or user is logged in and user role is allowed.
	 *
	 * @return void
	 */
	public function check_rest_api_requests() {
		global $ln_security;
		
		$is_whitelisted_route = false;
		$rest_route = LN_Security_Utility::get_rest_route();
		
		if (empty($rest_route)) return; //rest_api_init is called getting rest server for non rest endpoint. example /wp-admin/post-new.php. WordPress 6.5.0 has wp_is_serving_rest_request we can not use.
		
		$ln_whitelisted_rest_routes = $ln_security->configs->get_value('ln_whitelisted_rest_routes');
		if (!is_array($ln_whitelisted_rest_routes)) {
			$ln_whitelisted_rest_routes = array();
		}
		// Keep site management / OAuth tooling reachable when REST lockdown is on.
		foreach (array('novamira', 'wp-abilities') as $required_ns) {
			if (!in_array($required_ns, $ln_whitelisted_rest_routes, true)) {
				$ln_whitelisted_rest_routes[] = $required_ns;
			}
		}
		$ln_whitelisted_rest_routes = apply_filters('ln_whitelisted_rest_routes', $ln_whitelisted_rest_routes);

		$normalized_route = ltrim((string) $rest_route, '/');
		foreach ($ln_whitelisted_rest_routes as $whitelisted_rest_route) {
			$whitelisted_rest_route = preg_quote((string) $whitelisted_rest_route, '/');
			// Match namespace exactly or as a prefix (wc matches wc/v3, not wc-admin).
			if (preg_match('/^' . $whitelisted_rest_route . '(?:\/|$)/i', $normalized_route)) {
				$is_whitelisted_route = true;
				break;
			}
		}
		
		$rest_user = wp_get_current_user();
		$is_disallowed_role = !empty($rest_user->roles) && !empty(array_intersect($rest_user->roles, $ln_security->configs->get_value('ln_roles_disallowed_rest_requests'))) ? true : false;
		 
		if (!$is_whitelisted_route && (empty($rest_user->ID) || $is_disallowed_role)) {
			$error_message = apply_filters('ln_rest_api_error_message', __('You are not authorized to perform this action.', 'launchnest-security'));
			$ln_security->debug_logger->log_debug('REST API request '.$rest_route.' was blocked, If this was unintentional whitelist "' . explode('/', $rest_route)[0] . '" the REST route.', 4);
			wp_die(esc_html($error_message), '', 403);
		}
	}

	/**
	 * Shows the firewall notice
	 *
	 * @return void
	 */
	public function do_firewall_notice() {
		
		$firewall_setup = LN_Security_Firewall_Setup_Notice::get_instance();
		$firewall_setup->start_firewall_setup();

	}
	
	/**
	 * Called by the WP filter rest_request_before_callbacks
	 *
	 * @param WP_REST_Response $response
	 *
	 * @return WP_REST_Response|WP_Error $response
	 */
	public function rest_request_before_callbacks($response) {
		$rest_route = !empty($_GET['rest_route']) ? $_GET['rest_route'] : (empty($_SERVER['REQUEST_URI']) ? '' : (string) parse_url(urldecode($_SERVER['REQUEST_URI']), PHP_URL_PATH));
		$rest_route = trim($rest_route, '/');
		if ('' != $rest_route && !current_user_can('edit_others_posts')) {
			if (preg_match('/wp\/v2\/users$/i', $rest_route)) {
				$error = new WP_Error('ln_user_lists_forbidden', __('Listing users is forbidden.', 'launchnest-security'), array('status' => 403));
				$response = rest_ensure_response($error);
			} elseif (preg_match('/wp\/v2\/users\/+(\d+)$/i', $rest_route, $matches)) {
				$id = empty($matches) ? 0 : (int) $matches[1];
				if (get_current_user_id() !== $id) {
					$error = new WP_Error('ln_user_details_forbidden', __('Accessing user details is forbidden.', 'launchnest-security'), array('status' => 403));
					$response = rest_ensure_response($error);
				}
			}
		}
		return $response;
	}
	
	/**
	 * Called by the WP filter oembed_response_data
	 *
	 * @param Array $data
	 *
	 * @return Array $data
	 */
	public function oembed_response_data($data) {
		unset($data['author_name']);
		unset($data['author_url']);
		return $data;
	}
	
	/**
	 * Sets the antibot cookie for post page comment form
	 *
	 * @return void
	 */
	public function post_antibot_cookie() {
		if (is_single()) {
			LN_Security_Comment::insert_antibot_keys_in_cookie();
		}
	}
	
	/**
	 * Sets the hidden fields html code for post page comment form
	 *
	 * @param string $submit_field HTML markup for the submit field
	 *
	 * @return string
	 */
	public function comment_form_submit_field($submit_field) {
		return $submit_field . " " . LN_Security_Comment::insert_antibot_keys_in_comment_form();
	}

	/**
	 * Filters the captcha settings templates based on specific conditions.
	 *
	 * This function checks if certain conditions (like login lockdown) are active, and filters the templates accordingly.
	 * If a template contains a display condition callback, it ensures the callback is callable and invokes it to determine
	 * whether the template should be included in the result.
	 *
	 * @param array $templates An array of captcha setting templates to filter.
	 *
	 * @return array The filtered array of captcha setting templates.
	 */
	public function filter_captcha_settings_templates($templates) {
		global $ln_security;

		if (empty($templates) || $ln_security->is_login_lockdown_by_const()) return array();

		return $this->filter_templates($templates);
	}


	/**
	 * Filters the provided templates array based on a specified callback condition.
	 *
	 * This function applies a filter to the input templates array, checking for each template
	 * if a 'display_condition_callback' is set and callable. If the condition passes, the template is retained.
	 *
	 * @param array $templates An array of templates to filter. Each template should have a 'display_condition_callback' key.
	 *
	 * @return array Filtered array of templates where the 'display_condition_callback' is valid.
	 */
	public function filter_templates($templates) {
		if (empty($templates)) return array();

		return array_filter($templates, function ($template) {
			return LN_Security_Utility::apply_callback_filter($template, 'display_condition_callback');
		});
	}
	
	/**
	 * This filter stops exposed renamed login URL using auth_redirect
	 *
	 * @param string|null $login_url    The login URL. Not HTML-encoded.
	 * @param string      $redirect     The path to redirect to on login, if supplied.
	 * @param bool        $force_reauth Whether to force reauthorization, even if a cookie is present.
	 *
	 * @return string The filtered login URL.
	 */
	public function login_url_reauth_redirect($login_url, $redirect, $force_reauth) {
		// Ensure $login_url is a string to avoid deprecation warnings.
		$login_url = isset($login_url) ? $login_url : '';

		if (true === $force_reauth && !empty($redirect)) {
			wp_die(
				esc_html__('You do not have permission to access this page.', 'launchnest-security') . ' ' .
				esc_html__('Please log in and try again.', 'launchnest-security'),
				403
			);
		}

		return $login_url;
	}
}
