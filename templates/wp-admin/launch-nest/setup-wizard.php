<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div id="ln-wizard-root" class="ln-wizard-root">
<div class="ln-page ln-wizard">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('LaunchNest setup wizard', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('Walk the Protect → Prove → Recover loop once. Each step turns on safe defaults you can fine-tune later.', 'launchnest-security'); ?></p>
	</section>

	<ol class="ln-wizard__steps">
		<?php foreach ($steps as $num => $info) : ?>
			<li class="<?php echo (!$done && (int) $step === (int) $num) ? 'is-active' : (($done || (int) $step > (int) $num) ? 'is-done' : ''); ?>">
				<span class="ln-wizard__num"><?php echo esc_html((string) $num); ?></span>
				<span class="ln-wizard__label"><?php echo esc_html($info['title']); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>

	<?php if ($done) : ?>
		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php esc_html_e('Complete', 'launchnest-security'); ?></p>
				<h2 class="ln-section__title"><?php esc_html_e('You are inside the security loop', 'launchnest-security'); ?></h2>
				<p class="ln-section__desc"><?php esc_html_e('Essentials are on. Use the Dashboard Command Center and each menu’s LaunchNest tabs to deepen protection.', 'launchnest-security'); ?></p>
			</header>
			<div class="ln-toolbar">
				<a class="ln-btn ln-btn--primary" href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG)); ?>"><?php esc_html_e('Go to Dashboard', 'launchnest-security'); ?></a>
				<form method="post">
					<?php wp_nonce_field('ln_setup_wizard'); ?>
					<input type="hidden" name="ln_setup_action" value="restart" />
					<button type="submit" class="ln-btn ln-btn--ghost"><?php esc_html_e('Restart wizard', 'launchnest-security'); ?></button>
				</form>
			</div>
		</section>
	<?php else : ?>
		<section class="ln-section">
			<header class="ln-section__header">
				<p class="ln-section__eyebrow"><?php echo esc_html(sprintf(__('Step %d of 4', 'launchnest-security'), $step)); ?></p>
				<h2 class="ln-section__title"><?php echo esc_html($steps[$step]['title']); ?></h2>
				<p class="ln-section__desc"><?php echo esc_html($steps[$step]['desc']); ?></p>
			</header>
			<?php if (4 === (int) $step && class_exists('LN_Safe_Mode')) : ?>
				<div class="ln-codeblock" style="margin-bottom:16px;"><code><?php echo esc_html(LN_Safe_Mode::unlock_url()); ?></code></div>
				<p class="ln-body"><?php esc_html_e('Copy this emergency URL into a password manager before finishing.', 'launchnest-security'); ?></p>
			<?php endif; ?>
			<div class="ln-toolbar" style="margin-top:18px;">
				<form method="post">
					<?php wp_nonce_field('ln_setup_wizard'); ?>
					<input type="hidden" name="ln_setup_action" value="apply_step" />
					<button type="submit" class="ln-btn ln-btn--primary"><?php echo esc_html(4 === (int) $step ? __('Enable & finish', 'launchnest-security') : __('Enable & continue', 'launchnest-security')); ?></button>
				</form>
				<form method="post">
					<?php wp_nonce_field('ln_setup_wizard'); ?>
					<input type="hidden" name="ln_setup_action" value="skip_step" />
					<button type="submit" class="ln-btn ln-btn--ghost"><?php esc_html_e('Skip this step', 'launchnest-security'); ?></button>
				</form>
			</div>
		</section>
	<?php endif; ?>
</div>
</div>
