<?php
/**
 * Temporary class / global aliases for external hooks during the 1.7.x transition.
 * First-party LaunchNest code must not use these old names.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Register legacy class aliases once classes are loaded.
 *
 * @return void
 */
function ln_security_register_legacy_aliases() {
	static $done = false;
	if ($done) {
		return;
	}
	$done = true;

	$map = array(
		'AIO_WP_Security' => 'LN_Security',
		'AIOWPSecurity_Config' => 'LN_Security_Config',
		'AIOWPSecurity_Installer' => 'LN_Security_Installer',
		'AIOWPSecurity_Notices' => 'LN_Security_Notices',
		'AIOWPSecurity_Utility' => 'LN_Security_Utility',
		'AIOWPSecurity_Utility_UI' => 'LN_Security_Utility_UI',
		'AIOWPSecurity_Utility_Permissions' => 'LN_Security_Utility_Permissions',
		'AIOWPSecurity_Feature_Item_Manager' => 'LN_Security_Feature_Item_Manager',
		'AIOWPSecurity_Admin_Init' => 'LN_Security_Admin_Init',
		'AIOWPSecurity_Admin_Menu' => 'LN_Security_Admin_Menu',
		'AIOWPSecurity_Ajax' => 'LN_Security_Ajax',
	);

	foreach ($map as $old => $new) {
		if (class_exists($new, false) && !class_exists($old, false)) {
			class_alias($new, $old);
		}
	}

	if (isset($GLOBALS['ln_security']) && is_object($GLOBALS['ln_security'])) {
		$GLOBALS['aio_wp_security'] = &$GLOBALS['ln_security'];
	}
}

add_action('plugins_loaded', 'ln_security_register_legacy_aliases', 30);
