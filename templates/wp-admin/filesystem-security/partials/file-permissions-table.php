<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<table class="wp-list-table widefat file_permission_table">
	<thead>
	<tr>
		<th><?php esc_html_e('Name', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('File/Folder', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('Current permissions', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('Recommended permissions', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('Recommended action', 'launchnest-security'); ?></th>
	</tr>
	</thead>
	<tbody>
	<?php
	foreach ($files_dirs_to_check as $file_or_dir) {
		$file_utility->show_wp_filesystem_permission_status($file_or_dir['name'], $file_or_dir['path'], $file_or_dir['permissions']);
	}
	?>
	</tbody>
	<tfoot>
	<tr>
		<th  class="column-primary"><?php esc_html_e('Name', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('File/Folder', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('Current permissions', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('Recommended permissions', 'launchnest-security'); ?></th>
		<th><?php esc_html_e('Recommended action', 'launchnest-security'); ?></th>
	</tfoot>
</table>