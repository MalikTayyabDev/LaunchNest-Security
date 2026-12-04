<?php
if (!defined('ABSPATH')) die('No direct access.');

global $ln_security;
$ln_site_lockout_msg_raw = $ln_security->configs->get_value('ln_site_lockout_msg');
if (empty($ln_site_lockout_msg_raw)) {
	$ln_site_lockout_msg_raw = '<p>This site is currently not available. Please try again later.</p>';
}
$maintenance_msg = html_entity_decode($ln_site_lockout_msg_raw, ENT_COMPAT, "UTF-8");
$maintenance_msg = apply_filters('the_content', $maintenance_msg); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head profile="http://gmpg.org/xfn/11">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title><?php bloginfo('name'); ?></title>
	<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Manual enqueue necessary. ?>
	<link rel="stylesheet" type="text/css" href="<?php echo esc_url(LN_SECURITY_URL); ?>/css/wp-security-site-lockout-page.css" />
	<?php wp_head(); ?>
</head>

<body>
<div class="ln-site-lockout-body">
	<div class="ln-site-lockout-body-content">
		<div class="ln-site-lockout-box">
				<div class="ln-site-lockout-msg">
					<?php echo wp_kses_post($maintenance_msg); ?>
				</div>
		</div> <!-- end .ln-site-lockout-box -->
	</div> <!-- end .ln-site-lockout-body-content -->
</div> <!-- end .ln-site-lockout-body -->
</body>
</html>