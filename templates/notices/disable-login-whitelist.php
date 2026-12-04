<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>

<div class="error">
	<h3><?php esc_html_e('Login whitelisting currently disabled', 'launchnest-security');?></h3>
	<p>
		<?php esc_html_e('Login whitelisting is currently disabled via the LN_DISABLE_LOGIN_WHITELIST constant (which is mostly likely to be defined in your wp-config.php)', 'launchnest-security'); ?>
	</p>
</div>