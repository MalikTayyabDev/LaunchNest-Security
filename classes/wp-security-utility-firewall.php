<?php
if (!defined('ABSPATH')) {
	exit; //Exit if accessed directly
}

class LN_Security_Utility_Firewall {

	/**
	 * Returned if the user is required to setup auto_prepend_file manually
	 *
	 * @var null
	 */
	const MANUAL_SETUP = null;

	/**
	 * Returns the current path to our firewall file
	 *
	 * @return string
	 */
	public static function get_firewall_path() {
		return wp_normalize_path(LN_SECURITY_PATH.'/classes/firewall/wp-security-firewall.php');
	}

	/**
	 * Returns the firewall rules path.
	 *
	 * @param boolean $mkdir - whether or not to create the directory if it doesn't exist
	 *
	 * @return string
	 */
	public static function get_firewall_rules_path($mkdir = false) {
		$upload_dir_info = wp_get_upload_dir();
		$base = $upload_dir_info['basedir'];

		// We want the base to always point to the main site's upload directory and not the subsite's.
		if (!is_main_site()) {
			$base = preg_replace('#/sites/'.get_current_blog_id().'/?$#', '', $base);
		}

		$firewall_rules_path = trailingslashit("{$base}/ln/firewall-rules");
		$legacy_path = trailingslashit("{$base}/aios/firewall-rules");

		// Prefer migrated path; fall back to legacy folder until migration moves it.
		if (!$mkdir && !is_dir($firewall_rules_path) && is_dir($legacy_path)) {
			$firewall_rules_path = $legacy_path;
		}

		if ($mkdir) {
			wp_mkdir_p($firewall_rules_path);
		}

		return wp_normalize_path($firewall_rules_path);
	}

	/**
	 * Determines whether we're on the firewall page
	 *
	 * @return boolean
	 */
	public static function is_firewall_page() {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce.
		return ('admin.php' == $pagenow && isset($_GET['page']) && false !== strpos(sanitize_title(wp_unslash($_GET['page'])), LNSEC_MENU_SLUG_PREFIX.'_firewall'));
	}

	/**
	 * Returns the current path to our bootstrap file
	 *
	 * Prefers ln-bootstrap.php; falls back to legacy aios-bootstrap.php when that is what
	 * auto_prepend_file still points at after a rename deploy.
	 *
	 * @return string
	 */
	public static function get_bootstrap_path() {
		$home = LN_Security_Utility_File::get_home_path();
		$ln = path_join($home, 'ln-bootstrap.php');
		$aios = path_join($home, 'aios-bootstrap.php');

		clearstatcache();
		if (file_exists($ln)) {
			return $ln;
		}
		if (file_exists($aios)) {
			return $aios;
		}

		return $ln;
	}

	/**
	 * Returns the full path to our mu-plugin
	 *
	 * @return string
	 */
	public static function get_muplugin_path() {
		$mu_dir = LN_Security_Utility_File::get_mu_plugin_dir();
		$ln = path_join($mu_dir, 'ln-firewall-loader.php');
		$aios = path_join($mu_dir, 'aios-firewall-loader.php');

		clearstatcache();
		if (file_exists($ln)) {
			return $ln;
		}
		if (file_exists($aios)) {
			return $aios;
		}

		return $ln;
	}

	/**
	 * Returns our managed mu-plugin file
	 *
	 * @return LN_Security_Block_Muplugin
	 */
	public static function get_muplugin_file() {
		return new LN_Security_Block_Muplugin(LN_Security_Utility_Firewall::get_muplugin_path());
	}

	/**
	 * Returns our managed wp-config file
	 *
	 * @return LN_Security_Block_WpConfig
	 */
	public static function get_wpconfig_file() {
		return new LN_Security_Block_WpConfig(LN_Security_Utility_File::get_wp_config_file_path());
	}

	/**
	 * Returns our managed bootstrap file
	 *
	 * @return LN_Security_Block_Bootstrap
	 */
	public static function get_bootstrap_file() {
		return new LN_Security_Block_Bootstrap(LN_Security_Utility_Firewall::get_bootstrap_path());
	}

	/**
	 * Gets the auto_prepend_file directive, if already set
	 *
	 * @param string $source - where to check for the directive
	 * @return string - returns the directive if set, or empty string if not set
	 */
	public static function get_already_set_directive($source = '') {
		global $ln_security;
		if (!empty($source)) {
			clearstatcache();
			if (file_exists($source) && is_readable($source)) {
				try {
					$vals = @parse_ini_file($source); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- ignore this

					if (false !== $vals && isset($vals['auto_prepend_file'])) {
						return $vals['auto_prepend_file'];
					}
				} catch (Exception $exception) {
					$ln_security->debug_logger->log_debug($exception->getMessage(), 4);
					return '';
				} catch (Error $error) { // phpcs:ignore PHPCompatibility.Classes.NewClasses.errorFound -- this won't run on PHP 5.6 so we still want to catch it on other versions
					$ln_security->debug_logger->log_debug($error->getMessage(), 4);
					return '';
				}
			}
		} else {
			$directive = ini_get('auto_prepend_file');
			if (false !== $directive) {
				return $directive;
			}
		}
	
		return '';
	}

	/**
	 * Returns the file that's necessary to load our firewall
	 *
	 * @return LN_Security_Block_File|null   file needed to load the firewall
	 */
	public static function get_server_file() {
		$server_type = LN_Security_Utility::get_server_type();
		$is_cgi = false;
		$sapi = PHP_SAPI;

		if (false !== stripos($sapi, 'cgi')) {
			$is_cgi = true;
		}
		
		if (LN_Security_Utility::UNSUPPORTED_SERVER_TYPE === $server_type) {
			return self::MANUAL_SETUP;

		} elseif (false === $is_cgi && 'apache' === $server_type) {
			$htpath = path_join(LN_Security_Utility_File::get_home_path(), '.htaccess');
			return new LN_Security_Block_Htaccess($htpath);

		} elseif ('litespeed' === $server_type || 'litespeed' === $sapi) {
			$htpath = path_join(LN_Security_Utility_File::get_home_path(), '.htaccess');
			return new LN_Security_Block_Litespeed($htpath);
		   
		} else {
			$userini = path_join(LN_Security_Utility_File::get_home_path(), '.user.ini');
			return new LN_Security_Block_Userini($userini);
		}

	}

	/**
	 * Checks whether the firewall has been setup
	 *
	 * @return boolean
	 */
	public static function is_firewall_setup() {
		$is_in_bootstrap = (true === self::get_bootstrap_file()->contains_contents());

		$files = array(
			self::get_server_file(),
			self::get_wpconfig_file(),
			self::get_muplugin_file(),
		);

		foreach ($files as $file) {
			if (LN_Security_Utility_Firewall::MANUAL_SETUP === $file) continue;
			
			if ($is_in_bootstrap && (true === $file->contains_contents())) return true;
		}

		return false;
	}

	/**
	 * Attempts to remove our firewall.
	 *
	 * @return void
	 */
	public static function remove_firewall() {
		global $ln_security;

		$firewall_files = array(
			'server'    => LN_Security_Utility_Firewall::get_server_file(),
			'bootstrap' => LN_Security_Utility_Firewall::get_bootstrap_file(),
			'wpconfig'  => LN_Security_Utility_Firewall::get_wpconfig_file(),
			'muplugin'  => LN_Security_Utility_Firewall::get_muplugin_file(),
		);

		foreach ($firewall_files as $file) {
			if (LN_Security_Utility_Firewall::MANUAL_SETUP === $file) {
				continue;
			}

			if (true === $file->contains_contents()) {

				$removed = $file->remove_contents();

				if (is_wp_error($removed)) {
					$error_message = $removed->get_error_message();
					$error_message .= ' - ';
					$error_message .= $removed->get_error_data();
					$ln_security->debug_logger->log_debug($error_message, 4);
				}
			}
		}

		//Delete our mu-plugin, if it's created
		clearstatcache();
		$muplugin_path = $firewall_files['muplugin'];
		if (file_exists($muplugin_path)) {
			@wp_delete_file($muplugin_path); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- ignore this
		}

		$ln_security->configs->set_value('ln_firewall_dismiss', false, true);
	}

}
