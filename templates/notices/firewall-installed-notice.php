<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>
<div id="ln-firewall-installed-notice" class='notice notice-success is-dismissible'>
	<p><strong><?php esc_html_e('LaunchNest Security', 'launchnest-security'); ?></strong></p>
	<p>
		<?php
		echo esc_html__('Your firewall has been installed with the highest level of protection.', 'launchnest-security').' '.
			esc_html__('You may have to wait 5 minutes for the changes to take effect.', 'launchnest-security');
		?>
	</p>
</div>