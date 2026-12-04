<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Firewall setup', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div class="aio_blue_box">
			<p>
				<?php esc_html_e('This option allows you to set up or downgrade the firewall.', 'launchnest-security'); ?><br>
				<?php esc_html_e('We recommend you set up the firewall for greater protection, but if for whatever reason you wish to downgrade the firewall, then you can do so here.', 'launchnest-security'); ?><br>
			</p>
		</div>
		<table class="form-table">
			<tr valign="row">
				<th scope="row"><?php esc_html_e('Firewall', 'launchnest-security'); ?>:</th>
				<td>
					<div id="ln-firewall-status-container" style="display: inline">
						<?php LN_Security_Utility_Firewall::is_firewall_setup() ? $ln_security->include_template('wp-admin/firewall/partials/firewall-downgrade-button.php') : $ln_security->include_template('wp-admin/firewall/partials/firewall-set-up-button.php'); ?>
					</div>
					<?php
						LN_Security_Utility_UI::tooltip(array(
							__('Set up firewall:', 'launchnest-security'),
							__('This will attempt to set up the firewall in order to give you the highest level of protection it has to offer.', 'launchnest-security'),
							'',
							__('Downgrade firewall', 'launchnest-security'),
							__('This will undo the changes performed by the set-up mechanism.', 'launchnest-security'),
							'',
							__('The firewall will still be active if it is downgraded or not set up, but you will have reduced protection.', 'launchnest-security'),
						), 6);
					?>
				</td>
			</tr>
		</table>
	</div>
</div>