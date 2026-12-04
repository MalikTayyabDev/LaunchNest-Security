<?php
/**
 * This is the file that will be loaded using auto_prepend_file directive
 */

if (!defined('LN_FIREWALL_DIR')) {
	define('LN_FIREWALL_DIR', dirname(__FILE__));
	define('LN_FIREWALL_DIR_PARENT', dirname(LN_FIREWALL_DIR));
}

// Fail open: never let firewall bootstrap crash the whole site.
if (!defined('LNSEC_FIREWALL_DONE')) {

	try {
		// Gracefully handle if the file is unable to be included.
		if (!(@include_once LN_FIREWALL_DIR . '/wp-security-firewall-loader.php')) {
			error_log('LaunchNest firewall error: failed to load the firewall. Unable to include wp-security-firewall-loader.php.');
			return;
		}

		if (class_exists('\LN\Firewall\Loader')) {
			\LN\Firewall\Loader::get_instance()->load_firewall();
		}
	} catch (\Throwable $e) { // phpcs:ignore PHPCompatibility.Classes.NewClasses.throwableFound
		error_log('LaunchNest firewall error: ' . $e->getMessage());
	} catch (\Exception $e) {
		error_log('LaunchNest firewall error: ' . $e->getMessage());
	}

	// Only mark complete when resources actually loaded; otherwise WP can retry via plugins_loaded.
	if (isset($GLOBALS['ln_firewall_config'])) {
		define('LNSEC_FIREWALL_DONE', true);
	}
}
