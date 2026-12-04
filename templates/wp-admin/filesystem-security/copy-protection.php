<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Disable the ability to copy text', 'launchnest-security'); ?></h3>
	<div class="inside" id="ln-copy-protection-settings">
		<div id="enable-copy-protection-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("enable-copy-protection"); ?>
		</div>
		<form action="" id="ln-copy-protection-settings-form" method="POST">
			<div class="aio_blue_box">
				<?php
					echo '<p>'.esc_html__('This feature lets you disable text selection and copying on the front end.', 'launchnest-security').'</p>';
					echo '<p>'.esc_html__('The feature is automatically disabled for administrators.', 'launchnest-security').'</p>';
				?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable copy protection', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to disable the right-click, text selection, and copy options on the front end of your site.', 'launchnest-security'), 'ln_copy_protection', '1' == $ln_security->configs->get_value('ln_copy_protection')); ?>
						</div>
					</td>
				</tr>
			</table>
			<div class="submit">
				<input type="submit" class="button-primary" name="lnsec_save_copy_protection" value="<?php esc_html_e('Save copy protection settings', 'launchnest-security'); ?>">
			</div>
		</form>
	</div>
</div>