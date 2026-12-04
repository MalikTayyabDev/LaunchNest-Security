<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
<section class="ln-notice ln-notice--info">
	<h2 class="ln-notice__title"><?php esc_html_e('Admin monitor', 'launchnest-security'); ?></h2>
	<p class="ln-notice__text"><?php esc_html_e('Track unexpected administrators and privilege elevations against a trusted baseline.', 'launchnest-security'); ?></p>
</section>
<section class="ln-section ln-section--flush">
<div class="ln-toolbar">
<form method="post">
	<?php wp_nonce_field('ln_security_advanced'); ?>
	<input type="hidden" name="ln_security_action" value="run_admin_compare" />
	<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Compare against baseline', 'launchnest-security'); ?></button>
</form>
<form method="post">
	<?php wp_nonce_field('ln_security_advanced'); ?>
	<input type="hidden" name="ln_security_action" value="save_admin_baseline" />
	<button type="submit" class="ln-btn ln-btn--secondary"><?php esc_html_e('Save current admins as baseline', 'launchnest-security'); ?></button>
</form>
</div>
</section>

<p><?php echo esc_html(isset($comparison['message']) ? $comparison['message'] : ''); ?></p>

<?php if (!empty($comparison['unexpected'])) : ?>
	<h3><?php esc_html_e('Unexpected administrators', 'launchnest-security'); ?></h3>
	<table class="ln-results-table">
		<thead>
			<tr>
				<th><?php esc_html_e('Login', 'launchnest-security'); ?></th>
				<th><?php esc_html_e('Email', 'launchnest-security'); ?></th>
				<th><?php esc_html_e('Registered', 'launchnest-security'); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($comparison['unexpected'] as $admin) : ?>
				<tr>
					<td><?php echo esc_html($admin['login']); ?></td>
					<td><?php echo esc_html($admin['email']); ?></td>
					<td><?php echo esc_html($admin['registered']); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

<h3><?php esc_html_e('Current administrators', 'launchnest-security'); ?></h3>
<table class="ln-results-table">
	<thead>
		<tr>
			<th><?php esc_html_e('Login', 'launchnest-security'); ?></th>
			<th><?php esc_html_e('Email', 'launchnest-security'); ?></th>
			<th><?php esc_html_e('Registered', 'launchnest-security'); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ((array) $comparison['current'] as $admin) : ?>
			<tr>
				<td><?php echo esc_html($admin['login']); ?></td>
				<td><?php echo esc_html($admin['email']); ?></td>
				<td><?php echo esc_html($admin['registered']); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<?php if (!empty($events)) : ?>
	<h3><?php esc_html_e('Recent privilege events', 'launchnest-security'); ?></h3>
	<table class="ln-results-table">
		<thead>
			<tr>
				<th><?php esc_html_e('Time', 'launchnest-security'); ?></th>
				<th><?php esc_html_e('Type', 'launchnest-security'); ?></th>
				<th><?php esc_html_e('Details', 'launchnest-security'); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($events as $event) : ?>
				<tr>
					<td><?php echo esc_html($event['time']); ?></td>
					<td><?php echo esc_html($event['type']); ?></td>
					<td>
						<?php
						echo esc_html(
							sprintf(
								'User %s (ID %s)%s',
								isset($event['login']) ? $event['login'] : '',
								isset($event['user_id']) ? $event['user_id'] : '',
								isset($event['role']) ? ' → ' . $event['role'] : ''
							)
						);
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

</div>

