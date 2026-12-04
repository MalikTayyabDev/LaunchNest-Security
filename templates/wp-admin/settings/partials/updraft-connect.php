<?php
if (!defined('ABSPATH')) die('No direct access.');
?>
<div class="postbox">
	<h3 class="hndle"><?php /* translators: %s: LaunchNest site name (as bold HTML). */ echo sprintf(esc_html__('Connect to %s', 'launchnest-security'), '<strong>' . esc_html__('LaunchNest', 'launchnest-security') . '</strong>'); ?></h3>
	<div class="inside" id="ln_updraft_form_container">
		<?php
		if ('' === $updraft_redirect_token) {
			$ln_security->include_template('wp-admin/settings/partials/updraft-login-form.php', false, array());
		} else {
			$ln_security->include_template('wp-admin/settings/partials/updraft-login-connected.php', false, array(
				'updraft_connected_email' => $updraft_connected_email,
			));
		}
		?>
	</div>
</div>
