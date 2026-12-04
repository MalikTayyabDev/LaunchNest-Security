<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>
<div class="aio_yellow_box">
	<p>
		<?php
		esc_html_e('Before using this feature, you must perform a cookie test first.', 'launchnest-security');
		echo ' ';
		echo esc_html__("This ensures that your browser cookie is working correctly and that you won't lock yourself out.", 'launchnest-security');
		?>
	</p>
</div>
<?php
submit_button(esc_html__('Perform cookie test', 'launchnest-security'), 'primary', 'ln_do_cookie_test_for_bfla', true, array('id' => 'ln-perform-cookie-test'));
