<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="postbox aio_hidden" data-template="block-debug-log">
		<h3 class="hndle"><?php esc_html_e('Block access to debug log file', 'launchnest-security'); ?></h3>
		<div class="inside">
			<div id="firewall-block-debug-file-access-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("firewall-block-debug-file-access"); ?>
			</div>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Block access to debug.log file', 'launchnest-security'); ?>:</th>
				<td>
					<div class="ln_switch_container">
						<?php
						LN_Security_Utility_UI::setting_checkbox(__('Enable this if you want to block access to the debug.log file that WordPress creates when debug logging is enabled.', 'launchnest-security'), 'ln_block_debug_log_file_access', '1' == $ln_block_debug_log_file_access);
						
						LN_Security_Utility_UI::tooltip(array(
							__('WordPress has an option to turn on the debug logging to a file located in wp-content/debug.log.', 'launchnest-security'),
							'',
							__('This file may contain sensitive information.', 'launchnest-security'),
							'',
							__('Using this option will block external access to this file.', 'launchnest-security'),
							'',
							__('You can still access this file by logging into your site via FTP.', 'launchnest-security'),
						));
						?>
					</div>
				</td>
			</tr>
		</table>
		</div></div>
		