<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="postbox aio_hidden" data-template="disable-rss-atom">
			<h3 class="hndle"><?php esc_html_e('Disable WordPress RSS and ATOM feeds', 'launchnest-security'); ?></h3>
			<div class="inside">
				<div id="firewall-disable-rss-and-atom-badge">
					<?php $ln_feature_mgr->output_feature_details_badge("firewall-disable-rss-and-atom"); ?>
				</div>
				<table class="form-table">
					<tr valign="top">
						<th scope="row"><?php esc_html_e('Disable RSS and ATOM feeds:', 'launchnest-security'); ?></th>
						<td>
							<div class="ln_switch_container">
								<?php
								LN_Security_Utility_UI::setting_checkbox(__('Enable this if you do not want users using feeds.', 'launchnest-security') . ' ' .__('RSS and ATOM feeds are used to read content from your site.', 'launchnest-security'), 'ln_disable_rss_and_atom_feeds', '1' == $ln_disable_rss_and_atom_feeds);
								
								LN_Security_Utility_UI::tooltip(array(
									__('Most users will want to share their site content widely, but some may prefer to prevent automated site scraping.', 'launchnest-security'),
								));
								
								echo '<span style="font-size:13px;vertical-align:middle">';
								printf(
									/* translators: 1: Opening link tag 2: closing link tag */
									esc_html__('For more information, check the %1$sdocumentation%2$s', 'launchnest-security'),
									'<a target="_blank" href="https://github.com/MalikTayyabDev/LaunchNest-Securitydocs/security/how-to/disabling-rss-and-atom-feeds/?utm_source=ln-plugin&utm_medium=referral&utm_campaign=paac&utm_content=php-rules-faq&utm_creative_format=text">',
									'</a>',
								);
								echo '<span>';
								?>
							</div>
						</td>
					</tr>
				</table>
			</div>
		</div>
