<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('WP generator meta tag and version info', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<?php
	echo '<p>'.esc_html__('WordPress generator automatically adds some meta information inside the "head" tags of every page on your site\'s front end, below is an example of this:', 'launchnest-security');
	echo '<br /><strong>&lt;meta name="generator" content="WordPress 3.5.1" /&gt;</strong>';
	echo '<br />'.esc_html__('The above meta information shows which version of WordPress your site is currently running and thus can help hackers or crawlers scan your site to see if you have an older version of WordPress or one with a known exploit.', 'launchnest-security').'
	<br /><br />'.esc_html__('There are also other ways Wordpress reveals version info such as during style and script loading, an example of this is:', 'launchnest-security');
	// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- PCP error. Example code. Not an actual stylesheet.
	echo '<br /><strong>&lt;link rel="stylesheet" id="jquery-ui-style-css"  href="//ajax.googleapis.com/ajax/libs/jqueryui/1.11.0/themes/smoothness/jquery-ui.css?ver=4.5.2" type="text/css" media="all" /&gt;</strong>
	<br /><br />'.esc_html__('This feature will allow you to remove the WP generator meta info and other version info from your site\'s pages.', 'launchnest-security').'
	</p>';
	?>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('WP generator meta info', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="wp-generator-meta-tag-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("wp-generator-meta-tag"); ?>
		</div>
		<form action="" method="POST" id="lnsec-remove-wp-meta-info-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Remove WP generator meta info', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to remove the version and meta info produced by WP from all pages', 'launchnest-security'), 'ln_remove_wp_generator_meta_info', '1' == $ln_security->configs->get_value('ln_remove_wp_generator_meta_info')); ?>
						</div>
					</td>
				</tr>
			</table>
			<input type="submit" name="ln_save_remove_wp_meta_info" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>" class="button-primary">
		</form>
	</div>
</div>