<?php
if (!defined('ABSPATH')) {
	exit;
}
?>
<div class="ln-page">
<section class="ln-notice ln-notice--info">
	<h2 class="ln-notice__title"><?php esc_html_e('Database scan', 'launchnest-security'); ?></h2>
	<p class="ln-notice__text"><?php esc_html_e('Scan posts and autoloaded options for injected redirects, scripts, and other suspicious markup.', 'launchnest-security'); ?></p>
</section>
<section class="ln-section ln-section--flush">
<form method="post" class="ln-toolbar">
	<?php wp_nonce_field('ln_security_advanced'); ?>
	<input type="hidden" name="ln_security_action" value="run_db_scan" />
	<button type="submit" class="ln-btn ln-btn--primary"><?php esc_html_e('Run database scan', 'launchnest-security'); ?></button>
</form>
</section>

<?php if (!empty($result)) : ?>
	<p>
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: scan timestamp */
				__('Last scan: %s', 'launchnest-security'),
				isset($result['scanned_at']) ? $result['scanned_at'] : ''
			)
		);
		?>
	</p>

	<?php if (!empty($result['findings'])) : ?>
		<table class="ln-results-table">
			<thead>
				<tr>
					<th><?php esc_html_e('Severity', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Source', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Finding', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Reference', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Recommended action', 'launchnest-security'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($result['findings'] as $finding) : ?>
					<tr>
						<td><span class="ln-pill ln-pill--warn"><?php echo esc_html($finding['severity']); ?></span></td>
						<td><?php echo esc_html($finding['source']); ?></td>
						<td><?php echo esc_html($finding['label']); ?></td>
						<td><code><?php echo esc_html($finding['ref']); ?></code></td>
						<td><?php echo esc_html($finding['recommendation']); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<section class="ln-notice ln-notice--ok"><p class="ln-notice__text"><?php esc_html_e('No suspicious database content patterns were found.', 'launchnest-security'); ?></p></section>
	<?php endif; ?>
<?php endif; ?>
</div>
