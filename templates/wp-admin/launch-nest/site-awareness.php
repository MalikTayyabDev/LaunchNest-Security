<?php
if (!defined('ABSPATH')) {
	exit;
}
$report = class_exists('LN_WP_Paths') ? LN_WP_Paths::awareness_report() : array();
?>
<div class="ln-page">
	<section class="ln-notice ln-notice--info">
		<h2 class="ln-notice__title"><?php esc_html_e('WordPress directory awareness', 'launchnest-security'); ?></h2>
		<p class="ln-notice__text"><?php esc_html_e('LaunchNest maps your WordPress install so malware, supply-chain, quarantine, and integrity checks use the correct roots (core, plugins, themes, uploads, mu-plugins).', 'launchnest-security'); ?></p>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Environment', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Runtime', 'launchnest-security'); ?></h2>
		</header>
		<ul class="ln-list">
			<li><?php echo esc_html('WordPress ' . (isset($report['wordpress_version']) ? $report['wordpress_version'] : '')); ?></li>
			<li><?php echo esc_html('PHP ' . (isset($report['php_version']) ? $report['php_version'] : '')); ?></li>
			<li><code><?php echo esc_html(isset($report['abspath']) ? $report['abspath'] : ''); ?></code></li>
		</ul>
	</section>

	<section class="ln-section">
		<header class="ln-section__header">
			<p class="ln-section__eyebrow"><?php esc_html_e('Paths', 'launchnest-security'); ?></p>
			<h2 class="ln-section__title"><?php esc_html_e('Detected directories', 'launchnest-security'); ?></h2>
		</header>
		<table class="ln-results-table">
			<thead>
				<tr>
					<th><?php esc_html_e('Key', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Path', 'launchnest-security'); ?></th>
					<th><?php esc_html_e('Status', 'launchnest-security'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ((array) (isset($report['directories']) ? $report['directories'] : array()) as $key => $row) : ?>
					<tr>
						<td><strong><?php echo esc_html($key); ?></strong></td>
						<td><code><?php echo esc_html($row['path']); ?></code></td>
						<td>
							<span class="ln-pill <?php echo !empty($row['exists']) && !empty($row['readable']) ? 'ln-pill--ok' : 'ln-pill--danger'; ?>">
								<?php
								echo esc_html(
									!empty($row['exists'])
										? (!empty($row['readable']) ? __('Ready', 'launchnest-security') : __('Not readable', 'launchnest-security'))
										: __('Missing', 'launchnest-security')
								);
								?>
							</span>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
</div>
