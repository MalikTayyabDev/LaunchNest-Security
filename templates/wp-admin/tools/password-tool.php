<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('Password tool', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<p><?php esc_html_e('Poor password selection is one of the most common weak points of many sites and is usually the first thing a hacker will try to exploit when attempting to break into your site.', 'launchnest-security'); ?></p>
	<p>
	<?php
		esc_html_e('Many people fall into the trap of using a simple word or series of numbers as their password.', 'launchnest-security');
		echo ' ';
		esc_html_e('Such a predictable and simple password would take a competent hacker merely minutes to guess your password by using a simple script which cycles through the easy and most common combinations.', 'launchnest-security');
	?>
	</p>
	<p><?php esc_html_e('The longer and more complex your password is the harder it is for hackers to "crack" because more complex passwords require much greater computing power and time.', 'launchnest-security'); ?></p>
	<p><?php esc_html_e('Use this password strength tool to check whether your password is strong enough.', 'launchnest-security'); ?></p>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Password strength tool', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div class="aio_grey_box"><p><?php esc_html_e('This password tool uses an algorithm which calculates how long it would take for your password to be cracked using the computing power of an off-the-shelf current model desktop PC with high end processor, graphics card and appropriate password cracking software.', 'launchnest-security');?></p></div>
		<div class="ln_password_tool_field">
			<input size="40" id="ln_password_test" name="ln_password_test" type="text" placeholder="<?php esc_html_e('Start typing a password.', 'launchnest-security');?>" />
			<div class="ln_password_meter">
				<div class="ln_meter_bar">
					<div id="ln_meter_fill"></div>
				</div>
			</div>
			<div id="ln_pw_tool_main">
				<span id="ln_password_crack_info_text">
					<?php
					printf(
						/* translators: Timing span (e.g. 1 sec ) */
						esc_html__('It would take a desktop PC approximately %s to crack your password!', 'launchnest-security'),
						'<span id="ln_password_crack_time_calculation">'.esc_html__('1 sec', 'launchnest-security').'</span>'
					);
					?>
				</span>
				<span id="ln_password_hibp_info_text">
					<?php
					printf(
						/* translators: "HIBP" link */
						esc_html__('This password has been exposed in a data breach, according to %s.', 'launchnest-security'),
						'<a href="https://haveibeenpwned.com/Passwords" target="_blank">HIBP</a>'
					);
					?>
				</span>
			</div>
		</div>
	</div>
</div>