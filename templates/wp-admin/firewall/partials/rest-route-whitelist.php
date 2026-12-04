<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="aio_yellow_box">
	<p>
		<?php
			printf(
				/* translators: "wp:" */
				esc_html__('%s this REST route allows websites to display core content, such as posts, pages, and other WordPress data.', 'launchnest-security'),
				'<strong>wp:</strong>'
			);
			echo ' ';
			esc_html_e('This route is essential for the WordPress block editor and API integrations.', 'launchnest-security');
			echo ' ';
			esc_html_e('Disabling it may break plugins and themes.', 'launchnest-security');
		?>
	</p>
	<p>
		<?php
			printf(
				/* translators: "oembed:" */
				esc_html__('%s this REST route enables embedding content from your site on external platforms (e.g., Twitter, Facebook, and WordPress embeds).', 'launchnest-security'),
				'<strong>oembed:</strong>'
			);
			echo ' ';
			esc_html_e('Disabling this may prevent your site\'s content from being embedded in social media and other platforms.', 'launchnest-security');
		?>
	</p>
</div>
<br>
<table class="form-table">
	<?php if (!empty($route_namespaces)) { ?>
	<tr valign="top">
		<th scope="row"><?php esc_html_e('Whitelist REST routes', 'launchnest-security'); ?>:</th>
		<td>
			<?php foreach ($route_namespaces as $route_namespace) { ?>
			<div class="ln_switch_container">
			<?php LN_Security_Utility_UI::setting_checkbox($route_namespace, 'ln_whitelisted_rest_routes_'.str_replace('-', '_', $route_namespace), in_array($route_namespace, $ln_whitelisted_rest_routes)); ?>
			</div>
			<br>
			<?php } ?>
		</td>
	</tr>
	<?php } ?>
</table>
