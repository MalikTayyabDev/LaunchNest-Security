<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('Ban IPs or user agents', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<p>
	<?php
		esc_html_e('The LaunchNest Security blacklist feature gives you the option of banning certain host IP addresses or ranges and also user agents.', 'launchnest-security');
		echo '<br>';
		esc_html_e('This feature will deny total site access for users which have IP addresses or user agents matching those which you have configured in the settings below.', 'launchnest-security');
		echo '<br>';
		esc_html_e('Black-listed visitors will be blocked as soon as WordPress loads, preventing them from gaining any further access.', 'launchnest-security');
	?>
	</p>
</div>
<?php if (!defined('LN_SECURITY_NOADS_B') || !LN_SECURITY_NOADS_B) { ?>
	<div class="aio_grey_box">
		<p>
		<?php
			printf(
				/* translators: 1: Opening link & strong tags 2: closing link & strong tags */
				esc_html__('You may also be interested in %1$sLaunchNest Security%2$s.', 'launchnest-security'),
				'<strong><a href="https://github.com/MalikTayyabDev/LaunchNest-Securitypricing/?utm_source=ln-plugin&utm_medium=referral&utm_campaign=paac&utm_content=firewall-tab-cta-for-premium&utm_creative_format=text" target="_blank">',
				'</a></strong>'
			);
		?>
			<br>
			<?php
			printf(
				/* translators: 1: strong tag 2: closing strong tag */
				esc_html__('This plugin adds a number of extra features including %1$ssmart 404 blocking%2$s and %1$scountry IP blocking%2$s.', 'launchnest-security'),
				'<strong>',
				'</strong>'
			);
			?>
		</p>
	</div>
<?php } ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('IP hosts and user agent blacklist settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="blacklist-manager-ip-user-agent-blacklisting-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("blacklist-manager-ip-user-agent-blacklisting"); ?>
		</div>
		<form action="" id="ln-blacklist-settings-form">
			<div class="aio_orange_box">
				<p>
					<?php
					esc_html_e('This feature can lock you out of admin if it doesn\'t work correctly on your site.', 'launchnest-security');
					echo ' ';
					printf(
						/* translators: 1: Opening link tag 2: closing link tag */
						esc_html__('%1$sPlease read the following message%2$s before activating this feature.', 'launchnest-security'),
						'<a href="https://github.com/MalikTayyabDev/LaunchNest-Securitydocs/security/protecting-your-website-against-brute-force-attacks/" target="_blank" rel="noopener noreferrer">',
						'</a>'
					);
					?>
				</p>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable IP or user agent blacklisting', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(__('Enable this if you want the banning (or blacklisting) of selected IP addresses and/or user agents specified in the settings below', 'launchnest-security'), 'ln_enable_blacklisting', '1' == $ln_enable_blacklisting); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<?php
					LN_Security_Utility_UI::ip_input_textarea(__('Enter IP addresses:', 'launchnest-security'), 'ln_banned_ip_addresses', $ln_banned_ip_addresses, __('Enter one or more IP addresses or IP ranges.', 'launchnest-security'));
					?>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_banned_user_agents"><?php esc_html_e('Enter user agents:', 'launchnest-security'); ?></label></th>
					<td>
						<textarea id="ln_banned_user_agents" name="ln_banned_user_agents" rows="5" cols="50"><?php echo esc_textarea($ln_banned_user_agents); ?></textarea>
						<br>
						<span class="description"><?php esc_html_e('Enter one or more user agent strings.', 'launchnest-security');?></span>
						<?php
						LN_Security_Utility_UI::tooltip(array(
							__('The user agent string will be checked in a case-insensitive manner.', 'launchnest-security'),
							'',
							__('Each user agent string must be on a new line.', 'launchnest-security'),
							'',
							__('Example 1 - A single user agent string to block:', 'launchnest-security'),
							'',
							'SquigglebotBot',
							'',
							__('Example 2 - A list of more than 1 user agent strings to block:', 'launchnest-security'),
							'',
							'baiduspider',
							'SquigglebotBot',
							'SurveyBot',
							'VoidEYE',
							'webcrawl.net',
							'YottaShopping_Bot',
						));
						?>
					</td>
				</tr>
			</table>
			<?php submit_button(__('Save settings', 'launchnest-security'), 'primary', 'ln_save_blacklist_settings');?>
		</form>
	</div>
</div>
<?php
$ln_security->include_template('wp-admin/firewall/partials/allowlist.php', false, compact('allowlist'));
