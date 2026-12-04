<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<div class="aio_blue_box">
	<p><?php echo esc_html__('The WHOIS lookup feature gives you a way to look up who owns an IP address or domain name.', 'launchnest-security').' '.esc_html__('You can use this to investigate users engaging in malicious activity on your site.', 'launchnest-security'); ?></p>
</div>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('WHOIS lookup on IP or domain', 'launchnest-security'); ?></h3>
	<div class="inside">
		<form method="post" action="" id="lnsec-whois-lookup-form">
			<table class="form-table">
				<tr valign="top">
					<th scope="row">
						<label for="ln_whois_ip_or_domain"><?php esc_html_e('IP address or domain name:', 'launchnest-security'); ?></label>
					</th>
					<td>
						<input id="ln_whois_ip_or_domain" type="text" name="ln_whois_ip_or_domain" value="" size="80">
					</td>
				</tr>
			</table>
			<input class="button-primary" type="submit" value="<?php esc_html_e('Look up IP or domain', 'launchnest-security'); ?>">
		</form>
	</div>
</div>
<div id="ln-who-is-lookup-result-container">
</div>
