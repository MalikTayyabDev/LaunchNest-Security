<?php
if (!defined('ABSPATH') && !defined('LN_FIREWALL_DIR')) {
	exit; // Exit if accessed directly.
}

if (class_exists('LN_Firewall_Resource_Unavailable')) return;

/**
 * Defines the methods to run when firewall resources failed to load.
 */
class LN_Firewall_Resource_Unavailable {

	protected $resource;

	/**
	 * Constructs an unavailable firewall resource object.
	 *
	 * @param string $resource
	 *
	 * @return void
	 */
	public function __construct($resource) {
		$this->resource = $resource;
		if (function_exists('do_action')) {
			do_action('ln_firewall_unavailable_resource', $this->resource);
		}
	}

	/**
	 * Handles call operation on an unavailable firewall resource.
	 *
	 * @param string $name
	 * @param array  $arguments
	 *
	 * @return mixed
	 */
	public function __call($name, $arguments) {
		if (function_exists('do_action')) {
			do_action('ln_firewall_unavailable_resource_method_call', $this->resource, $name, $arguments);
		}
		return null;
	}

	/**
	 * Handles call operation on an unavailable static firewall resource.
	 *
	 * @param string $name
	 * @param array  $arguments
	 *
	 * @return mixed
	 */
	public static function __callStatic($name, $arguments) {
		if (function_exists('do_action')) {
			do_action('ln_firewall_unavailable_resource_static_method_call', $name, $arguments);
		}
		return null;
	}

	/**
	 * Handles get operation on an unavailable firewall resource.
	 *
	 * @param string $name
	 *
	 * @return mixed
	 */
	public function __get($name) {
		if (function_exists('do_action')) {
			do_action('ln_firewall_unavailable_resource_get_property', $this->resource, $name);
		}
		return null;
	}

	/**
	 * Handles set operation on an unavailable firewall resource.
	 *
	 * @param string $name
	 * @param mixed  $value
	 *
	 * @return void
	 */
	public function __set($name, $value) {
		if (function_exists('do_action')) {
			do_action('ln_firewall_unavailable_resource_set_property', $this->resource, $name, $value);
		}
	}

}
