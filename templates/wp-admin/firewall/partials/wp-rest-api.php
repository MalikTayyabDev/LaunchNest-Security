<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<?php
$route_namespaces = LN_Security_Utility::get_rest_namespaces();
$user_roles = LN_Security_Utility_Permissions::get_user_roles();
?>
<div class="postbox aio_hidden" data-template="wp-rest-api">
	<h3 class="hndle"><?php esc_html_e('WP REST API settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div>
			<div id="disallow-unauthorised-requests-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("disallow-unauthorised-requests"); ?>
			</div>
				<div class="aio_blue_box">
					<p><?php esc_html_e('This feature allows you to block WordPress REST API access for unauthorized requests.', 'launchnest-security'); ?></p>
					<p><?php esc_html_e('When enabled this feature will only allow REST requests to be processed if the user is logged in.', 'launchnest-security'); ?></p>
					<p><?php esc_html_e('Only REST requests made by logged-in users with a role permitted below will succeed, unless the REST API endpoint has been white-listed for others to also use.', 'launchnest-security'); ?></p>
					<p><?php esc_html_e('You can whitelist REST routes by selecting from the list of all registered rest routes for all users, including those who are not logged in.', 'launchnest-security'); ?></p>
				</div>
				<?php if (empty($route_namespaces)) { ?>
				<div class="aio_red_box">
					<p><?php esc_html_e('You do not have any registered REST API routes to block unauthorized access.', 'launchnest-security'); ?></p>
				</div>
				<?php } ?>
				<table class="form-table">
					<tr valign="top">
						<th scope="row"><?php esc_html_e('Disallow unauthorized REST requests', 'launchnest-security'); ?>:</th>
						<td>
							<div class="ln_switch_container">
								<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to stop REST API access for non-logged in requests.', 'launchnest-security'), 'ln_disallow_unauthorized_rest_requests', '1' == $ln_disallow_unauthorized_rest_requests); ?>
							</div>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><?php esc_html_e('User roles allowed access when logged in', 'launchnest-security'); ?>:</th>
						<td>
							<?php foreach ($user_roles as $id => $name) { ?>
							<div class="ln_switch_container">
								<?php LN_Security_Utility_UI::setting_checkbox($name, 'ln_allowed_roles_rest_requests_'.$id, !in_array($id, $ln_roles_disallowed_rest_requests)); // Default all roles are allowed, only disallowed roles considered ?>
							</div>
							<br>
							<?php } ?>
						</td>
					</tr>
				</table>
			<div class="ln-rest-white-list-options-panel<?php echo ('1' == $ln_disallow_unauthorized_rest_requests) ? "" : " hidden";?>">
				<?php $ln_security->include_template('wp-admin/firewall/partials/rest-route-whitelist.php', false, compact('route_namespaces', 'ln_whitelisted_rest_routes')); ?>
			</div>
		</div>
	</div>
</div>
