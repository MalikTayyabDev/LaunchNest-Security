<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('Change database prefix', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<?php
		echo '<p>'.esc_html__('Your WordPress database is the most important asset of your website because it contains a lot of your site\'s precious information.', 'launchnest-security').'<br />'.esc_html__('The database is also a target for hackers via methods such as SQL injections and malicious and automated code which targets certain tables.', 'launchnest-security').'<br />'.esc_html__('One way to add a layer of protection for your DB is to change the default WordPress table prefix from "wp_" to something else which will be difficult for hackers to guess.', 'launchnest-security').'<br />'.esc_html__('This feature allows you to easily change the prefix to a value of your choice or to a random value set by this plugin.', 'launchnest-security').'</p>';
	?>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Database prefix options', 'launchnest-security'); ?></h3>
	<div class="inside">
			<?php $ln_feature_mgr->output_feature_details_badge("db-security-db-prefix"); ?>
		<div class="aio_red_box">
			<p><strong>
				<?php
				printf(
					/* translators: 1: Opening link tag. 2: closing link tag */
					esc_html__('It is recommended that you perform a %1$sdatabase backup%2$s before using this feature', 'launchnest-security'),
					'<a href="admin.php?page='.esc_attr(LNSEC_DB_SEC_MENU_SLUG).'&tab=database-backup">',
					'</a>'
				);
				?>
			</strong></p>
		</div>
		<form action="" method="POST" class="ln-db-prefix-form" id="ln-db-prefix-form">
			<?php wp_nonce_field('lnsec-db-prefix-change-nonce'); ?>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Current database table prefix', 'launchnest-security'); ?>:</th>
					<td>
						<span class="lnsec_field_value ln-db-prefix-current"><strong><?php echo esc_html($wpdb->prefix); ?></strong></span>
						<?php
						if ('wp_' == $old_db_prefix) {
							echo '<p class="description ln-db-prefix-warn">'.esc_html__('Your site is currently using the default WordPress database prefix value of "wp_".', 'launchnest-security').' '.esc_html__('To increase your site\'s security you should consider changing the database prefix value to another value.', 'launchnest-security').'</p>';
						}
						?>
					</td>
				</tr>
			</table>

			<p class="ln-db-prefix-heading"><?php esc_html_e('Choose how to generate the new prefix', 'launchnest-security'); ?></p>
			<div class="ln-db-prefix-choices">
				<label class="ln-db-prefix-card" for="ln_enable_random_prefix">
					<span class="ln-db-prefix-card__top">
						<input type="checkbox" id="ln_enable_random_prefix" name="ln_enable_random_prefix" value="1" <?php checked('1' == $ln_security->configs->get_value('ln_enable_random_prefix')); ?> />
						<strong><?php esc_html_e('Random prefix', 'launchnest-security'); ?></strong>
					</span>
					<span class="description"><?php esc_html_e('Let LaunchNest generate a random 6-character table prefix for you.', 'launchnest-security'); ?></span>
				</label>

				<div class="ln-db-prefix-or" aria-hidden="true"><?php esc_html_e('OR', 'launchnest-security'); ?></div>

				<label class="ln-db-prefix-card" for="ln_new_manual_db_prefix">
					<span class="ln-db-prefix-card__top">
						<strong><?php esc_html_e('Custom prefix', 'launchnest-security'); ?></strong>
					</span>
					<input type="text" class="regular-text" size="12" id="ln_new_manual_db_prefix" name="ln_new_manual_db_prefix" value="" placeholder="xyz_" autocomplete="off" />
					<span class="description"><?php esc_html_e('Letters, numbers, and underscores only. Example: xyz_', 'launchnest-security'); ?></span>
				</label>
			</div>

			<p class="submit">
				<input type="submit" name="ln_db_prefix_change" value="<?php esc_html_e('Change database prefix', 'launchnest-security'); ?>" class="button-primary">
			</p>
		</form>
	</div>
</div>
