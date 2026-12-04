<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>

<?php if (!empty($button_meta) && 'review' == $button_meta) : ?>

	<div class="ln_ad_container updated">
	<div class="ln_notice_container ln_review_notice_container">
		<div class="ln_advert_content_left_extra">
			<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage -- PCP error. Image hard coded. Cannot be enqueued. ?>
			<img src="<?php echo esc_url(LN_SECURITY_URL) . '/images/' . esc_attr($image);?>" width="100" alt="<?php esc_html_e('notice image', 'launchnest-security');?>" />
		</div>
		<div class="ln_advert_content_right">
			<h4><?php esc_html_e('Enjoying LaunchNest Security?', 'launchnest-security'); ?></h4>
			<p>
				<?php echo wp_kses_post($text); ?>
			</p>
			<?php if (!empty($button_link)) { ?>
				<div class="ln_advert_button_container">
					<a class="button button-primary" href="<?php echo esc_url($button_link);?>" target="_blank" onclick="jQuery(this).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>', dismiss_forever: '1'}});">
						<?php esc_html_e('Leave a review', 'launchnest-security'); ?>
					</a>
					<a class="ln_notice_link button button-secondary" href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>', dismiss_forever: '0'}});">
						<?php esc_html_e('Maybe later', 'launchnest-security'); ?>
					</a>
					<a class="ln_notice_link" href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>', dismiss_forever: '1'}});">
						<?php esc_html_e('No, thanks', 'launchnest-security'); ?>
					</a>
				</div>
			<?php } ?>
		</div>
	</div>
	<div class="clear"></div>
</div>

<?php else : ?>

<div class="ln_ad_container updated">
	<div class="ln_notice_container">
		<div class="ln_advert_content_left">
			<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage -- PCP error. Image hard coded. Cannot be enqueued. ?>
			<img src="<?php echo esc_url(LN_SECURITY_URL) . '/images/' . esc_attr($image);?>" width="60" height="60" alt="<?php esc_html_e('notice image', 'launchnest-security');?>" />
		</div>
		<div class="ln_advert_content_right">
			<h3 class="ln_advert_heading">
				<?php
					if (!empty($prefix)) echo esc_html($prefix) . ' ';
					echo wp_kses_post($title);
				?>
				<div class="ln_advert_dismiss">
				<?php if (!empty($dismiss_time)) { ?>
					<a href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp(); jQuery.post(ajaxurl, {action: 'ln_ajax', subaction: 'dismiss_notice', nonce: '<?php echo esc_js(wp_create_nonce('wp-security-ajax-nonce')); ?>', data: { notice: '<?php echo esc_js($dismiss_time);?>'}});"><?php esc_html_e('Dismiss', 'launchnest-security'); ?></a>
				<?php } else { ?>
					<a href="#" onclick="jQuery(this).closest('.ln_ad_container').slideUp();"><?php esc_html_e('Dismiss', 'launchnest-security'); ?></a>
				<?php } ?>
				</div>
			</h3>
			<p>
				<?php
					echo wp_kses_post($text);

					if ('inline' == $button_meta) {
						?>
						<br>
						<?php // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- backup plugin compatibility hook.?>
						<a href="<?php echo esc_attr(apply_filters('updraftplus_com_link', $button_link));?>"><strong><?php echo esc_html($button_text); ?></strong></a>
						<?php
						echo wp_kses_post($text2);
					}

					if (isset($discount_code)) echo ' <b>' . esc_html($discount_code) . '</b>';

					if (!empty($button_link) && !empty($button_meta) && 'inline' != $button_meta) {
				?>
				<a class="ln_notice_link" href="<?php echo esc_url($button_link);?>"><?php
						if ('updraftcentral' == $button_meta) {
							esc_html_e('Get UpdraftCentral', 'launchnest-security');
						} elseif ('updraftplus' == $button_meta) {
							esc_html_e('Open backups', 'launchnest-security');
						} elseif ('wp-optimize' == $button_meta) {
							esc_html_e('Get WP-Optimize', 'launchnest-security');
						} elseif ('launchnest-security' == $button_meta) {
							esc_html_e('Get Premium.', 'launchnest-security');
						} elseif ('signup' == $button_meta) {
							esc_html_e('Sign up', 'launchnest-security');
						} elseif ('go_there' == $button_meta) {
							esc_html_e('Go there', 'launchnest-security');
						} elseif ('learn_more' == $button_meta) {
							esc_html_e('Learn more', 'launchnest-security');
						} else {
							esc_html_e('Read more', 'launchnest-security');
						}
					?></a>
				<?php
					}
				?>
			</p>
		</div>
	</div>
	<div class="clear"></div>
</div>

<?php

endif;