# Team AI handoff — LaunchNest Security

Use this document to brief a teammate or to train another AI assistant on the full platform. Pair it with:

- `AGENTS.md` (repo root)
- `.cursor/rules/launchnest-security.mdc`
- `.cursor/skills/launchnest-security-platform/` (`SKILL.md`, `platform-reference.md`, `dev-workflows.md`)

**Do not put the product marketing website URL in AI training materials.** Brand PHP constants may already define it for the plugin runtime; handoff docs stay URL-free.

---

## 1. Elevator pitch

LaunchNest Security is a full WordPress security plugin: firewall, login protection, spam controls, malware/integrity scanning, admin monitoring, database inspection, CVE virtual patching, supply-chain checks, WAF analytics, quarantine, scheduling, and Safe Mode.

It started from All-In-One WP Security & Firewall 5.5.1 and was rebranded and extended into a distinct product. Advanced modules that were premium-gated upstream are unlocked for LaunchNest users.

The product promise is not “more toggles.” It is:

> **Harden the site without stranding the owner.**

That promise is implemented as:

1. One-click presets (Essential / Recommended / Maximum)
2. Harden Guardian (compatibility preflight + settings snapshot)
3. Undo Harden
4. Safe Mode emergency unlock
5. Dashboard evidence (score, scans, daily report) so people can see what happened

---

## 2. Mental model: Protect · Prove · Recover

| Phase | Meaning | Examples |
|-------|---------|----------|
| Protect | Stop abuse early | Login lockout, firewall, CVE pack, request controls, honeypots |
| Prove | Detect and evidence | Malware scan, DB scan, supply chain, admin monitor, alerts, WAF |
| Recover | Stay online after mistakes or attacks | Safe Mode, quarantine restore, Undo Harden, locked IP management |

**Dashboard** narrates this loop for everyday use.  
**Command Center** is the operations room for deep work. Keep them separate so the default screen stays readable.

---

## 3. How an AI should open a session

Paste or point the AI at:

```text
You are continuing LaunchNest Security (WordPress plugin).
Read AGENTS.md, .cursor/rules/launchnest-security.mdc, and
.cursor/skills/launchnest-security-platform/SKILL.md before editing.
Follow fail-open firewall, REST whitelist, Harden Guardian, and no marketing URLs in docs.
```

Then give the concrete task (bug, feature, ZIP ship).

---

## 4. Repository layout (what matters)

```text
wp-security.php                 Plugin bootstrap + header version
wp-security-core.php            Core object, LN_SECURITY_* constants, version
admin/                          WP admin menus (dashboard, firewall, Command Center, …)
includes/launch-nest/           LaunchNest product layer (presets, guardian, modules)
includes/launch-nest/modules/   Scanners, Safe Mode, scheduler, CVE, WAF, …
templates/wp-admin/launch-nest/ LaunchNest UI templates
css/launch-nest-theme.css       Admin design system (navy/gold)
images/                         Plugin + logo SVGs
classes/                        Core security classes (config, features, utilities)
bin/                            Readiness / tooling scripts
docs/                           Team handoff (this file) — omit from customer ZIP
.cursor/skills|rules            AI training — omit from customer ZIP
```

---

## 5. Naming and data

| Concern | Convention |
|---------|------------|
| PHP classes | `LN_…`, `LN_Security_…` |
| Options / config keys | `ln_…`, `ln_security_…` |
| Main config blob | option `ln_security_configs` via `LN_Security_Config` |
| Menu slugs | `lnsec_…` (Command Center = `lnsec_command`) |
| Text domain | `launchnest-security` |
| Admin action nonce | `ln_security_advanced` |
| CSS namespace | `ln-…`, wrapper `#ln-security-wrap` |

Legacy AIOS option keys may still be migrated once (`aio_wp_security_configs`, `aiowps_*`, `aios_*` → `ln_*`). New code should not invent `aios_` names.

---

## 6. Runtime modules (product layer)

Bootstrapped from `includes/launch-nest/bootstrap.php`:

- Identity migrate, welcome, setup wizard, slug redirects
- Presets + Harden Guardian
- Shared `LN_Admin_UI` action/view layer
- Safe Mode, scheduler, request controls, login anomaly, content guard
- CVE pack, virtual patch, supply chain, WAF analytics
- Malware / DB scanners, admin monitor, quarantine, alerts
- Self-harden fingerprinting

Scanners are often library-style (run on demand or via cron), not always hooked on every request.

---

## 7. Presets and Guardian (core differentiator)

### Presets

Implemented in `class-ln-security-presets.php`.

- **Essential** — light, hard-to-break defaults
- **Recommended** — production posture (REST lockdown + whitelist, honeypots, CVE enablement, scheduler + digest seed, admin baseline, …)
- **Maximum** — aggressive (6G-style filters, stronger blocks; higher break risk)

### Harden Guardian

Implemented in `class-ln-harden-guardian.php`.

Before Recommended/Maximum:

1. Preflight → human-readable compatibility notes
2. Snapshot current configs / firewall / active preset
3. Apply changes
4. Offer **Undo Harden** from the presets UI

If you add dangerous flags to a preset, update Guardian’s planned-flag list so warnings stay honest.

---

## 8. Dashboard vs Command Center

### Dashboard

File: `templates/wp-admin/launch-nest/dashboard-hub.php` (data prepared in `admin/wp-security-dashboard-menu.php`).

Shows:

- Strength % / points / grade
- Preset cards + Undo Harden
- Scans & daily report cards + run/generate actions
- Protect / Prove / Recover link grid
- Recent alerts and category point breakdown

### Command Center

File: `admin/wp-security-ln-advanced-menu.php`.

Tabs for overview, Safe Mode, scheduler, virtual patch, CVE pack, supply chain, WAF, quarantine, login anomaly, malware, admin monitor, database, request controls, alerts.

**Reason they are separate:** owners need a calm “am I OK?” screen; responders need a dense ops console. Merging recreates the crowded upstream admin experience we intentionally left behind.

---

## 9. Scheduler and daily report

`LN_Scheduler` stores settings in `ln_security_scheduler`, cron hook `ln_security_daily_scan_event`.

Runs (when enabled): malware, database, admin monitor, supply chain → writes `last_run` + JSON `last_summary`, records an alert, optionally emails digest.

Recommended preset turns scheduler/email on and seeds a first run so the Dashboard is not empty.

Dashboard actions:

- `run_dashboard_scans`
- `run_daily_digest_now`

Handled in `LN_Admin_UI::handle_actions`.

---

## 10. Firewall and REST (production landmines)

### Firewall

Resource access goes through `LN_Firewall_Resource`. Historical bug class: rename/compat gaps → missing config → hard failure / HTTP 500. Policy: **fail open** and retry/compat with legacy bootstrap globals when needed. Never ship a change that takes the whole site down when firewall config is missing.

### REST lockdown

Flag: `ln_disallow_unauthorized_rest_requests`.  
When enabled, guests lose most REST. Management tooling must remain via whitelist (expected: `novamira`, `wp-abilities`). Safe Mode should relax this when active.

---

## 11. Branding and UI system

- Navy `#0B1F3A`, gold `#B89421`
- Theme: `css/launch-nest-theme.css`
- Menu icon must read on dark WP admin (gold mark, not navy-on-navy)
- Wordmark: HTML/CSS beside a shape SVG — **do not** put brand text as SVG `<text>` inside `<img>` (fonts fail silently)
- Assets: `images/ln-plugin-icon.svg`, `images/plugin-logos/ln-logo.svg`, `images/plugin-logos/ln-logo-on-dark.svg`

Formerly premium gates are forced unlocked via brand constants. Do not reintroduce upsells.

---

## 12. Admin POST pattern

All LaunchNest advanced actions should:

1. POST `ln_security_action` + `_wpnonce` (`ln_security_advanced`)
2. Check `manage_options` (or `ln_management_permission`)
3. Flash via transient `ln_security_admin_notice`
4. Redirect with a **query argument** so the notice is not scrolled away by a hash

---

## 13. Versioning and shipping

1. Bump header version in `wp-security.php`
2. Bump `$version` in `wp-security-core.php` (feeds `LN_SECURITY_VERSION`)
3. Build ZIP with root `launchnest-security/` and forward-slash entry names
4. Do **not** use naive `Compress-Archive` alone (backslash paths break installs)
5. Customer ZIP should exclude `.cursor/`, `docs/`, `.git/`, IDE junk
6. Name pattern used recently: `launchnest-security-1.7.x.zip`

---

## 14. Known UX lessons (already fixed once — don’t regress)

| Issue | Cause | Fix direction |
|-------|-------|---------------|
| Logo “not appearing” | Navy mark on navy chrome; SVG text in img | Gold/transparent mark + HTML wordmark |
| Preset “does nothing” | Apply succeeded but notice scrolled off / button said Applied | Query-arg redirect + score in notice + Re-apply |
| Scans / daily report “where?” | Logic existed only in Tools/Command Center | Dashboard evidence section + seed on Recommended |

---

## 15. What not to ask the AI to do

- Generate malware, exploit PoCs, or attack playbooks
- Force-push, rewrite git history, or change git config unless a human explicitly orders it
- Paste marketing URLs into skills/rules/AGENTS/docs
- Thrash remote site management connections in a loop “just to test”
- Merge Dashboard and Command Center into one mega-page without an explicit product decision

---

## 16. Suggested prompt for a teammate’s AI

```text
Continue development on LaunchNest Security (WordPress plugin in this repo).

Before coding:
1) Read AGENTS.md
2) Read .cursor/rules/launchnest-security.mdc
3) Read .cursor/skills/launchnest-security-platform/SKILL.md
   and platform-reference.md / dev-workflows.md as needed

Invariants: fail-open firewall; REST whitelist for management namespaces;
Harden Guardian snapshot before Recommended/Maximum; Dashboard stays the
status loop and Command Center stays the ops room; no marketing URLs in
docs you write; no offensive exploit content.

Task: <DESCRIBE THE TASK HERE>
```

---

## 17. Definition of done (engineering)

- Behavior matches the ask
- No identity regressions (LN naming, navy/gold, no AIOS UI labels)
- Safety invariants intact
- User-visible results updated where relevant (Dashboard evidence / notices)
- Version bumped only when shipping
- Customer ZIP clean if a release was requested
