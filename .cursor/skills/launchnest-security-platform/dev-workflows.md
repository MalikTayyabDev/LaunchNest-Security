# Dev workflows

Concrete procedures for LaunchNest Security. No marketing URLs.

## A. Apply / extend a security preset

1. Edit `includes/launch-nest/class-ln-security-presets.php`.
2. Keep Essential minimal; put production defaults in Recommended; aggressive-only in Maximum.
3. For Recommended/Maximum changes that can break sites, update `LN_Harden_Guardian::planned_flags_for_preset()` so preflight warnings stay accurate.
4. After `set_cfg` / `set_fw` mutations: `$configs->save_config()`, htaccess rewrite if needed, feature point recalculation, `update_option(LN_Security_Presets::OPTION_ACTIVE, ...)`.
5. Surface success via `LN_Admin_UI` notice + redirect query arg (e.g. `ln_preset_applied=`), **not** `#fragment` alone.
6. Dashboard preset buttons: active state uses “Re-apply …”, not a dead “Applied” label.

## B. Add a dashboard evidence card

1. Persist last result in an option (pattern: `LN_*::OPTION_LAST_SCAN` + `get_last_scan()`).
2. Load data in `admin/wp-security-dashboard-menu.php` before including the hub template.
3. Render in `templates/wp-admin/launch-nest/dashboard-hub.php` inside `#ln-scans-report` (or adjacent).
4. Wire a POST action in `LN_Admin_UI::handle_actions` if users must run it from Dashboard.
5. Prefer showing empty “Not scanned yet” + CTA over hiding the section.

## C. Add a Command Center tab

1. Add render method on `LN_Admin_UI`.
2. Add template under `templates/wp-admin/launch-nest/`.
3. Register tab in `admin/wp-security-ln-advanced-menu.php` `setup_menu_tabs()`.
4. Reuse nonce `ln_security_advanced` and `ln_security_action` field names.

## D. Safe Mode / Undo Harden changes

- Safe Mode: `includes/launch-nest/modules/class-ln-safe-mode.php` — must remain reachable if lockdown/firewall misbehaves.
- Undo Harden: `LN_Harden_Guardian::undo()` restores snapped configs + active preset marker.
- Never ship a harden path without a restore path for Recommended/Maximum.

## E. Firewall / REST changes (high risk)

1. Assume production sites already have LN installed; changes must not HTTP 500 the front end.
2. If resources unavailable → fail open (allow traffic / skip rule), log/alert instead of fatal.
3. REST lockdown: keep namespace whitelist; document any new required namespace in code comments near the whitelist setter.
4. After firewall flag flips, prefer existing htaccess writers (`LN_Security_Utility_Htaccess`) over ad-hoc writes.

## F. Brand / logo

1. Menu icon: gold mark, transparent background (`images/ln-plugin-icon.svg`).
2. Navy chrome: `images/plugin-logos/ln-logo-on-dark.svg` + HTML wordmark.
3. Do not use CSS `filter: invert()` as the primary way to “fix” a dark logo on navy.
4. Brand copy helpers: `ln_security_brand_name()`, `ln_security_brand_short()`.

## G. Ship a release ZIP

1. Bump `wp-security.php` header Version and `wp-security-core.php` `$version`.
2. Build archive with root entries `launchnest-security/...` using forward slashes.
3. Prefer .NET `System.IO.Compression.ZipFile` (or equivalent) over `Compress-Archive` (backslash entries break WP installs).
4. Exclude `.git`, `node_modules`, `.cursor` optional (skills/rules can be excluded from customer ZIP if product ZIP should stay lean — **customer deploy ZIP should exclude `.cursor/` and `docs/` AI handoff**; keep them in the repo for teammates).
5. Sanity-check ZIP contains `launchnest-security/wp-security.php` and version string matches.

### Customer ZIP exclude list (recommended)

- `.cursor/`
- `docs/` (team AI handoff)
- `.git/`
- `agent-transcripts/`, IDE junk
- `.superdesign/` unless design assets are required at runtime (they are not)

## H. Admin action checklist

```
- [ ] Nonce: ln_security_advanced
- [ ] Capability: manage_options (or ln_management_permission filter)
- [ ] Flash: set_transient ln_security_admin_notice
- [ ] Redirect: admin.php?page=…&query_arg=1 (no sole hash)
- [ ] Escape all template output
```

## I. What “done” looks like for UX bugs

| Symptom | Expected fix |
|---------|----------------|
| Logo missing/wrong | Shape SVG + correct light/dark asset; no text-in-SVG |
| Preset “does nothing” | Apply works + visible notice + score refresh + Re-apply label |
| Scans/report “missing” | Dashboard cards + run/generate actions + scheduler seed on Recommended |
| Site HTTP 500 after harden | Fail-open firewall + Safe Mode + Undo Harden |

## J. AI teammate session protocol

1. Load `AGENTS.md` + this skill pack.
2. State current version before editing.
3. Prefer smallest diff; match existing LN patterns.
4. Do not invent Novamira/live-server loops unless asked.
5. Do not put marketing URLs into new documentation.
6. When shipping, say ZIP path + version only.
