<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Upgrade unsafe HTTP calls', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="upgrade-unsafe-http-calls-badge">
			<?php $ln_feature_mgr->output_feature_details_badge('upgrade-unsafe-http-calls'); ?>
		</div>
		<form action="" id="ln-upgrade-unsafe-http-calls-settings-form">
			<div class="aio_blue_box">
				<?php
					/* translators: 1: Bold unsafe function name, 2: Bold safe function name. */
					echo '<p>' . sprintf(esc_html__('This feature allows you to upgrade all unsafe HTTP calls on your site using %1$s to %2$s.', 'launchnest-security'), '<strong>wp_remote_*</strong>', '<strong>wp_safe_remote_*</strong>') . '</p>';
					/* translators: %s Bold unsafe function name. */
					echo '<p>' . sprintf(esc_html__('You can also specify a list of URLs that are allowed to be contacted with the unsafe %s calls.', 'launchnest-security'), '<strong>wp_remote_*</strong>') . '</p>';
				?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox('', 'ln_upgrade_unsafe_http_calls', '1' == $ln_upgrade_unsafe_http_calls); ?>
						</div>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row"><label for="ln_upgrade_unsafe_http_calls_url_exceptions"><?php esc_html_e('URL exceptions', 'launchnest-security'); ?>:</label></th>
					<td>
						<textarea id="ln_upgrade_unsafe_http_calls_url_exceptions" name="ln_upgrade_unsafe_http_calls_url_exceptions" rows="5" cols="50"><?php echo esc_textarea($ln_upgrade_unsafe_http_calls_url_exceptions); ?></textarea>
						<br>
						<span class="description"><?php esc_html_e('Enter URL exceptions.', 'launchnest-security'); ?></span>
						<?php
						LN_Security_Utility_UI::tooltip(array(
							__('Each URL must be on a new line.', 'launchnest-security'),
							'',
							__('All localhost URLs are already an exception.', 'launchnest-security'),
						));
						?>
					</td>
				</tr>
			</table>
			<input type="submit" class="button-primary" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>">
		</form>
	</div>
</div>