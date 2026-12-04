<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Manual backup', 'launchnest-security'); ?></h3>
	<div class="inside">
		<?php if (empty($install_activate_link)) { ?>
			<p>
				<?php
				$backup_link = class_exists('UpdraftPlus_Options')
					? UpdraftPlus_Options::admin_page_url() . '?page=updraftplus#updraft-existing-backups-heading'
					: admin_url('plugins.php');
				?>
				<a href="<?php echo esc_url($backup_link); ?>"><?php esc_html_e('Open your backup plugin to create or restore backups.', 'launchnest-security'); ?></a>
			</p>
			<button type="button" id="ln-manual-db-backup-now" class="button-primary"><?php esc_html_e('Create database backup now', 'launchnest-security'); ?></button>
		<?php } else { ?>
			<p>
				<?php echo wp_kses($install_activate_link, array('a' => array('title' => array(), 'href' => array()))); ?>
			</p>
		<?php } ?>
	</div>
</div>
<div class="postbox">
	<h3 id="automated-scheduled-backups-heading" class="hndle"><?php esc_html_e('Automated scheduled backups', 'launchnest-security'); ?></h3>
	<div class="inside">
		<p>
			<?php
			if (empty($install_activate_link)) {
				esc_html_e('Schedule automated database backups with your preferred WordPress backup plugin and keep a clean restore point before major changes.', 'launchnest-security');
			} else {
				echo wp_kses($install_activate_link, array('a' => array('title' => array(), 'href' => array())));
			}
			?>
		</p>
	</div>
</div>
