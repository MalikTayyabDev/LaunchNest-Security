# Platform reference

Full map of LaunchNest Security for AI / teammate onboarding. No marketing URLs.

## Origin and posture

- Codebase lineage: All-In-One WP Security & Firewall 5.5.1, fully rebranded and extended.
- Goal: look and behave as a distinct product (not a thin AIOS skin).
- Free unlock of advanced modules that were premium-gated in the upstream lineage.
- Competitive stance vs AIOS / Wordfence / Sucuri: **harden without locking the owner out** (Guardian + Safe Mode + Undo).

## Bootstrap chain

1. `wp-security.php` — plugin header, WP/PHP gates, loads core.
2. `wp-security-core.php` — defines `LN_SECURITY_*` constants, main `$ln_security` object, version.
3. `includes/launch-nest/bootstrap.php` — loads brand, migrate, aliases, welcome, admin UI, presets, Harden Guardian, modules; hooks `ln_security_bootstrap` on `plugins_loaded` priority 20.
4. `admin/wp-security-admin-init.php` — registers WP admin menus/icons/assets.

Legacy dual globals may still appear for firewall compatibility (`aios` / `ln`). Prefer `LN_*` when adding new code; do not delete dual-compat without a migration plan.

## Naming map

| Domain | Convention | Examples |
|--------|------------|----------|
| PHP classes | `LN_*` / `LN_Security_*` | `LN_Malware_Scanner`, `LN_Security_Config` |
| Options | `ln_security_*` / `ln_*` keys inside configs | `ln_security_configs`, `ln_enable_login_lockdown` |
| Menu slugs | `lnsec_*` | `lnsec`, `lnsec_command`, `lnsec_setup`, `lnsec_tools` |
| Nonce for advanced actions | `ln_security_advanced` | preset apply, scans, Safe Mode |
| Text domain | `launchnest-security` | all `__()` calls |
| CSS / UI | `ln-*` BEM-ish | `#ln-security-wrap`, `.ln-dash-hero` |
| Cron | `ln_security_daily_scan_event` | `LN_Scheduler::CRON_HOOK` |

Legacy option `aio_wp_security_configs` may still be read once during identity migrate and mapped `aiowps_*` / `aios_*` → `ln_*`.

## Admin IA

### Dashboard (main menu)

- Strength meter (feature grade points / achievable).
- Welcome hero (dismissible).
- Security presets: Essential / Recommended / Maximum + Undo Harden.
- Scans & daily report cards (malware, DB, supply chain, digest).
- Protect / Prove / Recover link columns.
- Recent alerts + score breakdown.
- Template: `templates/wp-admin/launch-nest/dashboard-hub.php`.

### Command Center

Deep tabs (see `admin/wp-security-ln-advanced-menu.php`):

| Tab slug | Purpose |
|----------|---------|
| `overview` | Ops snapshot |
| `safe-mode` | Emergency unlock |
| `scheduler` | Daily scan + email digest |
| `virtual-patch` | Virtual patch toggles |
| `cve-pack` | CVE rule pack + hits |
| `supply-chain` | Plugin/theme IOC / checksum style scan |
| `waf` | WAF analytics / events |
| `quarantine` | Quarantine / restore |
| `login-anomaly` | Login anomaly settings/events |
| `malware` | Malware & integrity scan UI |
| `admin-monitor` | Admin user baseline |
| `database` | DB content scan |
| `request-controls` | Request rate / abuse controls |
| `alerts` | Security alert log |

Why separated from Dashboard: status loop vs investigation/tuning surface. Keep both.

### Other menus

Upstream-derived menus remain (firewall, user security, filesystem, filescan, DB security, brute force, tools, setup wizard). LaunchNest tabs often appear inside those menus as well as in Command Center. Prefer Command Center + Dashboard for new LN-only UX; reuse existing menus when the feature is clearly “classic” firewall/user/FS.

## Module inventory

Loaded from `includes/launch-nest/`:

| Class | Role |
|-------|------|
| `LN_Security_Presets` | Essential / Recommended / Maximum apply |
| `LN_Harden_Guardian` | Preflight, snapshot, Undo Harden |
| `LN_Admin_UI` | Shared POST handlers + view router |
| `LN_Welcome` | First-run hero |
| `LN_Setup_Wizard` | Guided setup |
| `LN_Identity_Migrate` | Legacy → LN option/key migration |
| `LN_Slug_Redirect` | Old admin slug redirects |
| `LN_TFA_Unlock` | TFA unlock helpers |
| `LN_WP_Paths` | Path helpers |
| `LN_Security_Alerts` | Evidence-backed alert store |
| `LN_Malware_Scanner` | File pattern + core integrity sample |
| `LN_Database_Scanner` | Suspicious content in posts/options |
| `LN_Admin_Monitor` | Admin account baseline compare |
| `LN_Request_Controls` | Request hardening settings |
| `LN_Safe_Mode` | Soften protections + unlock URL |
| `LN_Scheduler` | Daily suite + email digest |
| `LN_Virtual_Patch` | Virtual patch catalogue |
| `LN_CVE_Patch_Pack` | CVE rules enable/hits |
| `LN_Supply_Chain` | Extension integrity / IOC scan |
| `LN_WAF_Analytics` | Event stats |
| `LN_Quarantine` | Isolate / restore files |
| `LN_Login_Anomaly` | Anomalous login detection |
| `LN_Content_Guard` | Content/front hardening presets |
| `LN_Self_Harden` | Self fingerprint / version hygiene |

Library-only scanners (no always-on hooks) are invoked by scheduler / admin actions.

## Config and scoring

- Primary store: `LN_Security_Config` → option `ln_security_configs`.
- Firewall resource config via `LN_Firewall_Resource::request(...)` — treat unavailable as fail-open.
- Strength score: `LN_Security_Feature_Item_Manager` recalculates points from feature items.
- Presets flip many `ln_*` flags then `save_config()`, optionally rewrite `.htaccess`, then recalculate points.

### Preset intent

| Preset | Intent |
|--------|--------|
| Essential | Light safe defaults (lockdown, spam, basic firewall) |
| Recommended | Production default: enumeration block, honeypots, REST lockdown + whitelist, CVE pack, scheduler+digest, content guard recommended, admin baseline |
| Maximum | Aggressive: 6G, XML-RPC pingback firewall, feeds off, virtual patch, Safe Mode armed, content guard maximum |

Recommended/Maximum **must** snapshot via Harden Guardian first.

## REST / integrations

When guest REST is locked down, whitelist management namespaces so site ops tooling still works. Current expected whitelist includes `novamira` and `wp-abilities`. Safe Mode should relax lockdown when active.

## Assets / branding UI

| Asset | Use |
|-------|-----|
| `images/ln-plugin-icon.svg` | WP admin menu icon (gold, transparent) |
| `images/plugin-logos/ln-logo.svg` | Generic mark (navy plate + gold) |
| `images/plugin-logos/ln-logo-on-dark.svg` | Shell / welcome on navy |
| `css/launch-nest-theme.css` | Full admin design system |

Never rely on SVG `<text>` inside `<img>` for the wordmark — use HTML/CSS wordmark beside the mark.

## Templates

- LaunchNest screens: `templates/wp-admin/launch-nest/`
- Presets partial: `templates/wp-admin/launch-nest/partials/security-presets.php`
- Classic templates remain under `templates/wp-admin/...` for upstream menus

## Versioning

Bump **both**:

- Plugin header `Version:` in `wp-security.php`
- `$this->version` in `wp-security-core.php` (defines `LN_SECURITY_VERSION`)

Current shipping pattern: `1.7.x` ZIP named `launchnest-security-1.7.x.zip` with internal folder `launchnest-security/`.

## Testing posture

- Prefer local lint / static checks and deploy ZIP install on a staging WP.
- Avoid looping remote site management tools unless the human explicitly asks.
- Never generate offensive exploit steps against any host (including “lab” framing).
