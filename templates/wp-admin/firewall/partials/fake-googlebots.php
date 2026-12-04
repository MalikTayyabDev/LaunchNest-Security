<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<h3 class="hndle"><?php esc_html_e('Block fake Googlebots settings', 'launchnest-security'); ?></h3>	
<div class="inside">
	<div id="firewall-block-fake-googlebots-badge">
		<?php $ln_feature_mgr->output_feature_details_badge("firewall-block-fake-googlebots"); ?>
	</div>
	<div class="aio_blue_box">
		<p>
			<?php esc_html_e('This feature allows you to block bots which are impersonating as a Googlebot but actually aren\'t. (In other words they are fake Google bots)', 'launchnest-security'); ?>
		</p>
		<p>
			<?php esc_html_e('Googlebots have a unique identity which cannot easily be forged and this feature will identify any fake Google bots and block them from reading your site\'s pages.', 'launchnest-security'); ?>
		</p>
	</div>
	<div class="aio_yellow_box">
		<p>
			<strong><?php esc_html_e('Attention:', 'launchnest-security'); ?></strong> 
			<?php esc_html_e('Sometimes non-malicious Internet organizations might have bots which impersonate as a "Googlebot".', 'launchnest-security'); ?>
		</p>
		<p>
			<?php esc_html_e('Just be aware that if you activate this feature the plugin will block all bots which use the "Googlebot" string in their User Agent information but are NOT officially from Google (irrespective of whether they are malicious or not).', 'launchnest-security'); ?>
		</p>
		<p>
			<?php esc_html_e('All other bots from other organizations such as "Yahoo", "Bing" etc will not be affected by this feature.', 'launchnest-security'); ?>
		</p>
	</div>
	<table class="form-table">
		<tr valign="top">
			<th scope="row"><?php esc_html_e('Block fake Googlebots', 'launchnest-security'); ?>:</th>
			<td>
				<div class="ln_switch_container">
					<?php
					LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to block all fake Googlebots.', 'launchnest-security'), 'ln_block_fake_googlebots', $ln_block_fake_googlebots);

					LN_Security_Utility_UI::tooltip(array(
						__('This feature will check if the User Agent information of a bot contains the string "Googlebot".', 'launchnest-security'),
						'',
						__('It will then perform a few tests to verify if the bot is legitimately from Google and if so it will allow the bot to proceed.', 'launchnest-security'),
						'',
						__('If the bot fails the checks then the plugin will mark it as being a fake Googlebot and it will block it', 'launchnest-security'),
					));
					?>
				</div>
			</td>
		</tr>
	</table>
</div>