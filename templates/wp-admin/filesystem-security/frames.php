<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div id="ln-file-protection-settings-message" ></div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Prevent your site from being displayed in a frame', 'launchnest-security'); ?></h3>
	<div class="inside" id="ln-frame-display-settings">
		<div id="enable-frame-protection-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("enable-frame-protection"); ?>
		</div>
		<form action="" id="ln-frame-display-settings-form" method="POST">
			<div class="aio_blue_box">
				<?php
					echo '<p>'.esc_html__('This feature allows you to prevent other sites from displaying any of your content via a frame or iframe.', 'launchnest-security').'</p>';
					echo '<p>'.esc_html__('When enabled, this feature will set the "X-Frame-Options" parameter to "sameorigin" in the HTTP header.', 'launchnest-security').'</p>';
				?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable iFrame protection', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to stop other sites from displaying your content in a frame or iframe.', 'launchnest-security'), 'ln_prevent_site_display_inside_frame', '1' == $ln_security->configs->get_value('ln_prevent_site_display_inside_frame')); ?>
						</div>
					</td>
				</tr>
			</table>
			<div class="submit">
				<input type="submit" class="button-primary" name="lnsec_save_frame_display_prevent" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>">
			</div>
		</form>
	</div>
</div>