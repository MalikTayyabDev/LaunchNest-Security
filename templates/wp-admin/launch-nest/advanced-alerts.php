<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('Security alerts', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Critical events are collected here with evidence and recommended next actions.', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section ln-section--flush">
		<form method="post" class="ln-toolbar">
			<?php wp_nonce_field('ln_security_advanced'); ?>
			<input type="hidden" name="ln_security_action" value="clear_alerts" />
			<button type="submit" class="ln-btn ln-btn--ghost" onclick="return confirm('Clear all alerts?');"><?php esc_html_e('Clear alerts', 'launchnest-security'); ?></button>
		</form>
	</section>

	<?php if (empty($alerts)) : ?>
		<section class="ln-notice ln-notice--ok">
			<h2 class="ln-notice__title"><?php esc_html_e('All clear', 'launchnest-security'); ?></h2>
			<p class="ln-notice__text"><?php esc_html_e('No security alerts recorded yet.', 'launchnest-security'); ?></p>
		</section>
	<?php else : ?>
		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php esc_html_e('Feed', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('Recent alerts', 'launchnest-security'); ?></h2>
			</header>
			<?php foreach ($alerts as $alert) : ?>
				<div class="ln-alert-item <?php echo ('critical' === $alert['severity']) ? 'ln-alert-item--critical' : ''; ?>">
					<p class="ln-alert-item__title">
						<?php echo esc_html($alert['title']); ?>
						<span class="ln-pill <?php echo ('critical' === $alert['severity']) ? 'ln-pill--danger' : (('warning' === $alert['severity']) ? 'ln-pill--warn' : 'ln-pill--ok'); ?>">
							<?php echo esc_html($alert['severity']); ?>
						</span>
					</p>
					<p class="ln-alert-item__evidence"><strong><?php esc_html_e('When:', 'launchnest-security'); ?></strong> <?php echo esc_html($alert['time']); ?></p>
					<p class="ln-alert-item__evidence"><strong><?php esc_html_e('Evidence:', 'launchnest-security'); ?></strong> <?php echo esc_html($alert['evidence']); ?></p>
					<p class="ln-alert-item__action"><strong><?php esc_html_e('Recommended action:', 'launchnest-security'); ?></strong> <?php echo esc_html($alert['action']); ?></p>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>
</div>
