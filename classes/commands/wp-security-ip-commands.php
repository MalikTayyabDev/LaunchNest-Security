<?php

if (!defined('ABSPATH')) die('No direct access allowed');

if (trait_exists('LN_Security_Ip_Commands_Trait')) return;

trait LN_Security_Ip_Commands_Trait {

	/**
	 * Unlocks an IP.
	 *
	 * @param array $data Contains the IP address to be unlocked.
	 *
	 * @return array
	 */
	public function unlock_ip($data) {

		if (!isset($data['ip'])) {
			return $this->handle_response(false, __('No IP provided.', 'launchnest-security'));
		}

		if (!filter_var($data['ip'], FILTER_VALIDATE_IP)) {
			return $this->handle_response(false, __('Invalid IP provided.', 'launchnest-security'));
		}

		if (!LN_Security_Utility::unlock_ip($data['ip'])) {
			return $this->handle_response(false, __('Failed to unlock the selected IP address.', 'launchnest-security'));
		} else {
			return $this->handle_response(true, __('The selected IP address was unlocked successfully.', 'launchnest-security'));
		}
	}

	/**
	 * Unblacklists an IP.
	 *
	 * @param array $data Contains the IP address to be unblacklisted.
	 *
	 * @return array
	 */
	public function unblacklist_ip($data) {

		if (!isset($data['ip'])) {
			return $this->handle_response(false, __('No IP provided.', 'launchnest-security'));
		}

		if (!filter_var($data['ip'], FILTER_VALIDATE_IP)) {
			return $this->handle_response(false, __('Invalid IP provided.', 'launchnest-security'));
		}

		if (!LN_Security_Utility::unblacklist_ip($data['ip'])) {
			return $this->handle_response(false, __('Failed to unblacklist the selected IP address.', 'launchnest-security'));
		} else {
			return $this->handle_response(true, __('The selected IP address was unblacklisted successfully.', 'launchnest-security'));
		}
	}

	/**
	 * Unblocks an IP by permanent block record ID.
	 *
	 * @param array $data Contains the ID of the entry in the LNSEC_TBL_PERM_BLOCK table.
	 *
	 * @return array
	 */
	public function blocked_ip_list_unblock_ip($data) {

		if (!isset($data['id'])) {
			return $this->handle_response(false, __('Invalid blocked IP ID provided.', 'launchnest-security'));
		}

		include_once LN_SECURITY_PATH . '/admin/wp-security-list-permanent-blocked-ip.php'; // For rendering the LN_Security_List_Table
		$blocked_ip_list = new LN_Security_List_Blocked_IP(); // For rendering the LN_Security_List_Table
		$result = $blocked_ip_list->unblock_ip_address($data['id']);

		if (false === $result) {
			$message = __('Failed to unblock and delete the selected record(s).', 'launchnest-security');
		} else {
			$message = __('Successfully unblocked and deleted the selected record(s).', 'launchnest-security');
		}
		return $this->handle_response(true, $message);
	}

	/**
	 * Locks an IP.
	 *
	 * @param array $data Contains the IP address to be locked.
	 *
	 * @return array
	 */
	public function lock_ip($data) {
		if (!isset($data['ip'])) {
			return $this->handle_response(false, __('No IP address has been provided.', 'launchnest-security'));
		}

		$ip = sanitize_text_field($data['ip']);

		if (LN_Security_Utility_IP::get_user_ip_address() == $ip) {
			return $this->handle_response(false, __('You cannot lock your own IP address:', 'launchnest-security') . ' ' . $ip);
		}

		if (!filter_var($ip, FILTER_VALIDATE_IP)) {
			return $this->handle_response(false, __('The provided IP address is not valid:', 'launchnest-security') . ' ' . $ip);
		}

		$reason = isset($data['lock_reason']) ? sanitize_text_field($data['lock_reason']) : '';
		$username = isset($data['username']) ? sanitize_user($data['username']) : '';

		LN_Security_Utility::lock_ip($ip, $reason, $username);

		return $this->handle_response(true, __('The selected IP address is now temporarily locked.', 'launchnest-security'));
	}

	/**
	 * Blacklists an IP.
	 *
	 * @param array $data Contains the IP address to be blacklisted.
	 *
	 * @return array
	 */
	public function blacklist_ip($data) {

		if (!isset($data['ip'])) {
			return $this->handle_response(false, __('No IP provided.', 'launchnest-security'));
		}

		if (!filter_var($data['ip'], FILTER_VALIDATE_IP)) {
			return $this->handle_response(false, __('Invalid IP provided.', 'launchnest-security'));
		}

		$result = LN_Security_Utility::blacklist_ip($data['ip']);

		if (is_wp_error($result)) {
			return $this->handle_response(false, $result->get_error_message());
		} else {
			return $this->handle_response(true, __('The selected IP address has been added to the blacklist.', 'launchnest-security'));
		}
	}
}
