<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<h2><?php esc_html_e('Firewall settings', 'launchnest-security'); ?></h2>
<form action="" id="ln-5g-firewall-settings-form">
	<div class="postbox">
		<h3 class="hndle"><?php esc_html_e('5G firewall settings', 'launchnest-security'); ?></h3>
		<div class="dep-warning">
			<span class="dashicons dashicons-warning"></span>
			<span class="dep-warning-text"><?php esc_html_e('This feature is marked for deprecation and will be removed in a future version of the plugin.', 'launchnest-security'); ?></span>
		</div>
		<div class="inside">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable legacy 5G firewall protection', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php
							LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to apply the 5G firewall protection from perishablepress.com to your site.', 'launchnest-security'), 'ln_enable_5g_firewall', '1' == $ln_security->configs->get_value('ln_enable_5g_firewall'));
							
							LN_Security_Utility_UI::tooltip(array(
								__('This setting will implement the 5G security firewall protection mechanisms on your site which include the following things:', 'launchnest-security'),
								__('1) Block forbidden characters commonly used in exploitative attacks.', 'launchnest-security'),
								__('2) Block malicious encoded URL characters such as the ".css(" string.', 'launchnest-security'),
								__('3) Guard against the common patterns and specific exploits in the root portion of targeted URLs.', 'launchnest-security'),
								__('4) Stop attackers from manipulating query strings by disallowing illicit characters.', 'launchnest-security'),
								__('....and much more.', 'launchnest-security'),
							));
							?>
						</div>
					</td>
				</tr>
			</table>
		</div>
	</div>
	<input type="submit" name="ln_apply_5g_firewall_settings" value="<?php esc_attr_e('Save 5G firewall settings', 'launchnest-security'); ?>" class="button-primary">
</form>
