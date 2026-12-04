<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>

<div id="ln-dashnotice" class="updated">
	<?php /* translators: %s: Number of months */ ?>
	<div style="float: right;"><a href="#" onclick="jQuery('#ln-dashnotice').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: 'dismissdashnotice'}});"><?php printf(esc_html__('Dismiss (for %s months)', 'launchnest-security'), 12); ?></a></div>
	<h3><?php esc_html_e('Thank you for using LaunchNest Security!', 'launchnest-security'); ?></h3>

	<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage -- Image does not have an attachment number. Cannot use image attachment API. ?>
	<a href="<?php echo esc_url(defined('LN_SECURITY_BRAND_URL') ? LN_SECURITY_BRAND_URL : 'https://github.com/MalikTayyabDev/LaunchNest-Security'); ?>">
		<img id="ln-notice-logo" alt="LaunchNest Security" src="<?php echo esc_url(LN_SECURITY_URL) . '/images/plugin-logos/ln-logo.svg'; ?>">
	</a>

	<div id="ln-dashnotice_wrapper" style="max-width: 800px;">
		<p>
			<?php esc_html_e('Protect your WordPress investment with LaunchNest Security — firewall, login hardening, malware scanning, admin monitoring, database inspection, and advanced request controls.', 'launchnest-security'); ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG)); ?>">
				<?php esc_html_e('Open Advanced Security', 'launchnest-security'); ?>
			</a>
			<a class="button button-secondary" href="<?php echo esc_url(defined('LN_SECURITY_BRAND_URL') ? LN_SECURITY_BRAND_URL : 'https://github.com/MalikTayyabDev/LaunchNest-Security'); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e('View on GitHub', 'launchnest-security'); ?>
			</a>
		</p>
	</div>
	<p></p>
</div>
