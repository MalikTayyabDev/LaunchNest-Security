<?php if (!defined('ABSPATH')) die('No direct access.');
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Not a global context; templates are included within a method scope.
?>
<div>
	<h3 class="hndle"><?php esc_html_e('Latest file change scan results', 'launchnest-security'); ?></h3>
	<div class="inside">
		<?php
			$last_scan_results = $fcd_data['last_scan_result'];
			$file_change_types = array(
				'files_added' => esc_html__('The following files were added to your website.', 'launchnest-security'),
				'files_removed' => esc_html__('The following files were removed from your website.', 'launchnest-security'),
				'files_changed' => esc_html__('The following files were changed on your website.', 'launchnest-security')
			);

			foreach ($file_change_types as $type => $description) {
				if (empty($last_scan_results[$type])) continue;
				echo '<div class="aio_info_with_icon aio_spacer_10_tb">' . esc_html($description) . '</div>';
				$output = '<div class="ln_table_container">';
				$output .= '<table class="widefat ln_scan_result_table">';
				$output .= '<thead class="ln_scan_result_table_header">';
				$output .= '<tr>';
				$output .= '<th>' . esc_html__('File', 'launchnest-security') . '</th>';
				if ('files_changed' == $type) $output .= '<th>' . esc_html__('Reason', 'launchnest-security') . '</th>';
				$output .= '<th>' . esc_html__('File size', 'launchnest-security') . '</th>';
				$output .= '<th>' . esc_html__('File modified', 'launchnest-security') . '</th>';
				$output .= '</tr>';
				$output .= '</thead>';
				foreach ($last_scan_results[$type] as $key => $value) {
					$output .= '<tr>';
					$output .= '<td>' . esc_html($key) . '</td>';
					if ('files_changed' == $type) {
						if ('checksum_mismatch' == $value['reason']) {
							$known_checksums = LN_Security_Checksums::format_checksums_for_display($value['checksums']['known_checksums']);
							$file_checksums = LN_Security_Checksums::format_checksums_for_display($value['checksums']['file_checksums']);
							$output .= '<td>' . esc_html__('File contents has changed.', 'launchnest-security') . '<br>' . esc_html__('Known checksum(s):', 'launchnest-security');
							foreach ($known_checksums as $checksum_line) {
								$output .= '<br>' . esc_html($checksum_line);
							}
							$output .= '<br>' . esc_html__('File checksum(s):', 'launchnest-security');
							foreach ($file_checksums as $checksum_line) {
								$output .= '<br>' . esc_html($checksum_line);
							}
							$output .= '</td>';
						} else {
							$output .= '<td>' . esc_html__('File metadata has changed.', 'launchnest-security') . '</td>';
						}
					}
					$file_size = LN_Security_Utility::convert_numeric_size_to_text($value['filesize']);
					$output .= '<td>' . esc_html($file_size) . '</td>';
					$last_modified = LN_Security_Utility::convert_timestamp($value['last_modified']);
					$output .= '<td>' . esc_html($last_modified) . '</td>';
					$output .= '</tr>';
				}
				$output .= '</table>';
				$output .= '</div>';
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Variables escaped early inside HTML.
				echo $output;
				echo '<div class="aio_spacer_15"></div>';
			}
		?>
	</div>
</div>
