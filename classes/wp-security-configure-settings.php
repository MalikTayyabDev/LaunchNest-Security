<?php
if (!defined('ABSPATH')) {
	exit;//Exit if accessed directly
}

use LN\Firewall\Allow_List;

class LN_Security_Configure_Settings {

	/**
	 * Set default settings.
	 *
	 * @return boolean True if the settings options was updated, false otherwise.
	 */
	public static function set_default_settings() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		$blog_email_address = get_bloginfo('admin_email'); // Get the blog admin email address - we will use as the default value

		//Debug
		$ln_security->configs->set_value('ln_enable_debug', '');//Checkbox

		//PHP backtrace
		$ln_security->configs->set_value('ln_enable_php_backtrace_in_email', '');//Checkbox

		//WP Generator Meta Tag feature
		$ln_security->configs->set_value('ln_remove_wp_generator_meta_info', '');//Checkbox

		//Prevent Image Hotlinks
		$ln_security->configs->set_value('ln_prevent_hotlinking', '');//Checkbox
		//General Settings Page

		//User password feature
		
		//Lockout feature
		$ln_security->configs->set_value('ln_enable_login_lockdown', '');//Checkbox
		$ln_security->configs->set_value('ln_allow_unlock_requests', '1'); // Checkbox
		$ln_security->configs->set_value('ln_max_login_attempts', '3');
		$ln_security->configs->set_value('ln_retry_time_period', '5');
		$ln_security->configs->set_value('ln_lockout_time_length', '5');
		$ln_security->configs->set_value('ln_max_lockout_time_length', '60');
		$ln_security->configs->set_value('ln_set_generic_login_msg', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_email_notify', '');//Checkbox
		$ln_security->configs->set_value('ln_email_address', $blog_email_address);//text field
		$ln_security->configs->set_value('ln_enable_forced_logout', '');//Checkbox
		$ln_security->configs->set_value('ln_logout_time_period', '60');
		$ln_security->configs->set_value('ln_enable_invalid_username_lockdown', '');//Checkbox
		$ln_security->configs->set_value('ln_instantly_lockout_specific_usernames', array()); // Textarea (list of strings)
		$ln_security->configs->set_value('ln_unlock_request_secret_key', LN_Security_Utility::generate_alpha_numeric_random_string(20));//Hidden secret value which will be used to do some unlock request processing. This will be assigned a random string generated when lockdown settings saved
		$ln_security->configs->set_value('ln_lockdown_enable_whitelisting', '');//Checkbox
		$ln_security->configs->set_value('ln_lockdown_allowed_ip_addresses', '');

		// HTTP authentication
		$ln_security->configs->set_value('ln_http_authentication_admin', ''); // Checkbox
		$ln_security->configs->set_value('ln_http_authentication_frontend', ''); // Checkbox
		$ln_security->configs->set_value('ln_http_authentication_username', 'root');
		$ln_security->configs->set_value('ln_http_authentication_password', wp_hash_password('ln_http_password!'));
		$ln_security->configs->set_value('ln_converted_http_authentication_password', '1');
		$ln_security->configs->set_value('ln_http_authentication_failure_message', '<h1>Unauthorized</h1>');

		// CAPTCHA feature
		$ln_security->configs->set_value('ln_default_captcha', '');
		$ln_security->configs->set_value('ln_enable_login_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_custom_login_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_password_protected_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_woo_login_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_woo_lostpassword_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_woo_register_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_woo_checkout_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_lost_password_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_contact_form_7_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_captcha_secret_key', LN_Security_Utility::generate_alpha_numeric_random_string(20)); // Hidden secret value which will be used to do some CAPTCHA processing. This will be assigned a random string generated when CAPTCHA settings saved

		//Login Whitelist feature
		$ln_security->configs->set_value('ln_enable_whitelisting', '');//Checkbox
		$ln_security->configs->set_value('ln_allowed_ip_addresses', '');

		//User registration
		$ln_security->configs->set_value('ln_enable_manual_registration_approval', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_registration_page_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_registration_honeypot', '');//Checkbox
		$ln_security->configs->set_value('ln_enforce_strong_password', '');//Checkbox

		//DB Security feature
		//$ln_security->configs->set_value('ln_new_manual_db_pefix', ''); //text field
		$ln_security->configs->set_value('ln_enable_random_prefix', '');//Checkbox

		//Filesystem Security feature
		LN_Security_Utility::enable_file_edits();
		$ln_security->configs->set_value('ln_disable_file_editing', '');//Checkbox
		$ln_security->configs->set_value('ln_prevent_default_wp_file_access', '');//Checkbox
		$ln_security->configs->set_value('ln_auto_delete_default_wp_files', ''); // Checkbox
		$ln_security->configs->set_value('ln_system_log_file', 'error_log');

		//Blacklist feature
		$ln_security->configs->set_value('ln_enable_blacklisting', '');//Checkbox
		$ln_security->configs->set_value('ln_banned_ip_addresses', '');
		$ln_security->configs->set_value('ln_banned_user_agents', '');

		//Firewall features
		$ln_security->configs->set_value('ln_enable_basic_firewall', '');//Checkbox
		$ln_security->configs->set_value('ln_max_file_upload_size', LN_FIREWALL_MAX_FILE_UPLOAD_LIMIT_MB); //Default
		$ln_security->configs->set_value('ln_disable_xmlrpc_pingback_methods', '');//Checkbox - Disables only pingback methods in XMLRPC functionality
		$ln_security->configs->set_value('ln_disable_rss_and_atom_feeds', ''); // Checkbox
		$ln_security->configs->set_value('ln_block_debug_log_file_access', '');//Checkbox
		$ln_security->configs->set_value('ln_disable_index_views', '');//Checkbox
		$ln_security->configs->set_value('ln_disable_trace_and_track', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_5g_firewall', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_6g_firewall', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_custom_rules', '');//Checkbox
		$ln_security->configs->set_value('ln_place_custom_rules_at_top', '');//Checkbox
		$ln_security->configs->set_value('ln_custom_rules', '');

		// Upgrade unsafe HTTP calls
		$ln_security->configs->set_value('ln_upgrade_unsafe_http_calls', ''); // Checkbox
		$ln_security->configs->set_value('ln_upgrade_unsafe_http_calls_url_exceptions', '');

		//404 detection
		$ln_security->configs->set_value('ln_enable_404_logging', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_404_IP_lockout', '');//Checkbox
		$ln_security->configs->set_value('ln_404_lockout_time_length', '60');
		$ln_security->configs->set_value('ln_404_lock_redirect_url', 'http://127.0.0.1');

		//Brute Force features
		$ln_security->configs->set_value('ln_enable_rename_login_page', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_rename_login_redirect', '');//Checkbox
		$ln_security->configs->set_value('ln_rename_login_redirect_slug', '');
		$ln_security->configs->set_value('ln_enable_login_honeypot', '');//Checkbox
		$ln_security->configs->set_value('ln_disable_application_password', '');//Checkbox

		$ln_security->configs->set_value('ln_enable_brute_force_attack_prevention', '');//Checkbox
		$ln_security->configs->set_value('ln_brute_force_secret_word', '');
		$ln_security->configs->set_value('ln_cookie_brute_test', '');
		$ln_security->configs->set_value('ln_cookie_based_brute_force_redirect_url', 'http://127.0.0.1');
		$ln_security->configs->set_value('ln_brute_force_attack_prevention_pw_protected_exception', '');//Checkbox
		$ln_security->configs->set_value('ln_brute_force_attack_prevention_ajax_exception', '');//Checkbox

		//Maintenance menu - Visitor lockout feature
		$ln_security->configs->set_value('ln_site_lockout', '');//Checkbox
		$ln_security->configs->set_value('ln_site_lockout_msg', '');//Text area/msg box

		// Spam prevention menu
		$ln_security->configs->set_value('ln_enable_comment_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_autoblock_spam_ip', '');//Checkbox
		$ln_security->configs->set_value('ln_spam_ip_min_comments_block', '');
		$ln_security->configs->set_value('ln_enable_bp_register_captcha', '');
		$ln_security->configs->set_value('ln_enable_bbp_new_topic_captcha', '');//Checkbox
		$ln_security->configs->set_value('ln_enable_spambot_detecting', '');
		$ln_security->configs->set_value('ln_spambot_detect_usecookies', '');
		$ln_security->configs->set_value('ln_spam_comments_should', '');
		
		$ln_security->configs->set_value('ln_enable_trash_spam_comments', '');
		$ln_security->configs->set_value('ln_trash_spam_comments_after_days', '14');

		//Filescan features
		//File change detection feature
		$ln_security->configs->set_value('ln_enable_automated_fcd_scan', '');//Checkbox
		$ln_security->configs->set_value('ln_fcd_scan_frequency', '4');
		$ln_security->configs->set_value('ln_fcd_scan_interval', '2'); //Dropdown box where (0,1,2) => (hours,days,weeks)
		$ln_security->configs->set_value('ln_fcd_exclude_filetypes', '');
		$ln_security->configs->set_value('ln_fcd_exclude_files', '');
		$ln_security->configs->set_value('ln_send_fcd_scan_email', '');//Checkbox
		$ln_security->configs->set_value('ln_fcd_scan_email_address', $blog_email_address);
		$ln_security->configs->set_value('ln_fcds_change_detected', false); //used to display a global alert on site when file change detected

		//Misc Options
		//Copy protection feature
		$ln_security->configs->set_value('ln_copy_protection', '');//Checkbox
		//Prevent others from displaying your site in iframe
		$ln_security->configs->set_value('ln_prevent_site_display_inside_frame', '');//Checkbox
		//Prevent users enumeration
		$ln_security->configs->set_value('ln_prevent_users_enumeration', '');//Checkbox

		//REST API Security
		$ln_security->configs->set_value('ln_disallow_unauthorized_rest_requests', '');//Checkbox
		$ln_security->configs->set_value('ln_roles_disallowed_rest_requests', array());
		$ln_security->configs->set_value('ln_whitelisted_rest_routes', array());

		// IP retrieval setting
		$ln_security->configs->set_value('ln_ip_retrieve_method', '0'); // Default is $_SERVER['REMOTE_ADDR']

		// Cloudflare Turnstile
		$ln_security->configs->set_value('ln_turnstile_site_key', '');
		$ln_security->configs->set_value('ln_turnstile_secret_key', '');

		// Google reCAPTCHA
		$ln_security->configs->set_value('ln_recaptcha_site_key', '');
		$ln_security->configs->set_value('ln_recaptcha_secret_key', '');
		$ln_security->configs->set_value('ln_default_recaptcha', ''); // Not used since 5.1.2

		// Deactivation Handler
		$ln_security->configs->set_value('ln_on_uninstall_delete_db_tables', '1'); //Checkbox
		$ln_security->configs->set_value('ln_on_uninstall_delete_configs', '1'); //Checkbox

		// Reset the PHP end of support notice
		$ln_security->configs->delete_value('php_73_eol_dismiss_forever');

		//TODO - keep adding default options for any fields that require it

		if (is_main_site()) {
			$ln_firewall_config->set_value('ln_enable_blacklisting', ''); // Checkbox
			$ln_firewall_config->set_value('ln_enable_pingback_firewall', false);//Checkbox - blocks all access to XMLRPC
			$ln_firewall_config->set_value('ln_forbid_proxy_comments', false);//Checkbox
			$ln_firewall_config->set_value('ln_deny_bad_query_strings', false);//Checkbox
			$ln_firewall_config->set_value('ln_advanced_char_string_filter', false);//Checkbox
			$ln_firewall_config->set_value('ln_ban_post_blank_headers', false); // Checkbox
			$ln_firewall_config->set_value('ln_block_fake_googlebots', false); // Checkbox
			$ln_firewall_config->set_value('ln_googlebot_ip_ranges', array());

			self::turn_off_all_6g_firewall_configs();
			self::set_cookie_based_bruteforce_firewall_configs();
			self::set_user_agent_firewall_configs();
			self::set_ip_retrieve_method_configs();
			self::set_blacklist_ip_firewall_configs();
		}

		// Save it
		return $ln_security->configs->save_config();
	}

	/**
	 * Add config settings.
	 *
	 * @param boolean $is_activating - Plugin activation add_option_values called
	 *
	 * @return Void
	 */
	public static function add_option_values($is_activating = false) {

		global $ln_security;

		$blog_email_address = get_bloginfo('admin_email'); //Get the blog admin email address - we will use as the default value

		$ln_security->configs->load_config();

		//Debug
		$ln_security->configs->add_value('ln_enable_debug', '');//Checkbox

		//PHP backtrace
		$ln_security->configs->add_value('ln_enable_php_backtrace_in_email', '');//Checkbox

		//WP Generator Meta Tag feature
		$ln_security->configs->add_value('ln_remove_wp_generator_meta_info', '');//Checkbox

		//Prevent Image Hotlinks
		$ln_security->configs->add_value('ln_prevent_hotlinking', '');//Checkbox

		//General Settings Page

		//User password feature
		
		//Lockout feature
		$ln_security->configs->add_value('ln_enable_login_lockdown', '');//Checkbox
		$ln_security->configs->add_value('ln_allow_unlock_requests', '1'); // Checkbox
		$ln_security->configs->add_value('ln_max_login_attempts', '3');
		$ln_security->configs->add_value('ln_retry_time_period', '5');
		$ln_security->configs->add_value('ln_lockout_time_length', '5');
		$ln_security->configs->add_value('ln_max_lockout_time_length', '60');
		$ln_security->configs->add_value('ln_set_generic_login_msg', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_email_notify', '');//Checkbox
		$ln_security->configs->add_value('ln_email_address', $blog_email_address);//text field
		$ln_security->configs->add_value('ln_enable_forced_logout', '');//Checkbox
		$ln_security->configs->add_value('ln_logout_time_period', '60');
		$ln_security->configs->add_value('ln_enable_invalid_username_lockdown', '');//Checkbox
		$ln_security->configs->add_value('ln_instantly_lockout_specific_usernames', array()); // Textarea (list of strings)
		$ln_security->configs->add_value('ln_unlock_request_secret_key', LN_Security_Utility::generate_alpha_numeric_random_string(20));//Hidden secret value which will be used to do some unlock request processing. This will be assigned a random string generated when lockdown settings saved
		$ln_security->configs->add_value('ln_lockdown_enable_whitelisting', '');//Checkbox
		$ln_security->configs->add_value('ln_lockdown_allowed_ip_addresses', '');

		// HTTP authentication
		$ln_security->configs->add_value('ln_http_authentication_admin', ''); // Checkbox
		$ln_security->configs->add_value('ln_http_authentication_frontend', ''); // Checkbox
		$ln_security->configs->add_value('ln_http_authentication_username', 'root');
		$ln_security->configs->add_value('ln_http_authentication_password', wp_hash_password('ln_http_password!'));
		$ln_security->configs->add_value('ln_converted_http_authentication_password', '1');
		$ln_security->configs->add_value('ln_http_authentication_failure_message', '<h1>Unauthorized</h1>');

		//Login Whitelist feature
		$ln_security->configs->add_value('ln_enable_whitelisting', '');//Checkbox
		$ln_security->configs->add_value('ln_allowed_ip_addresses', '');

		// CAPTCHA feature
		$ln_security->configs->add_value('ln_default_captcha', '');
		$ln_security->configs->add_value('ln_enable_login_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_custom_login_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_password_protected_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_woo_login_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_woo_register_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_woo_checkout_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_woo_lostpassword_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_contact_form_7_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_captcha_secret_key', LN_Security_Utility::generate_alpha_numeric_random_string(20)); // Hidden secret value which will be used to do some CAPTCHA processing. This will be assigned a random string generated when CAPTCHA settings saved

		//User registration
		$ln_security->configs->add_value('ln_enable_manual_registration_approval', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_registration_page_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_registration_honeypot', ''); // Checkbox
		$ln_security->configs->add_value('ln_enforce_strong_password', ''); // Checkbox

		//DB Security feature
		//$ln_security->configs->add_value('ln_new_manual_db_pefix', ''); //text field
		$ln_security->configs->add_value('ln_enable_random_prefix', '');//Checkbox

		//Filesystem Security feature
		$ln_security->configs->add_value('ln_disable_file_editing', '');//Checkbox
		$ln_security->configs->add_value('ln_prevent_default_wp_file_access', '');//Checkbox
		$ln_security->configs->add_value('ln_auto_delete_default_wp_files', ''); // Checkbox
		$ln_security->configs->add_value('ln_system_log_file', 'error_log');

		//Blacklist feature
		$ln_security->configs->add_value('ln_enable_blacklisting', '');//Checkbox
		$ln_security->configs->add_value('ln_banned_ip_addresses', '');

		//Firewall features
		$ln_security->configs->add_value('ln_enable_basic_firewall', '');//Checkbox
		$ln_security->configs->add_value('ln_max_file_upload_size', LN_FIREWALL_MAX_FILE_UPLOAD_LIMIT_MB);
		$ln_security->configs->add_value('ln_disable_xmlrpc_pingback_methods', '');//Checkbox - Disables only pingback methods in XMLRPC functionality
		$ln_security->configs->add_value('ln_disable_rss_and_atom_feeds', ''); // Checkbox
		$ln_security->configs->add_value('ln_block_debug_log_file_access', '');//Checkbox
		$ln_security->configs->add_value('ln_disable_index_views', '');//Checkbox
		$ln_security->configs->add_value('ln_disable_trace_and_track', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_5g_firewall', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_6g_firewall', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_custom_rules', '');//Checkbox
		$ln_security->configs->add_value('ln_place_custom_rules_at_top', '');//Checkbox
		$ln_security->configs->add_value('ln_custom_rules', '');

		// Upgrade unsafe HTTP calls
		$ln_security->configs->add_value('ln_upgrade_unsafe_http_calls', ''); // Checkbox
		$ln_security->configs->add_value('ln_upgrade_unsafe_http_calls_url_exceptions', '');

		//404 detection
		$ln_security->configs->add_value('ln_enable_404_logging', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_404_IP_lockout', '');//Checkbox
		$ln_security->configs->add_value('ln_404_lockout_time_length', '60');
		$ln_security->configs->add_value('ln_404_lock_redirect_url', 'http://127.0.0.1');

		//Brute Force features
		$ln_security->configs->add_value('ln_enable_rename_login_page', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_rename_login_redirect', '');//Checkbox
		$ln_security->configs->add_value('ln_rename_login_redirect_slug', '');
		$ln_security->configs->add_value('ln_enable_login_honeypot', '');//Checkbox
		$ln_security->configs->add_value('ln_disable_application_password', ''); // Checkbox

		$ln_security->configs->add_value('ln_enable_brute_force_attack_prevention', '');//Checkbox
		$ln_security->configs->add_value('ln_brute_force_secret_word', '');
		$ln_security->configs->add_value('ln_cookie_brute_test', '');
		$ln_security->configs->add_value('ln_cookie_based_brute_force_redirect_url', 'http://127.0.0.1');
		$ln_security->configs->add_value('ln_brute_force_attack_prevention_pw_protected_exception', '');//Checkbox
		$ln_security->configs->add_value('ln_brute_force_attack_prevention_ajax_exception', '');//Checkbox

		//Maintenance menu - Visitor lockout feature
		$ln_security->configs->add_value('ln_site_lockout', '');//Checkbox
		$ln_security->configs->add_value('ln_site_lockout_msg', '');//Text area/msg box

		// Spam prevention menu
		$ln_security->configs->add_value('ln_enable_spambot_blocking', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_comment_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_spam_ip_min_comments_block', '');
		$ln_security->configs->add_value('ln_enable_bp_register_captcha', '');
		$ln_security->configs->add_value('ln_enable_bbp_new_topic_captcha', '');//Checkbox
		$ln_security->configs->add_value('ln_enable_spambot_detecting', '');
		$ln_security->configs->add_value('ln_spambot_detect_usecookies', '');
		$ln_security->configs->add_value('ln_spam_comments_should', '');
		$ln_security->configs->add_value('ln_enable_trash_spam_comments', '');
		$ln_security->configs->add_value('ln_trash_spam_comments_after_days', '14');

		//Filescan features
		//File change detection feature
		$ln_security->configs->add_value('ln_enable_automated_fcd_scan', '');//Checkbox
		$ln_security->configs->add_value('ln_fcd_scan_frequency', '4');
		$ln_security->configs->add_value('ln_fcd_scan_interval', '2'); //Dropdown box where (0,1,2) => (hours,days,weeks)
		$ln_security->configs->add_value('ln_fcd_exclude_filetypes', '');
		$ln_security->configs->add_value('ln_fcd_exclude_files', '');
		$ln_security->configs->add_value('ln_send_fcd_scan_email', '');//Checkbox
		$ln_security->configs->add_value('ln_fcd_scan_email_address', $blog_email_address);
		$ln_security->configs->add_value('ln_fcds_change_detected', false); //used to display a global alert on site when file change detected

		//Misc Options
		//Copy protection feature
		$ln_security->configs->add_value('ln_copy_protection', '');//Checkbox
		//Prevent others from displaying your site in iframe
		$ln_security->configs->add_value('ln_prevent_site_display_inside_frame', '');//Checkbox
		//Prevent users enumeration
		$ln_security->configs->add_value('ln_prevent_users_enumeration', '');//Checkbox

		//REST API Security
		$ln_security->configs->add_value('ln_disallow_unauthorized_rest_requests', '');//Checkbox
		$ln_security->configs->add_value('ln_roles_disallowed_rest_requests', array());
		$ln_security->configs->add_value('ln_whitelisted_rest_routes', array());

		// IP retrieval setting
		// Commented the below code line because the IP retrieve method will be configured when the LaunchNest plugin is activated for the first time.
		// $ln_security->configs->add_value('ln_ip_retrieve_method', '0'); // Default is $_SERVER['REMOTE_ADDR']

		// Cloudflare Turnstile
		$ln_security->configs->add_value('ln_turnstile_site_key', '');
		$ln_security->configs->add_value('ln_turnstile_secret_key', '');

		// Google reCAPTCHA
		$ln_security->configs->add_value('ln_recaptcha_site_key', '');
		$ln_security->configs->add_value('ln_recaptcha_secret_key', '');
		$ln_security->configs->add_value('ln_default_recaptcha', ''); // Not used since 5.1.2

		// Deactivation Handler
		$ln_security->configs->add_value('ln_on_uninstall_delete_db_tables', '1'); //Checkbox
		$ln_security->configs->add_value('ln_on_uninstall_delete_configs', '1'); //Checkbox

		$ln_security->configs->add_value('installed-at', current_time('timestamp', true));

		//TODO - keep adding default options for any fields that require it

		//Save it
		$ln_security->configs->save_config();

		// For Cookie based brute force prevention backward compatibility
		if (!headers_sent() && '1' == $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention')) {
			$brute_force_secret_word = $ln_security->configs->get_value('ln_brute_force_secret_word');
			if (empty($brute_force_secret_word)) {
				$brute_force_secret_word = LN_DEFAULT_BRUTE_FORCE_FEATURE_SECRET_WORD;
			}
			LN_Security_Utility::set_cookie_value(LN_Security_Utility::get_brute_force_secret_cookie_name(), LN_Helper::get_hash($brute_force_secret_word));
		}
		
		// Login whitelisting started to work on non-apache server from db_version 1.9.5
		if (is_main_site() && version_compare(get_option('lnsec_db_version'), '1.9.6', '<') && '1' == $ln_security->configs->get_value('ln_enable_whitelisting') && !empty($ln_security->configs->get_value('ln_allowed_ip_addresses'))) {
			$ln_security->configs->set_value('ln_enable_whitelisting', '0');
			$ln_security->configs->set_value('ln_is_login_whitelist_disabled_on_upgrade', '1');
			$ln_security->configs->save_config();
		}
		
		if (is_main_site() && version_compare(get_option('lnsec_db_version'), '2.0.0', '<') && '1' == $ln_security->configs->get_value('ln_enable_blacklisting') && !empty($ln_security->configs->get_value('ln_banned_ip_addresses')) && (false !== strpos($ln_security->configs->get_value('ln_banned_ip_addresses'), '*') || false !== strpos($ln_security->configs->get_value('ln_banned_ip_addresses'), '/'))) {
			$ln_security->configs->set_value('ln_enable_blacklisting', '0');
			$ln_security->configs->set_value('ln_is_ip_blacklist_settings_notice_on_upgrade', '1');
			$ln_security->configs->save_config();
			self::set_user_agent_firewall_configs();
			self::send_blacklist_manager_disabled_email();
		}
		
		if (is_main_site() && version_compare(get_option('lnsec_db_version'), '2.0.0', '<') && '1' == $ln_security->configs->get_value('ln_enable_spambot_blocking')) {
			$ln_security->configs->set_value('ln_enable_spambot_detecting', '1');
			$ln_security->configs->set_value('ln_spambot_detect_usecookies', '');
			$ln_security->configs->set_value('ln_spam_comments_should', '0');
			$ln_security->configs->save_config();
		}


		if (is_main_site() && version_compare(get_option('lnsec_db_version'), '2.0.3', '<')) {
			$ln_security->configs->set_value('ln_enable_pingback_firewall', '0');//Checkbox - blocks all access to XMLRPC
			$ln_security->configs->set_value('ln_forbid_proxy_comments', '0');//Checkbox
			$ln_security->configs->set_value('ln_deny_bad_query_strings', '0');//Checkbox
			$ln_security->configs->set_value('ln_advanced_char_string_filter', '0');//Checkbox
			$ln_security->configs->save_config();
		}

		if (is_main_site() && $is_activating) {
			LN_Security_Utility_Htaccess::write_to_htaccess(false);
		}

		// Add expiration for antibot keys for previous versions
		if (version_compare(get_option('lnsec_db_version'), '2.1.1', '<')) {
			LN_Security_Comment::generate_antibot_keys(true);
		}
		
		// Add ContactForm7 related authentication scheme for salt postfix
		if (version_compare(get_option('lnsec_db_version'), '2.1.4', '<') && '1' == $ln_security->configs->get_value('ln_enable_salt_postfix')) {
			$salt_postfixes = $ln_security->configs->get_value('ln_salt_postfixes');
			$salt_postfixes['wpcf7_submission'] = wp_generate_password(64, true, true);
			$ln_security->configs->set_value('ln_salt_postfixes', $salt_postfixes, true);
		}
	}

	/**
	 * Method to update the plugin db version.
	 *
	 * @return void
	 */
	public static function update_lnsec_db_version() {
		update_option('lnsec_db_version', LN_SECURITY_DB_VERSION);
	}

	/**
	 * Upgrades from the old config to the firewall's config
	 *
	 * @return void
	 */
	public static function upgrade_basic_firewall_rules_configs() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		$settings = array(
			'ln_enable_pingback_firewall',
			'ln_forbid_proxy_comments',
			'ln_deny_bad_query_strings',
			'ln_advanced_char_string_filter',
		);

		// The settings that have been activated by the user
		$active = array();

		foreach ($settings as $setting) {
			if (('1' === $ln_security->configs->get_value($setting))) {
				$active[] = $setting;
				$ln_firewall_config->set_value($setting, false);
				$ln_security->configs->delete_value($setting);
				$ln_security->configs->save_config();
			}

		}

		if (!empty($active)) {
			$ln_security->configs->set_value('ln_firewall_active_upgrade', wp_json_encode($active));
			$ln_security->configs->save_config();
			self::send_basic_firewall_upgrade_email();
		}
	}

	/**
	 * Send an email notifying that the upgraded settings have been disabled
	 *
	 * @return void
	 */
	private static function send_basic_firewall_upgrade_email() {
		global $ln_security;
		$dashboard_link = 'admin.php?page=lnsec';
		$dashboard_link = is_multisite() ? network_admin_url($dashboard_link) : admin_url($dashboard_link);
		$subject = __('Basic firewall settings disabled', 'launchnest-security');
		/* translators: %s: Dashboard link. */
		$email_msg = __('Our basic firewall rules have been upgraded and to prevent any unexpected site issues we have disabled the features.', 'launchnest-security') . "\n\n" . __('You can enable the features again by logging into your WordPress dashboard.', 'launchnest-security') . "\n\n" .sprintf(__('Go to dashboard: %s', 'launchnest-security'), $dashboard_link) . "\n\n" . __('Once logged in you will see a notification where you can decide on which course of action you wish to take.', 'launchnest-security') . "\n";
		$email = get_bloginfo('admin_email');
		$mail_data = array(
			'to' => $email,
			'subject' => $subject,
			'message' => $email_msg
		);

		$mail_sent = LN_Security_Reporting::notification($mail_data);

		if (false === $mail_sent) {
			$ln_security->debug_logger->log_debug("Basic firewall rules notification email failed to send to " . $email, 4);
		}
	}
	
	/**
	 * This function send blacklist ip manager disabled email.
	 *
	 * @return void
	 */
	public static function send_blacklist_manager_disabled_email() {
		global $ln_security;
		$dashboard_link = 'admin.php?page=lnsec';
		$dashboard_link = is_multisite() ? network_admin_url($dashboard_link) : admin_url($dashboard_link);
		$subject = '['. get_option('siteurl'). '] '. __('Blacklist manager disabled notification', 'launchnest-security');
		/* translators: %s: Dashboard link */
		$email_msg = __('The blacklist manager feature has been updated and to prevent any unexpected site lockouts we have disabled the feature.', 'launchnest-security') . "\n\n" . __('You can enable the feature again by logging into your WordPress dashboard.', 'launchnest-security') . "\n\n" .sprintf(__('Go to dashboard: %s', 'launchnest-security'), $dashboard_link) . "\n\n" . __('Once logged in before turning the blacklist manger on please double check your settings to ensure you have not entered your own details.', 'launchnest-security') . "\n";
		$email = get_bloginfo('admin_email');
		$mail_data = array(
			'to' => $email,
			'subject' => $subject,
			'message' => $email_msg
		);

		$mail_sent = LN_Security_Reporting::notification($mail_data);

		if (false === $mail_sent) {
			$ln_security->debug_logger->log_debug("Blacklist IP manager disabled notification email failed to send to " . $email, 4);
		}
	}
	
	/**
	 * Firewall configs set based on version.
	 *
	 * @return void
	 */
	public static function set_firewall_configs() {
		if (is_main_site()) {
			$firewall_version = get_option('lnsec_firewall_version');
			if (version_compare($firewall_version, '1.0.1', '<')) {
				self::set_cookie_based_bruteforce_firewall_configs();
			}
			if (version_compare($firewall_version, '1.0.3', '<')) {
				self::set_ip_retrieve_method_configs();
			}
			if (version_compare($firewall_version, '1.0.4', '<')) {
				self::set_blacklist_ip_firewall_configs();
			}
			if (version_compare($firewall_version, '1.0.5', '<')) {
				self::upgrade_basic_firewall_rules_configs();
			}
			if (version_compare($firewall_version, '1.0.6', '<')) { //1.0.2 set but here making sure the blank user agent is not saved in settings.php which  may show a 403 error due to not empty user agent check removed from the rule
				self::set_user_agent_firewall_configs();
			}
			if (version_compare($firewall_version, '1.0.8', '<')) {
				self::port_block_fake_googlebots_config();
			}
			if (version_compare($firewall_version, '1.0.9', '<')) {
				self::set_genuine_bots_config();
			}
			if (version_compare($firewall_version, '1.0.10', '<')) {
				self::set_blacklist_enabled_firewall_config();
			}
		}
		update_option('lnsec_firewall_version', LN_SECURITY_FIREWALL_VERSION);
	}

	/**
	 * Sets the Firewall config for whether the Blacklist is enabled based on the LN_Security_Config.
	 *
	 * @return void
	 */
	public static function set_blacklist_enabled_firewall_config() {
		global $ln_security;

		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		$ln_firewall_config->set_value('ln_enable_blacklisting', $ln_security->configs->get_value('ln_enable_blacklisting'));
	}

	/**
	 * Blacklist IP firewall configs set.
	 *
	 * @return void.
	 */
	public static function set_blacklist_ip_firewall_configs() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		$ln_firewall_config->set_value('ln_ip_retrieve_method', $ln_security->configs->get_value('ln_ip_retrieve_method'));

		if ('1' == $ln_security->configs->get_value('ln_enable_blacklisting') && !empty($ln_security->configs->get_value('ln_banned_ip_addresses'))) {
			$ln_firewall_config->set_value('ln_blacklist_ips', explode("\n", preg_replace("/\r/", "", trim($ln_security->configs->get_value('ln_banned_ip_addresses')))));
		} else {
			$ln_firewall_config->set_value('ln_blacklist_ips', array());
		}
	}
	
	/**
	 * Cookie based bruteforce firewall configs set.
	 *
	 * @return void.
	 */
	public static function set_cookie_based_bruteforce_firewall_configs() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		
		$ln_firewall_config->set_value('ln_enable_rename_login_page', $ln_security->configs->get_value('ln_enable_rename_login_page'));
		
		$ln_firewall_config->set_value('ln_login_page_slug', $ln_security->configs->get_value('ln_login_page_slug'));
		
		$ln_enable_brute_force_attack_prevention = $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention');
		$ln_firewall_config->set_value('ln_enable_brute_force_attack_prevention', $ln_enable_brute_force_attack_prevention);
		
		$ln_firewall_config->set_value('ln_brute_force_secret_word', $ln_security->configs->get_value('ln_brute_force_secret_word'));
		
		$ln_firewall_config->set_value('ln_cookie_based_brute_force_redirect_url', $ln_security->configs->get_value('ln_cookie_based_brute_force_redirect_url'));
		
		$ln_firewall_config->set_value('ln_brute_force_attack_prevention_pw_protected_exception', $ln_security->configs->get_value('ln_brute_force_attack_prevention_pw_protected_exception'));
		
		$ln_firewall_config->set_value('ln_brute_force_attack_prevention_ajax_exception', $ln_security->configs->get_value('ln_brute_force_attack_prevention_ajax_exception'));
		
		$ln_firewall_config->set_value('ln_brute_force_secret_cookie_name', LN_Security_Utility::get_brute_force_secret_cookie_name());
	}
	
	/**
	 * User agent firewall configs set.
	 *
	 * @return void.
	 */
	public static function set_user_agent_firewall_configs() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		if ('1' == $ln_security->configs->get_value('ln_enable_blacklisting') && !empty($ln_security->configs->get_value('ln_banned_user_agents'))) {
			$ln_firewall_config->set_value('ln_blacklist_user_agents', explode("\n", preg_replace("/\r/", "", trim($ln_security->configs->get_value('ln_banned_user_agents')))));
		} else {
			$ln_firewall_config->set_value('ln_blacklist_user_agents', array());
		}
	}

	/**
	 * Port block fake Googlebots config to firewall config.
	 *
	 * @global LN_Security $ln_security
	 * @global LN\Firewall\Config $ln_firewall_config
	 *
	 * @return void
	 */
	private static function port_block_fake_googlebots_config() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		if ('1' == $ln_security->configs->get_value('ln_block_fake_googlebots')) {
			$ln_firewall_config->set_value('ln_block_fake_googlebots', true);

			$validated_ip_list_array = LN_Security_Utility::get_googlebot_ip_ranges();

			if (!is_wp_error($validated_ip_list_array)) {
				$ln_firewall_config->set_value('ln_googlebot_ip_ranges', $validated_ip_list_array);
			}
		} else {
			$ln_firewall_config->set_value('ln_block_fake_googlebots', false);
		}
	}
	
	/**
	 * Set Genuine bots config to firewall config.
	 *
	 * @return void
	 */
	private static function set_genuine_bots_config() {
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		
		$validated_googlebot_ips = LN_Security_Utility::get_googlebot_ip_ranges();
		if (!is_wp_error($validated_googlebot_ips)) {
			$ln_firewall_config->set_value('ln_googlebot_ip_ranges', $validated_googlebot_ips);
		}
		
		$validated_bingbot_ips = LN_Security_Utility::get_bingbot_ip_ranges();
		if (!is_wp_error($validated_bingbot_ips)) {
			$ln_firewall_config->set_value('ln_bingbot_ip_ranges', $validated_bingbot_ips);
		}
	}

	/**
	 * IP retrieve method configs set.
	 *
	 * @return void.
	 */
	public static function set_ip_retrieve_method_configs() {
		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		$ln_firewall_config->set_value('ln_ip_retrieve_method', $ln_security->configs->get_value('ln_ip_retrieve_method'));
	}
	
	/**
	 * Turn off all security features.
	 *
	 * @return void.
	 */
	public static function turn_off_all_security_features() {
		global $ln_security;
		LN_Security_Configure_Settings::set_default_settings();

		//Refresh the .htaccess file based on the new settings
		$serverType = LN_Security_Utility::get_server_type();
		if (!in_array($serverType, array('-1', 'nginx', 'iis'))) {
			$res = LN_Security_Utility_Htaccess::write_to_htaccess();
		} else {
			$res = true;
		}
		if (!$res) {
			$ln_security->debug_logger->log_debug(__METHOD__ . " - Could not write to the .htaccess file. Check the file permissions.", 4);
		}
	}
	
	/**
	 * Turn off 6g firewall configs.
	 *
	 * @return void.
	 */
	public static function turn_off_all_6g_firewall_configs() {
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);
		$ln_firewall_config->set_value('ln_6g_block_request_methods', array());
		$ln_firewall_config->set_value('ln_6g_block_query', false);
		$ln_firewall_config->set_value('ln_6g_block_request', false);
		$ln_firewall_config->set_value('ln_6g_block_referrers', false);
		$ln_firewall_config->set_value('ln_6g_block_agents', false);
	}
	
	
	/**
	 * Turn off all firewall configs.
	 *
	 * @return void.
	 */
	public static function turn_off_firewall_configs() {
		global $ln_firewall_config, $ln_security;
		$ln_security->configs->set_value('ln_disable_xmlrpc_pingback_methods', '');
		$ln_security->configs->set_value('ln_disable_rss_and_atom_feeds', '');
		$ln_security->configs->set_value('ln_enable_basic_firewall', '');
		$ln_security->configs->set_value('ln_max_file_upload_size', LN_FIREWALL_MAX_FILE_UPLOAD_LIMIT_MB); //Default
		$ln_security->configs->set_value('ln_block_debug_log_file_access', '');
		$ln_security->configs->set_value('ln_disable_index_views', '');
		$ln_security->configs->set_value('ln_disable_trace_and_track', '');
		$ln_security->configs->set_value('ln_enable_blacklisting', '');
		$ln_security->configs->set_value('ln_enable_5g_firewall', '');
		$ln_security->configs->set_value('ln_disallow_unauthorized_rest_requests', '');
		$ln_security->configs->save_config();

		$ln_firewall_config->set_value('ln_enable_blacklisting', '');

		self::turn_off_all_6g_firewall_configs();
		$ln_firewall_config->set_value('ln_enable_pingback_firewall', false);
		$ln_firewall_config->set_value('ln_forbid_proxy_comments', false);
		$ln_firewall_config->set_value('ln_deny_bad_query_strings', false);
		$ln_firewall_config->set_value('ln_advanced_char_string_filter', false);
		$ln_firewall_config->set_value('ln_ban_post_blank_headers', false);
		$ln_firewall_config->set_value('ln_block_fake_googlebots', false);
		$ln_firewall_config->set_value('ln_googlebot_ip_ranges', array());
		$ln_firewall_config->set_value('ln_blacklist_user_agents', array());
		$ln_firewall_config->set_value('ln_blacklist_ips', array());
		Allow_List::add_ips(array()); // Remove firewall whitelisted IPs
	}

	/**
	 * Sanitize settings value when imported from file
	 *
	 * @param mixed $settings Imported Settings
	 *
	 * @return mixed $configs Sanitized settings
	 */
	public static function sanitize_setting_values($settings) {
		$configs = array();
		if (!empty($settings['ln_enable_debug'])) $configs['ln_enable_debug'] = sanitize_text_field($settings['ln_enable_debug']);
		if (!empty($settings['ln_enable_php_backtrace_in_email'])) $configs['ln_enable_php_backtrace_in_email'] = sanitize_text_field($settings['ln_enable_php_backtrace_in_email']);
		if (!empty($settings['ln_remove_wp_generator_meta_info'])) $configs['ln_remove_wp_generator_meta_info'] = sanitize_text_field($settings['ln_remove_wp_generator_meta_info']);
		if (!empty($settings['ln_prevent_hotlinking'])) $configs['ln_prevent_hotlinking'] = sanitize_text_field($settings['ln_prevent_hotlinking']);
		if (!empty($settings['ln_enable_login_lockdown'])) $configs['ln_enable_login_lockdown']  = sanitize_text_field($settings['ln_enable_login_lockdown']);
		if (!empty($settings['ln_allow_unlock_requests'])) $configs['ln_allow_unlock_requests'] = sanitize_text_field($settings['ln_allow_unlock_requests']);
		if (!empty($settings['ln_max_login_attempts'])) $configs['ln_max_login_attempts'] = sanitize_text_field($settings['ln_max_login_attempts']);
		if (!empty($settings['ln_retry_time_period'])) $configs['ln_retry_time_period'] = sanitize_text_field($settings['ln_retry_time_period']);
		if (!empty($settings['ln_lockout_time_length'])) $configs['ln_lockout_time_length'] = sanitize_text_field($settings['ln_lockout_time_length']);
		if (!empty($settings['ln_max_lockout_time_length'])) $configs['ln_max_lockout_time_length'] = sanitize_text_field($settings['ln_max_lockout_time_length']);
		if (!empty($settings['ln_set_generic_login_msg'])) $configs['ln_set_generic_login_msg'] = sanitize_textarea_field($settings['ln_set_generic_login_msg']);
		if (!empty($settings['ln_enable_email_notify'])) $configs['ln_enable_email_notify'] = sanitize_text_field($settings['ln_enable_email_notify']);
		if (!empty($settings['ln_email_address'])) $configs['ln_email_address'] = is_array($settings['ln_email_address']) ? array_map('sanitize_email', $settings['ln_email_address']) : sanitize_email($settings['ln_email_address']);
		if (!empty($settings['ln_enable_forced_logout'])) $configs['ln_enable_forced_logout'] = sanitize_text_field($settings['ln_enable_forced_logout']);
		if (!empty($settings['ln_logout_time_period'])) $configs['ln_logout_time_period'] = sanitize_text_field($settings['ln_logout_time_period']);
		if (!empty($settings['ln_enable_invalid_username_lockdown'])) $configs['ln_enable_invalid_username_lockdown'] = sanitize_text_field($settings['ln_enable_invalid_username_lockdown']);
		if (!empty($settings['ln_instantly_lockout_specific_usernames'])) $configs['ln_instantly_lockout_specific_usernames'] = array_map('sanitize_text_field', $settings['ln_instantly_lockout_specific_usernames']);
		if (!empty($settings['ln_unlock_request_secret_key'])) $configs['ln_unlock_request_secret_key'] = sanitize_text_field($settings['ln_unlock_request_secret_key']);
		if (!empty($settings['ln_lockdown_enable_whitelisting'])) $configs['ln_lockdown_enable_whitelisting'] = sanitize_text_field($settings['ln_lockdown_enable_whitelisting']);
		if (!empty($settings['ln_lockdown_allowed_ip_addresses'])) $configs['ln_lockdown_allowed_ip_addresses'] = sanitize_textarea_field($settings['ln_lockdown_allowed_ip_addresses']);
		if (!empty($settings['ln_http_authentication_admin'])) $configs['ln_http_authentication_admin'] = sanitize_text_field($settings['ln_http_authentication_admin']);
		if (!empty($settings['ln_http_authentication_frontend'])) $configs['ln_http_authentication_frontend'] = sanitize_text_field($settings['ln_http_authentication_frontend']);
		if (!empty($settings['ln_http_authentication_username'])) $configs['ln_http_authentication_username'] = sanitize_text_field($settings['ln_http_authentication_username']);
		if (!empty($settings['ln_http_authentication_password'])) $configs['ln_http_authentication_password'] = sanitize_text_field($settings['ln_http_authentication_password']);
		if (!empty($settings['ln_hibp_user_profile_update'])) $configs['ln_hibp_user_profile_update'] = sanitize_text_field($settings['ln_hibp_user_profile_update']);
		if (!empty($settings['ln_http_password_reset'])) $configs['ln_http_password_reset'] = sanitize_text_field($settings['ln_http_password_reset']);
		if (!empty($settings['ln_http_authentication_failure_message'])) $configs['ln_http_authentication_failure_message'] = wp_kses_post($settings['ln_http_authentication_failure_message']);
		if (!empty($settings['ln_default_captcha'])) $configs['ln_default_captcha'] = sanitize_text_field($settings['ln_default_captcha']);
		if (!empty($settings['ln_enable_login_captcha'])) $configs['ln_enable_login_captcha'] = sanitize_text_field($settings['ln_enable_login_captcha']);
		if (!empty($settings['ln_enable_custom_login_captcha'])) $configs['ln_enable_custom_login_captcha'] = sanitize_text_field($settings['ln_enable_custom_login_captcha']);
		if (!empty($settings['ln_enable_password_protected_captcha'])) $configs['ln_enable_password_protected_captcha'] = sanitize_text_field($settings['ln_enable_password_protected_captcha']);
		if (!empty($settings['ln_enable_woo_login_captcha'])) $configs['ln_enable_woo_login_captcha'] = sanitize_text_field($settings['ln_enable_woo_login_captcha']);
		if (!empty($settings['ln_enable_woo_lostpassword_captcha'])) $configs['ln_enable_woo_lostpassword_captcha'] = sanitize_text_field($settings['ln_enable_woo_lostpassword_captcha']);
		if (!empty($settings['ln_enable_woo_register_captcha'])) $configs['ln_enable_woo_register_captcha'] = sanitize_text_field($settings['ln_enable_woo_register_captcha']);
		if (!empty($settings['ln_enable_woo_checkout_captcha'])) $configs['ln_enable_woo_checkout_captcha'] = sanitize_text_field($settings['ln_enable_woo_checkout_captcha']);
		if (!empty($settings['ln_enable_lost_password_captcha'])) $configs['ln_enable_lost_password_captcha'] = sanitize_text_field($settings['ln_enable_lost_password_captcha']);
		if (!empty($settings['ln_enable_contact_form_7_captcha'])) $configs['ln_enable_contact_form_7_captcha'] = sanitize_text_field($settings['ln_enable_contact_form_7_captcha']);
		if (!empty($settings['ln_captcha_secret_key'])) $configs['ln_captcha_secret_key'] = sanitize_text_field($settings['ln_captcha_secret_key']);
		if (!empty($settings['ln_enable_whitelisting'])) $configs['ln_enable_whitelisting'] = sanitize_text_field($settings['ln_enable_whitelisting']);
		if (!empty($settings['ln_allowed_ip_addresses'])) $configs['ln_allowed_ip_addresses'] = sanitize_textarea_field($settings['ln_allowed_ip_addresses']);
		if (!empty($settings['ln_enable_manual_registration_approval'])) $configs['ln_enable_manual_registration_approval'] = sanitize_text_field($settings['ln_enable_manual_registration_approval']);
		if (!empty($settings['ln_enable_salt_postfix'])) $configs['ln_enable_salt_postfix'] = sanitize_text_field($settings['ln_enable_salt_postfix']);
		if (!empty($settings['ln_enable_registration_page_captcha'])) $configs['ln_enable_registration_page_captcha'] = sanitize_text_field($settings['ln_enable_registration_page_captcha']);
		if (!empty($settings['ln_enable_registration_honeypot'])) $configs['ln_enable_registration_honeypot'] = sanitize_text_field($settings['ln_enable_registration_honeypot']);
		if (!empty($settings['ln_enforce_strong_password'])) $configs['ln_enforce_strong_password'] = sanitize_text_field($settings['ln_enforce_strong_password']);
		if (!empty($settings['ln_enable_random_prefix'])) $configs['ln_enable_random_prefix'] = sanitize_text_field($settings['ln_enable_random_prefix']);
		if (!empty($settings['ln_disable_file_editing'])) $configs['ln_disable_file_editing'] = sanitize_text_field($settings['ln_disable_file_editing']);
		if (!empty($settings['ln_prevent_default_wp_file_access'])) $configs['ln_prevent_default_wp_file_access'] = sanitize_text_field($settings['ln_prevent_default_wp_file_access']);
		if (!empty($settings['ln_auto_delete_default_wp_files'])) $configs['ln_auto_delete_default_wp_files'] = sanitize_text_field($settings['ln_auto_delete_default_wp_files']);
		if (!empty($settings['ln_system_log_file'])) $configs['ln_system_log_file'] = sanitize_text_field($settings['ln_system_log_file']);
		if (!empty($settings['ln_enable_blacklisting'])) $configs['ln_enable_blacklisting'] = sanitize_text_field($settings['ln_enable_blacklisting']);
		if (!empty($settings['ln_banned_ip_addresses'])) $configs['ln_banned_ip_addresses'] = sanitize_textarea_field($settings['ln_banned_ip_addresses']);
		if (!empty($settings['ln_banned_user_agents'])) $configs['ln_banned_user_agents'] = sanitize_textarea_field($settings['ln_banned_user_agents']);
		if (!empty($settings['ln_enable_basic_firewall'])) $configs['ln_enable_basic_firewall'] = sanitize_text_field($settings['ln_enable_basic_firewall']);
		if (!empty($settings['ln_max_file_upload_size'])) $configs['ln_max_file_upload_size'] = sanitize_text_field($settings['ln_max_file_upload_size']);
		if (!empty($settings['ln_disable_xmlrpc_pingback_methods'])) $configs['ln_disable_xmlrpc_pingback_methods'] = sanitize_text_field($settings['ln_disable_xmlrpc_pingback_methods']);
		if (!empty($settings['ln_disable_rss_and_atom_feeds'])) $configs['ln_disable_rss_and_atom_feeds'] = sanitize_text_field($settings['ln_disable_rss_and_atom_feeds']);
		if (!empty($settings['ln_block_debug_log_file_access'])) $configs['ln_block_debug_log_file_access'] = sanitize_text_field($settings['ln_block_debug_log_file_access']);
		if (!empty($settings['ln_disable_index_views'])) $configs['ln_disable_index_views'] = sanitize_text_field($settings['ln_disable_index_views']);
		if (!empty($settings['ln_disable_trace_and_track'])) $configs['ln_disable_trace_and_track'] = sanitize_text_field($settings['ln_disable_trace_and_track']);
		if (!empty($settings['ln_enable_5g_firewall'])) $configs['ln_enable_5g_firewall'] = sanitize_text_field($settings['ln_enable_5g_firewall']);
		if (!empty($settings['ln_enable_6g_firewall'])) $configs['ln_enable_6g_firewall'] = sanitize_text_field($settings['ln_enable_6g_firewall']);
		if (!empty($settings['ln_enable_custom_rules'])) $configs['ln_enable_custom_rules'] = sanitize_text_field($settings['ln_enable_custom_rules']);
		if (!empty($settings['ln_place_custom_rules_at_top'])) $configs['ln_place_custom_rules_at_top'] = sanitize_text_field($settings['ln_place_custom_rules_at_top']);
		if (!empty($settings['ln_custom_rules'])) $configs['ln_custom_rules'] = $settings['ln_custom_rules']; // for .htaccess rules no sanization should be used it may break rules.
		if (!empty($settings['ln_upgrade_unsafe_http_calls'])) $configs['ln_upgrade_unsafe_http_calls'] = sanitize_text_field($settings['ln_upgrade_unsafe_http_calls']);
		if (!empty($settings['ln_upgrade_unsafe_http_calls_url_exceptions'])) $configs['ln_upgrade_unsafe_http_calls_url_exceptions'] = sanitize_textarea_field($settings['ln_upgrade_unsafe_http_calls_url_exceptions']);
		if (!empty($settings['ln_enable_404_logging'])) $configs['ln_enable_404_logging'] = sanitize_text_field($settings['ln_enable_404_logging']);
		if (!empty($settings['ln_enable_404_IP_lockout'])) $configs['ln_enable_404_IP_lockout'] = sanitize_text_field($settings['ln_enable_404_IP_lockout']);
		if (!empty($settings['ln_404_lockout_time_length'])) $configs['ln_404_lockout_time_length'] = sanitize_text_field($settings['ln_404_lockout_time_length']);
		if (!empty($settings['ln_404_lock_redirect_url'])) $configs['ln_404_lock_redirect_url'] = esc_url_raw($settings['ln_404_lock_redirect_url']);
		if (!empty($settings['ln_enable_rename_login_page'])) $configs['ln_enable_rename_login_page'] = sanitize_text_field($settings['ln_enable_rename_login_page']);
		if (!empty($settings['ln_login_page_slug'])) $configs['ln_login_page_slug'] = sanitize_text_field($settings['ln_login_page_slug']);
		if (!empty($settings['ln_enable_rename_login_redirect'])) $configs['ln_enable_rename_login_redirect'] = sanitize_text_field($settings['ln_enable_rename_login_redirect']);
		// Uses isset() rather than !empty() so that an explicitly blank exported value clears any redirect configured on the importing site, instead of being skipped.
		if (isset($settings['ln_rename_login_redirect_slug'])) {
			$rename_login_redirect_slug = sanitize_text_field($settings['ln_rename_login_redirect_slug']);
			// An imported value that is external or resolves back to wp-admin/the login page would create a redirect loop (or a pointless one), so it's dropped rather than imported as-is.
			if ('' !== $rename_login_redirect_slug && (LN_Security_Utility::is_external_redirect_slug($rename_login_redirect_slug) || LN_Security_Utility::is_admin_or_login_redirect_slug($rename_login_redirect_slug))) {
				$rename_login_redirect_slug = '';
			}
			$configs['ln_rename_login_redirect_slug'] = $rename_login_redirect_slug;
		}
		if (!empty($settings['ln_enable_login_honeypot'])) $configs['ln_enable_login_honeypot'] = sanitize_text_field($settings['ln_enable_login_honeypot']);
		if (!empty($settings['ln_disable_application_password'])) $configs['ln_disable_application_password'] = sanitize_text_field($settings['ln_disable_application_password']);
		if (!empty($settings['ln_enable_brute_force_attack_prevention'])) $configs['ln_enable_brute_force_attack_prevention'] = sanitize_text_field($settings['ln_enable_brute_force_attack_prevention']);
		if (!empty($settings['ln_brute_force_secret_word'])) $configs['ln_brute_force_secret_word'] = sanitize_text_field($settings['ln_brute_force_secret_word']);
		if (!empty($settings['ln_cookie_brute_test'])) $configs['ln_cookie_brute_test'] = sanitize_text_field($settings['ln_cookie_brute_test']);
		if (!empty($settings['ln_cookie_based_brute_force_redirect_url'])) $configs['ln_cookie_based_brute_force_redirect_url'] = esc_url_raw($settings['ln_cookie_based_brute_force_redirect_url']);
		if (!empty($settings['ln_brute_force_attack_prevention_pw_protected_exception'])) $configs['ln_brute_force_attack_prevention_pw_protected_exception'] = sanitize_text_field($settings['ln_brute_force_attack_prevention_pw_protected_exception']);
		if (!empty($settings['ln_brute_force_attack_prevention_ajax_exception'])) $configs['ln_brute_force_attack_prevention_ajax_exception'] = sanitize_text_field($settings['ln_brute_force_attack_prevention_ajax_exception']);
		if (!empty($settings['ln_site_lockout'])) $configs['ln_site_lockout'] = sanitize_text_field($settings['ln_site_lockout']);
		if (!empty($settings['ln_site_lockout_msg'])) $configs['ln_site_lockout_msg'] = wp_kses_post($settings['ln_site_lockout_msg']);
		if (!empty($settings['ln_enable_comment_captcha'])) $configs['ln_enable_comment_captcha'] = sanitize_text_field($settings['ln_enable_comment_captcha']);
		if (!empty($settings['ln_enable_autoblock_spam_ip'])) $configs['ln_enable_autoblock_spam_ip'] = sanitize_text_field($settings['ln_enable_autoblock_spam_ip']);
		if (!empty($settings['ln_spam_ip_min_comments_block'])) $configs['ln_spam_ip_min_comments_block'] = sanitize_text_field($settings['ln_spam_ip_min_comments_block']);
		if (!empty($settings['ln_enable_bp_register_captcha'])) $configs['ln_enable_bp_register_captcha'] = sanitize_text_field($settings['ln_enable_bp_register_captcha']);
		if (!empty($settings['ln_enable_bbp_new_topic_captcha'])) $configs['ln_enable_bbp_new_topic_captcha'] = sanitize_text_field($settings['ln_enable_bbp_new_topic_captcha']);
		if (!empty($settings['ln_enable_spambot_detecting'])) $configs['ln_enable_spambot_detecting'] = sanitize_text_field($settings['ln_enable_spambot_detecting']);
		if (!empty($settings['ln_spambot_detect_usecookies'])) $configs['ln_spambot_detect_usecookies'] = sanitize_text_field($settings['ln_spambot_detect_usecookies']);
		if (!empty($settings['ln_spam_comments_should'])) $configs['ln_spam_comments_should'] = sanitize_text_field($settings['ln_spam_comments_should']);
		if (!empty($settings['ln_enable_trash_spam_comments'])) $configs['ln_enable_trash_spam_comments'] = sanitize_text_field($settings['ln_enable_trash_spam_comments']);
		if (!empty($settings['ln_trash_spam_comments_after_days'])) $configs['ln_trash_spam_comments_after_days'] = sanitize_text_field($settings['ln_trash_spam_comments_after_days']);
		if (!empty($settings['ln_enable_automated_fcd_scan'])) $configs['ln_enable_automated_fcd_scan'] = sanitize_text_field($settings['ln_enable_automated_fcd_scan']);
		if (!empty($settings['ln_fcd_scan_frequency'])) $configs['ln_fcd_scan_frequency'] = sanitize_text_field($settings['ln_fcd_scan_frequency']);
		if (!empty($settings['ln_fcd_scan_interval'])) $configs['ln_fcd_scan_interval'] = sanitize_text_field($settings['ln_fcd_scan_interval']);
		if (!empty($settings['ln_fcd_exclude_filetypes'])) $configs['ln_fcd_exclude_filetypes'] = sanitize_textarea_field($settings['ln_fcd_exclude_filetypes']);
		if (!empty($settings['ln_fcd_exclude_files'])) $configs['ln_fcd_exclude_files'] = sanitize_textarea_field($settings['ln_fcd_exclude_files']);
		if (!empty($settings['ln_send_fcd_scan_email'])) $configs['ln_send_fcd_scan_email'] = sanitize_text_field($settings['ln_send_fcd_scan_email']);
		if (!empty($settings['ln_fcd_scan_email_address'])) $configs['ln_fcd_scan_email_address'] = sanitize_textarea_field($settings['ln_fcd_scan_email_address']);
		$configs['ln_fcds_change_detected'] = !empty($settings['ln_fcds_change_detected']);
		if (!empty($settings['ln_copy_protection'])) $configs['ln_copy_protection'] = sanitize_text_field($settings['ln_copy_protection']);
		if (!empty($settings['ln_prevent_site_display_inside_frame'])) $configs['ln_prevent_site_display_inside_frame'] = sanitize_text_field($settings['ln_prevent_site_display_inside_frame']);
		if (!empty($settings['ln_prevent_users_enumeration'])) $configs['ln_prevent_users_enumeration'] = sanitize_text_field($settings['ln_prevent_users_enumeration']);
		if (!empty($settings['ln_disallow_unauthorized_rest_requests'])) $configs['ln_disallow_unauthorized_rest_requests'] = sanitize_text_field($settings['ln_disallow_unauthorized_rest_requests']);
		if (!empty($settings['ln_roles_disallowed_rest_requests'])) $configs['ln_roles_disallowed_rest_requests'] = array_map('sanitize_text_field', $settings['ln_roles_disallowed_rest_requests']);
		if (!empty($settings['ln_whitelisted_rest_routes'])) $configs['ln_whitelisted_rest_routes'] = array_map('sanitize_text_field', $settings['ln_whitelisted_rest_routes']);
		if (!empty($settings['ln_ip_retrieve_method'])) $configs['ln_ip_retrieve_method'] = sanitize_text_field($settings['ln_ip_retrieve_method']);
		if (!empty($settings['ln_turnstile_site_key'])) $configs['ln_turnstile_site_key'] = sanitize_text_field($settings['ln_turnstile_site_key']);
		if (!empty($settings['ln_turnstile_secret_key'])) $configs['ln_turnstile_secret_key'] = sanitize_text_field($settings['ln_turnstile_secret_key']);
		if (!empty($settings['ln_recaptcha_site_key'])) $configs['ln_recaptcha_site_key'] = sanitize_text_field($settings['ln_recaptcha_site_key']);
		if (!empty($settings['ln_recaptcha_secret_key'])) $configs['ln_recaptcha_secret_key'] = sanitize_text_field($settings['ln_recaptcha_secret_key']);
		if (!empty($settings['ln_default_recaptcha'])) $configs['ln_default_recaptcha'] = sanitize_text_field($settings['ln_default_recaptcha']);
		if (!empty($settings['ln_on_uninstall_delete_db_tables'])) $configs['ln_on_uninstall_delete_db_tables'] = sanitize_text_field($settings['ln_on_uninstall_delete_db_tables']);
		if (!empty($settings['ln_on_uninstall_delete_configs'])) $configs['ln_on_uninstall_delete_configs'] = sanitize_text_field($settings['ln_on_uninstall_delete_configs']);
		return $configs;
	}
	
	/**
	 * Sanitize firewall settings value when imported from file
	 *
	 * @param mixed $settings Imported Settings
	 *
	 * @return mixed $configs Sanitized settings
	 */
	public static function sanitize_firewall_setting_values($settings) {
		$configs = array();
		$configs['ln_enable_rename_login_page'] = empty($settings['ln_enable_rename_login_page']) ? '' : sanitize_text_field($settings['ln_enable_rename_login_page']);
		$configs['ln_login_page_slug'] = empty($settings['ln_login_page_slug']) ? '' : sanitize_text_field($settings['ln_login_page_slug']);
		$configs['ln_enable_brute_force_attack_prevention'] = empty($settings['ln_enable_brute_force_attack_prevention']) ? '' : sanitize_text_field($settings['ln_enable_brute_force_attack_prevention']);
		$configs['ln_brute_force_secret_word'] = empty($settings['ln_brute_force_secret_word']) ? '' : sanitize_text_field($settings['ln_brute_force_secret_word']);
		$configs['ln_cookie_based_brute_force_redirect_url'] = empty($settings['ln_cookie_based_brute_force_redirect_url']) ? '' : esc_url_raw($settings['ln_cookie_based_brute_force_redirect_url']);
		$configs['ln_brute_force_attack_prevention_pw_protected_exception'] = empty($settings['ln_brute_force_attack_prevention_pw_protected_exception']) ? '' : sanitize_text_field($settings['ln_brute_force_attack_prevention_pw_protected_exception']);
		$configs['ln_brute_force_attack_prevention_ajax_exception'] = empty($settings['ln_brute_force_attack_prevention_ajax_exception']) ? '' : sanitize_text_field($settings['ln_brute_force_attack_prevention_ajax_exception']);
		$configs['ln_brute_force_secret_cookie_name'] = empty($settings['ln_brute_force_secret_cookie_name']) ? '' : sanitize_text_field($settings['ln_brute_force_secret_cookie_name']);
		$configs['ln_ip_retrieve_method'] = empty($settings['ln_ip_retrieve_method']) ? '' : sanitize_text_field($settings['ln_ip_retrieve_method']);
		$configs['ln_ip_retrieve_method'] = empty($settings['ln_ip_retrieve_method']) ? '0' : sanitize_text_field($settings['ln_ip_retrieve_method']);
		$configs['ln_blacklist_ips'] = empty($settings['ln_blacklist_ips']) ? '' : array_map('sanitize_text_field', $settings['ln_blacklist_ips']);
		$configs['ln_blacklist_user_agents'] = empty($settings['ln_blacklist_user_agents']) ? '' : array_map('sanitize_text_field', $settings['ln_blacklist_user_agents']);
		$configs['ln_block_fake_googlebots'] = !empty($settings['ln_block_fake_googlebots']);
		$configs['ln_googlebot_ip_ranges'] = empty($settings['ln_googlebot_ip_ranges']) ? '' : array_map('sanitize_text_field', $settings['ln_googlebot_ip_ranges']);
		$configs['ln_bingbot_ip_ranges'] = empty($settings['ln_bingbot_ip_ranges']) ? '' : array_map('sanitize_text_field', $settings['ln_bingbot_ip_ranges']);
		$configs['ln_enable_pingback_firewall'] = !empty($settings['ln_enable_pingback_firewall']);
		$configs['ln_forbid_proxy_comments'] = !empty($settings['ln_forbid_proxy_comments']);
		$configs['ln_deny_bad_query_strings'] = !empty($settings['ln_deny_bad_query_strings']);
		$configs['ln_forbid_proxy_comments'] = !empty($settings['ln_forbid_proxy_comments']);
		$configs['ln_advanced_char_string_filter'] = !empty($settings['ln_advanced_char_string_filter']);
		$configs['ln_6g_block_request_methods'] = empty($settings['ln_6g_block_request_methods']) ? '' : array_map('sanitize_text_field', $settings['ln_6g_block_request_methods']);
		$configs['ln_6g_block_query'] = !empty($settings['ln_6g_block_query']);
		$configs['ln_6g_block_request'] = !empty($settings['ln_6g_block_request']);
		$configs['ln_6g_block_referrers'] = !empty($settings['ln_6g_block_referrers']);
		$configs['ln_6g_block_agents'] = !empty($settings['ln_6g_block_agents']);
		$configs['ln_ban_post_blank_headers'] = !empty($settings['ln_ban_post_blank_headers']);
		return $configs;
	}
}
