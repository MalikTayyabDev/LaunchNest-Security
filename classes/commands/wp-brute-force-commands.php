<?php
if (!defined('ABSPATH')) die('No direct access allowed');

if (trait_exists('LN_Security_Brute_Force_Commands_Trait')) return;

trait LN_Security_Brute_Force_Commands_Trait {

	/**
	 * Perform saving rename login settings
	 *
	 * @param array $data - the request data contains PHP settings
	 *
	 * @return array|WP_Error
	 */
	public function perform_rename_login_page($data) {
		global $ln_security;

		if (LN_Helper::is_updraft_central_request()) {
			if (!LN_Security_Utility_Permissions::has_manage_cap()) {
				return new WP_Error(esc_html__('Sorry, you do not have enough privilege to execute the requested action.', 'launchnest-security'));
			}
		}

		$success = true;
		$options = array();
		$args = array();

		$ln_login_page_slug = '';
		$error = '';

		if ('' == $data['ln_login_page_slug'] && isset($data["ln_enable_rename_login_page"])) {
			$error = __('Enter a value for your login page slug.', 'launchnest-security');
		} elseif ('' != $data['ln_login_page_slug']) {
			$ln_login_page_slug = sanitize_text_field($data['ln_login_page_slug']);
			if ('wp-admin' == $ln_login_page_slug) {
				$error = __('You cannot use the value "wp-admin" for your login page slug.', 'launchnest-security');
			} elseif (preg_match('/[^\p{L}\p{N}_\-]/u', $ln_login_page_slug)) {
				$error = __('You must use alphanumeric characters for your login page slug.', 'launchnest-security');
			}
		}

		$ln_rename_login_redirect_slug = isset($data['ln_rename_login_redirect_slug']) ? sanitize_text_field($data['ln_rename_login_redirect_slug']) : '';
		$info = array();

		if ('' !== $ln_rename_login_redirect_slug) {
			if (LN_Security_Utility::is_external_redirect_slug($ln_rename_login_redirect_slug)) {
				$info[] = __('The redirect URL must be a relative path on this site, not a full web address.', 'launchnest-security') . ' ' . __('It has been left blank.', 'launchnest-security');
				$ln_rename_login_redirect_slug = '';
			} elseif (LN_Security_Utility::is_admin_or_login_redirect_slug($ln_rename_login_redirect_slug)) {
				$info[] = __('The redirect URL cannot point back to wp-admin or the login page, as this would cause a redirect loop.', 'launchnest-security') . ' ' . __('It has been left blank.', 'launchnest-security');
				$ln_rename_login_redirect_slug = '';
			}
		}

		if ($error) {
			$success = false;
			$message = $error;
		} else {
			$options['ln_enable_rename_login_page'] = isset($data["ln_enable_rename_login_page"]) ? '1' : '';
			$options['ln_login_page_slug'] = $ln_login_page_slug;
			$options['ln_enable_rename_login_redirect'] = isset($data["ln_enable_rename_login_redirect"]) ? '1' : '';
			$options['ln_rename_login_redirect_slug'] = $ln_rename_login_redirect_slug;

			$this->save_settings($options);

			if (get_option('permalink_structure')) {
				$home_url = trailingslashit(home_url());
			} else {
				$home_url = trailingslashit(home_url()) . '?';
			}

			$message = __('The settings have been successfully updated.', 'launchnest-security');
			$args['badges'] = array("bf-rename-login-page");
			$args['info'] = $info;
			$args['content'] = array('ln-rename-login-notice' => $ln_security->include_template('wp-admin/brute-force/partials/rename-login-notice.php', true, array('home_url' => $home_url)));
			$args['extra_args'] = array('logout_url' => $this->get_logout_url($options));
		}

		return $this->handle_response($success, $message, $args);
	}

	/**
	 * Handles the AJAX request to enable or configure cookie-based brute force prevention.
	 *
	 * @param array $data The data received from the AJAX request.
	 *
	 * @return array|WP_Error The response containing the status, message, and badge.
	 */
	public function perform_cookie_based_brute_force_prevention($data) {
		global $ln_security;

		if (LN_Helper::is_updraft_central_request()) {
			if (!LN_Security_Utility_Permissions::has_manage_cap()) {
				return new WP_Error(esc_html__('Sorry, you do not have enough privilege to execute the requested action.', 'launchnest-security'));
			}
		}

		$options = array();
		$values = array();
		$info = array();

		$success = true;
		$message = '';
		$result = '';

		if (isset($data['ln_enable_brute_force_attack_prevention'])) {
			$brute_force_feature_secret_word = sanitize_text_field($data['ln_brute_force_secret_word']);
			$redirect_url = esc_url_raw($data['ln_cookie_based_brute_force_redirect_url']);
			if (empty($brute_force_feature_secret_word)) {
				$brute_force_feature_secret_word = LN_DEFAULT_BRUTE_FORCE_FEATURE_SECRET_WORD;
				$info[] = __('You entered an invalid value for the secret word.', 'launchnest-security'). ' ' . __('It has been set to the default value.', 'launchnest-security');
			} elseif (!ctype_alnum($brute_force_feature_secret_word)) {
				$message = __('Settings have not been saved - your secret word must consist only of alphanumeric characters i.e., letters and/or numbers only.', 'launchnest-security');
				$success = false;
			}

			if (!filter_var($redirect_url, FILTER_VALIDATE_URL)) {
				$redirect_url = 'http://127.0.0.1';
				$info[] = __('You entered an invalid value for the redirect url.', 'launchnest-security'). ' ' . __('It has been set to the default value.', 'launchnest-security');
			}

			$options['ln_cookie_based_brute_force_redirect_url'] = $redirect_url;

			if ($success) {
				$options['ln_enable_brute_force_attack_prevention'] = '1';
				$options['ln_brute_force_secret_word'] = $brute_force_feature_secret_word;

				$result = '<p>' . esc_html__('You have successfully enabled the cookie based brute force prevention feature', 'launchnest-security') . '</p>';
				$result .= '<p>' . esc_html__('From now on you will need to log into your WP Admin using the following URL:', 'launchnest-security') . '</p>';
				$result .= '<p><strong>'.LNSEC_WP_URL.'/?'.esc_html($brute_force_feature_secret_word).'=1</strong></p>';
				$result .= '<p>' . esc_html__('It is important that you save this URL value somewhere in case you forget it, OR,', 'launchnest-security') . '</p>';
				/* Translators: User-specified secret word */
				$result .= '<p>' . sprintf(esc_html__('simply remember to add a "?%s=1" to your current site URL address.', 'launchnest-security'), esc_html($brute_force_feature_secret_word)) . '</p>';
				LN_Security_Utility::set_cookie_value(LN_Security_Utility::get_brute_force_secret_cookie_name(), LN_Helper::get_hash($brute_force_feature_secret_word));
			}
		} else {
			$options['ln_enable_brute_force_attack_prevention'] = '';
			$message = __('You have successfully saved cookie based brute force prevention feature settings.', 'launchnest-security');
			$brute_force_feature_secret_word = $ln_security->configs->get_value('ln_brute_force_secret_word');
			$redirect_url = $ln_security->configs->get_value('ln_cookie_based_brute_force_redirect_url');
		}

		$options['ln_brute_force_attack_prevention_pw_protected_exception'] = isset($data['ln_brute_force_attack_prevention_pw_protected_exception']) ? '1' : '';
		$options['ln_brute_force_attack_prevention_ajax_exception'] = isset($data['ln_brute_force_attack_prevention_ajax_exception']) ? '1' : '';

		if ($success) {
			$this->save_settings($options);

			LN_Security_Configure_Settings::set_cookie_based_bruteforce_firewall_configs();

			$message = __('The settings have been successfully updated.', 'launchnest-security');
			$values['ln_brute_force_secret_word'] = $brute_force_feature_secret_word;
			$values['ln_cookie_based_brute_force_redirect_url'] = $redirect_url;
		}
		$content = array(
			'ln-brute-force-info-box' => $result
		);

		$badges = array("firewall-enable-brute-force-attack-prevention");

		$args = array(
			'badges' => $badges,
			'info' => $info,
			'values' => $values,
			'content' => $content
		);

		return $this->handle_response($success, $message, $args);
	}

	/**
	 * Handles the AJAX request for performing cookie test.
	 *
	 * @return array The response containing the status, message, and badge.
	 */
	public function perform_cookie_test() {
		global $ln_security;

		$success = true;

		$random_suffix = LN_Security_Utility::generate_alpha_numeric_random_string(10);
		$test_cookie_name = 'ln_cookie_test_'.$random_suffix;
		$ln_security->configs->set_value('ln_cookie_brute_test', $test_cookie_name, true);
		$set_cookie = LN_Security_Utility::set_cookie_value($test_cookie_name, '1');
		$ln_cookie_test_success = '';
		$args = array();

		if ($set_cookie) {
			$ln_cookie_test_success = '1';
			$message = __('The cookie test was successful, you can now enable this feature.', 'launchnest-security');
			$result = '<div class="aio_green_box"><p>' . esc_html__('The cookie test was successful, you can now enable this feature.', 'launchnest-security') . '</p></div>';
		} else {
			$success = false;
			$message = __('The cookie test failed.', 'launchnest-security')  .' '. __('Consequently, this feature cannot be used on this site.', 'launchnest-security');
			$result = '<div class="aio_red_box"><p>' . esc_html__('The cookie test failed on this server.', 'launchnest-security') .' '. esc_html__('Consequently, this feature cannot be used on this site.', 'launchnest-security') . '</p></div>';
		}

		$this->save_settings(array('ln_cookie_test_success' => $ln_cookie_test_success)); // save the value
		$args['content'] = array(
			'ln-perform-cookie-test-div' => $this->get_perform_cookie_test_content(),
			'cookie-test-result-div' => $result
		);

		return $this->handle_response($success, $message, $args);
	}

	/**
	 * Handles the AJAX request to enable or configure login whitelist settings.
	 *
	 * @param array $data The data received from the AJAX request.
	 *
	 * @return array The response containing the status, message, and badge.
	 */
	public function perform_login_whitelist_settings($data) {
		global $ln_security;

		$success = true;
		$options = array();
		$message = '';

		if (!empty($data['ln_allowed_ip_addresses'])) {
			$ip_addresses = sanitize_textarea_field($data['ln_allowed_ip_addresses']);
			$ip_list_array = LN_Security_Utility_IP::create_ip_list_array_from_string_with_newline($ip_addresses);
			$validated_ip_list_array = LN_Security_Utility_IP::validate_ip_list($ip_list_array, 'whitelist');
			if (is_wp_error($validated_ip_list_array)) {
				$result = -1;
				$success = false;
				$message = $validated_ip_list_array->get_error_message();
			} else {
				$result = 1;
				$whitelist_ip_data = implode("\n", $validated_ip_list_array);
				$options['ln_allowed_ip_addresses'] = $whitelist_ip_data;
			}
		} else {
			$result = 1;
			$options['ln_allowed_ip_addresses'] = ''; // Clear the IP address config value
		}

		if (1 == $result) {
			$options['ln_enable_whitelisting'] = isset($data["ln_enable_whitelisting"]) ? '1' : '';
			if ('1' == $ln_security->configs->get_value('ln_is_login_whitelist_disabled_on_upgrade')) {
				$ln_security->configs->delete_value('ln_is_login_whitelist_disabled_on_upgrade');
			}
			$this->save_settings($options);
		}

		$args = array(
			'badges' => array('whitelist-manager-ip-login-whitelisting')
		);

		return $this->handle_response($success, $message, $args);
	}

	/**
	 * Handles the AJAX request to enable or configure honeypot brute force settings.
	 *
	 * @param array $data The data received from the AJAX request.
	 *
	 * @return array|WP_Error The response containing the status, message, and badge.
	 */
	public function perform_honeypot_settings($data) {
		if (LN_Helper::is_updraft_central_request()) {
			if (!LN_Security_Utility_Permissions::has_manage_cap()) {
				return new WP_Error(esc_html__('Sorry, you do not have enough privilege to execute the requested action.', 'launchnest-security'));
			}
		}

		$options = array();
		// Save all the form values to the options
		$options['ln_enable_login_honeypot'] = isset($data["ln_enable_login_honeypot"]) ? '1' : '';
		$options['ln_enable_registration_honeypot'] = isset($data["ln_enable_registration_honeypot"]) ? '1' : '';

		$this->save_settings($options);

		$args = array(
			'badges' => array('login-honeypot', 'registration-honeypot')
		);

		return $this->handle_response(true, '', $args);
	}

	/**
	 * Handles the AJAX request to enable or configure captcha settings.
	 *
	 * @param array $data The data received from the AJAX request.
	 *
	 * @return array|WP_Error The response containing the status, message, and badge.
	 */
	public function perform_captcha_settings($data) {
		global $ln_security;

		if (LN_Helper::is_updraft_central_request()) {
			if (!LN_Security_Utility_Permissions::has_manage_cap()) {
				return new WP_Error(esc_html__('Sorry, you do not have enough privilege to execute the requested action.', 'launchnest-security'));
			}
		}

		$captcha_themes = $ln_security->captcha_obj->get_captcha_themes();
		$supported_captchas = $ln_security->captcha_obj->get_supported_captchas();

		$options = array();

		$default_captcha = isset($data['ln_default_captcha']) ? sanitize_text_field($data['ln_default_captcha']) : '';
		$options['ln_default_captcha'] = array_key_exists($default_captcha, $supported_captchas) ? $default_captcha : 'none';

		$options['ln_captcha_secret_key'] = LN_Security_Utility::generate_alpha_numeric_random_string(20); // Generate random 20 char string for use during CAPTCHA encode/decode
		$options['ln_enable_login_captcha'] = isset($data['ln_enable_login_captcha']) ? '1' : '';
		$options['ln_enable_registration_page_captcha'] = isset($data['ln_enable_registration_page_captcha']) ? '1' : '';
		$options['ln_enable_comment_captcha'] = isset($data['ln_enable_comment_captcha']) ? '1' : '';
		$options['ln_enable_bp_register_captcha'] = isset($data['ln_enable_bp_register_captcha']) ? '1' : '';
		$options['ln_enable_bbp_new_topic_captcha'] = isset($data['ln_enable_bbp_new_topic_captcha']) ? '1' : '';
		$options['ln_enable_woo_login_captcha'] = isset($data['ln_enable_woo_login_captcha']) ? '1' : '';
		$options['ln_enable_woo_register_captcha'] = isset($data['ln_enable_woo_register_captcha']) ? '1' : '';
		$options['ln_enable_woo_lostpassword_captcha'] = isset($data['ln_enable_woo_lostpassword_captcha']) ? '1' : '';
		$options['ln_enable_woo_checkout_captcha'] = isset($data['ln_enable_woo_checkout_captcha']) ? '1' : '';
		$options['ln_enable_custom_login_captcha'] = isset($data['ln_enable_custom_login_captcha']) ? '1' : '';
		$options['ln_enable_lost_password_captcha'] = isset($data['ln_enable_lost_password_captcha']) ? '1' : '';
		$options['ln_enable_contact_form_7_captcha'] = isset($data['ln_enable_contact_form_7_captcha']) ? '1' : '';
		$options['ln_enable_password_protected_captcha'] = isset($data['ln_enable_password_protected_captcha']) ? '1' : '';

		$options['ln_turnstile_site_key'] = sanitize_text_field($data['ln_turnstile_site_key']);
		$options['ln_recaptcha_site_key'] = sanitize_text_field($data['ln_recaptcha_site_key']);

		$turnstile_theme = isset($data['ln_turnstile_theme']) ? sanitize_text_field($data['ln_turnstile_theme']) : '';
		$options['ln_turnstile_theme'] = array_key_exists($turnstile_theme, $captcha_themes) ? $turnstile_theme : 'auto';

		// If secret key is masked then don't resave it
		$turnstile_secret_key = sanitize_text_field($data['ln_turnstile_secret_key']);
		if (strpos($turnstile_secret_key, '********') === false) {
			$options['ln_turnstile_secret_key'] = $turnstile_secret_key;
		}

		// If secret key is masked then don't resave it
		$recaptcha_secret_key = sanitize_text_field($data['ln_recaptcha_secret_key']);
		if (strpos($recaptcha_secret_key, '********') === false) {
			$options['ln_recaptcha_secret_key'] = $recaptcha_secret_key;
		}

		$this->save_settings($options);

		$success = true;
		$message = '';
		$args = array(
			'content' => array(
				'ln-invalid-captcha-config-notice' => ''
			),
			'badges' => array(
				"user-login-captcha",
				"user-registration-captcha",
				"lost-password-captcha",
				"custom-login-captcha",
				"comment-form-captcha",
				"password_protected-captcha",
			)
		);

		if (!$ln_security->captcha_obj->verify_captcha_configuration($options['ln_default_captcha'])) {
			$success = false;
			$message = LN_Security_Captcha::display_invalid_config_message($options['ln_default_captcha'], '', true);
			$args['content'] = array(
				'ln-invalid-captcha-config-notice' => '<div class="aio_red_box"><p>'.$message.'</p></div>'
			);
		}

		if (LN_Security_Utility::is_woocommerce_plugin_active()) {
			$woocommerce_features = array(
				"woo-login-captcha",
				"woo-lostpassword-captcha",
				"woo-register-captcha",
				"woo-checkout-captcha",
			);
			$args['badges'] = array_merge($args['badges'], $woocommerce_features);
		}

		if (LN_Security_Utility::is_buddypress_plugin_active()) {
			$args['badges'][] = "bp-register-captcha";
		}

		if (LN_Security_Utility::is_bbpress_plugin_active()) {
			$args['badges'][] = "bbp-new-topic-captcha";
		}

		if (LN_Security_Utility::is_contact_form_7_plugin_active()) {
			$args['badges'][] = "contact-form-7-captcha";
		}

		return $this->handle_response($success, $message, $args);
	}

	/**
	 * Export 404 detection logs to a CSV format.
	 *
	 * This method prepares and exports the 404 detection logs by rendering the 404 detection table
	 * and extracting necessary fields for output in CSV format.
	 *
	 * @return array Returns an associative array containing the title and data of the CSV export.
	 */
	public function export_404_detection_logs() {

		// Needed for rendering the 404 detection table
		include_once(LN_SECURITY_PATH.'/admin/wp-security-list-404.php');
		$list_404 = new LN_Security_List_404();

		$list_404->prepare_items(true);
		
		// Prevent empty CSV downloads when no records exist.
		if (empty($list_404->items)) {
			return array(
				'success' => false,
				'status'  => 'error',
				'message' => __('No 404 event logs available to export.', 'launchnest-security')
			);
		}

		$export_keys = array(
			'id' => __('Id', 'launchnest-security'),
			'event_type' => __('Event Type', 'launchnest-security'),
			'ip_or_host' => __('IP Address', 'launchnest-security'),
			'url' => __('Attempted URL', 'launchnest-security'),
			'referer_info' => __('Referer', 'launchnest-security'),
			'created' => __('Date and time', 'launchnest-security'),
			'status' => __('Lock Status', 'launchnest-security'),
		);

		// Add country column for Premium.
		if (LN_Security_Utility_Permissions::is_premium_installed()) {
			$export_keys['country_code'] = __('Country', 'launchnest-security');
		}

		$title = '404_event_logs.csv';
		ob_start();
		LN_Security_Admin_Init::ln_output_csv($list_404->items, $export_keys, $title);

		$data = ob_get_clean();

		return array(
			'title' => $title,
			'data' => $data
		);
	}

	/**
	 * Handles the AJAX request to enable or configure 404 detection and settings.
	 *
	 * @param array $data The data received from the AJAX request.
	 *
	 * @return array The response containing the status, message, and badge.
	 */
	public function perform_404_settings($data) {

		$options = array();
		$info = array();
		$values = array();

		$options['ln_enable_404_logging'] = isset($data["ln_enable_404_IP_lockout"]) ? '1' : ''; //the "ln_enable_404_IP_lockout" checkbox currently controls both the 404 lockout and 404 logging
		$options['ln_enable_404_IP_lockout'] = isset($data["ln_enable_404_IP_lockout"]) ? '1' : '';

		$lockout_time_length = isset($data['ln_404_lockout_time_length']) ? absint($data['ln_404_lockout_time_length']) : '';
		$redirect_url = isset($data['ln_404_lock_redirect_url']) ? esc_url_raw(trim($data['ln_404_lock_redirect_url'])) : '';

		if (isset($data["ln_enable_404_IP_lockout"])) {
			if (!is_numeric($lockout_time_length) || $lockout_time_length < 1) {
				$info[] = __('You entered a non numeric or negative value for the lockout time length field.', 'launchnest-security'). ' ' . __('It has been set to the default value.', 'launchnest-security');
				$lockout_time_length = '60'; // Set it to the default value for this field
			}

			if (!filter_var($redirect_url, FILTER_VALIDATE_URL)) {
				$info[] = __('You entered an incorrect format for the "Redirect URL" field.', 'launchnest-security') . ' ' . __('It has been set to the default value.', 'launchnest-security');
				$redirect_url = 'http://127.0.0.1';
			}
		}

		$options['ln_404_lockout_time_length'] = absint($lockout_time_length);
		$options['ln_404_lock_redirect_url'] = $redirect_url;
		$this->save_settings($options);

		$badges = array("firewall-enable-404-blocking");
		$values['ln_404_lockout_time_length'] = $lockout_time_length;
		$values['ln_404_lock_redirect_url'] = $redirect_url;

		$args = array(
			'badges' => $badges,
			'info' => $info,
			'values' => $values
		);

		return $this->handle_response(true, '', $args);
	}

	/**
	 * Handles the AJAX request to clear 404 logs.
	 *
	 * @return array The response containing the status, message, and badge.
	 */
	public function perform_delete_all_404_event_records() {
		global $ln_security, $wpdb;

		$success = true;
		$events_table_name = LNSEC_TBL_EVENTS;
		//Delete all 404 records from the events table
		$where = array('event_type' => '404');
		$result = $wpdb->delete($events_table_name, $where);

		if (false === $result) {
			$error = empty($wpdb->last_error) ? '' : $wpdb->last_error;
			$ln_security->debug_logger->log_debug("404 Detection Feature - Delete all 404 event logs operation failed. $error", 4);
			$success = false;
			$message = __('404 Detection Feature - The operation to delete all the 404 event logs failed', 'launchnest-security');
		} elseif (0 === $result) {
			$success = false;
			$message = __('No 404 event logs available to delete.', 'launchnest-security');
		} else {
			$message = __('All 404 event logs were deleted from the database successfully.', 'launchnest-security');
		}

		return $this->handle_response($success, $message);
	}

	/**
	 * Save Smart 404 settings.
	 *
	 * @param array $data AJAX request data.
	 *
	 * @return array Response array.
	 */
	public function save_smart_404_settings($data) {
		return apply_filters('ln_save_smart_404_settings', $this->handle_response(false, __('This feature is only available on LaunchNest Premium.', 'launchnest-security')), $data);
	}

	/**
	 * Save Instant 404 Block settings.
	 *
	 * @param array $data Data from AJAX request.
	 *
	 * @return array Response array.
	 */
	public function save_instant_404_block_settings($data) {
		return apply_filters('ln_save_instant_404_block_settings', $this->handle_response(false, __('This feature is only available on LaunchNest Premium.', 'launchnest-security')), $data);
	}

	/**
	 * Save Smart 404 whitelist settings.
	 *
	 * @param array $data Data from AJAX request.
	 *
	 * @return array Response array.
	 */
	public function save_smart_404_whitelist_settings($data) {
		return apply_filters('ln_save_smart_404_whitelist_settings', $this->handle_response(false, __('This feature is only available on LaunchNest Premium.', 'launchnest-security')), $data);
	}

	/**
	 * Render the Smart 404 blocked IPs table.
	 *
	 * @param array $data Smart 404 blocked IP table data.
	 *
	 * @return array Response array.
	 */
	public function render_smart_404_blocked_ips_table($data) {
		return apply_filters('ln_render_smart_404_blocked_ips_table', $this->handle_response(false, __('This feature is only available on LaunchNest Premium.', 'launchnest-security')), $data);
	}

	/**
	 * Unblock a Smart 404 blocked IP address.
	 *
	 * @param array $data Data from AJAX request.
	 *
	 * @return array Response array.
	 */
	public function unblock_smart404_ip($data) {
		return apply_filters('ln_unblock_smart404_ip', $this->handle_response(false, __('This feature is only available on LaunchNest Premium.', 'launchnest-security')), $data);
	}

	/**
	 * Get the content for performing a cookie test.
	 *
	 * This method checks if the cookie test is successful or if the brute-force attack prevention feature is already enabled.
	 * If either condition is true, it returns an empty string. Otherwise, it displays a message prompting the user to perform
	 * a cookie test before enabling the feature, along with a button to initiate the test.
	 *
	 * @return string The HTML content for the cookie test section.
	 */
	private function get_perform_cookie_test_content() {
		global $ln_security;
		$cookie_test_value = $ln_security->configs->get_value('ln_cookie_test_success');

		if ('1' == $cookie_test_value || '1' == $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention')) {
			return '';
		} else {
			return $ln_security->include_template('wp-admin/brute-force/partials/cookie-test-container.php', true);
		}
	}

	/**
	 * Retrieve settings for the rename login page feature.
	 *
	 * @return array Data for the rename login page feature.
	 */
	public function get_rename_login_page_data() {
		global $ln_security;

		if (get_option('permalink_structure')) {
			$home_url = trailingslashit(home_url());
		} else {
			$home_url = trailingslashit(home_url()) . '?';
		}

		$ln_enable_rename_login_page = $ln_security->configs->get_value('ln_enable_rename_login_page');
		$ln_login_page_slug = $ln_security->configs->get_value('ln_login_page_slug');
		$ln_enable_rename_login_redirect = $ln_security->configs->get_value('ln_enable_rename_login_redirect');
		$ln_rename_login_redirect_slug = $ln_security->configs->get_value('ln_rename_login_redirect_slug');

		return array(
			'home_url' => $home_url,
			'redirect_home_url' => trailingslashit(home_url()),
			'ln_enable_rename_login_page' => $ln_enable_rename_login_page,
			'ln_login_page_slug' => $ln_login_page_slug,
			'ln_enable_rename_login_redirect' => $ln_enable_rename_login_redirect,
			'ln_rename_login_redirect_slug' => $ln_rename_login_redirect_slug,
		);
	}

	/**
	 * Retrieve settings for the honeypot feature.
	 *
	 * @return array Data for the honeypot feature.
	 */
	public function get_honeypot_data() {
		global $ln_security;

		$ln_enable_login_honeypot = $ln_security->configs->get_value('ln_enable_login_honeypot');
		$ln_enable_registration_honeypot = $ln_security->configs->get_value('ln_enable_registration_honeypot');

		return array(
			'ln_enable_login_honeypot' => $ln_enable_login_honeypot,
			'ln_enable_registration_honeypot' => $ln_enable_registration_honeypot,
		);
	}

	/**
	 * Retrieve settings for the cookie-based brute force protection feature.
	 *
	 * @return array Data for the cookie-based brute force protection feature.
	 */
	public function get_cookie_based_brute_force_data() {
		global $ln_security;

		$ln_cookie_test_success = $ln_security->configs->get_value('ln_cookie_test_success');
		$ln_enable_brute_force_attack_prevention = $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention');
		$ln_brute_force_secret_word = $ln_security->configs->get_value('ln_brute_force_secret_word');
		$ln_cookie_based_brute_force_redirect_url = $ln_security->configs->get_value('ln_cookie_based_brute_force_redirect_url');
		$ln_brute_force_attack_prevention_pw_protected_exception = $ln_security->configs->get_value('ln_brute_force_attack_prevention_pw_protected_exception');
		$ln_brute_force_attack_prevention_ajax_exception = $ln_security->configs->get_value('ln_brute_force_attack_prevention_ajax_exception');

		return array(
			'ln_cookie_test_success' => $ln_cookie_test_success,
			'ln_enable_brute_force_attack_prevention' => $ln_enable_brute_force_attack_prevention,
			'ln_brute_force_secret_word' => $ln_brute_force_secret_word,
			'ln_cookie_based_brute_force_redirect_url' => $ln_cookie_based_brute_force_redirect_url,
			'ln_brute_force_attack_prevention_pw_protected_exception' => $ln_brute_force_attack_prevention_pw_protected_exception,
			'ln_brute_force_attack_prevention_ajax_exception' => $ln_brute_force_attack_prevention_ajax_exception,
		);
	}

	/**
	 * Retrieve settings for the CAPTCHA feature.
	 *
	 * @return array Data for the CAPTCHA feature.
	 */
	public function get_captcha_settings_data() {
		global $ln_security;

		$supported_captchas = $ln_security->captcha_obj->get_supported_captchas();
		$captcha_themes = $ln_security->captcha_obj->get_captcha_themes();

		$ln_default_captcha = $ln_security->configs->get_value('ln_default_captcha');

		$captcha_theme = 'auto';
		if ('cloudflare-turnstile' === $ln_default_captcha) {
			$captcha_theme = $ln_security->configs->get_value('ln_turnstile_theme');
		}

		$ln_turnstile_site_key = $ln_security->configs->get_value('ln_turnstile_site_key');
		$ln_turnstile_secret_key = $ln_security->configs->get_value('ln_turnstile_secret_key');
		$ln_recaptcha_site_key = $ln_security->configs->get_value('ln_recaptcha_site_key');
		$ln_recaptcha_secret_key = $ln_security->configs->get_value('ln_recaptcha_secret_key');

		$is_woocommerce_plugin_active = LN_Security_Utility::is_woocommerce_plugin_active();
		$is_buddypress_plugin_active = LN_Security_Utility::is_buddypress_plugin_active();
		$is_bbpress_plugin_active = LN_Security_Utility::is_bbpress_plugin_active();
		$is_contact_form_7_plugin_active = LN_Security_Utility::is_contact_form_7_plugin_active();

		$ln_enable_login_captcha = $ln_security->configs->get_value('ln_enable_login_captcha');
		$ln_enable_registration_page_captcha = $ln_security->configs->get_value('ln_enable_registration_page_captcha');
		$ln_enable_lost_password_captcha = $ln_security->configs->get_value('ln_enable_lost_password_captcha');
		$ln_enable_custom_login_captcha = $ln_security->configs->get_value('ln_enable_custom_login_captcha');
		$ln_enable_comment_captcha = $ln_security->configs->get_value('ln_enable_comment_captcha');
		$ln_enable_password_protected_captcha = $ln_security->configs->get_value('ln_enable_password_protected_captcha');

		$ln_enable_woo_login_captcha = $ln_security->configs->get_value('ln_enable_woo_login_captcha');
		$ln_enable_woo_lostpassword_captcha = $ln_security->configs->get_value('ln_enable_woo_lostpassword_captcha');
		$ln_enable_woo_register_captcha = $ln_security->configs->get_value('ln_enable_woo_register_captcha');
		$is_enabled_guest_checkout = ('yes' == get_option('woocommerce_enable_guest_checkout')) ? 1 : 0;
		$ln_enable_woo_checkout_captcha = $ln_security->configs->get_value('ln_enable_woo_checkout_captcha');

		$ln_enable_bp_register_captcha = $ln_security->configs->get_value('ln_enable_bp_register_captcha');
		$ln_enable_bbp_new_topic_captcha = $ln_security->configs->get_value('ln_enable_bbp_new_topic_captcha');
		$ln_enable_contact_form_7_captcha = $ln_security->configs->get_value('ln_enable_contact_form_7_captcha');
		$ln_captcha_shortcode = LNSEC_CAPTCHA_SHORTCODE;

		return array(
			'supported_captchas' => $supported_captchas,
			'captcha_themes' => $captcha_themes,
			'captcha_theme' => $captcha_theme,
			'ln_default_captcha' => $ln_default_captcha,
			'ln_turnstile_site_key' => $ln_turnstile_site_key,
			'ln_turnstile_secret_key' => LN_Security_Utility::mask_string($ln_turnstile_secret_key),
			'ln_recaptcha_site_key' => $ln_recaptcha_site_key,
			'ln_recaptcha_secret_key' => $ln_recaptcha_secret_key,
			'is_woocommerce_plugin_active' => $is_woocommerce_plugin_active,
			'is_buddypress_plugin_active' => $is_buddypress_plugin_active,
			'is_bbpress_plugin_active' => $is_bbpress_plugin_active,
			'is_contact_form_7_plugin_active' => $is_contact_form_7_plugin_active,
			'is_other_form_plugins_active' => LN_Security_Utility::is_other_form_plugins_active(),
			'ln_enable_login_captcha' => $ln_enable_login_captcha,
			'ln_enable_registration_page_captcha' => $ln_enable_registration_page_captcha,
			'ln_enable_lost_password_captcha' => $ln_enable_lost_password_captcha,
			'ln_enable_custom_login_captcha' => $ln_enable_custom_login_captcha,
			'ln_enable_comment_captcha' => $ln_enable_comment_captcha,
			'ln_enable_password_protected_captcha' => $ln_enable_password_protected_captcha,
			'ln_enable_woo_login_captcha' => $ln_enable_woo_login_captcha,
			'ln_enable_woo_lostpassword_captcha' => $ln_enable_woo_lostpassword_captcha,
			'ln_enable_woo_register_captcha' => $ln_enable_woo_register_captcha,
			'is_enabled_guest_checkout' => $is_enabled_guest_checkout,
			'ln_enable_woo_checkout_captcha' => $ln_enable_woo_checkout_captcha,
			'ln_enable_bp_register_captcha' => $ln_enable_bp_register_captcha,
			'ln_enable_bbp_new_topic_captcha' => $ln_enable_bbp_new_topic_captcha,
			'ln_enable_contact_form_7_captcha' => $ln_enable_contact_form_7_captcha,
			'ln_captcha_shortcode' => $ln_captcha_shortcode,
		);
	}

	/**
	 * Construct the logout URL based on whether the rename login page feature is enabled and the provided login slug.
	 *
	 * @param array $options Updated plugin options that affect this setting
	 *
	 * @return string The constructed logout URL with the appropriate nonce for logout action.
	 */
	private function get_logout_url($options) {
		$rename_page_enabled = '1' === $options['ln_enable_rename_login_page'];
		$login_slug = $options['ln_login_page_slug'];
		
		if ($rename_page_enabled && !empty($login_slug)) {
			if (get_option('permalink_structure')) {
				$base_login_url = trailingslashit(home_url($login_slug));
			} else {
				$base_login_url = trailingslashit(home_url()) . '?' . $login_slug;
			}
		} else {
			$base_login_url = trailingslashit(site_url()) . 'wp-login.php';
		}

		$action_url = add_query_arg('action', 'logout', $base_login_url);

		return esc_url_raw(html_entity_decode(wp_nonce_url($action_url, 'log-out')));
	}
}
