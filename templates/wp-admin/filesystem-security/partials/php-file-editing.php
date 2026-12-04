<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox aio_hidden" data-template="php-file-editing">
	<h3 class="hndle"><?php esc_html_e('Disable PHP file editing', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="filesystem-file-editing-badge">
			<?php
				$ln_feature_mgr->output_feature_details_badge("filesystem-file-editing");

				if ($show_disallow_file_edit_warning) {
					echo '<div class="aio_red_box"><p>' . esc_html__('The DISALLOW_FILE_EDIT constant has already been defined, please remove it before enabling this feature.', 'launchnest-security') . '<br />' . esc_html__('The constant is likely already defined in your wp-config.php file.', 'launchnest-security') . '</p></div>';
				}
			?>
		</div>
		<div class="aio_blue_box">
		<?php
			echo '<p>'.esc_html__('By default, the WordPress Dashboard allows administrators to edit PHP files, such as plugin and theme files.', 'launchnest-security').'<br>'.esc_html__('Attackers often use this tool if they are able to log in, because it allows them to execute code.', 'launchnest-security').'<br>'.esc_html__('This feature disables PHP file editing in the dashboard.', 'launchnest-security').'</p>';
		?>
		</div>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Disable ability to edit PHP files', 'launchnest-security'); ?>:</th>
				<td>
					<div class="ln_switch_container">
						<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to remove the ability for people to edit PHP files via the WP dashboard', 'launchnest-security'), 'ln_disable_file_editing', '1' == $ln_security->configs->get_value('ln_disable_file_editing')); ?>
					</div>
				</td>
			</tr>
		</table>
	</div>
</div>
