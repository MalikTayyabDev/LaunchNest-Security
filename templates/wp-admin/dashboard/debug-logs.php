<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="inside">
	<div class="postbox">
		<h3 class="hndle"><?php esc_html_e('Debug log options', 'launchnest-security');?></h3>
		<div class="inside">
			<form action="" id="ln-clear-debug-logs" method="POST">
				<input name="lnsec_clear_logs" type="submit" value="<?php esc_attr_e('Clear logs', 'launchnest-security'); ?>" class="button-primary ln-clear-debug-logs" data-message="<?php esc_attr_e('Are you sure you want to clear all the debug logs?', 'launchnest-security'); ?>">
			</form>
		</div>
	</div>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Debug logs', 'launchnest-security');?></h3>
	<div class="inside" id="debug-list-table">
		<?php
			$debug_log_list->prepare_items();
			$debug_log_list->display();
		?>
	</div>
</div>

<div class="aio_blue_box">
	<p>
		<?php esc_html_e('This section displays information valuable for diagnosing conflicts, configuration discrepancies, or compatibility concerns with other plugins, themes, or the hosting environment.', 'launchnest-security'); ?>
	</p>
	<p>
		<?php esc_html_e('You can use this information to help troubleshoot issues you may be experiencing with your WordPress site or send a report to the LaunchNest team.', 'launchnest-security'); ?>
	</p>
</div>
<?php
	do_action('ln_before_report_sections');

	echo $ln_security->debug_obj->generate_report();

	do_action('ln_after_report_sections');
?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Copy/send report', 'launchnest-security'); ?></h3>
	<div class="inside" id="report-actions">
		<?php echo $ln_security->debug_obj->generate_report_textarea(esc_html__('LaunchNest Security diagnostics report', 'launchnest-security')); ?>
		<div>
			<button class="button" id="copy-report">
				<?php esc_html_e('Copy to clipboard', 'launchnest-security'); ?>
			</button>
	</div>
		<?php do_action('ln_additional_report_actions'); ?>
	</div>
</div>