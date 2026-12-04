<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_blue_box">
	<?php
		echo '<p>'.esc_html__('WordPress 5.6 introduced a new feature called "Application passwords".', 'launchnest-security').'
		<br />'.esc_html__('This allows you to create a token from the WordPress dashboard which then can be used in the authorization header.', 'launchnest-security').'<br /><br />'.esc_html__('This feature allows you to disable application passwords as they can leave your site vulnerable to social engineering and phishing scams.', 'launchnest-security').'</p>';
	?>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Additional settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form action="" method="POST" id="ln-disable-application-password-form">
			<div id="disable-application-password-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("disable-application-password"); ?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Disable application password', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to disable the application password.', 'launchnest-security'), 'ln_disable_application_password', '1' == $ln_security->configs->get_value('ln_disable_application_password')); ?>
						</div>
					</td>
				</tr>
			</table>
			<?php
				submit_button(esc_html__('Save settings', 'launchnest-security'), 'primary', 'lnsec_save_additional_settings');
			?>
		</form>
	</div>
</div>