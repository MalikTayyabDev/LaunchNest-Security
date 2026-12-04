<?php if (!defined('ABSPATH')) die('Access denied.'); ?>
<div class="postbox aio_hidden" data-template="other-plugins">
	<h3 class="hndle"><?php esc_html_e('Other forms CAPTCHA settings', 'launchnest-security'); ?></h3>
	<?php if (LN_Security_Utility::is_buddypress_plugin_active()) { ?>
	<div class="inside">
		<div id="bp-register-captcha-badge">
			<?php $ln_feature_mgr->output_feature_details_badge("bp-register-captcha"); ?>
		</div>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e('Enable CAPTCHA on BuddyPress registration form', 'launchnest-security'); ?>:</th>
				<td>
					<div class="ln_switch_container">
					<?php
						LN_Security_Utility_UI::setting_checkbox(
							sprintf(
								/* translators: %s: BuddyPress (Plugin name) */
								esc_html__('Enable this if you want to insert a CAPTCHA field on the %s registration forms.', 'launchnest-security'),
								'BuddyPress'
							),
							'ln_enable_bp_register_captcha',
							'1' == $ln_enable_bp_register_captcha
						);
					?>
					</div>
				</td>
			</tr>
		</table>
	</div>
	<?php } ?>
	<?php if (LN_Security_Utility::is_bbpress_plugin_active()) { ?>
		<div class="inside">
			<div id="bbp-new-topic-captcha-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("bbp-new-topic-captcha"); ?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Enable CAPTCHA on bbPress new topic form', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
						<?php
							LN_Security_Utility_UI::setting_checkbox(
								sprintf(
									/* translators: %s: bbPress (Plugin name) */
									esc_html__('Enable this if you want to insert a CAPTCHA field on the %s new topic forms.', 'launchnest-security'),
									'bbPress'
								),
								'ln_enable_bbp_new_topic_captcha',
								'1' == $ln_enable_bbp_new_topic_captcha
							);
						?>
						</div>
					</td>
				</tr>
			</table>
		</div>
	<?php } ?>
	<?php if (LN_Security_Utility::is_contact_form_7_plugin_active()) { ?>
		<div class="inside">
			<div id="contact-form-7-captcha-badge">
				<?php $ln_feature_mgr->output_feature_details_badge("contact-form-7-captcha"); ?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row">
					<?php
						printf(
							/* translators: %s: Contact Form 7 (Plugin name) */
							esc_html__('Enable CAPTCHA on %s', 'launchnest-security'),
							'Contact Form 7'
						);
					?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php
							LN_Security_Utility_UI::setting_checkbox(
								sprintf(
									/* translators: %s: Contact Form 7 (Plugin name) */
									esc_html__('Enable this if you want to insert a CAPTCHA field on %s forms.', 'launchnest-security'),
									'Contact Form 7'
								),
								'ln_enable_contact_form_7_captcha',
								'1' == $ln_enable_contact_form_7_captcha
							);
							LN_Security_Utility_UI::tooltip(array(
								sprintf(
									/* translators: %s: LaunchNest (Plugin name) */
									__('%s will automatically try to insert a CAPTCHA field before the form\'s submit button', 'launchnest-security'),
									'LaunchNest'
								),
								'',
								sprintf(
									/* translators: %s: Contact Form 7 (Plugin name) */
									__('For the exact placement of the CAPTCHA you can use the following shortcode in your %s template', 'launchnest-security'),
									'Contact Form 7'
								),
								'['.esc_html(LNSEC_CAPTCHA_SHORTCODE).']',
								'',
								sprintf(
									/* translators: 1: Contact Form 7 (Plugin name) 2: 5.0 */
									__('This feature requires %1$s version %2$s or greater', 'launchnest-security'),
									'Contact Form 7',
									'5.0'
								),
								'',
								sprintf(
									/* translators: 1: Contact Form 7 (Plugin name) 2: 5.6 */
									__('The validation message will be displayed only when using %1$s version %2$s or greater', 'launchnest-security'),
									'Contact Form 7',
									'5.6'
								),
							));
							?>
						</div>
					</td>
				</tr>
			</table>
		</div>
	<?php } ?>
</div>
