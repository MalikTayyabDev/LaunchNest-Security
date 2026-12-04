<?php if (!defined('ABSPATH')) die('No direct access.'); ?>

<div class="ln-feature-category-achievement-container">
	<?php
	$show_premium_upsell = false;
	foreach ($categories as $category) {
		$total = $category['achievable_points'];
		$achieved = $category['achieved_points'];
		$percentage = $total > 0 ? ($achieved / $total) * 100 : 0;
		$show_locked_icon = isset($category['show_locked_icon']) ? $category['show_locked_icon'] : false;
		if ($show_locked_icon) $show_premium_upsell = true;
		?>
		<div class="ln-feature-category-progress-row">
			<div class="ln-feature-category-name-wrapper">
				<div class="ln-feature-category-name">
					<?php echo '<a href="' . esc_url(admin_url('admin.php?page=' . $category['url'])) . '" target="_blank">' . esc_html($category['name']) . '</a>';?>
				</div>

				<div class="ln-feature-category-percentage">
					<?php echo esc_html(round($percentage)); ?>% (<?php echo esc_html($achieved . '/' . $total . ($show_locked_icon ? '+' : '')); ?>)
				</div>
			</div>

			<div class="ln-feature-category-circles-container">
				<?php
				$circles_to_show = $show_locked_icon ? 4 : 5;

				for ($i = 0; $i < $circles_to_show; $i++) {
					$fill_amount = min(max(($percentage - ($i * 20)) / 20, 0), 1);
					$style = '';

					if ($fill_amount >= 0.9) {
						$fill_class = 'full';
					} elseif ($fill_amount <= 0.1) {
						$fill_class = 'empty';
					} elseif ($fill_amount >= 0.4 && $fill_amount <= 0.6) {
						$fill_class = 'half';
					} else {
						$fill_class = '';
						$style = 'transform: scaleX(' . $fill_amount . ');';
					}
					?>
					<div class="ln-feature-category-circle">
						<div class="ln-feature-category-circle-fill <?php echo esc_attr($fill_class); ?>" style="<?php echo esc_attr($style); ?>"></div>
					</div>
				<?php }

				if ($show_locked_icon) {
					?>
					<div class="ln-feature-category-circle ln-feature-category-premium-lock">
						<span class="dashicons dashicons-lock"></span>
					</div>
				<?php } ?>
			</div>
		</div>
	<?php } if ($show_premium_upsell) {?>
		<!-- Premium Explainer Row -->
		<div class="ln-feature-category-progress-row ln-feature-category-premium-explainer-row">
			<div class="ln-feature-category-name-wrapper">
				<div class="ln-feature-category-circle ln-feature-category-premium-lock explainer-lock">
					<span class="dashicons dashicons-lock"></span>
				</div>
				<div class="ln-feature-category-premium-explainer-text">
					<span class="ln-feature-category-premium-explainer-title"><?php esc_html_e('Premium Features', 'launchnest-security'); ?></span>
					<span class="ln-feature-category-premium-explainer-description">
						<?php
						$premium_url = admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&tab=premium-upgrade');

						printf(
							/* translators: 1: Opening link tag 2 closing link tag. */
							esc_html__('Unlock more features with %1$sPremium%2$s', 'launchnest-security'),
							'<strong><a href="' . esc_url($premium_url) . '" target="_blank">',
							'</a></strong>'
						);
						?>
					</span>
				</div>
			</div>
		</div>
	<?php } ?>
</div>