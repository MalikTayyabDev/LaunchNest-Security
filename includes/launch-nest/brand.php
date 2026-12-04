<?php
/**
 * LaunchNest Security brand constants and helpers.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!defined('LN_SECURITY_BRAND_NAME')) {
	define('LN_SECURITY_BRAND_NAME', 'LaunchNest Security');
}

if (!defined('LN_SECURITY_BRAND_SHORT')) {
	define('LN_SECURITY_BRAND_SHORT', 'LaunchNest');
}

if (!defined('LN_SECURITY_BRAND_SLUG')) {
	define('LN_SECURITY_BRAND_SLUG', 'launchnest-security');
}

if (!defined('LN_SECURITY_BRAND_URL')) {
	define('LN_SECURITY_BRAND_URL', 'https://github.com/MalikTayyabDev/LaunchNest-Security');
}

	if (!defined('LN_SECURITY_BRAND_SUPPORT_EMAIL')) {
	define('LN_SECURITY_BRAND_SUPPORT_EMAIL', '');
}

if (!defined('LN_SECURITY_BRAND_AUTHOR')) {
	define('LN_SECURITY_BRAND_AUTHOR', 'LaunchNest');
}

if (!defined('LN_SECURITY_COLOR_NAVY')) {
	define('LN_SECURITY_COLOR_NAVY', '#0B1F3A');
}

if (!defined('LN_SECURITY_COLOR_NAVY_DEEP')) {
	define('LN_SECURITY_COLOR_NAVY_DEEP', '#132A4D');
}

if (!defined('LN_SECURITY_COLOR_GOLD')) {
	define('LN_SECURITY_COLOR_GOLD', '#B89421');
}

if (!defined('LN_SECURITY_COLOR_GOLD_LIGHT')) {
	define('LN_SECURITY_COLOR_GOLD_LIGHT', '#C9A227');
}

if (!defined('LN_SECURITY_COLOR_SURFACE')) {
	define('LN_SECURITY_COLOR_SURFACE', '#F4F5F7');
}

if (!defined('LN_SECURITY_COLOR_BORDER')) {
	define('LN_SECURITY_COLOR_BORDER', '#E5E7EB');
}

if (!defined('LN_SECURITY_COLOR_MUTED')) {
	define('LN_SECURITY_COLOR_MUTED', '#4A5568');
}

if (!defined('LN_SECURITY_COLOR_SUCCESS')) {
	define('LN_SECURITY_COLOR_SUCCESS', '#1E8E5A');
}

if (!defined('LNSEC_ADVANCED_MENU_SLUG')) {
	define('LNSEC_ADVANCED_MENU_SLUG', 'lnsec_command');
}
if (!defined('LNSEC_SETUP_MENU_SLUG')) {
	define('LNSEC_SETUP_MENU_SLUG', 'lnsec_setup');
}

/**
 * Treat LaunchNest as unlocked: hide upsells and enable formerly premium UI gates.
 */
if (!defined('LN_SECURITY_NOADS_B')) {
	define('LN_SECURITY_NOADS_B', true);
}
// Legacy constant name still checked by vendored TFA templates.
if (!defined('AIOWPSECURITY_NOADS_B')) {
	define('AIOWPSECURITY_NOADS_B', true);
}

/**
 * Marker class so Simba TFA templates skip Premium upsell blocks.
 */
if (!class_exists('Simba_Two_Factor_Authentication_Premium', false)) {
	class Simba_Two_Factor_Authentication_Premium {
	}
}

/**
 * Return the public product name.
 *
 * @return string
 */
function ln_security_brand_name() {
	return LN_SECURITY_BRAND_NAME;
}

/**
 * Return the short product name.
 *
 * @return string
 */
function ln_security_brand_short() {
	return LN_SECURITY_BRAND_SHORT;
}
