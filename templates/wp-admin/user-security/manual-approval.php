<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('User registration settings', 'launchnest-security'); ?></h2>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Manually approve new registrations', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div id="manually-approve-registrations-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("manually-approve-registrations"); ?>
		</div>
		<div class="aio_blue_box">
			<?php
			echo '<p>'.esc_html__('If your site allows people to create their own accounts via the WordPress registration form, then you can minimize spam or bogus registrations by manually approving each registration.', 'launchnest-security').
			'<br>'.esc_html__('This feature will automatically set a newly registered account to "pending" until the administrator activates it.', 'launchnest-security') . ' ' . esc_html__('Therefore undesirable registrants will be unable to log in without your express approval.', 'launchnest-security').
			'<br>'.esc_html__('You can view all accounts which have been newly registered via the handy table below and you can also perform bulk activation/deactivation/deletion tasks on each account.', 'launchnest-security').'</p>';
			?>
		</div>
		<form action="" method="POST" id="ln-manually-approve-registrations-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable manual approval of new registrations', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to automatically disable all newly registered accounts so that you can approve them manually.', 'launchnest-security'), 'ln_enable_manual_registration_approval', '1' == $ln_security->configs->get_value('ln_enable_manual_registration_approval')); ?>
						</div>
					</td>
				</tr>
			</table>
			<input type="submit" name="ln_save_user_registration_settings" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>" class="button-primary">
		</form>
	</div>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Refresh manual approval data', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form action="" method="POST" id="ln-refresh-manual-approval-list-form">
			<input type="submit" name="ln_refresh_manual_approval_list" value="<?php esc_html_e('Refresh data', 'launchnest-security'); ?>" class="button-primary" />
		</form>
	</div>
</div>
<div class="postbox" id="ln-manual-approval-table">
	<h3 class="hndle"><?php esc_html_e('Approve registered users', 'launchnest-security'); ?></h3>
	<div class="inside">
		<?php
		// Fetch, prepare, sort, and filter our data...
		$user_list->prepare_items();
		?>
		<form id="tables-filter" method="post">
			<?php
			$user_list->search_box(esc_html__('Search', 'launchnest-security'), 'search_user_registration');
			?>
			<!-- Now we can render the completed list table -->
			<?php $user_list->display(); ?>
		</form>
	</div>
</div>