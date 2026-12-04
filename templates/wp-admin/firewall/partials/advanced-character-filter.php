<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="postbox aio_hidden" data-template="advanced-character-filter">
		<h3 class="hndle"><?php esc_html_e('Advanced character string filter', 'launchnest-security'); ?></h3>
		<div class="inside">
		<div id="firewall-advanced-character-string-filter-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("firewall-advanced-character-string-filter"); ?>
		</div>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Enable advanced character string filter', 'launchnest-security'); ?>:</th>
				<td>
					<div class="ln_switch_container">
						<?php
						LN_Security_Utility_UI::setting_checkbox(__('This will block character sequences which resemble XSS attacks.', 'launchnest-security'), 'ln_advanced_char_string_filter', $ln_advanced_char_string_filter);
						
						LN_Security_Utility_UI::tooltip(array(
							__('This is an advanced character string filter to prevent malicious string attacks on your site coming from Cross Site Scripting (XSS).', 'launchnest-security'),
							'',
							__('This setting matches for common malicious string patterns and exploits and will produce a 403 error for the hacker attempting the query.', 'launchnest-security'),
							'',
							__('Note: Some strings for this setting might break some functionality.', 'launchnest-security'),
						));
						?>
					</div>
				</td>
			</tr>
		</table>
		</div></div>
