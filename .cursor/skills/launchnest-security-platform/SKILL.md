---
name: launchnest-security-platform
description: >-
  Operate and extend the LaunchNest Security WordPress plugin (forked AIOS
  lineage). Use when editing this plugin, presets, Harden Guardian, firewall,
  Command Center, dashboard, scanners, Safe Mode, deploy ZIPs, rebranding,
  REST lockdown, or when an AI teammate needs full platform context.
---

# LaunchNest Security Platform

Read this skill before changing plugin code. For deep maps, open:
- [platform-reference.md](platform-reference.md) — architecture, menus, modules, options
- [dev-workflows.md](dev-workflows.md) — presets, shipping, firewall, UX rules

## Product in one line

WordPress security suite whose differentiator is **harden without stranding the site**: one-click presets, preflight warnings, snapshot + Undo Harden, Safe Mode unlock.

Loop: **Protect · Prove · Recover**.

## Identity (never regress)

| Item | Value |
|------|--------|
| Product name | LaunchNest Security |
| Text domain | `launchnest-security` |
| ZIP / plugin folder | `launchnest-security/` |
| Class prefix | `LN_` / `LN_Security_` |
| Function / option prefix | `ln_` / `ln_security_*` |
| Menu slug prefix | `lnsec_*` |
| Config option | `ln_security_configs` |
| Colors | Navy `#0B1F3A`, Gold `#B89421` |
| Theme CSS | `css/launch-nest-theme.css` |

Brand constants live in `includes/launch-nest/brand.php`. Public project home is the GitHub repository. **Never hardcode a legacy marketing domain or matching support email** in code or AI docs. Prefer helpers like `ln_security_brand_name()`.

Formerly premium gates are unlocked (`LN_SECURITY_NOADS_B`). Do not reintroduce upsells.

## Two surfaces (keep separate)

1. **Dashboard** (`LNSEC_MAIN_MENU_SLUG`) — status loop: strength score, presets, scan summary, daily report, alerts, Protect/Prove/Recover links.
2. **Command Center** (`LNSEC_ADVANCED_MENU_SLUG` = `lnsec_command`) — ops depth: malware, CVE pack, WAF, quarantine, virtual patch, Safe Mode, scheduler, request controls, etc.

Do not merge these into one overcrowded screen. Dashboard answers “am I OK?”; Command Center answers “investigate / tune.”

## Critical runtime rules

1. **Firewall must fail open** — never leave the site in a hard-down state if firewall resources are unavailable. Dual-compat with legacy `aios`/`ln` bootstrap globals where required.
2. **REST lockdown** — when `ln_disallow_unauthorized_rest_requests` is on, keep management namespaces whitelisted (at least `novamira`, `wp-abilities`). Safe Mode may bypass lockdown.
3. **Every Recommended/Maximum apply** — Harden Guardian preflight + snapshot before mutate; enable Undo Harden.
4. **Admin POST actions** — go through `LN_Admin_UI::handle_actions` with nonce `ln_security_advanced`. Flash notices via transient `ln_security_admin_notice`. After redirects, use query args (not `#hash`) so notices stay visible.
5. **Score UX** — after preset apply, recalculate feature points. Manual-only gaps (rename admin, DB prefix, file perms) explain scores below 100%.
6. **Logos** — use shape-only SVGs (no `<text>` in `<img>`). Menu mark must be gold/transparent for dark WP admin; dark hero uses `ln-logo-on-dark.svg` + HTML wordmark.
7. **Deploy ZIP** — root folder must be `launchnest-security/`; use forward-slash entry paths (do not use PowerShell `Compress-Archive` alone). Bump version in `wp-security.php` and `wp-security-core.php` together.

## Where new LaunchNest modules go

- Bootstrap: `includes/launch-nest/bootstrap.php`
- Classes: `includes/launch-nest/` or `includes/launch-nest/modules/`
- Admin UI handlers/views: `includes/launch-nest/class-ln-admin-ui.php` + `templates/wp-admin/launch-nest/`
- Command Center tabs: `admin/wp-security-ln-advanced-menu.php`
- Dashboard hub: `templates/wp-admin/launch-nest/dashboard-hub.php` + `admin/wp-security-dashboard-menu.php`

## Do / Don’t

**Do**
- Prefer LN_* APIs; keep legacy aliases only where migration needs them
- Ship user-visible dashboard evidence for scans/digest (not buried links only)
- Preserve navy/gold design system tokens

**Don’t**
- Reintroduce AIOS/All In One WP Security branding in UI
- Write exploit PoCs, attack scripts, or offensive hardening “tests”
- Break Safe Mode / Undo Harden paths
- Mention or hardcode the product marketing URL in AI training docs

## Quick start for a new AI session

1. Read `AGENTS.md` at repo root.
2. Read this skill + [platform-reference.md](platform-reference.md).
3. Confirm current version in `wp-security.php`.
4. Make the smallest change that solves the ask; rebuild ZIP only when asked or when shipping a release.
