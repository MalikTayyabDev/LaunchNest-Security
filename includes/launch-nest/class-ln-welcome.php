<?php
/**
 * Lightweight LaunchNest first-run welcome (replaces LaunchNest React onboarding).
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Welcome {

	const OPTION_DONE = 'ln_security_welcome_done';
	const OPTION_SHOW = 'ln_security_show_welcome';

	/**
	 * Boot hooks.
	 *
	 * @return void
	 */
	public static function init() {
		$had_legacy = (bool) get_site_option('ln_start_onboarding');
		// Kill legacy LaunchNest onboarding flags so the old wizard never opens.
		delete_site_option('ln_start_onboarding');
		delete_transient('ln_redirect_to_dashboard_page');

		// One-time UX migration for 1.4.0: replace LaunchNest wizard with LaunchNest welcome.
		$ux_flag = 'ln_security_ux_140';
		if (!get_option($ux_flag)) {
			delete_option(self::OPTION_DONE);
			update_option(self::OPTION_SHOW, 1, false);
			update_option($ux_flag, 1, false);
		} elseif ($had_legacy && !get_option(self::OPTION_DONE)) {
			update_option(self::OPTION_SHOW, 1, false);
		}

		add_action('admin_init', array(__CLASS__, 'maybe_handle_actions'));
		add_action('admin_notices', array(__CLASS__, 'maybe_render_banner'), 1);
	}

	/**
	 * Mark first activation.
	 *
	 * @return void
	 */
	public static function activate() {
		if (!get_option(self::OPTION_DONE)) {
			update_option(self::OPTION_SHOW, 1, false);
		}
		delete_site_option('ln_start_onboarding');
		delete_transient('ln_redirect_to_dashboard_page');
	}

	/**
	 * Whether welcome should show.
	 *
	 * @return bool
	 */
	public static function should_show() {
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return false;
		}
		if (get_option(self::OPTION_DONE)) {
			return false;
		}
		return (bool) get_option(self::OPTION_SHOW, true);
	}

	/**
	 * Handle dismiss / quick-enable actions.
	 *
	 * @return void
	 */
	public static function maybe_handle_actions() {
		if (empty($_GET['ln_welcome_action']) || empty($_GET['_wpnonce'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'ln_welcome')) {
			return;
		}
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}

		$action = sanitize_text_field(wp_unslash($_GET['ln_welcome_action']));
		if ('dismiss' === $action) {
			update_option(self::OPTION_DONE, 1, false);
			delete_option(self::OPTION_SHOW);
		}
		if ('enable_essentials' === $action) {
			self::enable_essentials();
			update_option(self::OPTION_DONE, 1, false);
			delete_option(self::OPTION_SHOW);
		}

		wp_safe_redirect(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG));
		exit;
	}

	/**
	 * Turn on a safe essential set.
	 *
	 * @return void
	 */
	private static function enable_essentials() {
		global $ln_security;
		if (!$ln_security || empty($ln_security->configs)) {
			return;
		}

		$configs = $ln_security->configs;
		$configs->set_value('ln_enable_login_lockdown', '1');
		$configs->set_value('ln_allow_unlock_requests', '1');
		$configs->set_value('ln_enable_basic_firewall', '1');
		$configs->save_config();

		if (class_exists('LN_CVE_Patch_Pack')) {
			LN_CVE_Patch_Pack::enable_all_rules();
		}
		if (class_exists('LN_Request_Controls')) {
			$settings = LN_Request_Controls::get_settings();
			$settings['enabled'] = 1;
			LN_Request_Controls::save_settings($settings);
		}
		if (class_exists('LN_Scheduler')) {
			$settings = LN_Scheduler::get_settings();
			$settings['enabled'] = 1;
			LN_Scheduler::save_settings($settings);
		}
		if (class_exists('LN_Security_Alerts')) {
			LN_Security_Alerts::record(
				'info',
				'Essentials enabled',
				'Login lockout, basic firewall, CVE pack, request controls, and scheduled scans were enabled from welcome setup.',
				'Review Advanced Security tabs to fine-tune protection.'
			);
		}
	}

	/**
	 * Compact banner on non-dashboard admin pages.
	 *
	 * @return void
	 */
	public static function maybe_render_banner() {
		if (!self::should_show()) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
		if (LNSEC_MAIN_MENU_SLUG === $page) {
			return; // Full welcome renders on dashboard.
		}
		if (0 !== strpos($page, 'lnsec') && 0 !== strpos($page, 'lnsec')) {
			return;
		}
		$enable = wp_nonce_url(admin_url('admin.php?page=' . $page . '&ln_welcome_action=enable_essentials'), 'ln_welcome');
		$dismiss = wp_nonce_url(admin_url('admin.php?page=' . $page . '&ln_welcome_action=dismiss'), 'ln_welcome');
		echo '<div class="ln-welcome-banner notice"><p><strong>LaunchNest Security</strong> — finish quick setup for CVE patches, supply-chain scans, and lockout protection. ';
		echo '<a class="button button-primary" href="' . esc_url($enable) . '">Enable essentials</a> ';
		echo '<a class="button" href="' . esc_url($dismiss) . '">Dismiss</a></p></div>';
	}

	/**
	 * Full welcome panel HTML.
	 *
	 * @return string
	 */
	public static function render_full_welcome() {
		if (!self::should_show()) {
			return '';
		}

		$enable = wp_nonce_url(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&ln_welcome_action=enable_essentials'), 'ln_welcome');
		$dismiss = wp_nonce_url(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG . '&ln_welcome_action=dismiss'), 'ln_welcome');
		$advanced = admin_url('admin.php?page=' . LNSEC_ADVANCED_MENU_SLUG);
		$logo = LN_SECURITY_URL . '/images/plugin-logos/ln-logo-on-dark.svg';

		ob_start();
		?>
		<section class="ln-welcome" aria-label="LaunchNest Security welcome">
			<div class="ln-welcome__hero">
				<div class="ln-welcome__brand">
					<img class="ln-welcome__logo" src="<?php echo esc_url($logo); ?>" alt="" width="48" height="48" />
					<span class="ln-welcome__wordmark">LaunchNest <em>Security</em></span>
				</div>
				<p class="ln-welcome__eyebrow">LaunchNest Security</p>
				<h1 class="ln-welcome__title">Protect. Prove. Recover.</h1>
				<p class="ln-welcome__lede">A fast WordPress security suite with CVE virtual patches, supply-chain checks, malware scanning, and Safe Mode — built for sites that cannot go down.</p>
				<div class="ln-welcome__actions">
					<a class="ln-welcome__btn ln-welcome__btn--primary" href="<?php echo esc_url($enable); ?>">Enable essentials</a>
					<a class="ln-welcome__btn ln-welcome__btn--ghost" href="<?php echo esc_url($advanced); ?>">Open Advanced Security</a>
					<a class="ln-welcome__btn ln-welcome__btn--text" href="<?php echo esc_url($dismiss); ?>">Skip for now</a>
				</div>
			</div>
			<div class="ln-welcome__grid">
				<article class="ln-welcome__card">
					<span class="ln-welcome__card-icon" aria-hidden="true">⚡</span>
					<h3>Stop mass exploits</h3>
					<p>CVE Patch Pack blocks known takeover routes before malware lands.</p>
				</article>
				<article class="ln-welcome__card">
					<span class="ln-welcome__card-icon" aria-hidden="true">◎</span>
					<h3>Supply-chain security</h3>
					<p>IOC + checksum scanning flags compromised plugins and droppers.</p>
				</article>
				<article class="ln-welcome__card">
					<span class="ln-welcome__card-icon" aria-hidden="true">⌂</span>
					<h3>Never lock out</h3>
					<p>Safe Mode emergency unlock keeps admins online during incidents.</p>
				</article>
				<article class="ln-welcome__card">
					<span class="ln-welcome__card-icon" aria-hidden="true">☰</span>
					<h3>Evidence-backed</h3>
					<p>Every critical event includes proof and a recommended next action.</p>
				</article>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}
}
