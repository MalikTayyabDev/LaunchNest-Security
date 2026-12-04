<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Allow list', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div class="aio_blue_box">
			<p>
				<?php esc_html_e('This option allows you to add IP addresses to your allow list.', 'launchnest-security'); ?><br>
				<?php esc_html_e('All IPs in your allow list will no longer be affected by the firewall\'s rules.', 'launchnest-security'); ?><br>
			</p>
		</div>
			<form action="" method='post' id="ln-firewall-allowlist-form">
			<table class="form-table">
				<tr valign="top">
					<?php LN_Security_Utility_UI::ip_input_textarea(__('Enter IP addresses:', 'launchnest-security'), 'ln_firewall_allowlist', $allowlist,  __('Enter one or more IP addresses or IP ranges.', 'launchnest-security')); ?>
				</tr>
			</table>
			<?php submit_button(esc_html__('Save allow list', 'launchnest-security'), 'primary', 'ln_save_firewall_allowlist');?>
		</form>
	</div>			
</div>