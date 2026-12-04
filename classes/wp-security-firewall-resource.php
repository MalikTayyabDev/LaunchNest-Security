<?php
if (!defined('ABSPATH') && !defined('LN_FIREWALL_DIR')) {
	exit; // Exit if accessed directly.
}

if (class_exists('LN_Firewall_Resource')) return;

/**
 * Gives us access to our firewall's resources by proxy.
 */
class LN_Firewall_Resource {

	/**
	 * Different possible resources.
	 */
	const CONFIG        = 'ln_firewall_config';
	const CONSTANTS     = 'ln_firewall_constants';
	const ALLOW_LIST    = '\LN\Firewall\Allow_List';
	const UTILITY       = '\LN\Firewall\Utility';

	/**
	 * Requests a firewall resource.
	 *
	 * @param string $resource
	 *
	 * @return \LN\Firewall\Config|\LN\Firewall\Constants|\LN\Firewall\Allow_List|\LN\Firewall\Utility
	 */
	public static function request($resource) {
		switch ($resource) {
			case self::CONFIG:
			case self::CONSTANTS:
				return isset($GLOBALS[$resource]) ? $GLOBALS[$resource] : new LN_Firewall_Resource_Unavailable($resource);
			case self::ALLOW_LIST:
			case self::UTILITY:
				return class_exists($resource) ? $resource : new LN_Firewall_Resource_Unavailable($resource);
		}
	}

	/**
	 * Checks if all of the firewall resources are loaded.
	 *
	 * @return bool
	 */
	public static function all_loaded() {
		return isset($GLOBALS[self::CONFIG])
			&& isset($GLOBALS[self::CONSTANTS])
			&& class_exists(self::ALLOW_LIST)
			&& class_exists(self::UTILITY);
	}
}
