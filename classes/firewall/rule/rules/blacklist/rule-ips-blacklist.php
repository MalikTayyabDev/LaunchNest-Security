<?php
namespace LN\Firewall;

/**
 * Rule that blocks IPs to access.
 */
class Rule_Ips_Blacklist extends Rule {

	/**
	 * Implements the action to be taken
	 */
	use Action_Forbid_and_Exit_Trait;

	/**
	 * List of IPs / IP range to block
	 *
	 * @var array
	 */
	private $blocked_ips;

	/**
	 * Enabled state.
	 *
	 * @var bool
	 */
	private $enabled;

	/**
	 * Construct our rule
	 *
	 * @global Config $ln_firewall_config
	 */
	public function __construct() {
		global $ln_firewall_config;

		// Set the rule's metadata
		$this->name     = 'Blocked IPs';
		$this->family   = 'Blacklist';
		$this->priority = 0;
		$this->blocked_ips = $ln_firewall_config->get_value('ln_blacklist_ips');
		$this->enabled = (bool) $ln_firewall_config->get_value('ln_enable_blacklisting');
	}

	/**
	 * Determines whether the rule is active
	 *
	 * @global Constants $ln_firewall_constants
	 *
	 * @return boolean
	 */
	public function is_active() {
		global $ln_firewall_constants;

		if ($ln_firewall_constants->LN_DISABLE_BLACKLIST_IP_MANAGER) {
			return false;
		} else {
			return $this->enabled && !empty($this->blocked_ips);
		}
	}

	/**
	 * The condition to be satisfied for the rule to apply
	 *
	 * @return boolean
	 */
	public function is_satisfied() {
	
		$user_ip_blocked = \LN_Helper::is_user_ip_address_within_list($this->blocked_ips);
		
		if (true == $user_ip_blocked) return Rule::SATISFIED;
		
		return Rule::NOT_SATISFIED;
	}
}
