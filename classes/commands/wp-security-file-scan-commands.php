<?php

if (!defined('ABSPATH')) die('No direct access allowed');

if (trait_exists('LN_Security_File_Scan_Commands_Trait')) return;

trait LN_Security_File_Scan_Commands_Trait {

	/**
	 * Perform the operation to save file change detection settings.
	 *
	 * @param array $data The data containing the file change detection settings.
	 *
	 * @return array An array containing the status of the operation, any relevant messages,
	 *               and updated content.
	 */
	public function perform_save_file_detection_change_settings($data) {
		global $ln_security;

		$info = array();
		$content = array();
		$options = array();
		$errors = array();
		$reset_scan_data = false;
		$file_types = '';
		$files = '';

		$fcd_scan_frequency = sanitize_text_field($data['ln_fcd_scan_frequency']);

		if (!is_numeric($fcd_scan_frequency)) {
			$errors[] = __('You entered a non numeric value for the "backup time interval" field, it has been set to the default value.', 'launchnest-security');
			$fcd_scan_frequency = '4'; // Set it to the default value for this field.
		} elseif ((int) $fcd_scan_frequency < 1) {
			$errors[] = __('You must enter an integer greater than zero for the "scan time interval" field; it has been set to the default value.', 'launchnest-security');
			$fcd_scan_frequency = '4';// Set it to the default value for this field.
		}

		if (!empty($data['ln_fcd_exclude_filetypes'])) {
			$file_types = sanitize_textarea_field(trim($data['ln_fcd_exclude_filetypes']));

			// Get the currently saved config value and check if this has changed. If so do another scan to reset the scan data so it omits these filetypes
			if ($file_types != $ln_security->configs->get_value('ln_fcd_exclude_filetypes')) {
				$reset_scan_data = true;
			}
		}

		if (!empty($data['ln_fcd_exclude_files'])) {
			$files = sanitize_textarea_field(trim($data['ln_fcd_exclude_files']));
			// Get the currently saved config value and check if this has changed. If so do another scan to reset the scan data so it omits these files/dirs
			if ($files != $ln_security->configs->get_value('ln_fcd_exclude_files')) {
				$reset_scan_data = true;
			}
		}

		// Explode by end-of-line character, then trim and filter empty lines
		$email_list_array = array_filter(array_map('trim', explode("\n", $data['ln_fcd_scan_email_address'])), 'strlen');
		foreach ($email_list_array as $key => $value) {
			$email_sane = sanitize_email($value);
			if (!is_email($email_sane)) {
				$errors[] = __('The following address was removed because it is not a valid email address:', 'launchnest-security') . ' ' . $value;
				unset($email_list_array[$key]);
			}
		}
		$email_address = implode("\n", $email_list_array);
		if (!empty($errors)) {
			$info[] = implode("\n", $errors);
		}

		// Save all the form values to the options
		$options['ln_enable_automated_fcd_scan'] = isset($data["ln_enable_automated_fcd_scan"]) ? '1' : '';
		$options['ln_fcd_scan_frequency'] = absint($fcd_scan_frequency);
		$options['ln_fcd_scan_interval'] = sanitize_text_field($data["ln_fcd_scan_interval"]);
		$options['ln_fcd_exclude_filetypes'] = $file_types;
		$options['ln_fcd_exclude_files'] = $files;
		$options['ln_send_fcd_scan_email'] = isset($data["ln_send_fcd_scan_email"]) ? '1' : '';
		$options['ln_fcd_scan_email_address'] = $email_address;
		$this->save_settings($options);

		$content['ln-file-change-info-box'] = '';
		// Let's check if backup interval was set to less than 24 hours
		if (isset($data["ln_enable_automated_fcd_scan"]) && ($fcd_scan_frequency < 24) && 0 == $data["ln_fcd_scan_interval"]) {
			$content['ln-file-change-info-box'] = '<div class="aio_yellow_box">';
			$content['ln-file-change-info-box'] .= '<p>' . esc_html__('You have configured your file change detection scan to occur at least once daily.', 'launchnest-security') . '</p>';
			$content['ln-file-change-info-box'] .= '<p>' . esc_html__('For most websites we recommended that you choose a less frequent schedule such as once every few days, once a week or once a month.', 'launchnest-security') . '</p>';
			$content['ln-file-change-info-box'] .= '<p>' . esc_html__('Choosing a less frequent schedule will also help reduce your server load.', 'launchnest-security') . '</p>';
			$content['ln-file-change-info-box'] .= '</div>';
		}

		if ($reset_scan_data) {
			$this->initiate_file_scan();
			$new_scan_alert = __('New scan completed: The plugin has detected that you have made changes to the "File Types To Ignore" or "Files To Ignore" fields.', 'launchnest-security') . ' ' . __('In order to ensure that future scan results are accurate, the old scan data has been refreshed.', 'launchnest-security');
			$info[] = $new_scan_alert;
		}

		$next_fcd_scan_time = LN_Security_File_Scanner::get_next_scheduled_scan();

		if (false == $next_fcd_scan_time) {
			$next_scheduled_scan = '<span>' . esc_html__('Nothing is currently scheduled', 'launchnest-security') . '</span>';
		} else {
			$scan_time = LN_Security_Utility::convert_timestamp($next_fcd_scan_time, 'D, F j, Y H:i');
			$next_scheduled_scan = '<span class="ln_next_scheduled_date_time">' . esc_html($scan_time) . '</span>';
		}

		$content['ln-next-files-scan-inner'] = $next_scheduled_scan;
		$values = array('ln_fcd_scan_frequency' => absint($fcd_scan_frequency));
		$badges = array('scan-file-change-detection');

		$args = array(
			'content' => $content,
			'values' => $values,
			'badges' => $badges,
			'info' => $info
		);

		return $this->handle_response(true, '', $args);
	}

	/**
	 * Initializes or resumes the active file scan task and returns its current status.
	 *
	 * Checks for an existing active `file_scan` task. If none exists, creates a new
	 * scan task, assigns it a unique task name, and schedules the background cron
	 * event (`ln_process_file_scan_tasks`) if it is not already scheduled.
	 *
	 * Once a task exists, retrieves its current stage data and status message,
	 * then formats the response payload for the caller.
	 *
	 * @return array Response data from `handle_response()` containing:
	 *               - success status (bool)
	 *               - current stage/status message (string|false)
	 *               - task arguments including `extra_args` (array|false)
	 *
	 *               Returns a failure response if task creation fails.
	 */
	public function initiate_file_scan() {
		$task = $this->task_manager->fetch_active_task('file_scan');

		if (!$task) {
			$task_name = "ln_file_scan_" . $this->task_manager->generate_unique_task_name();
			$task = LN_Security_File_Scan_Task::create_task('file_scan', $task_name);

			if (!$task) return $this->handle_response(false, false);

			if (!wp_next_scheduled('ln_process_file_scan_tasks')) {
				wp_schedule_single_event(time() - 1, 'ln_process_file_scan_tasks');
			}
			LN_Security_Utility::spawn_cron();
		}

		$extra_args = $task->get_all_options();
		$message = $task->get_stage_status_message($extra_args['current_stage']);

		$args = array('extra_args' => $extra_args);

		return $this->handle_response(true, $message, $args);
	}
	/**
	 * Retrieves the last file scan data and returns the data to UDC.
	 *
	 * @param array $data The request data.
	 *
	 * @return array|string[]|WP_Error
	 */
	public function get_last_scan_data($data) {
		global $ln_security;

		if (!LN_Security_Utility_Permissions::has_manage_cap()) {
			return new WP_Error(esc_html__('Sorry, you do not have enough privilege to execute the requested action.', 'launchnest-security'));
		}

		if ($data['reset_change_detected']) {
			$ln_security->configs->set_value('ln_fcds_change_detected', false, true);
		}

		$fcd_data = LN_Security_File_Scanner::get_fcd_data();

		$data = $fcd_data['last_scan_result'];

		foreach (array('files_added', 'files_removed', 'files_changed') as $key) {
			/* Normalize missing or non-array buckets to an empty array and skip processing */
			if (!isset($data[$key]) || !is_array($data[$key])) {
				$data[$key] = array();
				continue;
			}

			/* Convert last_modified for each entry */
			foreach ($data[$key] as &$info) {
				if (is_array($info) && array_key_exists('last_modified', $info) && is_numeric($info['last_modified'])) {
					$info['last_modified'] = LN_Security_Utility::convert_timestamp($info['last_modified']);
				}
			}

			unset($info);
		}

		$fcd_data['last_scan_result'] = $data;

		return $this->handle_response(true, false, array('extra_args' => $fcd_data));
	}

	/**
	 * Gets the last file scan result and returns the scan result HTML template
	 *
	 * @param array $data - the request data
	 *
	 * @return array
	 */
	public function get_last_scan_results($data) {
		global $ln_security;

		if ($data['reset_change_detected']) $ln_security->configs->set_value('ln_fcds_change_detected', false, true);

		$fcd_data = LN_Security_File_Scanner::get_fcd_data();

		if (!$fcd_data || !isset($fcd_data['last_scan_result'])) {
			// no fcd data found
			$message = __('No previous scan data was found; either run a manual scan or schedule regular file scans', 'launchnest-security');
			return $this->handle_response(false, $message);
		}

		$content = array('ln_previous_scan_wrapper' => $ln_security->include_template('wp-admin/scanner/scan-result.php', true, array('fcd_data' => $fcd_data)));

		return $this->handle_response(true, false, array('content' => $content));
	}

	/**
	 * Retrieves the current update status for a file scan task.
	 *
	 * @param array $data An associative array containing the task data, including:
	 *                    - 'task_id' (int) The ID of the file scan task.
	 *
	 * @return mixed The response from `handle_response`, containing the task status,
	 *               current stage message, and any relevant scan results or content updates.
	 */
	public function get_file_scan_update($data) {
		global $ln_security;

		$task_id = isset($data['task_id']) ? absint($data['task_id']) : 0;
		$task = $this->task_manager->get_task_instance($task_id);

		if (!$task) return $this->handle_response(false, __('No file scan task found', 'launchnest-security'));

		$content = array();

		$options = $task->get_all_options();
		$message = $task->get_stage_status_message($options['current_stage']);
		$success = true;

		if ('completed' === $options['current_stage']) {
			if (!empty($options['initial_scan'])) {
				$options['scan_status'] = 'initial_scan';
				$content['ln-previous-files-scan-inner'] = '<a href="#" class="ln_view_last_fcd_results">' . esc_html__('View last file scan results', 'launchnest-security') . '</a>';
			} elseif (!$ln_security->configs->get_value('ln_fcds_change_detected')) {
				$options['scan_status'] = 'no_changes';
			} else {
				$options['scan_status'] = 'changes_detected';
			}
			$last_fcd_scan_time = $ln_security->configs->get_value('ln_last_scan_time');
			$last_scan_time = LN_Security_Utility::convert_timestamp($last_fcd_scan_time, 'D, F j, Y H:i');
			$last_scan = '<span class="ln_last_date_time">' . esc_html($last_scan_time) . '</span>';
			$content['ln-last-scan-time-inner'] = $last_scan;
		} elseif ('failed' == $options['current_stage']) {
			$options['scan_status'] = 'failed';
			$success = false;
		}

		$args = array('extra_args' => $options, 'content' => $content);

		return $this->handle_response($success, $message, $args);
	}

	/**
	 * Cancels a file scan task.
	 *
	 * @param array $data - the request data
	 *
	 * @return array
	 */
	public function cancel_file_scan($data) {
		$task_id = isset($data['task_id']) ? absint($data['task_id']) : 0;
		$task = $this->task_manager->get_task_instance($task_id);

		if (!$task) return $this->handle_response(false, __('No file scan task found', 'launchnest-security'));

		$options = $task->get_all_options();

		if ('failed' === $options['current_stage']) {
			/* translators: %s: Task error message */
			return $this->handle_response(false, sprintf(__('The file scan task has already failed: %s', 'launchnest-security'), $options['error_message']));
		} elseif ('completed' === $options['current_stage']) {
			return $this->handle_response(false, __('The file scan task has already been completed and cannot be cancelled.', 'launchnest-security'));
		}

		$task->cancel_task();

		$message = $task->get_stage_status_message('cancelled');

		$args = array('extra_args' => $options);

		return $this->handle_response(true, $message, $args);
	}

	/**
	 * Performs the operation to quarantine malware files, this is a premium feature so we return a message to the user about upgrading to premium.
	 *
	 * @param array $data The data containing the file information to be quarantined.
	 *
	 * @return array An array containing the status of the operation and a message about upgrading to premium.
	 */
	public function perform_quarantine_malware_files($data) {
		return apply_filters('ln_perform_quarantine_malware_files', $this->handle_response(false, __('This feature is only available in the premium version of the plugin.', 'launchnest-security')), $data);
	}

	/**
	 * Performs the operation to delete malware files, this is a premium feature so we return a message to the user about upgrading to premium.
	 *
	 * @param array $data The data containing the file information to be deleted.
	 *
	 * @return array An array containing the status of the operation and a message about upgrading to premium.
	 */
	public function perform_delete_malware_files($data) {
		return apply_filters('ln_perform_delete_malware_files', $this->handle_response(false, __('This feature is only available in the premium version of the plugin.', 'launchnest-security')), $data);
	}

	/**
	 * Performs the operation to restore malware files, this is a premium feature so we return a message to the user about upgrading to premium.
	 *
	 * @param array $data The data containing the file information to be restored.
	 *
	 * @return array An array containing the status of the operation and a message about upgrading to premium.
	 */
	public function perform_restore_malware_files($data) {
		return apply_filters('ln_perform_restore_malware_files', $this->handle_response(false, __('This feature is only available in the premium version of the plugin.', 'launchnest-security')), $data);
	}

	/**
	 * Performs the operation to repair malware files, this is a premium feature so we return a message to the user about upgrading to premium.
	 *
	 * @param array $data The data containing the file information to be repaired.
	 *
	 * @return array An array containing the status of the operation and a message about upgrading to premium.
	 */
	public function perform_repair_malware_files($data) {
		return apply_filters('ln_perform_repair_malware_files', $this->handle_response(false, __('This feature is only available in the premium version of the plugin.', 'launchnest-security')), $data);
	}

	/**
	 * Render the legacy UDC Scanner.
	 *
	 * @return array
	 */
	public function get_scanner_contents() {
		global $ln_security;

		$GLOBALS['ln_feature_mgr'] = $this->get_feature_mgr_object();

		$scanner_data = LN_Security_Utility_File::get_scanner_data();

		$content = $ln_security->include_template('wp-admin/scanner/file-change-detect.php', true, $scanner_data);

		return array(
			'status' => 'success',
			'content' => $content,
		);
	}

	/**
	 * Return file scanner data.
	 *
	 * @return array Array of option values,
	 */
	public function get_scanner_data() {
		global $ln_security;

		$fcd_data = LN_Security_File_Scanner::get_fcd_data();
		$previous_scan = isset($fcd_data['last_scan_result']);

		$next_fcd_scan_time = LN_Security_File_Scanner::get_next_scheduled_scan();

		$ln_fcds_change_detected = $ln_security->configs->get_value('ln_fcds_change_detected');
		$ln_enable_automated_fcd_scan = $ln_security->configs->get_value('ln_enable_automated_fcd_scan');
		$ln_fcd_scan_frequency = $ln_security->configs->get_value('ln_fcd_scan_frequency');
		$ln_fcd_scan_interval = $ln_security->configs->get_value('ln_fcd_scan_interval');
		$ln_fcd_exclude_filetypes = $ln_security->configs->get_value('ln_fcd_exclude_filetypes');
		$ln_fcd_exclude_files = $ln_security->configs->get_value('ln_fcd_exclude_files');
		$ln_send_fcd_scan_email = $ln_security->configs->get_value('ln_send_fcd_scan_email');
		$ln_fcd_scan_email_address = $ln_security->configs->get_value('ln_fcd_scan_email_address');
		$ln_last_scan_time = $ln_security->configs->get_value('ln_last_scan_time');

		return array(
			'previous_scan' => $previous_scan,
			'next_fcd_scan_time' => false === $next_fcd_scan_time ? '' : LN_Security_Utility::convert_timestamp($next_fcd_scan_time, 'D, F j, Y H:i'),
			'ln_fcds_change_detected' => $ln_fcds_change_detected,
			'ln_enable_automated_fcd_scan' => $ln_enable_automated_fcd_scan,
			'ln_fcd_scan_frequency' => $ln_fcd_scan_frequency,
			'ln_fcd_scan_interval' => $ln_fcd_scan_interval,
			'ln_fcd_exclude_filetypes' => $ln_fcd_exclude_filetypes,
			'ln_fcd_exclude_files' => $ln_fcd_exclude_files,
			'ln_send_fcd_scan_email' => $ln_send_fcd_scan_email,
			'ln_fcd_scan_email_address' => $ln_fcd_scan_email_address,
			'ln_last_scan_time' => LN_Security_Utility::convert_timestamp($ln_last_scan_time, 'D, F j, Y H:i'),
		);
	}
}
