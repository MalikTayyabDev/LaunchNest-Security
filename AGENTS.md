# AGENTS.md — LaunchNest Security

Instructions for any AI agent continuing work in this repository.

## First actions every session

1. Open and follow the project skill:
   - `.cursor/skills/launchnest-security-platform/SKILL.md`
   - Then `platform-reference.md` and `dev-workflows.md` in that folder as needed.
2. Read `.cursor/rules/launchnest-security.mdc` (always-on constraints).
3. Check version in `wp-security.php` before shipping changes.

## What this product is

LaunchNest Security is a WordPress security plugin (AIOS 5.5.1 lineage, fully rebranded).

Differentiator: **harden without stranding the site** — presets, Harden Guardian (preflight + snapshot + Undo), Safe Mode.

User loop: **Protect · Prove · Recover**.

- **Dashboard** = status (score, presets, scan/digest evidence).
- **Command Center** = deep ops (malware, CVE, WAF, quarantine, Safe Mode, …). Keep them separate.

## Hard constraints

- Do **not** mention or hardcode the product marketing site URL in docs, skills, rules, comments you add for AI training, or commit messages. Brand constants may already exist in PHP; do not spread them into handoff docs.
- Do **not** reintroduce All-In-One / AIOS branding in user-visible UI.
- Do **not** write exploits, attack PoCs, or offensive “test” payloads.
- Firewall path must **fail open** if resources are unavailable.
- REST lockdown must keep management namespaces whitelisted (`novamira`, `wp-abilities` at minimum).
- Recommended/Maximum preset apply must snapshot first (Harden Guardian).
- Deploy ZIP root folder must be `launchnest-security/` with forward-slash paths.
- Customer deploy ZIPs should omit `.cursor/` and `docs/` (those are for teammates/AI).

## Code map (short)

| Need | Start here |
|------|------------|
| Brand / unlock flags | `includes/launch-nest/brand.php` |
| Module boot | `includes/launch-nest/bootstrap.php` |
| Presets | `includes/launch-nest/class-ln-security-presets.php` |
| Undo / preflight | `includes/launch-nest/class-ln-harden-guardian.php` |
| Admin POST + views | `includes/launch-nest/class-ln-admin-ui.php` |
| Dashboard UI | `templates/wp-admin/launch-nest/dashboard-hub.php` |
| Command Center tabs | `admin/wp-security-ln-advanced-menu.php` |
| Theme | `css/launch-nest-theme.css` |
| Version | `wp-security.php` + `wp-security-core.php` |

Prefixes: classes `LN_*`, options `ln_*` / `ln_security_*`, menus `lnsec_*`, text domain `launchnest-security`.

## Working style

- Smallest change that solves the request.
- Match existing patterns; no drive-by refactors.
- After UX bugs: make results visible on Dashboard, not only via buried links.
- Prefer local verification; do not thrash remote site tooling unless the human asks.
- When asked to ship: bump version pair, rebuild ZIP, report path + version.

## Human handoff doc

Longer teammate guide (same rules, more narrative): `docs/TEAM-AI-HANDOFF.md`.
