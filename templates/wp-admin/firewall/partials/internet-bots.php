<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="postbox aio_hidden" data-template="internet-bots">
	<h3 class="hndle"><?php esc_html_e('Internet bot settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div class="aio_blue_box">
			<p><strong>
			<?php
				printf(
					/* translators: 1: link opening tag. 2: closing link tag */
					esc_html__('%1$sWhat is an Internet Bot%2$s?', 'launchnest-security'),
					'<a href="http://en.wikipedia.org/wiki/Internet_bot" target="_blank">',
					'</a>'
				);
			?>
			</strong></p>
			<p>
				<?php esc_html_e('A bot is a piece of software which runs on the Internet and performs automatic tasks.', 'launchnest-security'); ?>
				<?php esc_html_e('For example when Google indexes your pages it uses bots to achieve this task.', 'launchnest-security'); ?>
			</p>
			<p>
				<?php esc_html_e('A lot of bots are legitimate and non-malicious but not all bots are good and often you will find some which try to impersonate legitimate bots such as "Googlebot" but in reality they have nothing to do with Google at all.', 'launchnest-security'); ?>
			</p>
			<p>
				<?php esc_html_e('Although most of the bots out there are relatively harmless sometimes website owners want to have more control over which bots they allow into their site.', 'launchnest-security'); ?>
			</p>
		</div>
		<?php $ln_security->include_template('wp-admin/firewall/partials/fake-googlebots.php', false, compact('ln_block_fake_googlebots')); ?>
		<?php $ln_security->include_template('wp-admin/firewall/partials/blank-ref-and-useragent.php', false, compact('ln_ban_post_blank_headers')); ?>
	</div>
</div>
