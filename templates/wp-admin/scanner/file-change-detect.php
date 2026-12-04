<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<?php
	// Display an alert warning message if a file change was detected
	if ($ln_fcds_change_detected) {
		echo '<div id="ln_fcds_change_detected" class="error"><p><strong>' . esc_html__('The scan has detected that there was a change in your website\'s files.', 'launchnest-security') .' <a href="#" data-reset_change_detected="1" class="ln_view_last_fcd_results" >'.esc_html__('View the scan results and clear this message', 'launchnest-security').'</a></strong></p></div>';
	}
?>
<div class="aio_blue_box">
	<?php
		echo '<p>' . esc_html__('If given an opportunity, hackers can insert their code or files into your system which they can then use to carry out malicious acts on your site.', 'launchnest-security') .'<br>' . esc_html__('Knowing about file changes can help you prevent hackers from damaging your website.', 'launchnest-security') .'<br>' . esc_html__('WordPress core files, plugin files, and files with extensions such as ".php" and ".js" should not change often.', 'launchnest-security') .'<br>' . esc_html__('If a change occurs, the scan identifies the affected file.', 'launchnest-security') .'<br>' . esc_html__('The "File Change Detection Feature" will notify you of any file change which occurs on your system, including the addition and deletion of files by performing a regular automated or manual scan of your system\'s files.', 'launchnest-security') .'<br>' . esc_html__('You can exclude files or folders that change often during normal operation.', 'launchnest-security') .'<br>' . esc_html__('For example, log files and cache files may change frequently.', 'launchnest-security') . '</p>';
	?>
</div>
<div class="postbox ln_next_scheduled_scan_wrapper">
	<div class="schedule">
		<div class="ln_next_scheduled_entity">
			<div class="ln_next_scheduled_heading">
				<strong><?php echo esc_html__('Next file scan', 'launchnest-security').':';?></strong>
			</div>
			<div id="ln-next-files-scan-inner">
				<?php
					if (false === $next_fcd_scan_time) {
						echo '<span>' . esc_html__('Nothing is currently scheduled', 'launchnest-security') . '</span>';
					} else {
						echo '<span class="ln_next_scheduled_date_time">' . esc_html($next_fcd_scan_time) . '</span>';
					}
				?>
			</div>
		</div>
		<div class="ln_next_scheduled_entity">
			<div class="ln_next_scheduled_heading">
				<strong><?php echo esc_html__('Previous file scan results', 'launchnest-security').':';?></strong>
			</div>
			<div id="ln-previous-files-scan-inner">
				<span>
				<?php
					if ($previous_scan) {
						echo '<a href="#" class="ln_view_last_fcd_results">' . esc_html__('View the last file scan results', 'launchnest-security') . '</a>';
					} else {
						esc_html_e('No previous scan results', 'launchnest-security');
					}
				?>
				</span>
			</div>
		</div>
		<div class="ln_time_now_wrapper">
			<?php
			// wp_date() is WP 5.3+, but performs translation into the site locale
			$current_time = LN_Security_Utility::convert_timestamp(null, 'D, F j, Y H:i');
			?>
			<span class="ln_time_now_label"><?php echo esc_html__('Time now', 'launchnest-security').': ';?></span>
			<span class="ln_time_now"><?php echo esc_html($current_time);?></span>
		</div>
	</div>
	<div class="ln_scan_btn_wrapper">
		<button id="ln_manual_fcd_scan" type="button" class="button button-primary button-large button-hero"><?php esc_html_e('Scan now', 'launchnest-security'); ?></button>
		<p id="ln_manual_fcd_scan_spinner" style="display:none;"><span class="ln_spinner spinner visible"></span><?php esc_html_e('Processing...', 'launchnest-security'); ?></p>
		<p><?php echo '<a href="#" id="ln_cancel_fcd_scan" style="display: none; color: red;" data-message="'.esc_attr__('Are you sure you want to stop the file scan?', 'launchnest-security').'">' . esc_html__('Cancel scan', 'launchnest-security') . '</a>'; ?></p>
		<p><?php echo esc_html__('or schedule regular file scans below.', 'launchnest-security');?></p>
	</div>
	<div id="ln_activejobs_table">
		<p id="ln_activejobs_spinner" style="display:none;"><span class="ln_spinner spinner visible"></span><?php esc_html_e('Processing...', 'launchnest-security'); ?></p>
	</div>
	<div id="ln_previous_scan_wrapper">
	</div>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('File change detection settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="scan-file-change-detection-badge">
			<?php $ln_feature_mgr->output_feature_details_badge('scan-file-change-detection'); ?>
		</div>
		<div id="ln-file-change-info-box"></div>
		<form action="" method="POST" id="lnsec-scheduled-fcd-scan-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable automated file change detection scan', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to scan your files automatically at the interval you set below.', 'launchnest-security'), 'ln_enable_automated_fcd_scan', '1' == $ln_enable_automated_fcd_scan); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_fcd_scan_frequency"><?php esc_html_e('Scan time interval', 'launchnest-security'); ?>:</label></th>
					<td><input id="ln_fcd_scan_frequency" type="number" min="1" name="ln_fcd_scan_frequency" value="<?php echo esc_attr($ln_fcd_scan_frequency); ?>" />
						<select id="backup_interval" name="ln_fcd_scan_interval">
							<option value="0" <?php selected($ln_fcd_scan_interval, '0'); ?>><?php esc_html_e('Hours', 'launchnest-security'); ?></option>
							<option value="1" <?php selected($ln_fcd_scan_interval, '1'); ?>><?php esc_html_e('Days', 'launchnest-security'); ?></option>
							<option value="2" <?php selected($ln_fcd_scan_interval, '2'); ?>><?php esc_html_e('Weeks', 'launchnest-security'); ?></option>
						</select>
					<span class="description"><?php esc_html_e('Set how often you want a scan to run.', 'launchnest-security'); ?></span>
					</td> 
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_fcd_exclude_filetypes"><?php esc_html_e('File types to ignore', 'launchnest-security'); ?>:</label></th>
					<td>
						<textarea id="ln_fcd_exclude_filetypes" name="ln_fcd_exclude_filetypes" rows="5" cols="50"><?php echo esc_textarea($ln_fcd_exclude_filetypes); ?></textarea>
						<br>
						<span class="description"><?php esc_html_e('Enter each file type or extension on a new line to exclude it from the file change detection scan.', 'launchnest-security'); ?></span>
						<?php
						LN_Security_Utility_UI::tooltip(array(
							__('You can exclude file types from the scan which would not normally pose any security threat if they were changed.', 'launchnest-security'),
							__('These can include things such as image files.', 'launchnest-security'),
							'',
							/* translators: 1. JPG, 2. PNG, 3. BMP. */
							sprintf(__('Example: If you want the scanner to ignore files of type %1$s, %2$s, and %3$s, then you would enter the following:', 'launchnest-security'), 'jpg', 'png', 'bmp'),
							'',
							'jpg',
							'png',
							'bmp',
						));
						?>
					</td> 
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_fcd_exclude_files"><?php esc_html_e('Files/Directories to ignore', 'launchnest-security'); ?>:</label></th>
					<td>
						<textarea id="ln_fcd_exclude_files" name="ln_fcd_exclude_files" rows="5" cols="50"><?php echo esc_textarea($ln_fcd_exclude_files); ?></textarea>
						<br>
						<span class="description"><?php esc_html_e('Enter each file or directory on a new line to exclude it from the file change detection scan.', 'launchnest-security'); ?></span>
						<?php
						LN_Security_Utility_UI::tooltip(array(
							__('You can exclude specific files/directories from the scan which would not normally pose any security threat if they were changed.', 'launchnest-security'),
							__('These can include things such as log files.', 'launchnest-security'),
							'',
							__('Example: If you want the scanner to ignore certain files in different directories or whole directories, then you would enter the following:', 'launchnest-security'),
							'',
							'cache/config/master.php',
							__('somedirectory', 'launchnest-security'),
						));
						?>
					</td> 
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="ln_fcd_scan_email_address"><?php esc_html_e('Send an email when a file change is detected', 'launchnest-security'); ?>:</label>
					</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to receive an email when a file change is detected.', 'launchnest-security'), 'ln_send_fcd_scan_email', '1' == $ln_send_fcd_scan_email); ?>
						</div>
						<br>
							<textarea name="ln_fcd_scan_email_address" id="ln_fcd_scan_email_address" rows="5" cols="50"><?php echo esc_textarea(wp_unslash(LN_Security_Utility::get_textarea_str_val($ln_fcd_scan_email_address))); ?></textarea>
						<br>
						<span class="description"><?php esc_html_e('Enter one or more email addresses on a new line.', 'launchnest-security'); ?></span>
					</td>
				</tr>
			</table>
			<input type="submit" name="ln_schedule_fcd_scan" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>" class="button-primary" />
		</form>
	</div>
</div>