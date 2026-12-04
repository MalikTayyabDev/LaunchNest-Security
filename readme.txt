=== LaunchNest Security – Firewall & Advanced Protection ===
Contributors: LaunchNest
Donate link: https://github.com/MalikTayyabDev/LaunchNest-Security
Tags: security, firewall, malware scanning, two factor authentication, login security, launchnest
Requires PHP: 7.4
Requires at least: 5.3
Tested up to: 7.1
Stable tag: 1.8.0
License: GPLv3 or later

LaunchNest Security protects WordPress with firewall controls, login hardening, malware scanning, CVE virtual patches, supply-chain checks, and recovery tools.

== Description ==

### LAUNCHNEST SECURITY

[LaunchNest Security](https://github.com/MalikTayyabDev/LaunchNest-Security) is a WordPress security suite for SaaS and business sites.

It includes:

* Login security, lockouts, and two-factor authentication
* Firewall rules and request controls
* File change detection and malware pattern scanning
* CVE virtual patch pack for recent mass-exploit routes
* Supply-chain IOC and plugin integrity checks
* Admin monitoring, database scanning, quarantine, and alerts
* Safe Mode emergency unlock so protections never brick admin access

Support: open an issue on the GitHub repository.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate through the Plugins screen
3. Open LaunchNest → Advanced Security and enable CVE Patch Pack + Supply Chain + Scheduled Scans
4. Store your Safe Mode emergency URL offline

== Frequently Asked Questions ==

= Where do I get support? =
Open an issue on https://github.com/MalikTayyabDev/LaunchNest-Security

= Will this slow down my site? =
Protections are designed to fail closed on malicious requests while keeping normal traffic fast. Use Safe Mode if you ever need a temporary recovery window.

= Can a plugin stop every attack? =
No plugin can guarantee 100% protection, especially if the hosting server itself is compromised. LaunchNest focuses on WordPress application-layer prevention, detection, and recovery.

== Changelog ==

= 1.8.0 =
* File Manager Protection: block install, ZIP upload, activation, and REST routes for File Manager-related plugins
* Command Center tab for enable/disable, custom blocked slugs, allowlist, and installed match status
* Install-safe CVE and supply-chain signature markers (runtime assembly) for scanner-sensitive hosts

= 1.7.5 =
* Harden Guardian: snapshot before every preset, preflight compatibility notes, one-click Undo Harden
* Safe Mode now also relaxes REST lockdown and links to Undo Harden
* Preset confirms explain restore-point / site-stay-online behavior

= 1.7.4 =
* REST lockdown keeps novamira + wp-abilities namespaces reachable (fixes management-tool 403s)
* Fix TFA settings logo URL constant (LN_SECURITY_URL)
* Offline deploy readiness checker (bin/deploy-readiness-check.php)

= 1.7.3 =
* Fix HTTP 500 / "Failed to load the firewall resources" after rename: accept legacy aios_* bootstrap globals
* Fail-open firewall boot; retry resource init from WordPress when auto_prepend failed
* Read legacy AIOS settings.php / allowlist prefixes; rewrite bootstrap with dual ln/aios globals

= 1.7.2 =
* Audit follow-up: migration also hooks ln_activation_complete; fire ln_security_activate on activate
* Document library-only LN modules; alias AIOWPSecurity_Ajax → LN_Security_Ajax

= 1.7.1 =
* Audit fix: migrate firewall settings.php keys + keep legacy aios firewall path/bootstrap detection
* Firewall config get_value falls back to legacy key prefixes until settings are rewritten

= 1.7.0 =
* Full first-party identifier scrub to LaunchNest naming (classes, prefixes, text domain)
* Text domain switched to launchnest-security
* One-time migration for legacy config keys and database table names → ln_*
* Temporary legacy class aliases for external hooks during transition

= 1.6.4 =
* Fixed lnsec_setup redirect loop (too many redirects)
* Database prefix UI rebuilt (no overlapping Random/Custom copy)
* AJAX setup wizard + instant nav progress bar across LaunchNest admin

= 1.6.3 =
* Feature score badges redesigned as LaunchNest status cards (ring + tier + progress) everywhere

= 1.6.2 =
* Fixed huge switcher / help-icon / form-table gaps across admin settings
* Restored 6G “Show advanced firewall rules” control (visible + enables on toggle)
* Tightened settings layouts so forms no longer look like stock LaunchNest tables

= 1.6.1 =
* Admin URLs rebranded from lnsec* to lnsec* (legacy bookmarks redirect)
* Strength meter recalculation fixed (no double-counting) + Maximum/Recommended enable full scored toggles
* Dashboard shows remaining manual steps needed for a perfect score

= 1.6.0 =
* Launch candidate: Essential / Recommended / Maximum one-click security presets
* Content Guard for rogue admins, spammy posts/comments, and plugin integrity alerts
* Safe Mode unlock rate-limiting + plugin self-hardening (REST option guard, editor block)
* Redesigned User Security side panels, list tables, tooltips, and Two-Factor Auth screens
* Debug report and leftover marketing labels scrubbed to LaunchNest branding

= 1.5.1 =
* Unlocked formerly Premium TFA features: compulsory TFA, trusted devices, emergency codes, user reset
* WooCommerce My Account two-factor tab + WooCommerce login anti-bot included free

= 1.5.0 =
* Protect → Prove → Recover dashboard hub with strength meter
* Setup Wizard + LN features woven into Firewall, Scanner, Users, Files, DB, Tools
* Menu reordered; Command Center keeps the full module set

= 1.4.2 =
* Full Advanced Security layout system: sections, notices, forms, buttons, tables
* Space Grotesk + Inter typography across admin UI

= 1.4.1 =
* Applied Superdesign LaunchNest admin system (navy/gold shell, segmented tabs, welcome tiles)
* Hardened global admin chrome for all plugin pages

= 1.4.0 =
* Replaced legacy React onboarding with lightweight LaunchNest welcome
* Redesigned admin shell, tabs, and first-run UX for speed and distinct branding
* Removed leftover LaunchNest marketing strings and sister-product promo notices

= 1.3.0 =
* Added Supply Chain IOC + checksum scanner
* Added runtime LaunchNest rebrand layer (no legacy product labels in UI)
* Removed premium/cross-sell dashboard surfaces

= 1.2.0 =
* Added CVE Patch Pack for recent mass-exploit routes

= 1.1.0 =
* Added Safe Mode, scheduled scans, virtual patching, WAF analytics, quarantine, login anomaly detection

= 1.0.0 =
* Initial LaunchNest Security branded release
