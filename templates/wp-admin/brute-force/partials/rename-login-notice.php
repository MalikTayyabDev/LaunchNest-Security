<?php
if (!defined('ABSPATH')) die('No direct access allowed');

if ('1' == $ln_security->configs->get_value('ln_enable_rename_login_page')) {
	?>
<div class="aio_yellow_box">
	<p><?php esc_html_e('Your WordPress login page URL has been renamed.', 'launchnest-security'); ?></p>
	<p><?php esc_html_e('Your current login URL is:', 'launchnest-security'); ?></p>
	<p><strong><?php echo esc_url($home_url) . esc_html($ln_security->configs->get_value('ln_login_page_slug')); ?></strong></p>
</div>
<?php
}