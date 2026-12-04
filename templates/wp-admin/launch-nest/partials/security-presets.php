<?php
if (!defined('ABSPATH')) {
	exit;
}
$presets = LN_Security_Presets::catalogue();
$active = LN_Security_Presets::active();
$has_snapshot = class_exists('LN_Harden_Guardian') && LN_Harden_Guardian::has_snapshot();
$snap_meta = $has_snapshot ? LN_Harden_Guardian::snapshot_meta() : null;
$last_preflight = class_exists('LN_Harden_Guardian') ? LN_Harden_Guardian::last_preflight() : null;
?>
<section class="ln-section ln-presets" id="ln-security-presets">
	<header class="ln-section__header">
		<p class="ln-section__eyebrow"><?php esc_html_e('Quick harden', 'launchnest-security'); ?></p>
		<h2 class="ln-section__title"><?php esc_html_e('Security presets', 'launchnest-security'); ?></h2>
		<p class="ln-body"><?php esc_html_e('Apply a curated profile in one click. Every apply saves a restore point first — LaunchNest is built to harden without stranding your site.', 'launchnest-security'); ?></p>
	</header>

	<?php if ($has_snapshot) : ?>
		<div class="ln-presets__guardian notice notice-info inline" style="margin: 0 0 1.25rem; padding: 12px 16px;">
			<p style="margin: 0 0 8px;">
				<strong><?php esc_html_e('Harden Guardian', 'launchnest-security'); ?></strong>
				—
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: datetime */
						__('Restore point ready from %s.', 'launchnest-security'),
						!empty($snap_meta['taken_at_mysql']) ? $snap_meta['taken_at_mysql'] : __('the last preset apply', 'launchnest-security')
					)
				);
				?>
			</p>
			<form method="post" action="" style="display:inline;">
				<?php wp_nonce_field('ln_security_advanced'); ?>
				<input type="hidden" name="ln_security_action" value="undo_harden" />
				<button type="submit" class="ln-btn ln-btn--secondary" onclick="return confirm(<?php echo wp_json_encode(__('Restore the previous security settings now?', 'launchnest-security')); ?>);">
					<?php esc_html_e('Undo Harden', 'launchnest-security'); ?>
				</button>
			</form>
		</div>
	<?php endif; ?>

	<?php if (!empty($last_preflight['warnings'])) : ?>
		<details class="ln-presets__preflight" style="margin: 0 0 1.25rem;">
			<summary>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: preset label, 2: warning count */
						__('Last preflight for %1$s — %2$d compatibility note(s)', 'launchnest-security'),
						isset($last_preflight['label']) ? $last_preflight['label'] : '',
						(int) $last_preflight['warning_count']
					)
				);
				?>
			</summary>
			<ul style="margin: 8px 0 0 1.25rem;">
				<?php foreach ($last_preflight['warnings'] as $warning) : ?>
					<li>
						<strong><?php echo esc_html($warning['label']); ?></strong>
						— <?php echo esc_html($warning['impact']); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>
	<?php endif; ?>

	<div class="ln-presets__grid">
		<?php foreach ($presets as $preset) :
			$is_active = ($active === $preset['id']);
			$is_rec = !empty($preset['recommended']);
			$card_class = 'ln-preset-card';
			if ($is_rec) {
				$card_class .= ' ln-preset-card--recommended';
			}
			if ($is_active) {
				$card_class .= ' is-active';
			}
			$preflight = class_exists('LN_Harden_Guardian') ? LN_Harden_Guardian::preflight($preset['id'], false) : array();
			$confirm = !empty($preset['confirm']) ? $preset['confirm'] : '';
			if (!empty($preflight['summary'])) {
				$confirm = $preflight['summary'] . ' ' . $confirm;
			}
			?>
			<article class="<?php echo esc_attr($card_class); ?>">
				<?php if ($is_rec) : ?>
					<span class="ln-preset-card__badge"><?php esc_html_e('Recommended', 'launchnest-security'); ?></span>
				<?php endif; ?>
				<p class="ln-preset-card__eyebrow"><?php echo esc_html($preset['eyebrow']); ?></p>
				<h3 class="ln-preset-card__title"><?php echo esc_html($preset['label']); ?></h3>
				<p class="ln-preset-card__desc"><?php echo esc_html($preset['desc']); ?></p>
				<?php if (!empty($preflight['warning_count'])) : ?>
					<p class="ln-preset-card__meta" style="font-size:12px;opacity:.85;">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: warning count */
								_n('%d compatibility note before apply', '%d compatibility notes before apply', (int) $preflight['warning_count'], 'launchnest-security'),
								(int) $preflight['warning_count']
							)
						);
						?>
					</p>
				<?php endif; ?>
				<form method="post" action="">
					<?php wp_nonce_field('ln_security_advanced'); ?>
					<input type="hidden" name="ln_security_action" value="apply_security_preset" />
					<input type="hidden" name="ln_preset_id" value="<?php echo esc_attr($preset['id']); ?>" />
					<button
						type="submit"
						class="ln-btn <?php echo $is_rec ? 'ln-btn--primary' : 'ln-btn--secondary'; ?>"
						<?php if ($confirm) : ?>
							onclick="return confirm(<?php echo wp_json_encode($confirm); ?>);"
						<?php endif; ?>
					>
						<?php
						echo esc_html(
							$is_active
								? sprintf(
									/* translators: %s: preset name */
									__('Re-apply %s', 'launchnest-security'),
									$preset['label']
								)
								: sprintf(
									/* translators: %s: preset name */
									__('Apply %s', 'launchnest-security'),
									$preset['label']
								)
						);
						?>
					</button>
					<?php if ($is_active) : ?>
						<p class="ln-preset-card__active-hint"><?php esc_html_e('Active now — click to re-apply and refresh hardening.', 'launchnest-security'); ?></p>
					<?php endif; ?>
				</form>
			</article>
		<?php endforeach; ?>
	</div>
	<p class="ln-presets__footer">
		<?php esc_html_e('Store your Safe Mode unlock URL offline before Maximum. If you get locked out, open that URL to relax protections, then Undo Harden.', 'launchnest-security'); ?>
		<?php
		$safe_url = admin_url('admin.php?page=' . (defined('LNSEC_TOOLS_MENU_SLUG') ? LNSEC_TOOLS_MENU_SLUG : 'lnsec_tools') . '&tab=safe-mode');
		?>
		<a class="ln-presets__safe-link" href="<?php echo esc_url($safe_url); ?>"><?php esc_html_e('Open Safe Mode', 'launchnest-security'); ?></a>
	</p>
</section>
