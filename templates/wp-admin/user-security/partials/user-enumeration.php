<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox aio_hidden" data-template="user-enumeration">
	<h3 class="hndle"><?php esc_html_e('Prevent user enumeration', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="disable-users-enumeration-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("disable-users-enumeration"); ?>
		</div>
		<div class="aio_blue_box">
			<?php
				/* translators: 1: Author example, 2: REST API prefix. */
				echo '<p>'.sprintf(esc_html__('This feature allows you to prevent external users/bots from fetching the user info with URLs like "%1$s", "%2$s", oEmbed request.', 'launchnest-security'), '/?author=1', '/' . esc_html(rest_get_url_prefix()) . '/wp/v2/users').'</p>';
				echo '<p>' . esc_html__('When enabled, this feature will print a "forbidden" error rather than the user information.', 'launchnest-security') . '</p>';
			?>
		</div>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Disable user enumeration', 'launchnest-security'); ?>:</th>
				<td>
					<div class="ln_switch_container">
						<?php LN_Security_Utility_UI::setting_checkbox(__('Enable this if you want to stop user enumeration.', 'launchnest-security'), 'ln_prevent_users_enumeration', '1' == $ln_security->configs->get_value('ln_prevent_users_enumeration')); ?>
					</div>
				</td>
			</tr>
		</table>
	</div>
</div>
