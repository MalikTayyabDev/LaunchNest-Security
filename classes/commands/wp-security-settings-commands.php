<?php

if (!defined('ABSPATH')) die('No direct access allowed');

if (trait_exists('LN_Security_Settings_Commands_Trait')) return;

trait LN_Security_Settings_Commands_Trait {

	/**
	 * Performs the action to disable all security features.
	 *
	 * This method disables all security features provided by the LN_Security_Settings_Tasks class.
	 *
	 * @return array An associative array containing the status and messages of the operation.
	 *               - 'status'   : (string) The status of the operation, either 'success' or 'error'.
	 *               - 'messages' : (array) An array of messages generated during the operation.
	 *                              Each message is represented as a string.
	 */
	public function perform_disable_all_features() {

		$msg = LN_Security_Settings_Tasks::disable_all_security_features();
		$success = true;
		$info = array();
		$message = '';

		if (isset($msg['updated'])) {
			$message = $msg['updated'];
		}
		if (isset($msg['error'])) {
			$message = __('Some of the security features could not be disabled.', 'launchnest-security');
			$success = false;
			foreach ($msg['error'] as $error_message) {
				$info[] = $error_message;
			}
		}

		return $this->handle_response($success, $message, array('info' => $info));
	}

	/**
	 * Performs the action to disable all firewall rules.
	 *
	 * This method disables all firewall rules provided by the LN_Security_Settings_Tasks class.
	 *
	 * @return array An associative array containing the status and message of the operation.
	 *               - 'status'  : (string) The status of the operation, either 'success' or 'error'.
	 *               - 'message' : (string) A message indicating the outcome of the operation.
	 *                              If the operation is successful, it contains an update message.
	 *                              If there is an error, it contains an error message.
	 */
	public function perform_disable_all_firewall_rules() {
		$msg = LN_Security_Settings_Tasks::disable_all_firewall_rules();
		$success = true;
		$message = '';

		if (isset($msg['updated'])) {
			$message = $msg['updated'];
		} elseif (isset($msg['error'])) {
			$message = $msg['error'];
			$success = false;
		}

		return $this->handle_response($success, $message);
	}

	/**
	 * Performs the action to reset all settings.
	 *
	 * This method resets all settings provided by the LN_Security_Settings_Tasks class to their default values.
	 *
	 * @return array An associative array containing the status and message of the operation.
	 *               - 'status'  : (string) The status of the operation, either 'success' or 'error'.
	 *               - 'message' : (string) A message indicating the outcome of the operation.
	 *                              If the operation is successful, it contains an update message.
	 *                              If there is an error, it contains an error message.
	 */
	public function perform_reset_all_settings() {
		$msg = LN_Security_Settings_Tasks::reset_all_settings();

		$success = true;
		$message = '';

		if (isset($msg['updated'])) {
			$message = $msg['updated'];
		} elseif (isset($msg['error'])) {
			$message = $msg['error'];
			$success = false;
		}

		return $this->handle_response($success, $message);
	}

	/**
	 * Performs the action to save debug settings.
	 *
	 * This method updates the debug settings in the LN_Security_Configs instance based on the provided data.
	 *
	 * @param array $data An associative array containing the data to update the debug settings.
	 *                    - 'ln_enable_debug': (bool) Indicates whether debug mode should be enabled.
	 * @return array An associative array containing the status and message of the operation.
	 *               - 'status'  : (string) The status of the operation, which is always 'success'.
	 *               - 'message' : (string) A message indicating that the settings have been updated successfully.
	 */
	public function perform_save_debug_settings($data) {
		global $ln_security;

		$ln_security->configs->set_value('ln_enable_debug', '1' === $data["ln_enable_debug"] ? '1' : '', true);

		return $this->handle_response(true);
	}

	/**
	 * Performs the action to backup the .htaccess file.
	 *
	 * This method creates a backup of the .htaccess file and renames it with a random prefix.
	 * It also provides a message indicating the outcome of the backup operation.
	 *
	 * @global object $ln_security The global instance of the All-in-One WP Security & Firewall plugin.
	 * @return array An associative array containing the status and message of the backup operation.
	 *               - 'status'  : (string) The status of the operation, which can be 'success' or 'error'.
	 *               - 'message' : (string) A message indicating the outcome of the backup operation.
	 */
	public function perform_backup_htaccess_file() {
		global $ln_security;

		$home_path = LN_Security_Utility_File::get_home_path();
		$htaccess_path = $home_path . '.htaccess';

		$result = LN_Security_Utility_File::backup_and_rename_htaccess($htaccess_path); //Backup the htaccess file
		$extra_args = array();

		if ($result) {
			$ln_backup_dir = WP_CONTENT_DIR.'/'.LN_SECURITY_BACKUPS_DIR_NAME;
			$success = true;
			$message = __('Your .htaccess file was successfully backed up.', 'launchnest-security');
			$file_content = trim(file_get_contents($ln_backup_dir.'/'. $result .'.txt'));
			LN_Security_Utility_File::save_file_hash($file_content, 'htaccess');
			$extra_args['data'] = $file_content;
			$extra_args['title'] = $result;
		} else {
			$ln_security->debug_logger->log_debug("htaccess - Backup operation failed!", 4);
			$success = false;
			$message = __('htaccess backup failed.', 'launchnest-security');
		}

		return $this->handle_response($success, $message, array('extra_args' => $extra_args));
	}

	/**
	 * Performs the action to restore the .htaccess file.
	 *
	 * This method restores the .htaccess file using the provided data, which includes the contents of the .htaccess file.
	 * It also verifies that the file chosen has valid contents relevant to the .htaccess file.
	 *
	 * @global object $ln_security The global instance of the All-in-One WP Security & Firewall plugin.
	 * @param array $data An associative array containing the data needed to restore the .htaccess file.
	 *                    - 'ln_htaccess_file'           : (string) The name of the .htaccess file to restore from.
	 *                    - 'ln_htaccess_file_contents' : (string) The contents of the .htaccess file to restore.
	 * @return array An associative array containing the status and message of the restore operation.
	 *               - 'status'  : (string) The status of the operation, which can be 'success' or 'error'.
	 *               - 'message' : (string) A message indicating the outcome of the restore operation.
	 */
	public function perform_restore_htaccess_file($data) {
		global $ln_security;

		$success = true;

		$home_path = LN_Security_Utility_File::get_home_path();
		$htaccess_path = $home_path . '.htaccess';

		if (empty($data['ln_htaccess_file']) && empty($data['ln_htaccess_file_contents'])) {
			$message = __('Choose a valid .htaccess to restore from.', 'launchnest-security');
			$success = false;
		} else {
			$htaccess_file_contents = trim($data['ln_htaccess_file_contents']); // stripslashes not required wp_unslash applied already LN_Security_Ajax::set_data
			//Verify that file chosen has contents which are relevant to .htaccess file
			$is_htaccess = LN_Security_Utility_Htaccess::check_if_htaccess_contents($htaccess_file_contents);
			$hash_matches = LN_Security_Utility_File::verify_file_hash($htaccess_file_contents, 'htaccess');
			if (1 == $is_htaccess && $hash_matches) {
				if (!file_put_contents($htaccess_path, $htaccess_file_contents)) {
					//Failed to make a backup copy
					$ln_security->debug_logger->log_debug("htaccess - Restore from .htaccess operation failed.", 4);
					$message = __('The restoration of the .htaccess file failed; please attempt to restore the .htaccess file manually using FTP.', 'launchnest-security');
					$success = false;
				} else {
					$message = __('Your .htaccess file has successfully been restored.', 'launchnest-security');
				}
			} elseif (!$hash_matches) {
				$ln_security->debug_logger->log_debug("htaccess restore failed - Hash could not be verified.", 4);
				$success = false;
				$message = __('The restoration of the .htaccess file has failed; the file\'s hash could not be verified.', 'launchnest-security');
			} else {
				$ln_security->debug_logger->log_debug("htaccess restore failed - Contents of restore file appear invalid.", 4);
				$success = false;
				$message = __('The restoration of the .htaccess file has failed, please check the contents of the file you are trying to restore from.', 'launchnest-security');
			}
		}

		return $this->handle_response($success, $message);
	}

	/**
	 * Performs the action to restore the wp-config.php file.
	 *
	 * This method restores the wp-config.php file using the provided data, which includes the contents of the wp-config.php file.
	 * It also verifies that the file chosen is a valid wp-config.php file.
	 *
	 * @global object $ln_security The global instance of the All-in-One WP Security & Firewall plugin.
	 * @param array $data An associative array containing the data needed to restore the wp-config.php file.
	 *                    - 'ln_wp_config_file'           : (string) The name of the wp-config.php file to restore from.
	 *                    - 'ln_wp_config_file_contents' : (string) The contents of the wp-config.php file to restore.
	 * @return array An associative array containing the status and message of the restore operation.
	 *               - 'status'  : (string) The status of the operation, which can be 'success' or 'error'.
	 *               - 'message' : (string) A message indicating the outcome of the restore operation.
	 */
	public function perform_restore_wp_config_file($data) {
		global $ln_security;

		$success = true;

		if (empty($data['ln_wp_config_file']) && empty($data['ln_wp_config_file_contents'])) {
			$message = __('Choose a wp-config.php file to restore from.', 'launchnest-security');
			$success = false;
		} else {
			$wp_config_file_contents = trim($data['ln_wp_config_file_contents']); // stripslashes not required wp_unslash applied already LN_Security_Ajax::set_data

			//Verify that file chosen is a wp-config.file
			$is_wp_config = LN_Security_Utility_File::check_if_wp_config_contents($wp_config_file_contents);
			$hash_matches = LN_Security_Utility_File::verify_file_hash($wp_config_file_contents, 'wp_config');
			if ($is_wp_config && $hash_matches) {
				$active_root_wp_config = LN_Security_Utility_File::get_wp_config_file_path();
				if (!file_put_contents($active_root_wp_config, $wp_config_file_contents)) {
					//Failed to make a backup copy
					$ln_security->debug_logger->log_debug("wp-config.php - Restore from backed up wp-config operation failed.", 4);
					$message = __('The restoration of the wp-config.php file failed, please attempt to restore this file manually using FTP.', 'launchnest-security');
					$success = false;
				} else {
					$message =__('Your wp-config.php file has successfully been restored.', 'launchnest-security');
				}
			} elseif (!$hash_matches) {
				$ln_security->debug_logger->log_debug("wp-config.php restore failed - Hash could not be verified.", 4);
				$message = __('The restoration of the wp-config.php file has failed; the file\'s hash could not be verified.', 'launchnest-security');
				$success = false;
			} else {
				$ln_security->debug_logger->log_debug("wp-config.php restore failed - Contents of restore file appear invalid.", 4);
				$message = __('The restoration of the wp-config.php file failed, please check the contents of the file you are trying to restore from.', 'launchnest-security');
				$success = false;
			}
		}

		return $this->handle_response($success, $message);
	}

	/**
	 * Performs the action to delete plugin settings.
	 *
	 * This method deletes specific plugin settings based on the provided data.
	 *
	 * @param array $data An associative array containing the data needed to delete plugin settings.
	 *                    - 'ln_on_uninstall_delete_db_tables' : (string) Indicates whether to delete plugin database tables on uninstallation.
	 *                    - 'ln_on_uninstall_delete_configs'   : (string) Indicates whether to delete plugin configuration settings on uninstallation.
	 * @return array An associative array containing the status and message of the delete operation.
	 *               - 'status'  : (string) The status of the operation, which can be 'success'.
	 *               - 'message' : (string) A message indicating that the plugin settings have been successfully deleted.
	 */
	public function perform_delete_plugin_settings($data) {

		$options = array();
		//Save settings
		$options['ln_on_uninstall_delete_db_tables'] = isset($data['ln_on_uninstall_delete_db_tables']) ? '1' : '';
		$options['ln_on_uninstall_delete_configs'] = isset($data['ln_on_uninstall_delete_configs']) ? '1' : '';
		$this->save_settings($options);

		return $this->handle_response(true);
	}

	/**
	 * Performs the action to remove WordPress version information settings.
	 *
	 * This method sets the option to remove WordPress version information meta tags based on the provided data.
	 *
	 * @param array $data An associative array containing the data needed to configure the removal of WordPress version information.
	 *                    - 'ln_remove_wp_generator_meta_info' : (string) Indicates whether to remove WordPress version information meta tags.
	 * @return array An associative array containing the status, message, and additional badges related to the removal of WordPress version information.
	 *               - 'status'                                  : (string) The status of the operation, which can be 'success'.
	 *               - 'message'                                 : (string) A message indicating that the settings have been successfully updated.
	 *               - 'badges'                                  : (array) An array containing feature IDs and HTML for additional badges.
	 */
	public function perform_remove_wp_version_info_settings($data) {
		global $ln_security;

		$ln_security->configs->set_value('ln_remove_wp_generator_meta_info', '1' === $data["ln_remove_wp_generator_meta_info"] ? '1' : '', true);

		return $this->handle_response(true, '', array('badges' => array('wp-generator-meta-tag')));
	}

	/**
	 * Performs the action to restore LaunchNest Security settings from an imported file.
	 *
	 * This method restores LaunchNest Security settings from the provided data representing an imported file.
	 *
	 * @param array $data An associative array containing the data needed to restore LaunchNest Security settings.
	 *                    - 'ln_import_settings_file'         : (string) The name of the file containing LaunchNest Security settings.
	 *                    - 'ln_import_settings_file_contents': (string) The contents of the file containing LaunchNest Security settings.
	 * @return array An associative array containing the status and messages related to the restoration of LaunchNest Security settings.
	 *               - 'status'                                  : (string) The status of the operation, which can be 'success' or 'error'.
	 *               - 'messages'                                : (array) An array of messages indicating the outcome of the restoration process.
	 *               - 'redirect_url'                            : (string|null) The URL to redirect to after the restoration process, if applicable.
	 */
	public function perform_restore_ln_settings($data) {
		global $ln_security, $simba_two_factor_authentication;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		$success = true;
		$info = array();
		$extra_args = array();

		$msg_updated = __('Your LaunchNest settings were successfully imported.', 'launchnest-security');
		/* translators: %s: Htaccess file path */
		$msg_error = sprintf(__('Could not write to the %s file.', 'launchnest-security'), LN_Security_Utility_File::get_home_path().'.htaccess') . ' ' . __('Check the file permissions.', 'launchnest-security');

		if (empty($data['ln_import_settings_file']) && empty($data['ln_import_settings_file_contents'])) {
			$success = false;
			$message = __('Choose a file to import your settings from.', 'launchnest-security');
		} else {
			// Let's get the uploaded import file contents
			$import_file_contents = trim($data['ln_import_settings_file_contents']); // stripslashes not required wp_unslash applied already LN_Security_Ajax::set_data

			// Verify that file chosen has valid LaunchNest settings contents
			$ln_settings_file_contents = LN_Security_Utility_File::check_if_valid_ln_settings_content($import_file_contents);

			if ($ln_settings_file_contents) {
				$is_enabled_cookie_bruteforce_before_import = $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention');
				// Apply the settings
				$settings_array = json_decode($import_file_contents, true);
				
				// if imported from other site and settings updated apply it.
				if (array_key_exists('general', $settings_array) && !empty($data['ln_import_settings_confirm']) && "1" == $data['ln_import_settings_confirm']) {
					if (!empty($data['ln_import_settings_email'])) {
						$settings_array['general']['ln_email_address'] = $data['ln_import_settings_email'];
						$settings_array['general']['ln_fcd_scan_email_address'] = $data['ln_import_settings_email'];
					}
					
					if (!empty($data['ln_import_settings_brute_force_secret_word'])) {
						$settings_array['general']['ln_brute_force_secret_word'] = $data['ln_import_settings_brute_force_secret_word'];
						$settings_array['firewall']['ln_brute_force_secret_word'] = $data['ln_import_settings_brute_force_secret_word'];
					}
					
					if (!empty($data['ln_import_settings_renamed_login_page'])) {
						$settings_array['general']['ln_login_page_slug'] = $data['ln_import_settings_renamed_login_page'];
					}
					
					if ("google-recaptcha-v2" == $settings_array['general']['ln_default_captcha'] && !empty($data['ln_import_settings_site_key']) && !empty($data['ln_import_settings_secret_key'])) {
						$settings_array['general']['ln_recaptcha_site_key'] = $data['ln_import_settings_site_key'];
						$settings_array['general']['ln_recaptcha_secret_key'] = $data['ln_import_settings_secret_key'];
					}
					
					if ("cloudflare-turnstile" == $settings_array['general']['ln_default_captcha'] && !empty($data['ln_import_settings_site_key']) && !empty($data['ln_import_settings_secret_key'])) {
						$settings_array['general']['ln_turnstile_site_key'] = $data['ln_import_settings_site_key'];
						$settings_array['general']['ln_turnstile_secret_key'] = $data['ln_import_settings_secret_key'];
					}
				}
				 
				if (array_key_exists('general', $settings_array)) {
					$ln_settings_applied = update_option('ln_security_configs', LN_Security_Configure_Settings::sanitize_setting_values($settings_array['general']));

					if (!$ln_settings_applied && get_option('ln_security_configs') === $settings_array['general']) {
						$ln_settings_applied = true;
					}

					if (is_main_site() && is_super_admin()) {
						if (array_key_exists('tfa', $settings_array) && true == $simba_two_factor_authentication->is_tfa_integrated) {
							$tfa_settings_applied = $simba_two_factor_authentication->set_configs($settings_array['tfa']);

							if (!$tfa_settings_applied && $simba_two_factor_authentication->get_configs() !== $settings_array['tfa']) {
								$ln_settings_applied = false;
							}
						}

						if (array_key_exists('firewall', $settings_array)) {
							$settings_array['firewall']['ln_brute_force_secret_cookie_name'] = LN_Security_Utility::get_brute_force_secret_cookie_name(); // import from another site does not have the correct cookie name due to a separate COOKIEHASH.
							$ln_settings_applied = $ln_settings_applied && $ln_firewall_config->set_contents(LN_Security_Configure_Settings::sanitize_firewall_setting_values($settings_array['firewall']));
						}
						
						if (array_key_exists('allow_list', $settings_array)) {
							$ln_firewall_allow_list = LN_Firewall_Resource::request(LN_Firewall_Resource::ALLOW_LIST);
							$ln_settings_applied = $ln_settings_applied && $ln_firewall_allow_list::add_ips(sanitize_textarea_field($settings_array['allow_list']));
						}
						
						// LaunchNest premium related configs are imported using below filter
						apply_filters('ln_import_config_settings', $settings_array);
					}
				} else {
					$ln_settings_applied = update_option('ln_security_configs', LN_Security_Configure_Settings::sanitize_setting_values($settings_array));

					if (!$ln_settings_applied && get_option('ln_security_configs') === $settings_array) {
						$ln_settings_applied = true;
					}
				}

				if (!$ln_settings_applied) {
					// Failed to import settings
					$ln_security->debug_logger->log_debug('Import LaunchNest settings operation failed.', 4);
					$success = false;
					$message = __('Import LaunchNest settings operation failed.', 'launchnest-security');
				} else {
					$ln_security->configs->load_config(); // Refresh the configs global variable

					//Just in case user submits partial config settings
					//Run add_option_values to make sure any missing config items are at least set to default
					LN_Security_Configure_Settings::add_option_values(false);

					$res = true;

					if (LN_Security_Utility::allow_to_write_to_htaccess()) $res = LN_Security_Utility_Htaccess::write_to_htaccess();

					// Now let's refresh the .htaccess file with any modified rules if applicable

					$is_enabled_cookie_bruteforce = $ln_security->configs->get_value('ln_enable_brute_force_attack_prevention');

					if ($is_enabled_cookie_bruteforce_before_import != $is_enabled_cookie_bruteforce && 1 == $is_enabled_cookie_bruteforce) {
						$url = 'admin.php?page='.LNSEC_SETTINGS_MENU_SLUG."&tab=settings-file-operations&success=import_settings";
						$url .= empty($ln_security->configs->get_value('ln_brute_force_secret_word')) ? '' : '&'.$ln_security->configs->get_value('ln_brute_force_secret_word').'=1';
						$url .= $res ? '' : '&error=write_htaccess';
						$extra_args['redirect_url'] = admin_url(esc_url_raw($url));
					}
					
					if ('1' == $ln_security->configs->get_value('ln_enable_salt_postfix')) {
						LN_Security_Utility::change_salt_postfixes();
					}

					$message = $msg_updated;
					if (!$res) {
						$info[] = $msg_error;
					}
				}
			} else {
				// Invalid settings file
				$ln_security->debug_logger->log_debug("The contents of your settings file are invalid.", 4);
				$success = false;
				$message = __('The contents of your settings file are invalid, please check the contents of the file you are trying to import settings from.', 'launchnest-security');
			}
		}

		$args = array(
			'info' => $info,
			'extra_args' => $extra_args
		);

		return $this->handle_response($success, $message, $args);
	}

	/**
	 * Performs the action to save IP settings.
	 *
	 * This method saves the IP settings based on the provided data.
	 *
	 * @param array $data An associative array containing the data needed to save IP settings.
	 *                    - 'ln_ip_retrieve_method': (string) The ID of the IP retrieval method.
	 * @return array An associative array containing the status and message related to saving IP settings.
	 *               - 'status': (string) The status of the operation, which can be 'success' or 'error'.
	 *               - 'message': (string|null) A message indicating the outcome of saving IP settings, or null if no message is provided.
	 */
	public function perform_save_ip_settings($data) {
		global $wpdb, $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		$ip_retrieve_method_id = sanitize_text_field($data["ln_ip_retrieve_method"]);

		$message = false;

		if (in_array($ip_retrieve_method_id, array_keys(LN_Abstracted_Ids::get_ip_retrieve_methods()))) {
			$ln_security->configs->set_value('ln_ip_retrieve_method', $ip_retrieve_method_id, true);
			$ln_firewall_config->set_value('ln_ip_retrieve_method', $ip_retrieve_method_id);
			$logged_in_users_table = LNSEC_TBL_LOGGED_IN_USERS;

			//Clear logged in list because it might be showing wrong addresses
			if (LN_Security_Utility::is_multisite_install()) {
				$current_blog_id = get_current_blog_id();
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- PCP warning. Direct call needed.
				$wpdb->query($wpdb->prepare("DELETE FROM `{$logged_in_users_table}` WHERE site_id = %d", $current_blog_id));
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- PCP warning. Direct call needed.
			$wpdb->query("DELETE FROM `{$logged_in_users_table}`");

			$message = '';
		}

		return $this->handle_response(true, $message);
	}

	/**
	 * Perform saving the wp-config.php file.
	 *
	 * This method backs up the wp-config.php file and retrieves its content.
	 * It returns the status of the operation, the file content, and the backup title.
	 *
	 * @return array An array containing the status, file content, and backup title.
	 */
	public function perform_save_wp_config() {
		$wp_config_path = LN_Security_Utility_File::get_wp_config_file_path();
		LN_Security_Utility_File::backup_and_rename_wp_config($wp_config_path); // Backup the wp_config.php file
		$title = "wp-config-backup.txt";
		$file_content = trim(file_get_contents($wp_config_path));
		LN_Security_Utility_File::save_file_hash($file_content, 'wp_config');
		$extra_args = array(
			'data' => $file_content,
			'title' => $title
		);

		return $this->handle_response(true, false, array('extra_args' => $extra_args));
	}

	/**
	 * Perform exporting All-In-One Security settings.
	 *
	 * This method exports general settings, firewall settings, and two-factor authentication settings
	 * if applicable. It then returns the exported data in JSON format along with a title for the export.
	 *
	 * @return array An array containing the status, exported data in JSON format, and a title for the export.
	 */
	public function perform_export_ln_settings() {
		global $simba_two_factor_authentication;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		$config_data = array();
		$config_data['sitedetails'] = array('site_url' => site_url(), 'admin_email' => get_bloginfo('admin_email'));
		$config_data['general'] = get_option('ln_security_configs');

		if (is_main_site() && is_super_admin()) {
			$config_data['firewall'] = $ln_firewall_config->get_contents();
			
			$ln_firewall_allow_list = LN_Firewall_Resource::request(LN_Firewall_Resource::ALLOW_LIST);
			$config_data['allow_list'] = $ln_firewall_allow_list::get_ips();

			if (true == $simba_two_factor_authentication->is_tfa_integrated) {
				$config_data['tfa'] = $simba_two_factor_authentication->get_configs();
			}
		}

		// LaunchNest premium related configs are exported using below filter
		$config_data = apply_filters('ln_export_config_settings', $config_data);
		$output = wp_json_encode($config_data);

		$extra_args = array(
			'data' => $output,
			'title' => 'ln_' . current_time('Y-m-d_H-i') . '.txt'
		);

		return $this->handle_response(true, false, array('extra_args' => $extra_args));
	}

	/**
	 * Render the Import/Export settings UI for legacy UDC.
	 *
	 * @return array
	 */
	public function get_import_export_contents() {
		global $ln_security;

		$content = $ln_security->include_template('wp-admin/settings/settings-file-operations.php', true, array());

		return array(
			'status' => 'success',
			'content' => $content,
		);
	}

	/**
	 * Render the reset settings UI for legacy UDC.
	 *
	 * @return array
	 */
	public function get_reset_contents() {
		global $ln_security;

		$content = $ln_security->include_template('wp-admin/settings/general-settings.php', true, array());

		return array(
			'status' => 'success',
			'content' => $content,
		);
	}

	/**
	 * Return ip address detection data for the advanced settings.
	 *
	 * @return array
	 */
	public function get_ip_address_detection_data() {
		global $ln_security;

		$ip_retrieve_methods_postfixes = array(
			'REMOTE_ADDR' => __('Default - if correct, then this is the best option', 'launchnest-security'),
			'HTTP_CF_CONNECTING_IP' => __("Only use if you're using Cloudflare.", 'launchnest-security'),
		);

		$ip_retrieve_methods = array();

		foreach (LN_Abstracted_Ids::get_ip_retrieve_methods() as $id => $ip_method) {
			$ip_retrieve_methods[$id]['ip_method'] = $ip_method;

			if (isset($_SERVER[$ip_method])) {
				/* translators: %s: IP Method */
				$ip_retrieve_methods[$id]['ip_method'] .= ' ' . sprintf(__('(current value: %s)', 'launchnest-security'), sanitize_text_field(wp_unslash($_SERVER[$ip_method])));
				$ip_retrieve_methods[$id]['is_enabled'] = true;
			} else {
				$ip_retrieve_methods[$id]['ip_method'] .= '  (' . __('no value (i.e. empty) on your server', 'launchnest-security') . ')';
				$ip_retrieve_methods[$id]['is_enabled'] = false;
			}

			if (!empty($ip_retrieve_methods_postfixes[$ip_method])) {
				$ip_retrieve_methods[$id]['ip_method'] .= ' (' . $ip_retrieve_methods_postfixes[$ip_method] . ')';
			}
		}

		return array(
			'is_localhost' => LN_Security_Utility::is_localhost(),
			'current_ip_retrieve_method' => $ln_security->configs->get_value('ln_ip_retrieve_method'),
			'ip_retrieve_methods' => $ip_retrieve_methods,
			'server_suitable_ip_methods' => LN_Security_Utility_IP::get_server_suitable_ip_methods()
		);
	}
}
