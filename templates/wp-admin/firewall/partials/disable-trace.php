<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="postbox">
		<h3 class="hndle"><?php esc_html_e('Trace and track', 'launchnest-security'); ?></h3>
		<div class="inside">
			<div id="firewall-disable-trace-track-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("firewall-disable-trace-track"); ?>
			</div>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Disable trace and track', 'launchnest-security'); ?>:</th>
				<td>
					<div class="ln_switch_container">
						<?php
						LN_Security_Utility_UI::setting_checkbox(__('Enable this to disable trace and track.', 'launchnest-security'), 'ln_disable_trace_and_track', '1' == $ln_security->configs->get_value('ln_disable_trace_and_track'));
						
						LN_Security_Utility_UI::tooltip(array(
							__('HTTP Trace attack (XST) can be used to return header requests and grab cookies and other information.', 'launchnest-security'),
							'',
							__('This hacking technique is usually used together with cross site scripting attacks (XSS).', 'launchnest-security'),
							'',
							__('Disabling trace and track on your site will help prevent HTTP Trace attacks.', 'launchnest-security'),
						));
						?>
					</div>
				</td>
			</tr>
		</table>
		</div></div>
