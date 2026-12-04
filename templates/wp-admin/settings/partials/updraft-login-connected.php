<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_blue_box">
	<p><?php echo esc_html__('You are successfully connected to LaunchNest.', 'launchnest-security') . ' ' . esc_html__('You can now use the features that connect to the LaunchNest cloud.', 'launchnest-security'); ?></p>
</div>
<div class="aio_green_box">
	<p><?php /* translators: %s: Connected email address (as bold HTML). */ echo sprintf(esc_html__('You are connected to LaunchNest with %s', 'launchnest-security'), '<strong>' . esc_html($updraft_connected_email) . '</strong>'); ?></p>
</div>
<form action="" method="POST" id="ln-team-updraft-logout-form">
	<?php submit_button(__('Disconnect', 'launchnest-security'), 'primary', 'ln_team_updraft_logout', false); ?>
</form>
