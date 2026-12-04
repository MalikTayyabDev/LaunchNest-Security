<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>

<div id="ln-firewall-setup-notice" class="notice notice-information">

	<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="POST">
		<?php wp_nonce_field('lnsec-firewall-setup'); ?>
		<input type="hidden" name="action" value="ln_firewall_setup">
		<p>
			<strong><?php esc_html_e('LaunchNest Security', 'launchnest-security'); ?></strong>
		</p>
		<p>
			<?php echo esc_html__('Our PHP-based firewall has been created to give you even greater protection.', 'launchnest-security') . ' ' .
				esc_html__('To ensure the PHP-based firewall runs before any potentially vulnerable code in your WordPress site can be reached, it will need to be set up.', 'launchnest-security');
			?>
		</p>
		<p>
			<?php esc_html_e('If you already have our .htaccess-based firewall enabled, you will still need to set up the PHP-based firewall to benefit from its protection.', 'launchnest-security'); ?>
		</p>
		<p>
			<?php esc_html_e('To set up the PHP-based firewall, press the \'Set up now\' button below:', 'launchnest-security'); ?>
		</p>
		<div style='padding-bottom: 10px; padding-top:10px;'>
			<input class="button button-primary" type="submit" name="btn_setup_now" value="<?php esc_html_e('Set up now', 'launchnest-security'); ?>">
	</form>
	<?php if ($show_dismiss) { ?>
		<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="POST" style='display:inline;'>
			<?php wp_nonce_field('lnsec-firewall-setup-dismiss'); ?>
			<input type="hidden" name="action" value="ln_firewall_setup_dismiss">
			<input class="button button-secondary" type="submit" name="btn_dismiss_setup_now" value="<?php esc_html_e('Dismiss', 'launchnest-security'); ?>">
		</form>
	<?php } ?>
</div>
</div>