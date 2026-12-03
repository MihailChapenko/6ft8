# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Repository Status

As of 2026-12-03, **Phases 0, 1, 3, 4 and 5 are done** (Phase 5's content is intentionally sample/demo data —
see its section below), and **Phase 6 (performance, security, accessibility) is underway** — see that section
for exactly what's done vs. deferred until a real production host exists. The authoritative product/design
source is [`construction_website_spec.md`](construction_website_spec.md). All further implementation follows
the structure and phased plan (§22–§24) laid out there.

**Phase 0 — Local environment ✅:**
- `docker-compose.yml`: MySQL 8.0 (utf8mb4) + WordPress on PHP 8.2/Apache. `wp-content/themes` and
  `wp-content/plugins` are bind-mounted from this repo; WordPress core itself lives only in the `wp_core` Docker
  volume and is never checked in.
- `composer.json` / `phpcs.xml.dist`: PHPCS + WPCS, scoped to `wp-content/plugins/6ft8-core` and
  `wp-content/themes/6ft8-theme`. Runs clean across all 38 PHP files as of the last check.
- `.env.example`, `.gitignore`, `.editorconfig`, `README.md`.

**Phase 1 — `6ft8-core` plugin foundation ✅:**
- `includes/class-post-types.php`, `class-taxonomies.php`: the 5 CPTs and 4 taxonomies from §14.1/§14.2, fully
  registered and verified (`wp post-type list` / `wp taxonomy list`).
- `includes/class-custom-fields.php`: §14.3 service/project meta fields via plain `register_post_meta()` + a basic
  classic meta box (not ACF — that plugin choice from §6.3 hasn't been made yet). Includes a `wp.media()`-based
  picker (`assets/admin/project-media.js`) for the project `gallery` and `before_after_pairs` fields — verified
  the full round-trip (DOM → save → postmeta → re-render) live in a browser, not just that it saves.
- `includes/class-leads-db.php`: all 5 custom tables (§14.4–§14.8) via `dbDelta()`, plus prepared-statement CRUD,
  filtering/sorting/search (`list_leads()`/`count_leads()`), and rate-limit/duplicate-detection lookups.
- `includes/class-activity-log.php`: writes to `wp_cc_event_log`, called from lead submission and admin actions.
- Sales role (`cc_sales`) + `edit_cc_leads` capability: created on plugin activation (§13.5).
- `includes/class-scheduler.php`: all 7 recurring background tasks (§18) are correctly scheduled (verified via
  `wp cron event list`) and **all 7 now have real callback bodies** — see the Background Tasks section below for
  what each one does.

**Phase 2 — Theme (`6ft8-theme`), all templates built:**
- `theme.json`: charcoal/white/orange palette + typography tokens.
- 11 of the 12 §9.2 Home sections as block patterns (`patterns/*.php`), each registered under the `6ft8` pattern
  category. `faq-accordion.php` is built but not used on the homepage — reserved for reuse on service pages.
- `inc/dynamic-blocks.php`: 10 server-rendered blocks (`cc/service-cards`, `cc/project-cards`, `cc/testimonial`,
  `cc/latest-posts`, `cc/service-detail`, `cc/project-detail`, `cc/service-archive-grid`,
  `cc/project-archive-grid`, `cc/related-posts`, `cc/post-meta-header`) that pull live data from the CPTs —
  chosen over hand-authored `core/query` block markup, which is easy to get subtly wrong outside the block
  editor. `cc_find_service_type_term()` in this file implements a slug-matching convention for relating a
  `service` to projects/testimonials (see Non-Obvious Design Rules).
- `inc/archive-filters.php` (new, not in the original §8 list): filters the project archive's main query via
  `pre_get_posts` (service type/project type/city/year, §9.4) rather than running a second `WP_Query`, so
  WordPress's own pagination keeps working. The distinct-years lookup for the filter dropdown is cached
  (`wp_cache_*`, invalidated on `save_post_project`).
- `templates/front-page.html`, `single-service.html`, `single-project.html`, `archive-service.html`,
  `archive-project.html` (with working filters), `single-post.html` (byline + reading time + related posts),
  `404.html` (with a working core search block): all built and verified live in a browser with seeded sample
  content.
- `templates/index.html`, `page.html`: minimal fallbacks only, not deeply styled.
- `assets/js/lightbox.js` + `assets/js/before-after.js` (vanilla JS, no external library — only enqueued on
  single-project pages): a real lightbox (click/prev/next/Escape, grouped per gallery) and a before/after
  comparison slider (native `<input type="range">` driving a `clip-path`, so it's keyboard-accessible for free).
  `cc_render_project_detail()` renders real `cc_gallery`/`cc_before_after_pairs` data, falling back to a plain
  "photos pending" message when a project has none yet.
- **Google Maps**: `cc_get_maps_embed_url()` (`inc/dynamic-blocks.php`) builds the embed URL from
  `cc_core_company_info['address']`. A real Maps API key is now configured via the `cc_core_maps_api_key` option
  (set with `wp option update`, never hardcoded in source — `CC_Settings` has an "Integrations" field for it
  too), so this uses the official Maps Embed API (`/maps/embed/v1/place?key=...`) and renders a real interactive
  map — verified live. Without a key configured, it still falls back to the classic key-free `output=embed`
  iframe format, which degrades to a static "Open in Maps" link card rather than a true inline map (a pre-existing,
  non-code Google behavior, not a regression).
- **Careers (§9.8)**: `cc/job-archive-grid` and `cc/job-detail` (`inc/dynamic-blocks.php`) back
  `templates/archive-job_posting.html` and `templates/single-job_posting.html`. The archive is scoped to open
  postings only via a `pre_get_posts` guard in `inc/archive-filters.php` (same pattern as the project archive
  filters) and falls back to a "no openings" state with a general application form when nothing is open.
  `class-custom-fields.php` adds the §14.3 job_posting fields (`cc_location`, `cc_closing_date`, `cc_summary`,
  `cc_is_active`) via the same classic-meta-box pattern as service/project.

**Phase 3 — Lead Capture ✅ (Quote Request, Contact, and Job Application):**
- `CC_Lead_Handler::submit_lead()`: full validation (§17.1), honeypot + Turnstile (passes through when no secret
  key is configured, so local dev isn't blocked), rate limiting, duplicate detection, priority scoring (§11.2),
  lead routing (§11.1), file uploads, and triggering the notification emails synchronously.
- `CC_Lead_Handler::submit_application()` (§9.8, §10.2): same spam/rate-limit/duplicate/upload pipeline as
  `submit_lead()`, but its own field set (no service/project-type/budget/timeframe) and its own validation.
  `jobPostingId` is optional — empty for the "no openings" general application. `service_id` on `wp_cc_leads`
  doubles as the applied-to job_posting ID for `job_application` leads (§14.4 has no dedicated column for it —
  see Non-Obvious Design Rules). Resumes upload through the same `CC_Uploads` pipeline as quote attachments,
  which now also accepts `.doc`/`.docx` (previously JPG/PNG/PDF only).
- `includes/class-uploads.php` (new, not in the original §8 list): validates real file MIME/size (sniffed content,
  not extension) and stores attachments in `wp-content/uploads/cc-private/` — randomized filenames, `.htaccess`
  deny-all, confirmed a direct request to an uploaded file returns `403`.
- `CC_Notifications`: renders the real email templates and sends via `wp_mail()`, logging to `wp_cc_email_log`;
  `retry_failed_emails` re-attempts failures. `send_client_confirmation()` reads the real `cc_core_company_info`
  option now (see Non-Obvious Design Rules for the bug this fixed). Job applications get their own templates
  (`staff-new-application`, `client-application-confirmation`) rather than reusing the quote/contact ones — those
  have Location/Budget/Timeframe fields that don't apply to an application.
- `6ft8-theme` `patterns/quote-form.php` + `patterns/contact-form.php` + `assets/js/forms.js`: fetch-based
  submission, inline field errors, success-state swap — seeded as the live `/request-a-quote/` and `/contact/`
  pages. The job application form (`cc_render_job_application_form()` in `inc/dynamic-blocks.php`) submits
  through the same generic `forms.js` handler to `/wp-json/cc/v1/applications`.

**Phase 4 — Lead Management in Admin ✅:**
- `includes/class-leads-list-table.php` (new): a `WP_List_Table` with sortable columns, status/type filters,
  search, and bulk actions (mark spam, archive/soft-delete).
- `CC_Lead_Admin`: the detail view (status/assignment editing, notes timeline, attachment links, resend-notification
  buttons), a dashboard widget, and all 6 admin REST endpoints (`get_leads`, `get_lead`, `update_lead`, `add_note`,
  `resend_email`, `export_leads`) — no longer stubs. CSV export runs as a separate `admin_post_cc_export_leads`
  handler, not a list-table bulk action (see Non-Obvious Design Rules). Sales-role row scoping
  (`current_scope_user_id()`) is applied consistently across the list, detail view, CSV export, and every REST
  endpoint — verified live with a second test user.
- `CC_Settings`: real fields for company info (phone, email, address, licence), lead routing (§11.1), and
  retention periods (§19) — verified a live quote submission routes to a configured address instead of falling
  back to `admin_email`.

The site's real company details are now live throughout: `cc_core_company_info` holds the actual phone
(+1 778-814-1087), email (lewis@6ft8construction.com), and address (36 Scenic Rd NW, Calgary, AB T3L 1B1) — no
licence number has been supplied yet, so `[licence-number]` placeholders in `parts/footer.html` and
`patterns/faq-accordion.php` are deliberately left as-is. `patterns/contact-info.php` reads these dynamically via
`cc_get_company_phone()`/`cc_get_company_email()`/`cc_get_company_address()` (`inc/dynamic-blocks.php`);
`parts/header.html`/`parts/footer.html` are static block markup with no PHP execution (see the templates/parts
PHP-doesn't-run gotcha below), so they carry the same values hardcoded. `parts/header.html` also now has a
click-to-call phone number, which §9.2.1 calls for but was previously missing entirely.

**Phase 5 — Content Population and SEO (underway):**

- **Testimonial and team_member custom fields (new) — a real Phase 1 gap, found and fixed while populating
  content.** §14.3 defines `client_role_project`/`rating`/`permission_granted` for testimonials and
  `role_title`/`bio`/`display_order` for team members, but `class-custom-fields.php` never actually registered
  them — both CPTs were relying on just the post title and content, and every testimonial display in the theme
  (`cc_render_testimonial()`, the single-service related-testimonials block, the single-project client
  testimonial) duplicated the same bare title+content markup with no rating or role line. Fixed: both CPTs now
  have real meta + a classic meta box, and all four testimonial-rendering call sites share one helper,
  `cc_render_testimonial_card()` (`inc/dynamic-blocks.php`). `photo` for both CPTs uses the featured image, not
  a separate field — they already `support('thumbnail')`.
- **Every testimonial display is gated on `cc_permission_granted = true`** (§11.5 — names/photos published only
  with written permission), via a shared `cc_permission_granted_meta_query()` helper for listings, and a direct
  meta check for the single-project page's editor-picked testimonial (an editor could pick one before
  permission is confirmed, so the gate applies even there).
- **`cc/team-grid` and `cc/testimonial-grid`** (new dynamic blocks, `inc/dynamic-blocks.php`): team_member and
  testimonial have no single page by design (§14.1), so these are the only place that content renders. Used on
  the new About and Testimonials pages (below).
- **Content entered, by explicit user choice: realistic sample/demo content, not real client-supplied
  content.** All 6 services have real 400-800-word unique copy + included-items + FAQ; all 7 projects
  (3 pre-existing fleshed out, 4 new) have full case-study meta, taxonomy terms, and GD-generated placeholder
  gallery/before-after images clearly labeled "(sample placeholder)" in their attachment titles/alt text; 5
  testimonials and 4 team members (with GD-generated placeholder photos) were added. **Licence numbers and
  specific certifications were deliberately NOT fabricated** — the About page's Certifications section and the
  existing `[licence-number]` placeholders point to "contact us" instead, consistent with the established rule
  of never inventing real-sounding regulatory claims tied to the real company identity this site uses (§6ft8's
  actual address/phone/email). Swap this content for real client-supplied material before launch.
- **New pages**: About (`/about/` — story/values/team grid/certifications), Testimonials (`/testimonials/` —
  full grid), Terms of Use (`/terms/`), Accessibility Statement (`/accessibility-statement/`), and an HTML
  Sitemap (`/sitemap/`, §9.1). Privacy Policy (pre-existing, was WordPress's generic comments/registration
  boilerplate — completely irrelevant to this site) was rewritten to accurately describe what this specific
  codebase actually collects, stores, and retains (matches §19/§14.4 exactly: no raw IP storage, the three real
  retention windows, no analytics/cookies currently in use). None of these three legal pages have had real legal
  review — flag that before launch.
- **Taxonomy terms seeded**: `project_type` (residential/commercial/industrial — was completely empty despite
  being "small fixed vocabulary" by design), `service_type` terms for the 5 services that didn't have one yet
  (only `kitchen-remodel` existed), `project_city` (+Airdrie/Cochrane/Okotoks), `job_type` (+part-time/contract).
- **Reading settings fixed**: `show_on_front` was `'posts'` with no static front page ever configured, even
  though the theme is built entirely around a custom `front-page.html`. Block themes render `front-page.html`
  for `/` regardless of this setting, so the site *looked* fine, but `is_front_page()`/SEO-plugin homepage
  detection logic doesn't get the memo — Rank Math was applying its blog-archive title template instead of the
  homepage one as a direct symptom. Fixed by creating real `Home` and `Blog` pages and setting
  `page_on_front`/`page_for_posts` — this also fixed `/blog/`, which **had been a dead 404 link in the header
  nav since Phase 2** (no page ever existed at that slug).
- **SEO plugin: Rank Math installed and active** (`wp plugin install seo-by-rank-math --activate`), per explicit
  user choice over hand-rolling schema/sitemap/meta in `6ft8-core` — the one "use the recommended plugin"
  exception to this project's otherwise-custom-everything pattern (no ACF, no Gravity Forms). **Non-obvious
  gotcha that cost significant debugging time: Rank Math's entire frontend output (titles, meta description, Open
  Graph, JSON-LD schema) is silently disabled — no error, no admin notice on the frontend — until the
  `rank_math_registration_skip` option is set**, because `init_frontend()` in `rank-math.php` checks
  `$this->container['registration']->invalid` and bails before ever instantiating `RankMath\Frontend\Frontend`
  if it's not set. Installing via WP-CLI skips the setup wizard that normally sets this, so a WP-CLI-only install
  of Rank Math needs `wp option add rank_math_registration_skip true` or its frontend never does anything —
  confirmed by tracing `wp_head`/`document_title_parts` registration with a temporary mu-plugin, since neither
  hook had any Rank Math callback attached at all. Configured: Local SEO (`local-seo` module enabled; real
  company name/address/phone/email/hours/GeneralContractor business type; Contact page linked) — verified live,
  the homepage now outputs a real `GeneralContractor`/`Organization` JSON-LD node with our actual NAP data, and
  the homepage title/description use the custom templates set in Settings. Breadcrumbs (`general.breadcrumbs`)
  were also turned on — they were off by default, which meant no `BreadcrumbList` schema anywhere despite
  Breadcrumb being one of §23.8's five named schema types. WordPress core's native XML sitemap
  (`/wp-sitemap.xml`) works and correctly lists services/projects (job_posting has 0 published postings right
  now, so it's correctly absent, not broken).
- **Service, FAQPage and JobPosting schema (§23.8) — generated by our own code, not Rank Math's per-post
  dropdown.** The free version of Rank Math has no built-in generator for the "Service"/"JobPosting" schema
  types (no `class-service.php`/`class-jobposting.php` exists in its `modules/schema/snippets/` — unlike
  Article/Product, which do); its `pt_{type}_default_rich_snippet` setting only pre-selects a type in the
  editor's manual Schema Generator UI, and does nothing automatically. Rather than writing directly into Rank
  Math's internal `rank_math_schema_*` postmeta format (undocumented, and a hard coupling to one plugin's
  internals), `includes/class-seo-schema.php` (`CC_SEO_Schema`) hooks the **public** `rank_math/json_ld` filter
  — the documented third-party integration point — and builds real `Service`/`FAQPage` schema for every
  `service` post (from `cc_short_description`/`cc_faq`) and `JobPosting` schema for every active `job_posting`
  (from `cc_location`/`cc_closing_date`/the `job_type` taxonomy, mapped to schema.org's `employmentType` enum).
  This is a soft integration, not a hard dependency: if Rank Math isn't active, the filter it hooks never fires,
  so the class is simply inert rather than erroring. Verified live on a service page (Service + FAQPage schema
  present, matching the page's own FAQ accordion exactly) and on a temporary test job posting (JobPosting schema
  with correct `employmentType`/`jobLocation`/`validThrough`), then reverted `pt_*_default_rich_snippet` back to
  `off` to avoid tempting an editor into also building a duplicate schema block by hand via the metabox UI.
- **GA4 (§23.9) — wired up, but inert until a real Measurement ID exists.** `inc/analytics.php` enqueues
  `gtag.js` and `assets/js/analytics.js` only when **both** a Measurement ID is set (Settings → Integrations)
  **and** a `cc_analytics_consent=1` cookie is present (§19: "analytics and marketing tags load only after
  consent"). No cookie consent banner exists yet — that's Phase 6, §23.12 — so nothing currently sets that
  cookie; the integration is complete and tested, just dormant until Phase 6 ships the banner and a real
  Measurement ID is supplied. Event tracking (§23.9's named list — quote/contact/job-application submit,
  phone click, email click): `forms.js` dispatches a generic `cc:lead-submitted` DOM event on successful
  submission (so it doesn't need to know analytics exists at all) carrying the form type; `analytics.js` turns
  that into `generate_lead`/`contact_form_submit`/`job_application_submit` GA4 events, and separately tracks
  any `tel:`/`mailto:` link click site-wide via one delegated listener. Quote submissions fire `generate_lead`
  specifically so it can be marked a "key event" (GA4's name for a conversion) in the GA4 UI once a real
  property exists. Verified end-to-end with a real contact-form submission and a real link click (Playwright,
  with a stubbed/blocked `googletagmanager.com` request and reading `window.dataLayer` directly, since the
  real `gtag.js` bootstrap — correctly — overwrites any pre-set `window.gtag` stub). UTM capture into the lead
  record (the other §23.9 item) was already done in Phase 3 — nothing new needed there.
- **Google Business Profile**: the real link (`https://maps.app.goo.gl/NAwMSs7Vw2RndriQ7`) now replaces the
  `[google-business-profile-url]` placeholder on the Contact page (`patterns/contact-info.php`), and is also set
  as a Rank Math `social_additional_profiles` entry so the homepage's `Organization` schema carries it as a
  `sameAs` reference — verified both live.
- **Not done yet from §23.8/§23.9**: a 301 redirect map (not applicable — no site migration); `robots.txt`
  staging/production rules (not applicable yet — this is local dev, not a
  deployed environment).

**Phase 6 — Performance, Security and Accessibility (underway):**

- **Cookie consent banner (§19, §23.12) — the piece Phase 5's GA4 integration was explicitly waiting on.**
  `inc/cookie-consent.php` renders a simple Accept/Decline banner via `wp_footer` (skipped server-side once a
  choice exists, so there's no flash-of-banner), setting the exact `cc_analytics_consent` cookie
  `inc/analytics.php` already checks — Accept reloads the page so GA4 enqueues immediately; Decline just
  removes the banner. Verified end-to-end with a real GA4 Measurement ID: Accept → cookie set → GA4 bootstraps
  (`window.dataLayer` populated); Decline → cookie set to `0` → GA4 never loads, banner stays gone after reload.
- **Security hardening** (`includes/class-security.php`, new):
  - XML-RPC: `xmlrpc_enabled => false` alone does **not** actually disable the endpoint — confirmed live that
    `system.listMethods` still returned every `wp.*`/`metaWeblog.*`/`pingback.*` method afterward. Also hooking
    `xmlrpc_methods => []` (strips every registered method) is what actually removes the attack surface — only
    the three protocol-level introspection methods IXR provides below WordPress's own filter remain, and they
    have nothing left to call.
  - Baseline security headers via `send_headers`: `X-Content-Type-Options`, `X-Frame-Options`,
    `Referrer-Policy`, and `Strict-Transport-Security` gated behind `is_ssl()` (HSTS tells browsers to refuse
    plain HTTP for a year — never safe to send over this project's local HTTP dev environment; it'll start
    being sent automatically once real production HTTPS is in place, no code change needed then).
  - **No Content-Security-Policy**, despite §23.11 listing CSP "where feasible" — every pattern file relies on
    inline `style="..."` attributes throughout the theme, so a CSP without a broad `style-src 'unsafe-inline'`
    exception would break the entire site's visual design. Migrating those inline styles to classes first is a
    separate, larger piece of work than this pass.
  - Login-attempt rate limiting: reuses the "never store raw IP, only a salted hash" pattern
    `CC_Lead_Handler::hash_ip()` established for lead rate-limiting, in its own transient bucket (5 attempts /
    15 minutes). **Real gotcha found and fixed**: hooking `authenticate` at priority 1 (to reject before
    checking credentials) doesn't work — `wp_authenticate_username_password()` (priority 20) only
    short-circuits for an existing `WP_User`, not a `WP_Error`, so a lockout error returned earlier just gets
    silently overwritten by core's own "incorrect password" error. The filter has to run *after* it (priority
    30) to actually be the value `wp_signon()` receives. Verified live: 6 failed logins → 7th attempt blocked
    with the lockout message; a correct login clears the counter.
  - 2FA: installed WordPress.org's official `two-factor` plugin (the "use a real plugin for something
    security-critical" exception, same reasoning as Rank Math for SEO — not something to hand-roll). §23.11
    says "enforce" it, but hard-enforcing against a single shared local-dev admin account risks a real,
    no-way-back-in lockout, so this ships as an `admin_notices` nudge (via `Two_Factor_Core::is_user_using_two_factor()`)
    for administrators/editors who haven't set it up, not a hard block — actual enforcement is a reasonable
    follow-up once real staff accounts exist.
  - Automated core updates: `WP_AUTO_UPDATE_CORE` is undefined, meaning WordPress's own default (minor/security
    releases auto-update) already applies — nothing to configure.
  - Code review for escaping/nonces/capability checks (§23.11's explicit ask): spot-checked every REST
    `permission_callback`, every `current_user_can()`/`check_admin_referer()`/`wp_verify_nonce()` call, and the
    Sales-role row-scoping (`deny_unless_accessible()`) across the list table, detail view, REST endpoints
    *and* the CSV export handler specifically — all consistent, no new issues found. WPCS already enforces the
    escaping/sanitization side of this mechanically across all 42 files.
- **Accessibility audit — automated (axe-core via Playwright) across all 15 public page templates, iterated to
  zero violations on every one.** Real findings, in order fixed:
  - **Color contrast (serious, nearly every page)**: the brand accent orange (`#e8672b`) was ~3.3–3.5:1 against
    white/off-white and white-on-orange-button text — short of WCAG AA's 4.5:1. Since a single color can't be
    dark enough for light backgrounds *and* light enough for near-black ones at once, `theme.json` defined
    three tokens: `accent` (originally `#b95222`, darkened to pass 4.5:1 against white *and* off-white — the
    common case), `accent-dark` (hover state, darker still), and `accent-on-dark` (originally `#e8672b`, the
    *original* brighter orange, which passes AA the other direction) for text on
    `.cc-hero`/`.cc-cta-banner`/`.cc-footer`/the new `.cc-dark-section` class. Verified with the actual computed
    contrast ratios axe reports, not just visual inspection. **These three values, plus `charcoal`/
    `charcoal-darker`, were revised again in the visual refresh described below — the three-token architecture
    this fixed is unchanged, only the hex values are newer; see that section for the current values.**
  - **Landmark nesting (moderate, every page) + a real functional discovery**: `parts/header.html` and
    `parts/footer.html` had their own literal `<header class="cc-header">`/`<footer class="cc-footer">` tags,
    but `theme.json`'s `"area": "header"`/`"area": "footer"` template-part declarations *already* wrap them in
    WordPress's own semantic `<header>`/`<footer>`, producing invalid double-nested landmarks. Fixed by
    changing the inner tags to plain `<div>` (class names unchanged, zero CSS/visual impact). **While fixing
    this, discovered WordPress core injects a "Skip to content" link on every block-theme page pointing at
    `#wp--skip-link--target` — which targets a `<main>` element that never existed on 8 of our 12 templates, so
    that built-in accessibility feature had been silently non-functional the entire time.**
  - **Missing `<main>` landmark (moderate) — fixed on all 8 affected templates** (`front-page`, `single-service`,
    `single-project`, `archive-service`, `archive-project`, `single-job_posting`, `archive-job_posting`, `404`)
    by wrapping each template's body in literal `<main>`/`</main>` tags (split across the first/last `wp:html`
    block where no single block already spans the whole body — confirmed this renders correctly since block
    templates just concatenate each top-level block's output in order for the actual frontend request; this
    project doesn't rely on editing these files via the Site Editor UI, where a tag split across blocks would
    look broken). Confirmed the skip-link's target (`#wp--skip-link--target`) now resolves on every template,
    including the real 404 page.
  - **Critical: missing accessible names** — the project-archive filter `<select>` elements had no label at
    all (added visually-hidden `<label class="screen-reader-text">` — a utility class the theme didn't define
    yet, added to `style.css`); the gallery lightbox trigger `<button>` relied entirely on the wrapped image's
    alt text, which was empty for 5 attachments seeded all the way back in Phase 2 testing (before the Phase 5
    `cc_seed_placeholder_image()` helper started setting alt text) — fixed both the data (set real alt text on
    those 5 images) *and* the code (added an explicit `aria-label="View larger photo: {caption}"` so this can't
    silently recur for any future photo).
  - **Heading order (moderate)**: footer's `<h4>` column headings demoted from a de-facto h1→h4 skip to `<h2>`;
    `page.html`'s `wp:post-title` now renders `{"level":1}` so simple pages (Privacy Policy, Terms,
    Accessibility, Sitemap, Request a Quote) get a real `<h1>` — which meant demoting the *pre-existing* literal
    `<h1>` on About/Testimonials (stored directly in their `post_content`) and the one inside
    `patterns/contact-info.php` to `<h2>`, since those pages would otherwise end up with two h1s; the service-
    and project-archive card grids got a `screen-reader-text` `<h2>` inserted before them (cards use `<h3>`,
    correctly nested elsewhere like the homepage, but these two archive pages had no `<h2>` between their page
    `<h1>` and the cards); Contact's `Phone`/`Email`/`Address`/`Hours` labels moved from `<h4>` to `<h3>` to
    follow its own `<h2>` "Contact Us" banner correctly.
- **Performance**: no new code needed — confirmed the theme already does most of §23.10 correctly by default.
  Fonts were originally system fonts only (`Arial Black`/`Helvetica`/`system-ui` — zero webfont requests); the
  later visual refresh below self-hosts two real webfonts instead, so this is no longer true as written — see
  that section for the current state and what re-verification is still pending. Images get WP core's automatic
  responsive `srcset`/`sizes` plus
  smart `loading="lazy"` (core's own above-the-fold heuristic, not custom code). All theme scripts load
  `in_footer` (confirmed placed just before `</body>`, not render-blocking in `<head>`). Only three plugins are
  active (`6ft8-core`, `seo-by-rank-math`, `two-factor`) — `akismet`/`hello` are present but inactive, zero
  runtime cost. Measured via Playwright's Navigation Timing API on localhost (no real network latency, so not
  a substitute for real Core Web Vitals field data once a production domain exists): ~280ms first contentful
  paint, 7 requests, 13KB transferred for the homepage document itself. Minifying the theme's hand-written
  CSS/JS wasn't done — the files are small enough that the byte savings are marginal without introducing a
  build pipeline this project doesn't otherwise have.
- **Backup and restore test (§23.10/§19)**: verified a real `mysqldump`/`mysql` cycle against the Docker `db`
  service — took a full dump, deliberately corrupted a known value (`blogname`), restored from the dump, and
  confirmed both the corruption was reverted and existing content (project count) was untouched, then confirmed
  the site still loads with no errors post-restore. This proves the *mechanism* works; it is not a substitute
  for a real **automated, offsite** backup schedule, which needs real production hosting to configure.
- **Deferred — all genuinely need a real production host, not more local-dev code**: a CDN (Cloudflare or
  similar); a full edge/network-level WAF (the free `two-factor` + custom login-limiting above cover the
  application-level security items that *are* buildable locally; Wordfence-style request-level WAF protection
  needs either a real Cloudflare account or a plugin onboarding flow that doesn't make sense to exercise against
  a throwaway local database); uptime and error monitoring (needs a real deployed URL for an external service
  to poll); file-permission hardening (not a meaningful concept inside a disposable Docker dev volume); an
  image-optimization service like ShortPixel/Imagify (needs a real API key/account).

**Visual refresh — color palette and typography (code complete; browser re-verification pending):**

- **Trigger**: an explicit user request to pull design inspiration from a third-party reference WordPress theme
  (ReacTheme's "Elevate" construction/renovation demo) — colors and fonts were extracted from that page's actual
  served CSS (downloaded and grepped for real hex frequency/Google Fonts links), not guessed from a screenshot.
- **First real use of this project's Research → Design → Plan → Implement pipeline** (see Workflow Tooling
  below) now that the four agent/command files are adapted to this project: a research doc
  (`.thoughts/research/2026-12-03-reference-theme-colors-fonts.md`), a design doc with real WCAG contrast math
  (`.thoughts/design/2026-12-03-color-font-refresh.md`), and a 3-phase plan
  (`.thoughts/plan/2026-12-03-color-font-refresh/`).
- **Color tokens updated in `theme.json`** — `accent` `#b95222`→`#bb4c00`, `accent-dark` `#a3441a`→`#9a3f00`,
  `accent-on-dark` `#e8672b`→`#ff6600`, `charcoal` `#161616`→`#0c0a0a`, `charcoal-darker` `#0d0d0d`→`#040404`.
  The reference site's literal accent (`#ff6600`) fails WCAG AA on light backgrounds (2.94:1 on white, short of
  4.5:1) — `#bb4c00` keeps that color's exact hue/saturation and only reduces lightness, independently
  re-verified to pass (5.06:1 on white, 4.68:1 on off-white, 5.06:1 for white-on-`#bb4c00` button text). The
  three-token light/dark architecture from the original Phase 6 audit above is unchanged, only the values are
  newer.
- **Fonts self-hosted for the first time on this project** — Archivo (headings) and Titillium Web (body), via
  `theme.json`'s native `fontFace` array / `WP_Font_Face` API (WordPress 6.1+), not a live Google Fonts
  `<link>`. Deliberate choice to keep zero third-party runtime requests, consistent with this project's
  "custom everything, minimal third-party dependency" pattern (the same reasoning behind no ACF/Gravity Forms).
  Font binaries live in `wp-content/themes/6ft8-theme/assets/fonts/`: `Archivo-Variable.woff2` (one file,
  weight axis 100–900), `TitilliumWeb-Regular.woff2`, `TitilliumWeb-Bold.woff2`, plus `FONTS-LICENSES.txt` (both
  families are SIL OFL 1.1, self-hosting permitted, no attribution required in the served page). No
  `functions.php` change was needed — `WP_Font_Face` hooks `wp_enqueue_block_assets` independently of the
  theme's existing `wp_enqueue_scripts` asset pipeline.
- **Real gotcha found and fixed — see the matching Non-Obvious Design Rules entry below**: Google Fonts' CSS2
  API now serves Archivo only as a single variable-font WOFF2 covering its full weight range; the first
  implementation pass requested three discrete weights (400/700/800) and got the *same* file back three times
  under three different query strings, then saved it under three filenames with three `fontFace` entries — this
  rendered correctly (the variable font covers all three weights) but silently tripled the download. Fixed by
  collapsing to one `fontFace` entry using CSS Fonts Level 4 weight-*range* syntax (`"fontWeight": "100 900"`),
  confirmed against both Google's own generated `@font-face` CSS and the font binary's `fvar` axis table.
  Titillium Web was not affected — it's still distributed as genuine distinct per-weight static files.
- **Verification status**: `theme.json` JSON validity, PHPCS (42/42 clean), and a live `curl` of the rendered
  `<head>` across five different page types (home/services/projects/careers/404) all confirm the new color
  custom properties and the correct `@font-face` rules — all from the theme's own origin, zero requests to
  `fonts.gstatic.com`/`fonts.googleapis.com`. Contrast ratios were independently recomputed from the real hex
  values via the WCAG relative-luminance formula and all pass. **Not yet done**: a real-browser re-run of the
  axe-core zero-violations check across all 15 templates, a 375px mobile reflow check on the hero headline and
  project cards (Archivo is wider than Arial Black — real CLS risk, flagged but unconfirmed either way), and a
  Lighthouse CLS/FCP comparison against the ~280ms/7-request/13KB baseline above — no browser automation is
  available in this environment, so a manual QA checklist was produced instead and is pending the user running
  it. Treat this refresh as code-complete but not yet re-closed against the Phase 6 accessibility/performance
  baselines until that manual pass happens.

The **next implementation step** is finishing Phase 6's deferred items once real hosting exists, then Phase 7
(QA, staff training, launch, post-launch monitoring). All code-level work through Phase 5 is done.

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
      includes/            # CPTs, taxonomies, custom fields, leads DB,
                            # leads list table, uploads, lead handler, lead
                            # admin, notifications, REST API, scheduler,
                            # activity log, settings
      assets/admin/         # project-media.js|css — wp.media() gallery/
                            # before-after picker for the project edit screen
      includes/class-seo-schema.php  # Service/FAQPage/JobPosting schema via
                                      # the rank_math/json_ld filter (§23.8)
      includes/class-security.php    # XML-RPC disable, security headers,
                                      # login-attempt rate limiting (§23.11)
      templates/emails/     # staff-new-lead.php, client-confirmation.php,
                            # staff-new-application.php,
                            # client-application-confirmation.php,
                            # unactioned-lead-reminder.php,
                            # weekly-leads-summary.php
      uninstall.php
  themes/
    6ft8-theme/
      theme.json
      functions.php
      inc/dynamic-blocks.php    # not in the original §8 file list — added as
      inc/archive-filters.php  # the home for server-rendered blocks, project/
      inc/analytics.php        # job_posting archive query filtering,
      inc/cookie-consent.php   # consent-gated GA4 loading (§23.9), and the
                                # cookie consent banner that unlocks it (§23.12)
      templates/            # front-page, single/archive for service,
                            # project and job_posting, single-post, index,
                            # page, 404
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

Task implementation status: **all 9 hooks are scheduled, registered, and have real callback bodies** (custom
`cc_fifteen_minutes` cron interval registered correctly; verified live via `wp cron event list` and
`wp cron event run`). `cc_send_staff_notification` and `cc_send_client_confirmation` are *intentionally* not
part of the recurring schedule — `CC_Lead_Handler::submit_lead()` fires them synchronously via `do_action()` on
form submit (to meet the 1-minute notification target in spec §25.5), and the detail-view "resend" buttons /
REST `resend-email` endpoint fire them the same way. The other 7:

- `cc_retry_failed_emails` — `CC_Notifications::retry_failed_emails()` re-sends rows in `wp_cc_email_log` with
  `status = 'failed'`, dispatching to the right resend method by template name (now covers all 6 templates, not
  just the original 2).
- `cc_remind_unactioned_leads` (§11.3) — `CC_Scheduler::remind_unactioned_leads()` emails the assignee (or
  admin, if unassigned) for any lead still `status = 'new'` after 24 hours. No dedicated "reminder sent" column
  exists; idempotency (don't re-send every hour) is checked via `CC_Leads_DB::has_event()` against
  `wp_cc_event_log` instead — verified live that a second run doesn't duplicate the email.
- `cc_purge_spam_leads` (§11.4/§19) — `CC_Scheduler::purge_spam_leads()` **permanently** deletes leads marked
  `is_spam = 1` older than the configured `spam_days` (default 30), including their attachment files and notes.
  This is a real retention purge, not the admin "delete" bulk action (which is a soft-delete to `archived` and
  stays that way) — see Non-Obvious Design Rules for why a hard delete is correct here specifically.
- `cc_anonymize_old_leads` (§19) — `CC_Scheduler::anonymize_old_leads()` clears PII (name/email/phone/message/
  location/referral_source/page_url) on `lost`/`archived` leads older than `lead_anonymize_months` (default
  24), but keeps the row so `wp_cc_lead_notes`/`wp_cc_event_log` references stay valid. Idempotent: an already-
  anonymized row has `email = ''`, which the selection query excludes — verified a second run is a no-op.
- `cc_purge_expired_attachments` (§19) — `CC_Scheduler::purge_expired_attachments()` deletes attachment files +
  rows older than `attachment_months` (default 12) for any lead **not** `status = 'won'` — verified live that a
  `won` lead's old attachment survives while an otherwise-identical non-won one doesn't.
- `cc_close_expired_job_postings` (§9.8) — flips `cc_is_active` to `false` for any `job_posting` whose
  `cc_closing_date` has passed.
- `cc_weekly_leads_summary` (§18.2) — `CC_Notifications::send_weekly_summary()` emails the admin a digest (total
  new leads in the last 7 days, broken down by type and status) via `CC_Leads_DB::get_weekly_summary_counts()`.
  Scheduled on WP's generic `weekly` interval, not pinned to "Monday 8:00 local" as §18.3 recommends — the
  actual run time depends on whenever the schedule was first registered, same caveat as WP-Cron generally.

**REST routes** (§16) — all registered in `CC_REST_API` and fully implemented, verified live end-to-end (not just
read): the public `/leads` and `/applications` endpoints (validation, spam/rate-limit/duplicate handling, file
uploads) and all 6 admin endpoints (`get_leads`, `get_lead`, `update_lead`, `add_note`, `resend_email`,
`export_leads`, plus the authenticated `attachments/{id}` download). `/projects` (a filterable project query) is
still a `501` stub — the theme's `pre_get_posts`-based archive filtering covers the same need server-rendered.

## Non-Obvious Design Rules

These come from the spec, or from bugs caught while building this, and are easy to get wrong:

- **The archive-template dynamic blocks (`cc/service-archive-grid`, `cc/project-archive-grid`) loop the global
  `$wp_query` (`global $wp_query; while ( $wp_query->have_posts() ) { $wp_query->the_post(); ... }`), not a fresh
  `get_posts()` call** — unlike every other render-callback in `inc/dynamic-blocks.php`. This is required so
  WordPress's own pagination and `pre_get_posts` filtering (`inc/archive-filters.php`) keep working; running a
  second query here would silently return the right posts but break both. `cc_filter_project_archive_query()`
  guards with `$query->is_main_query() && $query->is_post_type_archive( 'project' )` for the same reason — an
  unguarded `pre_get_posts` hook would also filter unrelated queries (widgets, REST, admin lists).
- **theme.json custom properties use a double hyphen between category and slug** — `--wp--preset--color--accent`,
  not `--wp--preset--color-accent`. Getting this wrong fails silently (no console error, color/font just doesn't
  apply) — this broke nearly every custom color/font in the theme once already; see the fix across
  `assets/css/style.css` and `patterns/*.php`.
- **`CC_Notifications::send_client_confirmation()` originally read company info from the wrong option keys** —
  flat, never-set keys (`cc_core_company_phone`, `cc_core_licence_number`, `cc_core_company_address`) instead of
  the real `cc_core_company_info` array that `CC_Settings` actually writes to. This meant the client confirmation
  email always sent placeholder text regardless of what was configured in Settings, with no error to surface it.
  Fixed to read `cc_core_company_info` via `wp_parse_args()`, same pattern the theme's `cc_get_company_info()`
  helper uses. Verified live by triggering the action and inspecting the rendered `wp_mail()` body.
- **`wp_cc_leads.service_id` doubles as the job_posting ID for `job_application` leads.** §14.4's schema only
  documents it as "wp_posts.ID of service"; there's no separate column for which posting a job application
  targets. `CC_Lead_Handler::submit_application()` writes the (optional) `job_posting_id` there, and
  `CC_Lead_Admin`'s detail view swaps the row's label to "Position Applied For" (vs. "Service") when
  `lead_type === 'job_application'` so staff aren't shown a misleading label. A general application (submitted
  from the "no openings" state) leaves it `null`.
- **A closing PHP tag ("?>") swallows exactly one trailing newline.** `templates/emails/*.php` had several spots
  where a label line (e.g. `esc_html_e( 'Description:', ... )`) sat in its own `<?php ?>` block immediately
  followed by another block with no blank line between them in the source — PHP eats that one newline, so the
  rendered email ran the label straight into the content with no separator ("Description:actual message text",
  "6ft8 Construction (local)LIC-12345"). This is the same family of bug as the "email templates rendered via
  extract() + include need explicit newlines" rule below, but a different trigger (adjacent tags, not adjacent
  `printf()` calls in one block) — fixed by keeping the label and the following output in the *same* `<?php ?>`
  block with an explicit `"\n"` in the string, rather than relying on source whitespace between tags.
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
- **Leads never store raw IP addresses** — only a salted hash (`ip_hash` = `hash('sha256', $ip . wp_salt('auth'))`),
  used for rate limiting (§19, §11.4).
- **The Sales role's "assigned leads only" restriction is row-level application logic, not a WordPress
  capability.** `edit_cc_leads` just grants access to the leads feature generally. `CC_Lead_Admin::current_scope_user_id()`
  implements the actual scoping (returns the current user's ID unless they're administrator/editor) and is applied
  consistently everywhere: the list table, the detail view, CSV export, and every REST endpoint via the shared
  `deny_unless_accessible()` helper. Verified live with a second test user.
- **`created_at` is stored in site-local time** (`current_time('mysql')`), not UTC. Any cutoff/lookback comparison
  against it (rate limiting, duplicate detection, the dashboard widget's "this week" count) must compute the cutoff
  via `current_time('timestamp')`, not `time()`/`gmdate()` — mixing the two silently breaks the comparison with no
  error, exactly as it did the first time (rate limiting and duplicate detection didn't work at all until this was
  fixed). Grep for `current_time( 'timestamp' )` in `class-leads-db.php` for the pattern to copy.
- **A custom `wp-admin` page callback (registered via `add_menu_page()`) cannot redirect or change response
  headers from inside the callback itself** — `admin-header.php` has already sent the HTML/200 status by the time
  the callback runs. `CC_Lead_Admin::render_detail_view()` processes its POSTs (status/assignment update, add
  note, resend email) inline and re-renders the same page with a success notice, rather than
  post-redirect-getting. CSV export is a separate `admin_post_cc_export_leads` handler for the same reason — it's
  not a `WP_List_Table` bulk action, since a bulk action runs inside the already-rendering list page and could
  never send `Content-Type: text/csv` in time.
- **The leads "delete" bulk action is a soft-delete** (`status` → `archived`), never a hard SQL `DELETE` — rows must
  never disappear, since `wp_cc_lead_notes`/`wp_cc_event_log` reference them by ID (§13.2). **This is different
  from `cc_purge_spam_leads`**, which *does* hard-delete (`CC_Leads_DB::delete_lead()`, cascading notes and
  attachments) — §11.4/§19 explicitly say spam is deleted after the retention window, which is a distinct,
  intentional policy from the admin UI's casual "delete" action. `wp_cc_event_log` rows are left behind either
  way; as a historical log (not a live reference), an `entity_id` pointing at a since-deleted lead is harmless.
  Lost/archived leads past the *other* retention window (`cc_anonymize_old_leads`) are anonymized, not deleted,
  for the same "rows must survive" reason as the admin bulk action.
- **`uninstall.php` must never delete lead data** unless an admin has explicitly opted in via the
  `cc_core_delete_data_on_uninstall` option — there is no UI for that option yet, so in practice uninstalling today
  always preserves data.
- **Email templates rendered via `extract()` + `include` need explicit newlines.** Several `printf()` calls back to
  back inside one `<?php ?>` block with no literal text between them produces output with no line breaks at all —
  this happened in both `templates/emails/*.php` the first time; each format string now ends in `\n` explicitly.
- **No automated tests exist yet**, despite PHPUnit being listed as a to-do in the spec's own task breakdown
  (§23.1, §23.13) — that's a planned checklist item, not something already set up. Everything above was verified
  by hand (WP-CLI, curl, and Playwright screenshots) rather than an automated suite.
- **A `theme.json` `fontFace` entry's `fontWeight` can be a CSS Fonts Level 4 weight *range* string (e.g.
  `"100 900"`), not just a single value — required when self-hosting a variable font.** Google Fonts' CSS2 API
  now serves some families (Archivo, confirmed) only as a single variable-font WOFF2 covering a wide weight
  axis; requesting several discrete weights (`wght@400;700;800`) returns the *same* file three times under
  different query strings. Declaring three separate `fontFace` entries, each pointing at a differently-named
  copy of that same binary, silently works (the browser still renders the right weights) but downloads the
  identical ~35KB file three times. The fix is one `fontFace` entry with the font's real axis range as its
  `fontWeight` — confirmed against both Google's own generated `@font-face` CSS and the font binary's `fvar`
  table, not guessed. Titillium Web is not affected — Google still distributes it as genuine distinct
  per-weight static files, so it correctly keeps two separate `fontFace` entries/files.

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
docker compose run --rm wpcli wp cron event run <hook>          # trigger a scheduled task on demand
```

Calling an authenticated `cc/v1/admin/*` REST endpoint with `curl` needs both the login cookie **and** a REST
nonce — cookie auth alone 401s with `rest_cookie_invalid_nonce` (this is WP core's CSRF protection, not a bug):

```bash
COOKIEJAR=$(mktemp)
curl -s -c "$COOKIEJAR" -b "$COOKIEJAR" -L -X POST "http://localhost:8080/wp-login.php" \
  --data-urlencode "log=<user>" --data-urlencode "pwd=<pass>" --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=http://localhost:8080/wp-admin/" --data-urlencode "testcookie=1" -o /dev/null
NONCE=$(curl -s -b "$COOKIEJAR" "http://localhost:8080/wp-admin/admin-ajax.php?action=rest-nonce")
curl -s -b "$COOKIEJAR" -H "X-WP-Nonce: ${NONCE}" "http://localhost:8080/wp-json/cc/v1/admin/leads"
```

To test Sales-role row scoping, create a second user and check the same way:

```bash
docker compose run --rm wpcli wp user create sales.rep sales.rep@example.com --role=cc_sales --user_pass='...' --display_name="..."
```

No test suite exists yet (see Non-Obvious Design Rules). Until one exists, verify changes by activating the
plugin/theme, checking `docker compose logs wordpress` for PHP errors, and loading the relevant page — for admin
screens specifically, log in via Playwright/curl as above rather than assuming a code read is enough; several real
bugs here (the local-time/UTC mismatch, the broken email templates, the post-submit form not hiding) were only
caught by actually exercising the feature in a browser.
