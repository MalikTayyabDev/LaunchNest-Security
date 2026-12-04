<?php
/**
 * Unlock formerly premium Two-Factor Authentication features for LaunchNest.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_TFA_Unlock {

	/**
	 * Bootstrap hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('plugins_loaded', array(__CLASS__, 'boot'), 30);
	}

	/**
	 * Attach after TFA core is available.
	 *
	 * @return void
	 */
	public static function boot() {
		if (empty($GLOBALS['simba_two_factor_authentication'])) {
			return;
		}

		$tfa = $GLOBALS['simba_two_factor_authentication'];
		if (is_object($tfa) && method_exists($tfa, 'set_premium_version_url')) {
			$tfa->set_premium_version_url(LN_SECURITY_BRAND_URL);
		}
		if (is_object($tfa) && method_exists($tfa, 'set_plugin_translate_url')) {
			$tfa->set_plugin_translate_url('https://translate.wordpress.org/projects/wp-plugins/');
		}

		add_filter('simba_tfa_required_for_user', array(__CLASS__, 'filter_required_for_user'), 10, 2);
		add_filter('simba_tfa_user_can_trust', array(__CLASS__, 'filter_user_can_trust'), 10, 2);
		add_filter('simba_tfa_after_user_roles', array(__CLASS__, 'render_compulsory_settings'), 10, 1);
		add_filter('simba_tfa_trusted_devices_config', array(__CLASS__, 'render_trusted_devices_settings'), 10, 1);
		add_filter('simba_tfa_settings_woocommerce', array(__CLASS__, 'render_woocommerce_settings'), 10, 1);
		add_filter('simba_tfa_emergency_codes_user_settings', array(__CLASS__, 'render_emergency_codes'), 10, 2);
		add_action('simba_tfa_emergency_codes_empty', array(__CLASS__, 'generate_emergency_codes'), 10, 4);
		add_action('simba_tfa_users_settings', array(__CLASS__, 'render_users_settings'));
		add_action('admin_init', array(__CLASS__, 'handle_admin_user_actions'));

		add_action('init', array(__CLASS__, 'register_wc_endpoint'));
		add_filter('woocommerce_account_menu_items', array(__CLASS__, 'wc_account_menu_items'));
		add_action('woocommerce_account_ln-two-factor_endpoint', array(__CLASS__, 'render_wc_account_endpoint'));
		add_action('woocommerce_login_form', array(__CLASS__, 'render_wc_login_antibot'));
		add_filter('woocommerce_process_login_errors', array(__CLASS__, 'validate_wc_login_antibot'), 10, 3);
		add_action('update_option_tfa_wc_add_section', array(__CLASS__, 'maybe_flush_rewrites'), 10, 2);
		add_action('update_site_option_tfa_wc_add_section', array(__CLASS__, 'maybe_flush_rewrites'), 10, 2);
	}

	/**
	 * Flush permalinks when My Account TFA tab is toggled.
	 *
	 * @param mixed $old Old value.
	 * @param mixed $new New value.
	 * @return void
	 */
	public static function maybe_flush_rewrites($old, $new) {
		unset($old, $new);
		flush_rewrite_rules(false);
	}

	/**
	 * @return object|null
	 */
	private static function tfa() {
		return isset($GLOBALS['simba_two_factor_authentication']) ? $GLOBALS['simba_two_factor_authentication'] : null;
	}

	/**
	 * Compulsory TFA based on role options.
	 *
	 * @param bool $required Default.
	 * @param int  $user_id User ID.
	 * @return bool
	 */
	public static function filter_required_for_user($required, $user_id) {
		$tfa = self::tfa();
		if ($tfa && method_exists($tfa, 'user_property_active')) {
			return (bool) $tfa->user_property_active($user_id, 'required_');
		}
		return (bool) $required;
	}

	/**
	 * Trusted-device permission based on role options.
	 *
	 * @param bool $can Default.
	 * @param int  $user_id User ID.
	 * @return bool
	 */
	public static function filter_user_can_trust($can, $user_id) {
		$tfa = self::tfa();
		if ($tfa && method_exists($tfa, 'user_property_active')) {
			return (bool) $tfa->user_property_active($user_id, 'trusted_');
		}
		return (bool) $can;
	}

	/**
	 * Compulsory TFA admin UI.
	 *
	 * @param string $output Default upsell HTML.
	 * @return string
	 */
	public static function render_compulsory_settings($output) {
		$tfa = self::tfa();
		if (!$tfa) {
			return $output;
		}

		$require_after = $tfa->get_option('tfa_requireafter');
		$require_after = (false === $require_after) ? 30 : absint($require_after);
		$enforce_after = $tfa->get_option('tfa_require_enforce_after');
		$hide_turn_off = $tfa->get_option('tfa_hide_turn_off');
		$redirect = $tfa->get_option('tfa_if_required_redirect_to');

		ob_start();
		?>
		<form method="post" action="options.php" style="margin-top:12px">
			<?php settings_fields('tfa_user_roles_required_group'); ?>
			<p><?php esc_html_e('Choose which roles must use two-factor authentication after an optional grace period.', 'launchnest-security'); ?></p>
			<p><?php $tfa->list_user_roles_checkboxes('required_', 0); ?></p>
			<p>
				<label for="tfa_requireafter"><?php esc_html_e('Grace period (days after account creation before TFA is enforced)', 'launchnest-security'); ?></label><br>
				<input type="number" min="0" class="small-text" id="tfa_requireafter" name="tfa_requireafter" value="<?php echo esc_attr((string) $require_after); ?>" />
			</p>
			<p>
				<label for="tfa_require_enforce_after"><?php esc_html_e('Do not enforce until this date (YYYY-MM-DD, optional)', 'launchnest-security'); ?></label><br>
				<input type="text" class="regular-text" id="tfa_require_enforce_after" name="tfa_require_enforce_after" value="<?php echo esc_attr((string) $enforce_after); ?>" placeholder="YYYY-MM-DD" />
			</p>
			<p>
				<label for="tfa_if_required_redirect_to"><?php esc_html_e('Redirect URL when TFA setup is required (optional)', 'launchnest-security'); ?></label><br>
				<input type="url" class="regular-text" id="tfa_if_required_redirect_to" name="tfa_if_required_redirect_to" value="<?php echo esc_attr((string) $redirect); ?>" />
			</p>
			<p>
				<label>
					<input type="checkbox" name="tfa_hide_turn_off" value="1" <?php checked(!empty($hide_turn_off)); ?> />
					<?php esc_html_e('Hide the option for required users to turn TFA off', 'launchnest-security'); ?>
				</label>
			</p>
			<?php submit_button(__('Save compulsory TFA settings', 'launchnest-security')); ?>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Trusted devices admin UI.
	 *
	 * @param string $output Default upsell HTML.
	 * @return string
	 */
	public static function render_trusted_devices_settings($output) {
		$tfa = self::tfa();
		if (!$tfa) {
			return $output;
		}

		$trusted_for = $tfa->get_option('tfa_trusted_for');
		$trusted_for = (false === $trusted_for) ? 30 : absint($trusted_for);

		ob_start();
		?>
		<p><?php esc_html_e('Choose which roles may mark a browser as trusted (HTTPS required).', 'launchnest-security'); ?></p>
		<p><?php $tfa->list_user_roles_checkboxes('trusted_', 0); ?></p>
		<p>
			<label for="tfa_trusted_for"><?php esc_html_e('Trust duration (days)', 'launchnest-security'); ?></label><br>
			<input type="number" min="1" class="small-text" id="tfa_trusted_for" name="tfa_trusted_for" value="<?php echo esc_attr((string) $trusted_for); ?>" />
		</p>
		<?php submit_button(__('Save trusted device settings', 'launchnest-security')); ?>
		<?php
		return ob_get_clean();
	}

	/**
	 * WooCommerce integration settings UI.
	 *
	 * @param string $output Default upsell HTML.
	 * @return string
	 */
	public static function render_woocommerce_settings($output) {
		$tfa = self::tfa();
		if (!$tfa || !function_exists('WC')) {
			return $output;
		}

		$add_section = $tfa->get_option('tfa_wc_add_section');
		$bot = $tfa->get_option('tfa_bot_protection');

		ob_start();
		?>
		<form method="post" action="options.php" style="margin-top:8px">
			<?php settings_fields('simba_tfa_woocommerce_group'); ?>
			<p>
				<label>
					<input type="checkbox" name="tfa_wc_add_section" value="1" <?php checked(!empty($add_section)); ?> />
					<?php esc_html_e('Add a Two-Factor Authentication tab in WooCommerce → My account', 'launchnest-security'); ?>
				</label>
			</p>
			<p>
				<label>
					<input type="checkbox" name="tfa_bot_protection" value="1" <?php checked(!empty($bot)); ?> />
					<?php esc_html_e('Enable anti-bot protection on the WooCommerce login form', 'launchnest-security'); ?>
				</label>
			</p>
			<?php submit_button(__('Save WooCommerce settings', 'launchnest-security')); ?>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Emergency codes panel content.
	 *
	 * @param string|false $default Default HTML or false.
	 * @param int          $user_id User ID.
	 * @return string|false
	 */
	public static function render_emergency_codes($default, $user_id) {
		$tfa = self::tfa();
		if (!$tfa || !method_exists($tfa, 'get_controller')) {
			return $default;
		}
		$totp = $tfa->get_controller('totp');
		if (!$totp || !method_exists($totp, 'get_emergency_codes_as_string')) {
			return $default;
		}

		$codes = $totp->get_emergency_codes_as_string((int) $user_id, true);
		return '<p>' . esc_html__('Store these one-time codes somewhere safe. Each code can be used once if you lose your authenticator device.', 'launchnest-security') . '</p><p><code style="word-break:break-all;">' . wp_kses_post($codes) . '</code></p>';
	}

	/**
	 * Generate emergency codes when empty.
	 *
	 * @param string $algorithm Algorithm.
	 * @param int    $user_id User ID.
	 * @param string $tfa_priv_key Private key.
	 * @param object $totp Controller.
	 * @return void
	 */
	public static function generate_emergency_codes($algorithm, $user_id, $tfa_priv_key, $totp) {
		unset($algorithm, $tfa_priv_key);
		if (!is_object($totp) || !method_exists($totp, 'encryptString')) {
			return;
		}
		$plain = array();
		for ($i = 0; $i < 10; $i++) {
			$plain[] = (string) wp_rand(10000000, 99999999);
		}
		$enc = array();
		foreach ($plain as $code) {
			$enc[] = $totp->encryptString($code, $user_id, true);
		}
		update_user_meta((int) $user_id, 'simba_tfa_emergency_codes_64', $enc);
	}

	/**
	 * Admin user TFA overview + reset.
	 *
	 * @return void
	 */
	public static function render_users_settings() {
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}
		$tfa = self::tfa();
		if (!$tfa) {
			return;
		}

		$users = get_users(array(
			'number' => 50,
			'orderby' => 'registered',
			'order' => 'DESC',
			'fields' => array('ID', 'user_login', 'user_email', 'display_name'),
		));

		echo '<p>' . esc_html__('View and reset two-factor settings for users (showing the 50 most recent accounts).', 'launchnest-security') . '</p>';
		echo '<table class="widefat striped" style="max-width:960px"><thead><tr>';
		echo '<th>' . esc_html__('User', 'launchnest-security') . '</th>';
		echo '<th>' . esc_html__('TFA', 'launchnest-security') . '</th>';
		echo '<th>' . esc_html__('Actions', 'launchnest-security') . '</th>';
		echo '</tr></thead><tbody>';

		foreach ($users as $user) {
			$enabled = $tfa->is_activated_by_user($user->ID);
			$available = $tfa->is_activated_for_user($user->ID);
			$status = !$available ? __('Not available for role', 'launchnest-security') : ($enabled ? __('Enabled', 'launchnest-security') : __('Disabled', 'launchnest-security'));
			$url = wp_nonce_url(
				add_query_arg(
					array(
						'ln_tfa_reset_user' => (int) $user->ID,
					)
				),
				'ln_tfa_reset_user_' . (int) $user->ID
			);
			echo '<tr>';
			echo '<td><strong>' . esc_html($user->user_login) . '</strong><br><span class="description">' . esc_html($user->user_email) . '</span></td>';
			echo '<td>' . esc_html($status) . '</td>';
			echo '<td><a class="button button-secondary" href="' . esc_url($url) . '" onclick="return confirm(\'' . esc_js(__('Reset TFA keys and disable TFA for this user?', 'launchnest-security')) . '\');">' . esc_html__('Reset TFA', 'launchnest-security') . '</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Handle admin TFA reset actions.
	 *
	 * @return void
	 */
	public static function handle_admin_user_actions() {
		if (empty($_GET['ln_tfa_reset_user']) || !current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}
		$user_id = absint($_GET['ln_tfa_reset_user']);
		if (!$user_id || !wp_verify_nonce(isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '', 'ln_tfa_reset_user_' . $user_id)) {
			return;
		}

		$tfa = self::tfa();
		if ($tfa && method_exists($tfa, 'change_tfa_enabled_status')) {
			$tfa->change_tfa_enabled_status($user_id, 0);
		}
		delete_user_meta($user_id, 'tfa_priv_key_64');
		delete_user_meta($user_id, 'simba_tfa_emergency_codes_64');
		delete_user_meta($user_id, 'tfa_trusted_devices');
		delete_user_meta($user_id, 'tfa_enable_tfa');

		wp_safe_redirect(remove_query_arg(array('ln_tfa_reset_user', '_wpnonce')));
		exit;
	}

	/**
	 * Register WooCommerce My Account endpoint.
	 *
	 * @return void
	 */
	public static function register_wc_endpoint() {
		if (!function_exists('WC')) {
			return;
		}
		$tfa = self::tfa();
		if (!$tfa || empty($tfa->get_option('tfa_wc_add_section'))) {
			return;
		}
		add_rewrite_endpoint('ln-two-factor', EP_ROOT | EP_PAGES);
	}

	/**
	 * Add My Account menu item.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public static function wc_account_menu_items($items) {
		$tfa = self::tfa();
		if (!$tfa || empty($tfa->get_option('tfa_wc_add_section'))) {
			return $items;
		}
		$new = array();
		foreach ($items as $key => $label) {
			$new[$key] = $label;
			if ('dashboard' === $key) {
				$new['ln-two-factor'] = __('Two-factor authentication', 'launchnest-security');
			}
		}
		if (!isset($new['ln-two-factor'])) {
			$new['ln-two-factor'] = __('Two-factor authentication', 'launchnest-security');
		}
		return $new;
	}

	/**
	 * Render WooCommerce My Account TFA tab.
	 *
	 * @return void
	 */
	public static function render_wc_account_endpoint() {
		echo '<div class="ln-wc-tfa">';
		echo '<h3>' . esc_html__('Two-factor authentication', 'launchnest-security') . '</h3>';
		echo do_shortcode('[twofactor_user_settings]');
		echo '</div>';
	}

	/**
	 * Honeypot field on WooCommerce login.
	 *
	 * @return void
	 */
	public static function render_wc_login_antibot() {
		$tfa = self::tfa();
		if (!$tfa || empty($tfa->get_option('tfa_bot_protection'))) {
			return;
		}
		echo '<p class="ln-wc-antibot" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">';
		echo '<label for="ln_wc_website">' . esc_html__('Website', 'launchnest-security') . '</label>';
		echo '<input type="text" name="ln_wc_website" id="ln_wc_website" value="" tabindex="-1" autocomplete="off" />';
		echo '</p>';
		echo '<input type="hidden" name="ln_wc_form_ts" value="' . esc_attr((string) time()) . '" />';
	}

	/**
	 * Validate WooCommerce login anti-bot.
	 *
	 * @param WP_Error $errors Errors.
	 * @param string   $username Username.
	 * @param string   $password Password.
	 * @return WP_Error
	 */
	public static function validate_wc_login_antibot($errors, $username, $password) {
		unset($username, $password);
		$tfa = self::tfa();
		if (!$tfa || empty($tfa->get_option('tfa_bot_protection'))) {
			return $errors;
		}
		$honeypot = isset($_POST['ln_wc_website']) ? trim((string) wp_unslash($_POST['ln_wc_website'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$ts = isset($_POST['ln_wc_form_ts']) ? absint($_POST['ln_wc_form_ts']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ('' !== $honeypot) {
			$errors->add('ln_wc_bot', __('Login blocked by anti-bot protection.', 'launchnest-security'));
		} elseif ($ts && (time() - $ts) < 1) {
			$errors->add('ln_wc_bot', __('Please wait a moment and try logging in again.', 'launchnest-security'));
		}
		return $errors;
	}
}

LN_TFA_Unlock::init();
