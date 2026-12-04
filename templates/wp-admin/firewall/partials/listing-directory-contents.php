<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="postbox aio_hidden" data-template="listing-directory-contents">
		<h3 class="hndle"><?php esc_html_e('Listing of directory contents', 'launchnest-security'); ?></h3>
		<div class="inside">
			<div id="firewall-disable-index-views-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("firewall-disable-index-views"); ?>
			</div>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Disable index views', 'launchnest-security'); ?>:</th>
				<td>
					<div class="ln_switch_container">
						<?php
						LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to disable directory and file listing.', 'launchnest-security'), 'ln_disable_index_views', '1' == $ln_disable_index_views);
						
						LN_Security_Utility_UI::tooltip(array(
							__('By default, an Apache server will allow the listing of the contents of a directory if it doesn\'t contain an index.php file.', 'launchnest-security'),
							'',
							__('This feature will prevent the listing of contents for all directories.', 'launchnest-security'),
							'',
							__('Note: In order for this feature to work "AllowOverride" of the Indexes directive must be enabled in your httpd.conf file.', 'launchnest-security'),
							'',
							__('Ask your hosting provider to check this if you don\'t have access to httpd.conf', 'launchnest-security'),
						));
						?>
					</div>
				</td>
			</tr>
		</table>
		</div></div>
