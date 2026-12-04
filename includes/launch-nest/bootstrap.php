<?php
/**
 * LaunchNest Security advanced modules bootstrap.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

require_once __DIR__ . '/brand.php';
require_once __DIR__ . '/rebrand.php';
require_once __DIR__ . '/class-ln-identity-migrate.php';
require_once __DIR__ . '/class-ln-legacy-aliases.php';
require_once __DIR__ . '/class-ln-wp-paths.php';
require_once __DIR__ . '/class-ln-tfa-unlock.php';
require_once __DIR__ . '/class-ln-welcome.php';
require_once __DIR__ . '/class-ln-admin-ui.php';
require_once __DIR__ . '/class-ln-setup-wizard.php';
require_once __DIR__ . '/class-ln-security-presets.php';
require_once __DIR__ . '/class-ln-harden-guardian.php';
require_once __DIR__ . '/class-ln-slug-redirect.php';
require_once __DIR__ . '/modules/class-ln-security-alerts.php';
require_once __DIR__ . '/modules/class-ln-malware-scanner.php';
require_once __DIR__ . '/modules/class-ln-admin-monitor.php';
require_once __DIR__ . '/modules/class-ln-database-scanner.php';
require_once __DIR__ . '/modules/class-ln-request-controls.php';
require_once __DIR__ . '/modules/class-ln-file-manager-guard.php';
require_once __DIR__ . '/modules/class-ln-safe-mode.php';
require_once __DIR__ . '/modules/class-ln-scheduler.php';
require_once __DIR__ . '/modules/class-ln-virtual-patch.php';
require_once __DIR__ . '/modules/class-ln-cve-patch-pack.php';
require_once __DIR__ . '/modules/class-ln-supply-chain.php';
require_once __DIR__ . '/modules/class-ln-waf-analytics.php';
require_once __DIR__ . '/modules/class-ln-quarantine.php';
require_once __DIR__ . '/modules/class-ln-login-anomaly.php';
require_once __DIR__ . '/modules/class-ln-content-guard.php';
require_once __DIR__ . '/modules/class-ln-self-harden.php';

/**
 * Boot LaunchNest runtime modules.
 *
 * Library-only modules (no hooks / no init): LN_Malware_Scanner, LN_Database_Scanner,
 * LN_Supply_Chain, LN_Quarantine, LN_WAF_Analytics, LN_Security_Alerts — invoked by
 * LN_Scheduler, LN_Admin_UI POST handlers, and related command flows.
 *
 * @return void
 */
function ln_security_bootstrap() {
	LN_Identity_Migrate::init();
	LN_Identity_Migrate::maybe_run();
	LN_Welcome::init();
	LN_Admin_UI::init();
	LN_Setup_Wizard::init();
	LN_Security_Presets::init();
	LN_Slug_Redirect::init();
	LN_Safe_Mode::init();
	LN_Admin_Monitor::init();
	LN_Request_Controls::init();
	LN_File_Manager_Guard::init();
	LN_Scheduler::init();
	LN_Virtual_Patch::init();
	LN_CVE_Patch_Pack::init();
	LN_Login_Anomaly::init();
	LN_Content_Guard::init();
	LN_Self_Harden::init();
	ln_security_register_legacy_aliases();
}

add_action('plugins_loaded', 'ln_security_bootstrap', 20);
