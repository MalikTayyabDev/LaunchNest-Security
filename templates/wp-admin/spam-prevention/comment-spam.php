<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<h2><?php esc_html_e('Comment spam settings', 'launchnest-security'); ?></h2>
<div id="ln-spam-prevention-container">
	<form action="" id="ln-spam-prevention-form" method="POST">
		<div class="postbox">
			<h3 class="hndle"><?php esc_html_e('Spam comment detect', 'launchnest-security'); ?></h3>
			<div class="inside">
				<div id="detect-spambots-badge">
					<?php $ln_feature_mgr->output_feature_details_badge("detect-spambots"); ?>
				</div>
				<div class="aio_blue_box">
					<?php
					/* translators: %s: Know more URL. */
					echo '<p>'.esc_html__('A large portion of WordPress blog comment spam is produced by automated bots rather than by humans.', 'launchnest-security').'<br>'.esc_html__('This feature will reduce the useless and unnecessary traffic and load on your server resulting from spam comments.', 'launchnest-security').'<br>'.esc_html__('In other words, if the comment was not submitted by a human, the request will be discarded or marked as spam.', 'launchnest-security').'<br>'.esc_html__('This feature uses cookies and JavaScript.', 'launchnest-security').' '.esc_html__('If your visitors have either cookies or JavaScript disabled, their comments will automatically be discarded or marked as spam.', 'launchnest-security') .'</p>';
				?>
			</div>
			<table class="form-table">
				<tr valign="top">
					<th scope="row"><?php esc_html_e('Detect spambots posting comments', 'launchnest-security'); ?>:</th>
					<td>
						<div class="ln_switch_container">
							<?php
							LN_Security_Utility_UI::setting_checkbox(esc_html__('Enable this if you want to detect comments originating from spambots.', 'launchnest-security'), 'ln_enable_spambot_detecting', $ln_enable_spambot_detecting);
							
							LN_Security_Utility_UI::tooltip(array(
								__('This feature will detect comment attempts which originate from spambots.', 'launchnest-security'),
								'',
								__('A legitimate comment is one which is submitted by a human who physically fills out the comment form and presses the submit button.', 'launchnest-security'),
								__('A comment submitted by a spambot is done by directly calling the wp-comments-post.php file.', 'launchnest-security'),
								'',
								__('This feature will detect these comments and either discard them completely or mark them as spam.', 'launchnest-security'),
							));
							?>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><?php esc_html_e('Use cookies to detect comment spam', 'launchnest-security'); ?></th>
						<td>
							<div class="ln_switch_container">
								<?php
								LN_Security_Utility_UI::setting_checkbox(esc_html__('Using cookies may prevent caches from caching pages containing comment forms.', 'launchnest-security'), 'ln_spambot_detect_usecookies', $ln_spambot_detect_usecookies);
								
								LN_Security_Utility_UI::tooltip(array(
									__('This feature uses cookies.', 'launchnest-security'),
									__('Unless your cache (e.g. Cloudflare) is configured to ignore these cookies, it may decide to not cache any of these pages.', 'launchnest-security'),
									'',
									__('Cloudflare detects that the set-cookie header is set and will not cache the page by default.', 'launchnest-security'),
								));
								?>
							</div>
						</td>
					</tr>
				</table>
			</div>
			<h3 class="hndle"><?php esc_html_e('Comment processing', 'launchnest-security'); ?></h3>
			<div class="inside">
				<table class="form-table">
					<tr valign="top">
						<th scope="row">
							<label for="ln_spam_comments_should"><?php esc_html_e('Spam comments detected should be', 'launchnest-security'); ?>:</label>
						</th>
						<td>
							<select id="ln_spam_comments_should" name="ln_spam_comments_should">
								<option value="0" <?php selected($ln_spam_comments_should, '0'); ?>><?php esc_html_e('Discarded', 'launchnest-security'); ?></option>
								<option value="1" <?php selected($ln_spam_comments_should, '1'); ?>><?php esc_html_e('Marked as spam', 'launchnest-security'); ?></option>
							</select>
							<span class="description"><?php esc_html_e('Select the value for how you would like a comment detected as spam to be processed', 'launchnest-security'); ?></span>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row">
							<label for="ln_trash_spam_comments_after_days"><?php esc_html_e('Trash spam comments', 'launchnest-security'); ?>:</label>
						</th>
						<td>
							<?php LN_Security_Utility_UI::setting_checkbox('', 'ln_enable_trash_spam_comments', '1' == $ln_enable_trash_spam_comments); ?>
							<?php
							$disabled = '';
							if (!$ln_enable_trash_spam_comments) $disabled = "disabled";
							echo '<label for="ln_enable_trash_spam_comments" class="description">';
							printf(
								/* translators: %s: Spam comments day threshold. */
								esc_html__('Move spam comments to trash after %s days.', 'launchnest-security'),
								'</label><input type="number" min="1" max="99" id="ln_trash_spam_comments_after_days" name="ln_trash_spam_comments_after_days" value="' . esc_attr($ln_trash_spam_comments_after_days) . '" ' . esc_attr($disabled) . '><label for="ln_enable_trash_spam_comments">'
							);
							echo '</label>';
							
							LN_Security_Utility_UI::tooltip(
								__('Enable this feature in order to move the spam comments to trash after given number of days.', 'launchnest-security'),
								7
							);
							?>
						</td>
					</tr>
				</table>
			</div>
		</div>
		<input type="submit" name="ln_apply_comment_spam_prevention_settings" value="<?php esc_html_e('Save settings', 'launchnest-security'); ?>" class="button-primary">
	</form>
</div>
