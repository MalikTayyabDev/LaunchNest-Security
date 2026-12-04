<?php if (!defined('ABSPATH')) die('Access denied.');

if (!LN_Security_Utility::is_apache_server()) {
	?>
	<div class="aio_red_box">
		<p>
			<?php
			echo '<strong>' . esc_html__('Attention:', 'launchnest-security') . '</strong> ' . esc_html__('This feature works only on the Apache server.', 'launchnest-security') . ' ';
			/* translators: %s: Server software */
			echo sprintf(esc_html__("You are using the non-apache server %s, so this feature won't work on your site.", 'launchnest-security'), esc_html(LN_Security_Utility::get_server_software()));
			?>
		</p>
	</div>
	<?php
}