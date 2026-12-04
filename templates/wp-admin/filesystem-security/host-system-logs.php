<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('System logs', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<?php
		echo '<p>'.esc_html__('Your hosting platform may create error or warning logs in a file called "error_log".', 'launchnest-security').'<br />'.esc_html__('Depending on the error or warning, your hosting server can create several copies of this file in different directories in your WordPress installation.', 'launchnest-security').'<br />'.esc_html__('Review these log files regularly to identify system problems that require attention.', 'launchnest-security').'</p>';
	?>
</div>
<div id="ln-host-system-logs-message" ></div>

<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('View system logs', 'launchnest-security'); ?></h3>
	<div id="ln-host-system-logs" class="inside">
		<form action="" id="ln-host-system-logs-form" method="POST">
			<input type="hidden" name="ln_search_error_files"value="1"/>
			<div>
				<label for="ln_system_log_file"><?php esc_html_e('Enter the system log file name', 'launchnest-security'); ?>:</label>
				<input id="ln_system_log_file" type="text" size="25" name="ln_system_log_file" value="<?php echo esc_html($sys_log_file); ?>" />
				<span class="description"><?php esc_html_e('The default is error_log.', 'launchnest-security'); ?></span>
			</div>
			<div class="aio_spacer_15"></div>
			<input type="submit"  value="<?php esc_html_e('View latest system logs', 'launchnest-security'); ?>" class="button-primary search-error-files">
			<div id="ln_activejobs_table">

			</div>
		</form>
	</div>
</div>
<div id="ln-host-system-logs-results" ></div>