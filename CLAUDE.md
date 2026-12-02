# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Repository Status

As of 2026-12-02, **Phase 0 (local environment) is done, most of Phase 1 (the `6ft8-core` plugin foundation) is
done, and Phase 2 (theme/templates) covers the homepage plus the single-service/single-project templates.** Lead
capture (Phase 3), the admin leads UI (Phase 4), and content population (Phase 5) have not started — several
classes exist with real structure but stub method bodies (see Planned Architecture below for exactly which). The
authoritative product/design source is [`construction_website_spec.md`](construction_website_spec.md). All further
implementation follows the structure and phased plan (§22–§24) laid out there.

**Phase 0 — Local environment ✅:**
- `docker-compose.yml`: MySQL 8.0 (utf8mb4) + WordPress on PHP 8.2/Apache. `wp-content/themes` and
  `wp-content/plugins` are bind-mounted from this repo; WordPress core itself lives only in the `wp_core` Docker
  volume and is never checked in.
- `composer.json` / `phpcs.xml.dist`: PHPCS + WPCS, scoped to `wp-content/plugins/6ft8-core` and
  `wp-content/themes/6ft8-theme`. Runs clean across all 28 PHP files as of the last check.
- `.env.example`, `.gitignore`, `.editorconfig`, `README.md`.

**Phase 1 — `6ft8-core` plugin foundation (mostly done):**
- `includes/class-post-types.php`, `class-taxonomies.php`: the 5 CPTs and 4 taxonomies from §14.1/§14.2, fully
  registered and verified (`wp post-type list` / `wp taxonomy list`).
- `includes/class-custom-fields.php`: §14.3 service/project meta fields via plain `register_post_meta()` + a basic
  classic meta box (not ACF — that plugin choice from §6.3 hasn't been made yet).
- `includes/class-leads-db.php`: all 5 custom tables (§14.4–§14.8) via `dbDelta()`, plus prepared-statement CRUD.
  Table creation and CRUD methods work; nothing calls `insert_lead()` yet (see Phase 3 below).
- `includes/class-activity-log.php`: writes to `wp_cc_event_log`. Works, but nothing calls it yet either.
- Sales role (`cc_sales`) + `edit_cc_leads` capability: created on plugin activation (§13.5).
- `includes/class-scheduler.php`: all 7 recurring background tasks (§18) are correctly scheduled (verified via
  `wp cron event list`), but every callback body is a no-op stub.
- **Still stubs** (registered/wired, but the method bodies return `501`/do nothing): `class-lead-handler.php`
  (`submit_lead`, `submit_application`), `class-lead-admin.php` (all admin REST callbacks + the Leads admin page),
  `class-notifications.php` (`send_staff_notification`, `send_client_confirmation`, `retry_failed_emails`),
  `class-settings.php` (settings page UI).

**Phase 2 — Theme (`6ft8-theme`), partial:**
- `theme.json`: charcoal/white/orange palette + typography tokens.
- 11 of the 12 §9.2 Home sections as block patterns (`patterns/*.php`), each registered under the `6ft8` pattern
  category. `faq-accordion.php` is built but not used on the homepage — reserved for reuse on service pages.
- `inc/dynamic-blocks.php`: 6 server-rendered blocks (`cc/service-cards`, `cc/project-cards`, `cc/testimonial`,
  `cc/latest-posts`, `cc/service-detail`, `cc/project-detail`) that pull live data from the CPTs — chosen over
  hand-authored `core/query` block markup, which is easy to get subtly wrong outside the block editor.
  `cc_find_service_type_term()` in this file implements a slug-matching convention for relating a `service` to
  projects/testimonials (see Non-Obvious Design Rules).
- `templates/front-page.html`, `single-service.html`, `single-project.html`: built and verified live in a browser
  (desktop + mobile) with seeded sample content.
- `templates/index.html`, `page.html`: minimal fallbacks only, not deeply styled.
- **Not built yet:** `archive-service.html`, `archive-project.html`, `single-post.html`, `404.html`; the project
  gallery has no lightbox/before-after slider (placeholder only); Google Maps embed is a placeholder pending an
  API key.

The **next implementation steps** are: **(1)** Phase 3 — implement `CC_Lead_Handler::submit_lead()` (validation,
honeypot/Turnstile, rate limiting, duplicate detection §11.4, lead routing §11.1, priority scoring §11.2) and wire
`CC_Notifications` to actually send mail; **(2)** Phase 4 — the Leads admin screen and REST endpoints.

## Workflow Tooling

Project follows a Research → Design → Plan → Implement workflow. The relevant paths:

- `.claude/agents/` — subagent definitions for each stage (`researcher.md`, `designer.md`, `planner.md`,
  `developer.md`).
- `.claude/commands/` — project-specific slash commands (`/research`, `/design`, `/plan`, `/implement`).

**These agent/command files still reference a different, unrelated project** (`PriceDropAlerts.ca` /
`docs/pricedropalerts_spec.md`, a Django app) — they were carried over as-is rather than adapted to 6ft8
Construction. Running `/research` or similar today will point at a spec file that doesn't exist in this repo.
Treat them as a workflow pattern to follow, not as accurate project-specific instructions, until someone rewrites
them for this project's actual stack and spec.

## Product (One-Paragraph Summary)

6ft8 Construction's website is a lead-generation and credibility site: visitors browse services and completed
projects, read testimonials, and submit a quote request or contact message. Leads are stored in MySQL, emailed to
staff, and managed from the WordPress dashboard. Staff can edit content, publish projects, and manage leads without
a developer. MVP excludes e-commerce, a client portal, online estimates, multi-language support, and CRM
integration (CSV export only) — see spec §4.

## Planned Architecture

**Stack:** WordPress (latest stable) + PHP 8.2+ + MySQL 8/MariaDB 10.6+ (utf8mb4) + a custom block theme + a custom
plugin for everything content-type- and lead-specific. No page builder (Elementor/Divi) — performance cost (§6.2).

**Repo layout** (per spec §8):

```
wp-content/
  plugins/
    6ft8-core/
      6ft8-core.php
      includes/            # CPTs, taxonomies, custom fields, leads DB, lead
                            # handler, lead admin, notifications, REST API,
                            # scheduler, activity log, settings
      templates/emails/     # staff-new-lead.php, client-confirmation.php
      uninstall.php
  themes/
    6ft8-theme/
      theme.json
      functions.php
      inc/dynamic-blocks.php   # not in the original §8 file list — added
                                # as the home for server-rendered blocks
      templates/            # front-page, single-service, single-project, ...
      parts/                # header, footer
      patterns/             # one file per reusable Home section
      assets/css|js/
```

**Core data flow** (the single happy path the MVP must support — §28):

```
Visitor finds site → views services/projects → submits quote request → lead stored + emailed → staff follows up from dashboard
```

**Background tasks** (§18.2) — the canonical hook names, scheduled via `CC_Scheduler`; keep these stable:
`cc_send_staff_notification`, `cc_send_client_confirmation`, `cc_retry_failed_emails`, `cc_remind_unactioned_leads`,
`cc_purge_spam_leads`, `cc_purge_expired_attachments`, `cc_anonymize_old_leads`, `cc_close_expired_job_postings`,
`cc_weekly_leads_summary`.

Task implementation status: **Scheduling/registration implemented** for all 9 hooks (custom `cc_fifteen_minutes`
cron interval registered correctly; verified live via `wp cron event list`). **All 9 callback bodies are no-op
stubs** — none of them do real work yet. `cc_send_staff_notification`/`cc_send_client_confirmation` are
*intentionally* not part of the recurring schedule — they're meant to fire synchronously on form submit (to meet
the 1-minute notification target in spec §25.5), with the cron used only for retries — but `CC_Lead_Handler`
doesn't call them yet since lead submission itself is still a stub.

**REST routes** (§16) — all registered in `CC_REST_API` and respond correctly (public routes return `501`, admin
routes correctly return `401` when unauthenticated), but the underlying `CC_Lead_Handler`/`CC_Lead_Admin` callbacks
are stubs with no real logic.

## Non-Obvious Design Rules

These come from the spec, or from bugs caught while building this, and are easy to get wrong:

- **theme.json custom properties use a double hyphen between category and slug** — `--wp--preset--color--accent`,
  not `--wp--preset--color-accent`. Getting this wrong fails silently (no console error, color/font just doesn't
  apply) — this broke nearly every custom color/font in the theme once already; see the fix across
  `assets/css/style.css` and `patterns/*.php`.
- **A `service` post has no direct relation to projects/testimonials.** `service_type` taxonomy only attaches to
  `project`/`testimonial` (§14.2), not to `service` itself. `cc_find_service_type_term()`
  (`inc/dynamic-blocks.php`) works around this by matching a service's post slug to a `service_type` term of the
  same slug — a convention, not something the spec states explicitly. Keep service slugs and their matching
  `service_type` term slugs in sync when adding new services.
- **"Services Used" on a single project reuses the `service_type` terms already attached to that project** — there
  is no separate "services used" field in §14.3 despite §9.4 asking for one.
- **"Team credits" on the single-project page (§9.4) has no backing field or relation anywhere in the data
  model.** It's intentionally not rendered rather than faked.
- **`budget_range` is collected but hidden from public display by default** on both leads (§15) and projects
  (§14.3) — don't surface it in a template without checking this is actually wanted.
- **Leads must never store raw IP addresses** — only a salted hash (`ip_hash`), for rate limiting (§19). This
  matters once `CC_Lead_Handler::submit_lead()` is actually implemented.
- **The Sales role's "assigned leads only" restriction is row-level application logic, not a WordPress
  capability.** `edit_cc_leads` just grants access to the leads feature generally; both the admin screen and REST
  endpoints must additionally filter by `assigned_to = current_user_id` for Sales-only users (§13.5, §16.2) — not
  implemented yet since the admin screen itself is a stub.
- **The leads "delete" bulk action is a soft-delete** (`status` → `archived`), never a hard SQL `DELETE` — rows must
  never disappear, since `wp_cc_lead_notes`/`wp_cc_event_log` reference them by ID (§13.2).
- **`uninstall.php` must never delete lead data** unless an admin has explicitly opted in via the
  `cc_core_delete_data_on_uninstall` option — there is no UI for that option yet, so in practice uninstalling today
  always preserves data.
- **No automated tests exist yet**, despite PHPUnit being listed as a to-do in the spec's own task breakdown
  (§23.1, §23.13) — that's a planned checklist item, not something already set up.

## Status / Choice Enums

Status values are defined in §15 of the spec. Use the exact string values when writing code that touches them —
`lead_type`, `lead_status`, `lead_priority` (now just `high`/`normal` — `low` was removed from the spec since no
rule ever produced it), `contact_method`, `project_type`, `budget_range`, `start_timeframe`, `email_status`.

## Commands

Docker is required; there is no non-Docker local setup documented (see `README.md` for first-time install steps).

```bash
docker compose up -d                                   # start MySQL + WordPress
docker compose run --rm wpcli wp <command>              # any WP-CLI command against the running stack
docker compose logs wordpress --tail 50                 # check for PHP errors/warnings
docker compose down                                      # stop (add -v to also drop the DB volume)
```

Linting (PHPCS/WPCS via Composer, config in `phpcs.xml.dist`):

```bash
composer install                                         # one-time, per clone
./vendor/bin/phpcs --standard=phpcs.xml.dist              # check
./vendor/bin/phpcbf --standard=phpcs.xml.dist             # auto-fix what it can
```

Useful WP-CLI checks when changing CPTs/taxonomies/cron:

```bash
docker compose run --rm wpcli wp post-type list --fields=name,public
docker compose run --rm wpcli wp taxonomy list --fields=name,hierarchical,object_type
docker compose run --rm wpcli wp cron event list --fields=hook,next_run_relative,schedule
```

No test suite exists yet (see Non-Obvious Design Rules). Until one exists, verify changes by activating the
plugin/theme, checking `docker compose logs wordpress` for PHP errors, and loading the relevant page.
