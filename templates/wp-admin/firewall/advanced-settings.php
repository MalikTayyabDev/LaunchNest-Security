<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<h2><?php esc_html_e('Advanced settings', 'launchnest-security'); ?></h2>
<?php
$ln_security->include_template('wp-admin/firewall/partials/firewall-setup.php');
$ln_security->include_template('wp-admin/firewall/partials/upgrade-unsafe-http-calls.php', false, $advanced_settings_data);
