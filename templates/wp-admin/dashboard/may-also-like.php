<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>
<div class="ln-card">
	<p class="ln-card__eyebrow">LaunchNest Security</p>
	<h3 class="ln-card__title"><?php esc_html_e('Advanced protection is included', 'launchnest-security'); ?></h3>
	<p class="ln-card__body"><?php esc_html_e('Malware scanning, CVE virtual patches, supply-chain checks, quarantine, and security alerts are available under Advanced Security.', 'launchnest-security'); ?></p>
	<p>
		<a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=' . (defined('LNSEC_ADVANCED_MENU_SLUG') ? LNSEC_ADVANCED_MENU_SLUG : 'lnsec_command'))); ?>">
			<?php esc_html_e('Open Advanced Security', 'launchnest-security'); ?>
		</a>
	</p>
</div>
