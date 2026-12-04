<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('.htaccess file operations', 'launchnest-security'); ?></h2>
<div class="aio_blue_box">
	<?php
	echo '<p>'.esc_html__('Your ".htaccess" file is a key component of your website\'s security and it can be modified to implement various levels of protection mechanisms.', 'launchnest-security').'
	<br />'.esc_html__('This feature allows you to backup and save your currently active .htaccess file should you need to re-use the the backed up file in the future.', 'launchnest-security').'
	<br />'.esc_html__('You can also restore your site\'s .htaccess settings using a backed up .htaccess file.', 'launchnest-security').'
	</p>';
	?>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Save the current .htaccess file', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form action="" method="POST" id="lnsec-save-htaccess-form">
			<p class="description"><?php esc_html_e('Press the button below to backup and save the currently active .htaccess file.', 'launchnest-security'); ?></p>
			<input type="submit" name="ln_save_htaccess" value="<?php esc_html_e('Backup .htaccess file', 'launchnest-security'); ?>" class="button-primary">
		</form>
	</div>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Restore from a backed up .htaccess file', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form id="ln_restore_htaccess_form" action="" method="POST">
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><label for="ln_restore_htaccess_button"><?php esc_html_e('.htaccess file to restore from', 'launchnest-security'); ?></label>:</th>
					<td>
						<input type="submit" name="ln_restore_htaccess_button" class="button button-primary" value="<?php esc_html_e('Restore your .htaccess file', 'launchnest-security'); ?>">
						<input name="ln_restore_htaccess" type="hidden" value="1">
						<input name="ln_htaccess_file" type="file" id="ln_htaccess_file">
						<input name="ln_htaccess_file_contents" type="hidden" id="ln_htaccess_file_contents">
					</td>
				</tr>
			</table>
		</form>
	</div>
</div>