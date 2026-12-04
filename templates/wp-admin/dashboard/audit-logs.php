<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<?php if (!is_multisite() || current_user_can('manage_network_options')) : ?>
	<div class="postbox">
		<h3 class="hndle"><?php esc_html_e('Audit log options', 'launchnest-security'); ?></h3>
		<div class="inside">
			<form id="audit-log-retention" method="post">
				<table class="form-table">
					<tr valign="top">
						<th scope="row">
							<label for="ln_audit_log_retention"><?php esc_html_e('Retention period', 'launchnest-security'); ?></label>
						</th>
						<td>
							<?php
							$ln_is_premium = LN_Security_Utility_Permissions::is_premium_installed();

							if (defined('LNSEC_PURGE_AUDIT_LOGS_AFTER_DAYS')) {
								$ln_audit_retention = LNSEC_PURGE_AUDIT_LOGS_AFTER_DAYS;
								if (!is_int($ln_audit_retention) || $ln_audit_retention < 0 || $ln_audit_retention > 3650) {
									$ln_audit_retention = LN_AUDIT_LOG_DEFAULT_RETENTION;
								}
							} elseif ($ln_is_premium) {
								global $ln_security_premium;
								$ln_audit_retention = $ln_security_premium->configs->get_value('ln_audit_log_retention');

								if ('custom' === $ln_audit_retention) {
									$ln_audit_retention = $ln_security_premium->configs->get_value('ln_audit_log_retention_custom_days');
								}
							} else {
								$ln_audit_retention = LN_AUDIT_LOG_DEFAULT_RETENTION;
							}

							$ln_retention_days = absint($ln_audit_retention);
							$ln_retention_label = sprintf(
								/* translators: %d: Number of retention days. */
								_n('%d day', '%d days', $ln_retention_days, 'launchnest-security'),
								$ln_retention_days
							);

							if ($ln_is_premium) {
								do_action('ln_audit_log_retention_settings');
							} else {
								?>
								<select id="ln_audit_log_retention" disabled>
									<option value="<?php echo esc_attr($ln_audit_retention); ?>">
										<?php
										if (0 === absint($ln_audit_retention)) {
											esc_html_e('No cleanup', 'launchnest-security');
										} else {
											echo esc_html($ln_retention_label);
										}
										?>
									</option>
								</select>
								<?php
							}
							?>

							<p class="description" id="ln-retention-description">
								<span id="ln-retention-cleanup-description" <?php echo 0 === absint($ln_audit_retention) ? 'hidden' : ''; ?>>
									<?php
									printf(
										/* translators: %s: Audit log retention period. */
										esc_html__('Audit log events older than %s are automatically deleted.', 'launchnest-security'),
										'<span id="ln-retention-period">' . esc_html($ln_retention_label) . '</span>'
									);
									echo ' ';
									esc_html_e('This keeps your database lean.', 'launchnest-security');
									?>
								</span>

								<span id="ln-retention-no-cleanup-description" <?php echo 0 !== absint($ln_audit_retention) ? 'hidden' : ''; ?>>
									<?php
									esc_html_e('Audit log events are never deleted automatically.', 'launchnest-security');
									echo ' ';
									esc_html_e('Your audit log will keep growing, which can increase your database size over time.', 'launchnest-security');
									?>
								</span>
							</p>
							<?php if (!$ln_is_premium) { ?>
							<div class="aio_blue_box ln_premium_upsell_box ln_audit_premium_upsell">
								<div class="ln-audit-premium-heading-block">
									<span class="dashicons dashicons-lock"></span>
									<h4 class="ln-premium-heading"><?php esc_html_e('Choose how long to keep your audit logs', 'launchnest-security'); ?></h4>
									<span class="ln-update-premium-badge"><?php esc_html_e('PREMIUM', 'launchnest-security'); ?></span>
								</div>
								<p>
									<?php
									if (0 === $ln_retention_days) {
										esc_html_e(
											'The free version does not automatically delete audit log events.',
											'launchnest-security'
										);
									} else {
										printf(
											/* translators: %s: Audit log retention period. */
											esc_html__('The free version keeps audit log events for %s.', 'launchnest-security'),
											esc_html($ln_retention_label)
										);
									}
									?>
									<?php esc_html_e('With LaunchNest Security you control the retention period: 30 days, 90 days, one year, or forever.', 'launchnest-security'); ?>
								</p>
								<p>
									<?php
									$ln_premium_item_audit_bubble_link = add_query_arg(
										array(
											'utm_source'  => 'launchnest',
											'utm_medium'  => 'referral',
											'utm_content'  => 'audit-log-retention-upsell',
											'utm_campaign' => 'paac-free-audit-log',
											'utm_creative_format'  => 'button',
										),
										'https://github.com/MalikTayyabDev/LaunchNest-Securitypricing/'
									);
									?>
									<a class="button button-primary" href="<?php echo esc_url($ln_premium_item_audit_bubble_link); ?>" target="_blank" rel="noopener">
										<?php esc_html_e('Unlock custom retention', 'launchnest-security'); ?>
									</a>
								</p>
							</div>
							<?php } ?>
						</td>
					</tr>
				</table>
				<?php if ($ln_is_premium && !defined('LNSEC_PURGE_AUDIT_LOGS_AFTER_DAYS')) submit_button(__('Save settings', 'launchnest-security'), 'primary', 'ln_audit_retention_settings'); ?>
			</form>
		</div>
	</div>
<?php endif; ?>
<div class="postbox">
	<h3 class="hndle"><?php esc_html_e('Audit logs', 'launchnest-security');?></h3>
	<div class="inside" id="audit-log-list-table">
		<?php $audit_log_list->prepare_items(); ?>
		<form id="tables-filter" method="post">
			<!-- For plugins, we also need to ensure that the form posts back to our current page -->
			<input type="hidden" name="page" value="<?php echo esc_attr($page); ?>" />
			<?php
				if (!empty($tab)) {
					echo '<input type="hidden" name="tab" value="'.esc_attr($tab).'" />';
				}
				$audit_log_list->search_box(__('Search', 'launchnest-security'), 'search_audit_events');
				$audit_log_list->display();
			?>
		</form>
	</div>
</div>