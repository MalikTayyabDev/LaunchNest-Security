<?php if (!defined('ABSPATH')) die('No direct access allowed'); ?>

<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('IP address detection settings', 'launchnest-security'); ?></h3>
	<div class="inside">
		<div class="aio_blue_box">
			<?php
			echo '<p>' . esc_html__('The IP address detection settings allow you to specify how visitors\' IP addresses are made known to PHP (and hence to WordPress and its plugins).', 'launchnest-security').
				'<br />' . esc_html__('Usually, this is automatic and there is only one choice.', 'launchnest-security').
				' ' . esc_html__('However in some setups, such as those using proxies (including load-balancers and security firewalls like Cloudflare), it may be necessary to set this manually.', 'launchnest-security').
				'</p><p><strong>' . esc_html__('Attention', 'launchnest-security') . ':</strong> ' . esc_html__('It is important to set this correctly - otherwise you may make it possible for a hacker to ban all your visitors (e.g. via banning Cloudflare from connecting to you) instead of the hacker being banned.', 'launchnest-security') . '</p><p>' . esc_html__("The default is to use the REMOTE_ADDR PHP server variable.", 'launchnest-security') . " " . esc_html__("If this variable does not contain the visitor's IP address, then whilst you can make a different selection below, it is better to ask your web hosting company to have it correctly set.", 'launchnest-security') . ' ' .
				esc_html__("This is the most secure setup, because when set correctly it is immune from being spoofed by an attacker.", 'launchnest-security').'</p>';
			?>
		</div>

		<?php
		if (empty($server_suitable_ip_methods)) {
			echo '<br><strong>' . esc_html__('You have no available IP address detection method(s); you must contact your web hosting company.', 'launchnest-security') . '</strong>';
		}
		?>

		<br><br>
		<?php
		/* translators: %s: Cloudflare */
		echo sprintf(esc_html__('Your detected IP address according to %s:', 'launchnest-security'), 'Cloudflare');
		?>
		<span id="ln-cloudflare-ip-address"></span>
		<br>
		<?php
		/* translators: %s: IPIFY IPv4 */
		echo sprintf(esc_html__('Your detected IP address according to %s:', 'launchnest-security'), 'ipify (IPv4)');
		?>
		<span id="ln-ipify-ip-address"></span>
		<br>
		<?php
		/* translators: %s: IPIFY IPv6 */
		echo sprintf(esc_html__('Your detected IP address according to %s:', 'launchnest-security'), 'ipify (IPv6)');
		?>
		<span id="ln-ipify-ip-64-address"></span>
		<?php
		if ($is_localhost) {
			echo '<br>';
			echo esc_html__("If your site is setup on localhost, you won't see your external IP address using your server's IP detection setting; but on a localhost-served site (not available to the outside world), the setting is irrelevant and can be ignored.", 'launchnest-security');
		}
		?>
		<style>
			#ln_ip_retrieve_method option:disabled { color: #cccccc; }
			.ln-ip-error { color: #ff0000; }
		</style>
		<form action="" method="POST" id="lnsec-ip-settings-form">
			<table class="form-table">
				<tr valign="top">
					<td>
						<select id="ln_ip_retrieve_method" name="ln_ip_retrieve_method">
							<?php
							foreach ($ip_retrieve_methods as $ip_method_id => $vals) {
							?>
								<option value="<?php echo esc_attr($ip_method_id); ?>" <?php selected($current_ip_retrieve_method, $ip_method_id); ?> <?php disabled($vals['is_enabled'], false); ?>><?php echo esc_html($vals['ip_method']); ?></option>
							<?php
							}
							?>
						</select>
						<span class="description">
							<?php esc_html_e("Choose a \$_SERVER variable you would like to detect visitors' IP address using.", 'launchnest-security'); ?>
						</span>
						<?php
						LN_Security_Utility_UI::tooltip(
							__('If your chosen server variable fails the plugin will automatically fall back to retrieving the IP address from $_SERVER["REMOTE_ADDR"]', 'launchnest-security'),
							4
						);
						?>
						<div class="description">
							<?php
							echo esc_html__('Your IP address if using this setting:', 'launchnest-security') . ' ';
							?>
							<span id="ln-ip-address-of-method"><?php esc_html_e('fetching...', 'launchnest-security'); ?></span>
						</div>
						<script>
							jQuery(function() {
								var get_ip_error_count = 0;
								var unexpected_response_text = '<?php esc_html_e('Unexpected response:', 'launchnest-security'); ?> ';
								var getting_text = ' ' + '<?php esc_html_e('getting...', 'launchnest-security'); ?>'


								jQuery('#ln-cloudflare-ip-address').html(getting_text);

								function ln_get_ip_error() {
									get_ip_error_count++;
									if (get_ip_error_count > 3) {
										var additional_error_msg = ' ' + '(<?php esc_html_e('look-up possibly blocked by an ad-blocker or similar tool', 'launchnest-security'); ?>)';
										jQuery('#ln-cloudflare-ip-address').html(getting_text);
										jQuery('#ln-ipify-ip-address').html(getting_text);
										jQuery('#ln-ipify-ip-64-address').html(getting_text);


									}
								}

								jQuery.ajax({
									type: 'GET',
									url: 'https://www.cloudflare.com/cdn-cgi/trace',
									success: function (response, status) {
										try {
											// Convert key-value pairs to JSON
											// https://stackoverflow.com/a/39284735/452587
											var data = response.trim().split('\n').reduce(function (obj, pair) {
												pair = pair.split('=');
												return obj[pair[0]] = pair[1], obj;
											}, {});
										} catch (e) {
											var error_msg =
												unexpected_response_text+' '+response;
											jQuery('#ln-cloudflare-ip-address').addClass('ln-ip-error').html(error_msg);
											console.log(e);
											console.log(response);
											return;
										}

										if (data.hasOwnProperty('ip')) {
											jQuery('#ln-cloudflare-ip-address').html(data.ip);
										} else {
											var error_msg = "failure: The IP line doesn't exist in the response. Response: " + response  + " Status: " + status;
											jQuery('#ln-cloudflare-ip-address').addClass('ln-ip-error').html(error_msg);
											console.log(error_msg);
											console.log(response);
										}
									},
									error: function (response, status, error_code) {
										var error_msg = "failure: " + status + " (" + error_code + ")";
										jQuery('#ln-cloudflare-ip-address').addClass('ln-ip-error').html(error_msg);
										console.log(error_msg);
										console.log(response);
										ln_get_ip_error();
									}
								});

								function ln_fill_ipify_ip_address($is_ipv6) {
									if ($is_ipv6) {
										var url = 'https://api64.ipify.org?format=json';
										var selector = '#ln-ipify-ip-64-address';
										var error_msg = 'IPv4 ';
									} else { // IPv4
										var url = 'https://api.ipify.org?format=json';
										var selector = '#ln-ipify-ip-address';
										var error_msg = 'IPv6 ';
									}

									jQuery(selector).html(getting_text);

									jQuery.ajax({
										type: 'GET',
										dataType: 'json',
										url: url,
										success: function (response, status) {
											if (response.hasOwnProperty('ip')) {
												jQuery(selector).html(response.ip);
											} else {
												error_msg += "failure: The IP line doesn't exist in the response. Response: " + JSON.stringify(response)  + " Status: " + status;
												jQuery(selector).addClass('ln-ip-error').html(error_msg);
												console.log(error_msg);
												console.log(response);
											}
										},
										error: function (response, status, error_code) {
											error_msg += "failure: " + status + " (" + error_code + ")";
											jQuery(selector).addClass('ln-ip-error').html(error_msg);
											console.log(error_msg);
											console.log(response);
											ln_get_ip_error();
										}
									});
								}
								ln_fill_ipify_ip_address(false);
								ln_fill_ipify_ip_address(true); // IPv6


								jQuery('#ln_ip_retrieve_method').on('change', function() {
									jQuery('#ln-ip-address-of-method').html(getting_text);
									var ip_retrieve_method = jQuery('#ln_ip_retrieve_method').val();

									// If selected disabled option, we get null value.
									// Previously saved value and the option is disabled now.
									if (null == ip_retrieve_method) {
										jQuery('#ln-ip-address-of-method').html('');
										return;
									}

									ln_send_command('get_ip_address_of_given_method', {
										ip_retrieve_method: jQuery('#ln_ip_retrieve_method').val()
									}, function (resp) {
										jQuery('#ln-ip-address-of-method').html("<?php esc_html_e('getting...', 'launchnest-security'); ?>");
										if (resp.hasOwnProperty('ip_address')) {
											jQuery('#ln-ip-address-of-method').html(resp.ip_address);
										} else {
											alert(unexpected_response_text + JSON.stringify(resp));
											console.log(resp);
										}
									}, {
										error_callback: function (response, status, error_code, resp) {
											if (typeof resp !== 'undefined' && resp.hasOwnProperty('fatal_error')) {
												console.error(resp.fatal_error_message);
												alert(resp.fatal_error_message);
											} else {
												var error_message = "ln_send_command: error: " + status + " (" + error_code + ")";
												console.log(error_message);
												alert(error_message);
												console.log(response);
											}
										}
									});
								});
								jQuery('#ln_ip_retrieve_method').change();
							});
						</script>
					</td>
				</tr>
			</table>
			<input type="submit" name="ln_save_advanced_settings" value="<?php esc_html_e('Save settings', 'launchnest-security');?>" class="button-primary" />
		</form>
	</div>
</div>
