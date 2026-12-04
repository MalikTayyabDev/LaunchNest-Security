<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<h3 class="hndle"><?php esc_html_e('Ban POST request settings', 'launchnest-security'); ?></h3>
<div class="inside">
	<div id="firewall-ban-post-blank-headers-badge">
		<?php $ln_feature_mgr->output_feature_details_badge("firewall-ban-post-blank-headers"); ?>
	</div>
	<table class="form-table">
		<tr valign="top">
			<th scope="row"><?php esc_html_e('Ban POST requests that have a blank user-agent and referer', 'launchnest-security'); ?>:</th>
			<td>
				<div class="ln_switch_container">
				<?php
				LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to ban POST requests that have a blank user-agent and referer.', 'launchnest-security'), 'ln_ban_post_blank_headers', $ln_ban_post_blank_headers);
				
				LN_Security_Utility_UI::tooltip(array(
					__('This feature will check whether the user-agent and referer HTTP headers are blank.', 'launchnest-security'),
					'',
					__('If they are both blank, the IP address associated with the request will be added to your permanent block list.', 'launchnest-security'),
				));
				?>
				</div>
			</td>
		</tr>
	</table>
</div>