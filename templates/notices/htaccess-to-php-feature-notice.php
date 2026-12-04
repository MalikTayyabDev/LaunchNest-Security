<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>

<div class="ln_ad_container error">
	<div class="ln_notice_container">
		<div class="ln_advert_content_right">
			<h3 class="ln_advert_heading">
				<?php echo esc_html($title); ?>
				<div class="ln_advert_dismiss">
				<?php if (!empty($dismiss_time)) { ?>
					<a href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>'}});"><?php esc_html_e('Dismiss', 'launchnest-security'); ?></a>
				<?php } else { ?>
					<a href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp();"><?php esc_html_e('Dismiss', 'launchnest-security'); ?></a>
				<?php } ?>
				</div>
			</h3>
			<p>
				<?php echo wp_kses_post($text); ?>
			</p>
			<?php
			if (!empty($button_link) && !empty($button_meta)) {
			?>
			<p>
				<a class="ln_notice_link button button-secondary" href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>', turn_it_back_on: '1'}});">
					<?php echo esc_html($action_button_text); //Turn it back on ?>
				</a>
				<a class="ln_notice_link button button-secondary" style="margin-left: 8px;" href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>', dismiss_forever: '1'}});">
					<?php echo esc_html($dismiss_text); // Keep it off ?>
				</a>
				<a style="margin-left: 8px;" class="ln_notice_link button button-secondary" href="javascript:void(0);" onclick="jQuery(this).prop('disabled', true ).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>', dismiss_forever: '1'}}, function(resp) {
					window.location.href = '<?php echo esc_js($button_link); ?>';
					return false;
				}).done(function() { jQuery(this).prop('disabled', false); });">
					<?php echo esc_js($button_meta); // Edit the settings ?>
				</a>
			</p>
			<?php
			}
			?>

		</div>
	</div>
	<div class="clear"></div>
</div>