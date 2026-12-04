<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<h3><?php esc_html_e('Block request methods', 'launchnest-security'); ?></h3>
<?php
LN_Security_Utility_UI::tooltip(array(
	__('HTTP request methods are used by browsers and clients to communicate with servers to get responses.', 'launchnest-security'),
	'',
	__('The below request methods are not necessary for every site to function and you may disable all HTTP request methods that are not essential for your site to function.', 'launchnest-security'),
), 5);
?>
<div class="options">
	<table class="form-table">
		<?php foreach ($block_request_methods as $block_request_method) {?>
			<tr>
				<?php /* translators: %s: Block method */ ?>
				<th><?php printf(esc_html__('Block %s method', 'launchnest-security'), esc_html(strtoupper($block_request_method)));?>:</th>
				<td>
					<div class="ln_switch_container">
						<?php /* translators: %s: Block request method */ ?>
						<?php LN_Security_Utility_UI::setting_checkbox(sprintf(__('Check this to block the %s request method', 'launchnest-security'), strtoupper($block_request_method)), "ln_block_request_method_{$block_request_method}", in_array(strtoupper($block_request_method), $methods)); ?>
						<?php
						if ('put' == $block_request_method) {
							LN_Security_Utility_UI::tooltip(array(
								__('Some WooCommerce extensions use the PUT request method in addition to GET and POST.', 'launchnest-security'),
								__("This means WooCommerce users shouldn't block the PUT request method.", 'launchnest-security'),
								'',
								__('A few REST requests use the PUT request method.', 'launchnest-security'),
								'',
								__('If your site is communicated by the WP REST API, you should not block the PUT request method.', 'launchnest-security'),
							), 8);
						}
						?>
					</div>
				</td>
			</tr>
		<?php } ?>
	</table>
</div>
<h3><?php esc_html_e('Other settings', 'launchnest-security'); ?></h3>
<?php
	LN_Security_Utility_UI::tooltip(
		__('The 6G firewall provides other settings for blocking malicious query strings, request strings, referrers and user-agents; you can configure their settings below.', 'launchnest-security'),
		6
	);
?>
<div class="options">
	<table class="form-table">
		<tr>
			<th><?php esc_html_e('Block query strings', 'launchnest-security');?>:</th>
			<td>
				<div class="ln_switch_container">
					<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to block all query strings recommended by 6G', 'launchnest-security'), 'ln_block_query', $blocked_query); ?>
				</div>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e('Block request strings', 'launchnest-security');?>:</th>
			<td>
				<div class="ln_switch_container">
					<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to block all request strings recommended by 6G', 'launchnest-security'), 'ln_block_request', $blocked_request); ?>
				</div>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e('Block referrers', 'launchnest-security');?>:</th>
			<td>
				<div class="ln_switch_container">
					<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to block all referrers recommended by 6G', 'launchnest-security'), 'ln_block_refs', $blocked_referrers); ?>
				</div>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e('Block user-agents', 'launchnest-security');?>:</th>
			<td>
				<div class="ln_switch_container">
					<?php LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this to block all user-agents recommended by 6G', 'launchnest-security'), 'ln_block_agents', $blocked_agents); ?>
				</div>
			</td>
		</tr>
	</table>
</div>
