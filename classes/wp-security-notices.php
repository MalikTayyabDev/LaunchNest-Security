<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly

if (!defined('LN_SECURITY_PATH')) exit;

if (!class_exists('Updraft_Notices_1_3')) require_once(LN_SECURITY_PATH.'/vendor/team-updraft/common-libs/src/updraft-notices/updraft-notices.php');

class LN_Security_Notices extends Updraft_Notices_1_3 {

	private $initialized = false;

	protected $notices_content = array();

	// protected $self_affiliate_id = null;

	/**
	 * Safely formats translatable strings to prevent errors due to mistranslations.
	 *
	 * @param string $text    Translatable text with placeholders.
	 * @param mixed  ...$args Arguments to fill placeholders.
	 *
	 * @return string The formatted text or an error fallback.
	 */
	private function safe_sprintf($text, ...$args) {
		global $ln_security;
		try {
			return sprintf($text, ...$args);
		} catch (Throwable $e) {
			// Log the error for debugging purposes
			$ln_security->debug_logger->log_debug('Notice rendering error: ' . $e->getMessage(), 4);
			return esc_html__('An error occurred while rendering this notice, please enable and check your debug log.', 'launchnest-security');
		}
	}


	/**
	 * Returns array_merge of notices from parent and notices in $child_notice_content.
	 *
	 * @return Array
	 */
	protected function populate_notices_content() {
		global $ln_security;
		$parent_notice_content = parent::populate_notices_content();

		// Build text for firewall rules that have been upgraded
		$firewall_upgrade_text = '<p>' .
		esc_html__('The All in One Security plugin has deactivated some of the firewall settings that you had activated.', 'launchnest-security') .
		'</p>';
		$firewall_upgrade_text .= '<p>' .
		esc_html__('We have upgraded the following settings so that they are now part of the PHP firewall instead of .htaccess directives:', 'launchnest-security') .
		'</p>';
		$firewall_upgrade_text .= '<ul style="list-style: inside;">';

		$active_settings = $ln_security->configs->get_value('ln_firewall_active_upgrade');

		if (!empty($active_settings)) {
			$active_settings = json_decode($active_settings);
			if (!empty($active_settings)) {

				foreach ($active_settings as $setting) {
					switch ($setting) {
						case 'ln_enable_pingback_firewall':
							$firewall_upgrade_text .= '<li>' . esc_html__('Completely block xmlrpc.php', 'launchnest-security').'</li>';
							break;
						case 'ln_forbid_proxy_comments':
							$firewall_upgrade_text .= '<li>' . esc_html__('Forbid proxy comment posting', 'launchnest-security').'</li>';
							break;
						case 'ln_deny_bad_query_strings':
							$firewall_upgrade_text .= '<li>' . esc_html__('Deny bad query strings', 'launchnest-security').'</li>';
							break;
						case 'ln_advanced_char_string_filter':
							$firewall_upgrade_text .= '<li>' . esc_html__('Advanced character filter', 'launchnest-security').'</li>';
							break;
						default:
							continue 2;
					}
				}
			}
		} else {
			$firewall_upgrade_text .= '<p><strong>' . esc_html__('None of the settings that have been upgraded were active.', 'launchnest-security').'</strong></p>';
		}

		$firewall_upgrade_text .= '</ul>';
		$firewall_upgrade_text .= '<p>' . esc_html__('What would you like to do?', 'launchnest-security') .'</p>';

		$login_whitelist_notice_text = '<p>' .
		esc_html__('The All in One Security plugin has disabled the login whitelist setting that you have enabled in the past.', 'launchnest-security') .
		'</p>' .
		'<p>';
		if (LN_Security_Utility::is_apache_server()) {
			$login_whitelist_notice_text .= esc_html__('Your website is running on an Apache webserver, the login whitelisting might not be functional until the recent update of LaunchNest (because it relied upon Apache-specific module features).', 'launchnest-security');
		} else {
			$login_whitelist_notice_text .= esc_html__('Your website is running on a non-Apache webserver, so the login whitelisting was not functional until the recent update of LaunchNest (because it relied upon Apache-specific features).', 'launchnest-security');
		}
		$login_whitelist_notice_text .= ' ' . esc_html__('It began working with LaunchNest version 5.0.8.', 'launchnest-security') . '   ' . esc_html__('We have disabled it so that your login page will not be blocked unexpectedly.', 'launchnest-security') .
		'</p>';

		$allowed_ip_addresses = explode("\n", $ln_security->configs->get_value('ln_allowed_ip_addresses'));
		$allowed_ip_addresses = array_map('trim', $allowed_ip_addresses);

		$login_whitelist_notice_text .= sprintf(
			'<p>%1$s %2$s</p><p>%3$s</p>',
			esc_html(_n('Whitelisted login IP address:', 'Whitelisted login IP addresses:', count($allowed_ip_addresses), 'launchnest-security')),
			esc_html(implode(', ', $allowed_ip_addresses)),
			esc_html__('Would you like to re-enable login whitelisting?', 'launchnest-security')
		);

		$skipped_table_names = $ln_security->configs->get_value('ln_innodb_skipped_tables');
		$skipped_table_names_html = is_array($skipped_table_names) ? nl2br(esc_html(implode("\n", $skipped_table_names))) : '';

		$child_notice_content = array(
			'convert-to-innodb' => array(
				'title'		  => esc_html__('LaunchNest Security', 'launchnest-security'),
				'text' 		  => '<p>'.esc_html__('We noticed that one or more of the LaunchNest tables on your site are not using the InnoDB engine.', 'launchnest-security').'</p>'.
					'<p>'.esc_html__('We did not update the following tables automatically because they were too large (more than 10MB):', 'launchnest-security').'<br><strong>'.$skipped_table_names_html.'</strong></p>'.
					/* translators: 1: Opening link tag 2: Closing link tag  */
					'<p>'.sprintf(esc_html__('We recommend updating the LaunchNest tables to use InnoDB for improved performance: %1$sMySQL docs: Converting Tables to InnoDB%2$s', 'launchnest-security'), '<a target="_blank" rel="noopener noreferrer" href="https://dev.mysql.com/doc/refman/8.4/en/converting-tables-to-innodb.html">', '</a>').'</p>',
				'dismiss_time' => 'dismiss_convert_to_innodb',
				'supported_positions' => array('convert-to-innodb'),
				'validity_function' => 'should_show_convert_to_innodb_notice',
			),
			// Upgrade LaunchNest backup to UDP backup in the 5.0.0 version
			'automated-database-backup' => array(
				'title'		  => esc_html__('Removed database backup feature from the LaunchNest Security plugin', 'launchnest-security'),
				'text' 		  => '<p>' .
									esc_html__('Beginning with version 5.0.0, LaunchNest has replaced the LaunchNest backup method with the superior backup plugin method.', 'launchnest-security') . '  '.
									esc_html__('It remains free and is fully supported by the backup plugin team.', 'launchnest-security') .
								'</p>' .
								'<p>' .
									esc_html__('You are seeing this notice because you have previously set up automated database backups in LaunchNest.', 'launchnest-security') . '   ' .
									esc_html__('Would you like to set up scheduled backups with backup plugin?', 'launchnest-security') .
								'</p>',
				'button_link' => add_query_arg(array(
					'page' => 'lnsec_database',
					'tab'  => 'database-backup',
				), admin_url('admin.php')) . '#automated-scheduled-backups-heading',
				'button_meta' => esc_html__('Setup backup plugin backup plugin', 'launchnest-security'),
				'dismiss_time' => 'dismiss_automated_database_backup_notice',
				'supported_positions' => array('automated-database-backup'),
				'validity_function' => 'should_show_automated_database_backup_notice',
			),
			'ip-retrieval-settings' => array(
				'title'		  => esc_html__('Important: set up your IP address detection settings', 'launchnest-security'),
				'text' 		  => '<p>' .
					esc_html__("The All in One Security plugin couldn't be certain about the correct method to detect the IP address for your site visitors with your currently-configured IP address detection settings.", 'launchnest-security') . '  '.
					esc_html__('It is important for your security to set the IP address detection settings properly.', 'launchnest-security') .
					'</p>' .
					'<p>' .
					esc_html__('Go to the settings and set them now.', 'launchnest-security') .
					'</p>',
				'button_link' => add_query_arg(array(
					'page' => 'lnsec_settings',
					'tab'  => 'advanced-settings',
				), admin_url('admin.php')) . '#automated-scheduled-backups-heading',
				'button_meta' => esc_html__('Setup IP address detection settings', 'launchnest-security'),
				'dismiss_time' => 'dismiss_ip_retrieval_settings_notice',
				'supported_positions' => array('ip-retrieval-settings'),
				'validity_function' => 'should_show_ip_retrieval_settings_notice',
			),
			'load-firewall-resources-failed' => array(
				'title'		  => '',
				'text' 		  => '<p>' .
					esc_html__('Failed to load the firewall resources.', 'launchnest-security') . ' ' .
					esc_html__('The firewall won\'t operate correctly.', 'launchnest-security') .
				'</p>',
				'dismiss_time' => '',
				'supported_positions' => array('load-firewall-resources-failed'),
				'validity_function' => 'should_show_load_firewall_resources_failed_notice',
			),
			'end-of-support-php-73' => array(
				'title'		  => esc_html__('LaunchNest PHP 7.3 and below support will end soon', 'launchnest-security'),
				'text' 		  => $this->get_end_of_support_php_73_text(),
				'dismiss_time' => 'php_73_eol_dismiss_forever',
				'supported_positions' => array('end-of-support-php-73'),
				'validity_function' => 'should_show_end_of_support_php_73',
			),
			'upgrade-firewall-tab-rules' => array(
				'title'		  => esc_html__('Important: Disabled firewall settings', 'launchnest-security'),
				'text' 		  => $firewall_upgrade_text,
				'button_link' => add_query_arg(array(
					'page' => esc_html(LNSEC_FIREWALL_MENU_SLUG),
					'tab'  => 'basic-firewall',
				), admin_url('admin.php')),
				'action_button_text' => esc_html__('Reactivate', 'launchnest-security'),
				'button_meta' => esc_html__('Configure manually', 'launchnest-security'),
				'dismiss_time' => 'dismiss_firewall_settings_disabled_on_upgrade_notice',
				'supported_positions' => array('upgrade-firewall-tab-rules'),
				'dismiss_text' => esc_html__('Keep deactivated', 'launchnest-security'),
				'validity_function' => 'should_show_upgrade_firewall_settings_notice',
			),
			'ip-blacklist-settings-on-upgrade' => array(
				'title'		  => esc_html__('Important: Blacklist manager disabled', 'launchnest-security'),
				'text' 		  => '<p>' .
					esc_html__("The blacklist manager feature has been disabled to prevent any unexpected site lockouts.", 'launchnest-security') .
					'</p>' .
					'<p>' .
					esc_html__("This feature will block any IP address or range listed in its settings, please double check your own details are not included before turning it back on.", 'launchnest-security') .
					'</p>' ,
				'button_link' => add_query_arg(array(
					'page' => esc_html(LNSEC_FIREWALL_MENU_SLUG),
					'tab'  => 'blacklist'
				), admin_url('admin.php')) . '#poststuff',
				'action_button_text' => esc_html__('Turn it on', 'launchnest-security'),
				'button_meta' => esc_html__('Edit the settings', 'launchnest-security'),
				'dismiss_time' => 'dismiss_ip_blacklist_notice',
				'dismiss_text' => esc_html__('Keep it off', 'launchnest-security'),
				'supported_positions' => array('ip-blacklist-settings-on-upgrade'),
				'validity_function' => 'should_show_ip_blacklist_settings_on_upgrade',
			),
			'login-whitelist-disabled-on-upgrade' => array(
				'title'		  => esc_html__('Important: Disabled login whitelist setting', 'launchnest-security'),
				'text' 		  => $login_whitelist_notice_text,
				'button_link' => add_query_arg(array(
					'page' => esc_html(LNSEC_BRUTE_FORCE_MENU_SLUG),
					'tab'  => 'login-whitelist',
				), admin_url('admin.php')) . '#poststuff',
				'action_button_text' => esc_html__('Turn it back on', 'launchnest-security'),
				'button_meta' => esc_html__('Edit the settings', 'launchnest-security'),
				'dismiss_time' => 'dismiss_login_whitelist_disabled_on_upgrade_notice',
				'supported_positions' => array('login-whitelist-disabled-on-upgrade'),
				'dismiss_text' => esc_html__('Keep it off', 'launchnest-security'),
				'validity_function' => 'should_show_login_whitelist_disabled_on_upgrade_notice',
			),

		);

		$promotional_notice_content = array(
			'rate_plugin' => array(
				'text' => $this->safe_sprintf(
					/* translators: 1: opening link tag 2: closing link tag */
					esc_html__('Hey - We noticed LaunchNest Security has kept your site safe for a while.', 'launchnest-security')
					. ' ' . esc_html__('If you like us, please consider leaving a positive review to spread the word.', 'launchnest-security')
					/* Translators: 1: opening link tag 2: closing link tag */
					. ' ' . esc_html__('Or if you have any issues or questions please leave us a support message %1$shere%2$s.', 'launchnest-security'),
					'<a href="https://wordpress.org/support/plugin/launchnest-security/" target="_blank">',
					'</a>'
				)
				. '<br>' . esc_html__('Thank you so much!', 'launchnest-security')
				. '<br><br>- <strong>' . esc_html__('Team LaunchNest Security', 'launchnest-security') . '</strong>',
				'image' => 'plugin-logos/ln-logo.svg',
				'button_link' => 'https://wordpress.org/support/plugin/launchnest-security/reviews/#new-post',
				'button_meta' => 'review',
				'dismiss_time' => 'dismiss_review_notice',
				'supported_positions' => $this->dashboard_top,
				'validity_function' => 'show_rate_notice'
			),
			'updraftplus' => array(
				'prefix' => '',
				'title' => '',
				'text' => '',
				'image' => 'plugin-logos/ln-logo.svg',
				'button_link' => '',
				'button_meta' => 'updraftplus',
				'dismiss_time' => 'dismiss_page_notice_until',
				'supported_positions' => $this->dashboard_top_or_report,
				'validity_function' => 'ln_never_show_notice',
			),
			'wp-optimize' => array(
				'prefix' => '',
				'title' => esc_html__('Speed up your site', 'launchnest-security'),
				'text' => esc_html__("After you've secured your site, we recommend you install our WP-Optimize plugin to streamline it for better website performance.", 'launchnest-security'),
				'image' => 'plugin-logos/wp-optimize-icon.png',
				'button_link' => 'https://wordpress.org/plugins/wp-optimize/',
				'button_meta' => 'wp-optimize',
				'dismiss_time' => 'dismiss_notice',
				'supported_positions' => $this->anywhere,
				'validity_function' => 'ln_never_show_notice',
			),
		);

		// LaunchNest build: never show third-party promo/sale banners.
		$promotional_notice_content = array();

		$promotional_notice_content = apply_filters('ln_promotional_notice_content', $promotional_notice_content);

		return array_merge($parent_notice_content, $child_notice_content, $promotional_notice_content);
	}

	/**
	 * Decides whether to show the notice explaining that one of the tables wasn't updated to InnoDB due to its size.
	 *
	 * @global LN_Security $ln_security
	 *
	 * @return boolean
	 */
	protected function should_show_convert_to_innodb_notice() {
		global $ln_security;

		$skipped_tables_names = $ln_security->configs->get_value('ln_innodb_skipped_tables');

		if (is_array($skipped_tables_names) && !empty($skipped_tables_names)) {
			return true;
		}

		return false;
	}

	/**
	 * Decides whether to show the automated database backup notice.
	 *
	 * @return Boolean True if the automated database notice should be shown, otherwise false.
	 */
	protected function should_show_automated_database_backup_notice() {
		if ($this->is_database_backup_admin_page_tab()) {
			return false;
		}

		if (defined('LN_FORCE_AUTOMATED_DATABASE_BACKUP_NOTICE') && LN_FORCE_AUTOMATED_DATABASE_BACKUP_NOTICE) {
			return true;
		}

		if ($this->is_updraftplus_plugin_active() && $this->is_schedule_database_backup_set_in_updraftplus()) {
			return false;
		}

		global $ln_security;
		if ('1' == $ln_security->configs->get_value('ln_enable_automated_backups')) {
			return true;
		}

		return false;
	}

	/**
	 * Determines whether to show the PHP 7.3 end of support notice
	 *
	 * @return boolean
	 */
	protected function should_show_end_of_support_php_73() {
		return version_compare(PHP_VERSION, '7.4.0', '<');
	}

	/**
	 * Gets the text to display with the PHP 7.3 end of support notice
	 *
	 * @return string
	 */
	protected function get_end_of_support_php_73_text() {
		$text = '<p>' . esc_html__('LaunchNest will end support for PHP 7.3 and lower on 31st May 2026.', 'launchnest-security') . '</p>';

		$text .= '<p>' . esc_html__('PHP 7.3 and below are outdated and no longer receives security updates.', 'launchnest-security') . ' ' . esc_html__('To keep things secure and compatible with modern WordPress standards, LaunchNest will move to a minimum requirement of PHP 7.4.', 'launchnest-security') . '</p>';

		$text .= '<p>' . esc_html__('After the 31st of May 2026, LaunchNest may not operate correctly on PHP versions below 7.4.', 'launchnest-security') . '</p>';

		$text .= '<p>' . esc_html__('If you require help upgrading your PHP version, please contact your hosting provider.', 'launchnest-security') . '</p>';

		return $text;
	}

	/**
	 * Decides whether to show the load firewall resources failed notice.
	 *
	 * @return boolean
	 */
	protected function should_show_load_firewall_resources_failed_notice() {
		return !LN_Firewall_Resource::all_loaded();
	}

	/**
	 * Determines whether to show the notice which handles the firewall settings notice
	 *
	 * @return boolean
	 */
	protected function should_show_upgrade_firewall_settings_notice() {
		if (!is_main_site()) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		$is_firewall_page = ('admin.php' == $GLOBALS['pagenow'] && isset($_GET['page']) && LNSEC_FIREWALL_MENU_SLUG == $_GET['page']);
		if ($is_firewall_page) return false;

		global $ln_security;

		$active_settings = $ln_security->configs->get_value('ln_firewall_active_upgrade');

		if (empty($active_settings)) return false;

		$active_settings = json_decode($active_settings);

		if (empty($active_settings)) return false;

		return true;
	}

	/**
	 * Whether the current page is the LaunchNest database backup admin page
	 *
	 * @return Boolean True if the current page is the LaunchNest database backup admin page, otherwise false.
	 */
	private function is_database_backup_admin_page_tab() {
		return $this->is_database_security_admin_page() && $this->is_database_backup_tab();
	}

	/**
	 * Whether the current page is the database security admin page.
	 *
	 * @return Boolean True if the current page is the database security admin page, otherwise false.
	 */
	private function is_database_security_admin_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		return ('admin.php' == $GLOBALS['pagenow'] && isset($_GET['page']) && 'lnsec_database' == $_GET['page']);
	}

	/**
	 * Whether the current tab is the database backup tab.
	 *
	 * @return Boolean True if the current tab is the database backup tab, otherwise false.
	 */
	private function is_database_backup_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		return (isset($_GET['tab']) && 'database-backup' == $_GET['tab']);
	}

	/**
	 * Decides whether to show the IP address detection settings notice.
	 *
	 * @return Boolean True if the IP address detection settings notice should be shown, otherwise false.
	 */
	protected function should_show_ip_retrieval_settings_notice() {
		if (!is_main_site()) {
			return false;
		}

		if ($this->is_ip_settings_admin_page_tab()) {
			return false;
		}

		if (defined('LN_FORCE_IP_RETRIEVAL_SETTINGS_NOTICE') && LN_FORCE_IP_RETRIEVAL_SETTINGS_NOTICE) {
			return true;
		}

		global $ln_security;
		$ln_firewall_config = LN_Firewall_Resource::request(LN_Firewall_Resource::CONFIG);

		// Is notice dismissed.
		if ('1' == $ln_security->configs->get_value('dismiss_ip_retrieval_settings_notice')) {
			return false;
		}

		$configured_ip_method_id = $ln_security->configs->get_value('ln_ip_retrieve_method');

		if (LN_Security_Utility_IP::is_server_suitable_ip_methods_give_same_ip_address()) {
			if ('' === $configured_ip_method_id) {
				$server_suitable_ip_methods = LN_Security_Utility_IP::get_server_suitable_ip_methods();
				$most_suitable_ip_method = reset($server_suitable_ip_methods);
				if (!empty($most_suitable_ip_method)) {
					$most_suitable_ip_method_id = array_search($most_suitable_ip_method, LN_Abstracted_Ids::get_ip_retrieve_methods());
					$ln_security->configs->set_value('ln_ip_retrieve_method', $most_suitable_ip_method_id);
					$ln_firewall_config->set_value('ln_ip_retrieve_method', $most_suitable_ip_method_id, true);
				}
			}

			return false;
		}

		// If the IP retrieval method is not set.
		$configured_ip_method_id = $ln_security->configs->get_value('ln_ip_retrieve_method');
		if ('' === $configured_ip_method_id) {
			return true;
		}

		$server_user_ip_address = LN_Helper::get_server_detected_user_ip_address();
		return empty($server_user_ip_address);
	}

	/**
	 * Whether the current page is the LaunchNest IP retrieval admin page
	 *
	 * @return Boolean True if the current page is the LaunchNest database backup admin page, otherwise false.
	 */
	private function is_ip_settings_admin_page_tab() {
		return $this->is_settings_admin_page() && $this->is_advanced_settings_tab();
	}

	/**
	 * Whether the current page is the LaunchNest settings admin page
	 *
	 * @return Boolean True if the current page is the LaunchNest settings admin page, otherwise false.
	 */
	private function is_settings_admin_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		return ('admin.php' == $GLOBALS['pagenow'] && isset($_GET['page']) && 'lnsec_settings' == $_GET['page']);
	}

	/**
	 * Whether the current tab is the advanced settings tab.
	 *
	 * @return Boolean True if the current tab is the advanced settings tab, otherwise false.
	 */
	private function is_advanced_settings_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		return (isset($_GET['tab']) && 'advanced-settings' == $_GET['tab']);
	}

	/**
	 * Check whether the backup plugin plugin is active or not.
	 *
	 * @return bool True if the backup plugin plugin is active, otherwise false.
	 */
	private function is_updraftplus_plugin_active() {
		return class_exists('UpdraftPlus');
	}

	/**
	 * Check whether the database backup scheduled in the backup plugin plugin.
	 *
	 * @return bool
	 */
	private function is_schedule_database_backup_set_in_updraftplus() {
		$updraft_interval_database_option_val = get_option('updraft_interval_database', '');
		if (empty($updraft_interval_database_option_val) || 'manual' == $updraft_interval_database_option_val) {
			return false;
		}

		return true;
	}

	/**
	 * Decides whether to show the IP Blacklist settings notice.
	 *
	 * @return Boolean True if the IP Blacklist settings notice should be shown, otherwise false.
	 */
	protected function should_show_ip_blacklist_settings_on_upgrade() {
		if (!is_main_site()) {
			return false;
		}

		if ($this->is_blacklist_admin_page()) {
			return false;
		}

		global $ln_security;

		if ('1' == $ln_security->configs->get_value('ln_is_ip_blacklist_settings_notice_on_upgrade')) {
			return true;
		}

		return false;
	}

	/**
	 * Whether the current page is the LaunchNest blacklist admin page
	 *
	 * @return Boolean True if the current page is the LaunchNest blacklist admin page, otherwise false.
	 */
	private function is_blacklist_admin_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		return ('admin.php' == $GLOBALS['pagenow'] && isset($_GET['page']) && LNSEC_FIREWALL_MENU_SLUG == $_GET['page'] && isset($_GET['tab']) && 'blacklist' == $_GET['tab']);
	}

	/**
	 * Decides whether to show the IP address detection settings notice.
	 *
	 * @return Boolean True if the IP address detection settings notice should be shown, otherwise false.
	 */
	protected function should_show_login_whitelist_disabled_on_upgrade_notice() {
		if (!is_main_site()) {
			return false;
		}

		if ($this->is_login_whitelist_admin_page_tab()) {
			return false;
		}

		if (defined('LN_FORCE_LOGIN_WHITELIST_DISABLED_ON_UPGRADE_NOTICE') && LN_FORCE_LOGIN_WHITELIST_DISABLED_ON_UPGRADE_NOTICE) {
			return true;
		}

		global $ln_security;

		if ('1' == $ln_security->configs->get_value('ln_is_login_whitelist_disabled_on_upgrade') && '1' != $ln_security->configs->get_value('ln_enable_whitelisting')) {
			return true;
		}

		return false;
	}

	/**
	 * Whether the current page is the LaunchNest IP retrieval admin page
	 *
	 * @return Boolean True if the current page is the LaunchNest database backup admin page, otherwise false.
	 */
	private function is_login_whitelist_admin_page_tab() {
		return $this->is_brute_force_admin_page() && $this->is_login_whitelist_tab();
	}

	/**
	 * Whether the current page is the LaunchNest settings admin page
	 *
	 * @return Boolean True if the current page is the LaunchNest settings admin page, otherwise false.
	 */
	private function is_brute_force_admin_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		return ('admin.php' == $GLOBALS['pagenow'] && isset($_GET['page']) && LNSEC_BRUTE_FORCE_MENU_SLUG == $_GET['page']);
	}

	/**
	 * Whether the current tab is the advanced settings tab.
	 *
	 * @return Boolean True if the current tab is the advanced settings tab, otherwise false.
	 */
	private function is_login_whitelist_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonce to check.
		return (isset($_GET['tab']) && 'login-whitelist' == $_GET['tab']);
	}

	/**
	 * Call this method to setup the notices
	 */
	public function notices_init() {
		if ($this->initialized) return;
		$this->initialized = true;
		$this->notices_content = $this->populate_notices_content();

		$enqueue_version = (defined('WP_DEBUG') && WP_DEBUG) ? LN_SECURITY_VERSION.'.'.time() : LN_SECURITY_VERSION;
		wp_enqueue_style('lnsec-admin-notices-css',  LN_SECURITY_URL.'/css/wp-security-notices.css', array(), $enqueue_version);
	}

	/**
	 * Get LaunchNest Plugin installation timestamp.
	 *
	 * @return integer LaunchNest Plugin installation timestamp.
	 */
	public function get_ln_plugin_installed_timestamp() {
		$installed_at = @filemtime(LN_SECURITY_PATH.'/index.html'); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- ignore warning as we handle it below
		if (false === $installed_at) {
			global $ln_security;
			$installed_at = (int) $ln_security->configs->get_value('installed-at');
		}
		$installed_at = apply_filters('ln_plugin_installed_timestamp', $installed_at);
		return $installed_at;
	}

	/**
	 * This function will check if we should display the rate notice or not
	 *
	 * @return boolean - to indicate if we should show the notice or not
	 */
	protected function show_rate_notice() {
		$installed_at = $this->get_ln_plugin_installed_timestamp();
		$time_now = $this->get_time_now();
		$installed_for = $time_now - $installed_at;
		if ($installed_at && $installed_for > 28*86400) {
			return true;
		}

		return false;
	}

	/**
	 * Always hide a notice (LaunchNest scrub of sister-product promos).
	 *
	 * @return Boolean
	 */
	protected function ln_never_show_notice() {
		return false;
	}

	/**
	 * Checks if backup plugin is installed(returns false) or not(returns true).
	 *
	 * @return Boolean
	 */
	protected function updraftplus_not_installed() {
		if (!function_exists('get_plugins')) include_once(ABSPATH.'wp-admin/includes/plugin.php');
		$plugins = get_plugins();

		foreach ($plugins as $value) {
			if ('updraftplus' == $value['TextDomain']) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Checks if WP-Optimize is installed(returns false) or not(returns true).
	 *
	 * @return Boolean
	 */
	protected function wp_optimize_not_installed() {
		if (!function_exists('get_plugins')) include_once(ABSPATH.'wp-admin/includes/plugin.php');
		$plugins = get_plugins();

		foreach ($plugins as $value) {
			if ('wp-optimize' == $value['TextDomain']) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Determines whether to prepare a seasonal notice(returns true) or not(returns false).
	 *
	 * @param Array $notice_data - all data for the notice
	 *
	 * @return Boolean
	 */
	protected function skip_seasonal_notices($notice_data) {
		$time_now = $this->get_time_now();
		$valid_from = strtotime($notice_data['valid_from']);
		$valid_to = strtotime($notice_data['valid_to']);
		$dismiss = $this->check_notice_dismissed($notice_data['dismiss_time']);
		if (($time_now >= $valid_from && $time_now <= $valid_to) && !$dismiss) {
			// return true so that we return this notice to be displayed
			return true;
		}

		return false;
	}

	/**
	 * Get timestamp that is considered as current timestamp for notice.
	 *
	 * @return integer timestamp that should be consider as a current time.
	 */
	public function get_time_now() {
		$time_now = defined('LN_SECURITY_NOTICES_FORCE_TIME') ? LN_SECURITY_NOTICES_FORCE_TIME : time();
		return $time_now;
	}

	/**
	 * Checks whether a notice is dismissed(returns true) or not(returns false).
	 *
	 * @param String $dismiss_time - dismiss time id for the notice
	 *
	 * @return boolean
	 */
	protected function check_notice_dismissed($dismiss_time) {
		$time_now = $this->get_time_now();

		global $ln_security;
		$dismiss = ($time_now < (int) $ln_security->configs->get_value($dismiss_time));

		return $dismiss;
	}

	/**
	 * Renders or returns a notice.
	 *
	 * @param Boolean|String $advert_information     - all data for the notice
	 * @param Boolean        $return_instead_of_echo - whether to return the notice(true) or render it to the page(false)
	 * @param String         $position               - notice position
	 *
	 * @return Void|String
	 */
	protected function render_specified_notice($advert_information, $return_instead_of_echo = false, $position = 'top') {

		if ('bottom' == $position) {
			$template_file = 'bottom-notice.php';
		} elseif ('report' == $position) {
			$template_file = 'report.php';
		} elseif ('report-plain' == $position) {
			$template_file = 'report-plain.php';
		} elseif (in_array($position, LN_Abstracted_Ids::custom_admin_notice_ids())) {
			$template_file = 'custom-notice.php';
		} elseif (in_array($position, LN_Abstracted_Ids::htaccess_to_php_feature_notice_ids())) {
			$template_file = 'htaccess-to-php-feature-notice.php';
		} else {
			$template_file = 'horizontal-notice.php';
		}

		global $ln_security;
		return $ln_security->include_template('notices/'.$template_file, $return_instead_of_echo, $advert_information);
	}

	/**
	 * This function will enqueue the WordPress dashboard widget styles or scripts.
	 *
	 * @return void
	 */
	protected function widget_enqueue() {
	}
}
