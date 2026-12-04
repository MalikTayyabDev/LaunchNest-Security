<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Refresh logged in user data', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form action="" method="POST" id="ln-refresh-logged-in-user-list-form">
			<input type="submit" name="ln_refresh_logged_in_user_list" value="<?php esc_html_e('Refresh data', 'launchnest-security'); ?>" class="button-primary" />
		</form>
	</div>
</div>
<div class="aio_blue_box">
	<?php
	echo '<p>'.esc_html__('This tab displays all users who are currently logged into your site.', 'launchnest-security').'
		<br />'.esc_html__('If you suspect there is a user or users who are logged in which should not be, you can block them by inspecting the IP addresses from the data below and adding them to your blacklist.', 'launchnest-security').'
		<br />'.esc_html__('You can also instantly log them out by pressing on the "Force logout" link when you hover over the row in the user id column.', 'launchnest-security').'
	</p>';
	?>
</div>
<div class="postbox" id="ln-logged-in-users-table">
	<h3 class="hndle"><?php esc_html_e('Currently logged in users', 'launchnest-security'); ?></h3>
	<div class="inside">
		<?php
			// Fetch, prepare, sort, and filter our data...
			$user_list->prepare_items();
			// echo "put table of locked entries here";
		?>
		<form id="tables-filter" method="POST">
			<!-- Now we can render the completed list table -->
			<?php $user_list->display(); ?>
		</form>
	</div>
</div>