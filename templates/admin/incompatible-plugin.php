<?php if (!defined('ABSPATH')) die('Access denied.'); ?>

<div class="wrap">

	<div>
		<h1><?php esc_html_e('Two Factor Authentication', 'launchnest-security'); ?></h1>
	</div>

	<div class="error">
		<h3><?php esc_html_e('Two Factor Authentication currently disabled', 'launchnest-security');?></h3>
		<p>
			<?php /* translators: %s: Incompatible plugin name. */ ?>
			<?php printf(esc_html__('Two factor authentication in All In One WP Security is currently disabled because the incompatible plugin %s is active.', 'launchnest-security'), esc_html($incompatible_plugin)); ?>
		</p>
	</div>

	<?php /* translators: %s: Incompatible plugin name. */ ?>
	<div><?php printf(esc_html__('Two factor authentication in All In One WP Security is currently disabled because the incompatible plugin %s is active.', 'launchnest-security'), esc_html($incompatible_plugin)); ?></div>

</div>
