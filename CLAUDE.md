# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Contents

- [Repository Status](#repository-status)
- [Workflow Tooling](#workflow-tooling)
- [Product](#product-one-paragraph-summary)
- [Planned Architecture](#planned-architecture)
- [Non-Obvious Design Rules](#non-obvious-design-rules)
- [Status / Choice Enums](#status--choice-enums)
- [Commands](#commands)

---

## Repository Status

As of 2026-12-03, **Phases 0, 1, 3, 4 and 5 are done** (Phase 5's content is intentionally sample/demo data), and
**Phase 6 (performance, security, accessibility) is underway**. The authoritative product/design source is
[`construction_website_spec.md`](construction_website_spec.md). All further implementation follows the structure
and phased plan (§22–§24) laid out there.

### Phase 0 — Local environment ✅

- `docker-compose.yml`: MySQL 8.0 (utf8mb4) + WordPress on PHP 8.2/Apache. `wp-content/themes` and
  `wp-content/plugins` are bind-mounted from this repo; WordPress core itself lives only in the `wp_core` Docker
  volume and is never checked in.
- `composer.json` / `phpcs.xml.dist`: PHPCS + WPCS, scoped to `wp-content/plugins/6ft8-core` and
  `wp-content/themes/6ft8-theme`. Runs clean across all 38 PHP files as of the last check.
- `.env.example`, `.gitignore`, `.editorconfig`, `README.md`.

### Phase 1 — `6ft8-core` plugin foundation ✅

- `includes/class-post-types.php`, `class-taxonomies.php` — the 5 CPTs and 4 taxonomies from §14.1/§14.2, fully
  registered and verified (`wp post-type list` / `wp taxonomy list`).
- `includes/class-custom-fields.php` — §14.3 service/project meta fields via plain `register_post_meta()` + a
  basic classic meta box (not ACF — that plugin choice from §6.3 hasn't been made yet). Includes a
  `wp.media()`-based picker (`assets/admin/project-media.js`) for the project `gallery` and `before_after_pairs`
  fields — verified the full round-trip (DOM → save → postmeta → re-render) live in a browser, not just that it
  saves.
- `includes/class-leads-db.php` — all 5 custom tables (§14.4–§14.8) via `dbDelta()`, plus prepared-statement CRUD,
  filtering/sorting/search (`list_leads()`/`count_leads()`), and rate-limit/duplicate-detection lookups.
- `includes/class-activity-log.php` — writes to `wp_cc_event_log`, called from lead submission and admin actions.
- Sales role (`cc_sales`) + `edit_cc_leads` capability — created on plugin activation (§13.5).
- `includes/class-scheduler.php` — all 7 recurring background tasks (§18) are correctly scheduled (verified via
  `wp cron event list`) and **all 7 now have real callback bodies** (see [Background tasks](#background-tasks)).

### Phase 2 — Theme (`6ft8-theme`), all templates built

- `theme.json` — charcoal/white/orange palette + typography tokens.
- 11 of the 12 §9.2 Home sections as block patterns (`inc/patterns/*.php`), each registered under the `6ft8` pattern
  category. `faq-accordion.php` is built but not used on the homepage — reserved for reuse on service pages.
  The service-area ("Where We Work", §9.2) pattern was **removed at the user's request** (2026-12-03); the
  homepage now ends with testimonials. `cc_get_maps_embed_url()` stays — the Contact page's `contact-map` pattern uses it (zoom 12, city-wide).
- `inc/dynamic-blocks.php` — server-rendered blocks (`cc/service-cards`, `cc/project-cards`, `cc/testimonial`,
  `cc/service-detail`, `cc/project-detail`, `cc/service-archive-grid`, `cc/project-archive-grid`,
  `cc/related-posts`, `cc/post-meta-header`, and more) that pull live data from the CPTs — chosen over
  hand-authored `core/query` block markup, which is easy to get subtly wrong outside the block editor.
  `cc_find_service_type_term()` in this file implements a slug-matching convention for relating a `service` to
  projects/testimonials (see [Non-Obvious Design Rules](#non-obvious-design-rules)).
- `inc/archive-filters.php` (new, not in the original §8 list) — filters the project archive's main query via
  `pre_get_posts` (service type/project type/city/year, §9.4) rather than running a second `WP_Query`, so
  WordPress's own pagination keeps working. The distinct-years lookup for the filter dropdown is cached
  (`wp_cache_*`, invalidated on `save_post_project`).
  The filter bar (`cc_render_project_archive_grid()`) has visible labels (`.cc-filter__label`), custom-styled
  selects (a filter in use is highlighted via `select:not(:has(option[value=""]:checked))`), a "Clear filters"
  button and a `role="status"` results count.
- `templates/front-page.html`, `single-service.html`, `single-project.html`, `archive-service.html`,
  `archive-project.html` (with working filters), `single-post.html` (byline + reading time + related posts),
  `404.html` (with a working core search block) — all built and verified live in a browser with seeded sample
  content.
- `templates/index.html`, `page.html` — minimal fallbacks only, not deeply styled.
- `assets/js/lightbox.js` + `assets/js/before-after.js` (vanilla JS, no external library, only enqueued on
  single-project pages) — a real lightbox (click/prev/next/Escape, grouped per gallery) and a before/after
  comparison slider (native `<input type="range">` driving a `clip-path`, so it's keyboard-accessible for free).
  `cc_render_project_detail()` renders real `cc_gallery`/`cc_before_after_pairs` data, falling back to a plain
  "photos pending" message when a project has none yet.
- **Google Maps**: `cc_get_maps_embed_url()` (`inc/dynamic-blocks.php`) builds the embed URL from
  `cc_core_company_info['address']`. A real Maps API key is configured via the `cc_core_maps_api_key` option (set
  with `wp option update`, never hardcoded in source — `CC_Settings` has an "Integrations" field for it too), so
  this uses the official Maps Embed API (`/maps/embed/v1/place?key=...`) and renders a real interactive map —
  verified live. Without a key configured, it falls back to the classic key-free `output=embed` iframe format,
  which degrades to a static "Open in Maps" link card rather than a true inline map (a pre-existing, non-code
  Google behavior, not a regression).
- **Careers (§9.8)**: `cc/job-archive-grid` and `cc/job-detail` (`inc/dynamic-blocks.php`) back
  `templates/archive-job_posting.html` and `templates/single-job_posting.html`. The archive is scoped to open
  postings only via a `pre_get_posts` guard in `inc/archive-filters.php` (same pattern as the project archive
  filters) and falls back to a "no openings" state with a general application form when nothing is open.
  `class-custom-fields.php` adds the §14.3 job_posting fields (`cc_location`, `cc_closing_date`, `cc_summary`,
  `cc_is_active`) via the same classic-meta-box pattern as service/project.

### Phase 3 — Lead Capture ✅ (Quote Request, Contact, and Job Application)

- `CC_Lead_Handler::submit_lead()` — full validation (§17.1), honeypot + Turnstile (passes through when no secret
  key is configured, so local dev isn't blocked), rate limiting, duplicate detection, priority scoring (§11.2),
  lead routing (§11.1), file uploads, and triggering the notification emails synchronously.
- `CC_Lead_Handler::submit_application()` (§9.8, §10.2) — same spam/rate-limit/duplicate/upload pipeline as
  `submit_lead()`, but its own field set (no service/project-type/budget/timeframe) and its own validation.
  `jobPostingId` is optional — empty for the "no openings" general application. `service_id` on `wp_cc_leads`
  doubles as the applied-to job_posting ID for `job_application` leads (§14.4 has no dedicated column for it — see
  [Non-Obvious Design Rules](#non-obvious-design-rules)). Resumes upload through the same `CC_Uploads` pipeline as
  quote attachments, which now also accepts `.doc`/`.docx` (previously JPG/PNG/PDF only).
- `includes/class-uploads.php` (new, not in the original §8 list) — validates real file MIME/size (sniffed
  content, not extension) and stores attachments in `wp-content/uploads/cc-private/` — randomized filenames,
  `.htaccess` deny-all, confirmed a direct request to an uploaded file returns `403`.
- `CC_Notifications` — renders the real email templates and sends via `wp_mail()`, logging to `wp_cc_email_log`;
  `retry_failed_emails` re-attempts failures. `send_client_confirmation()` reads the real `cc_core_company_info`
  option now (see [Non-Obvious Design Rules](#non-obvious-design-rules) for the bug this fixed). Job applications
  get their own templates (`staff-new-application`, `client-application-confirmation`) rather than reusing the
  quote/contact ones — those have Location/Budget/Timeframe fields that don't apply to an application.
- `6ft8-theme` `inc/patterns/quote-form.php` + `inc/patterns/contact-form.php` + `assets/js/forms.js` — fetch-based
  submission, inline field errors, success-state swap — seeded as the live `/request-a-quote/` and `/contact/`
  pages. The job application form (`cc_render_job_application_form()` in `inc/dynamic-blocks.php`) submits through
  the same generic `forms.js` handler to `/wp-json/cc/v1/applications`.

### Phase 4 — Lead Management in Admin ✅

- `includes/class-leads-list-table.php` (new) — a `WP_List_Table` with sortable columns, status/type filters,
  search, and bulk actions (mark spam, archive/soft-delete).
- `CC_Lead_Admin` — the detail view (status/assignment editing, notes timeline, attachment links,
  resend-notification buttons), a dashboard widget, and all 6 admin REST endpoints (`get_leads`, `get_lead`,
  `update_lead`, `add_note`, `resend_email`, `export_leads`) — no longer stubs. CSV export runs as a separate
  `admin_post_cc_export_leads` handler, not a list-table bulk action (see
  [Non-Obvious Design Rules](#non-obvious-design-rules)). Sales-role row scoping (`current_scope_user_id()`) is
  applied consistently across the list, detail view, CSV export, and every REST endpoint — verified live with a
  second test user.
- `CC_Settings` — real fields for company info (phone, email, address, licence), lead routing (§11.1), and
  retention periods (§19) — verified a live quote submission routes to a configured address instead of falling
  back to `admin_email`.

The site's real company details are live throughout: `cc_core_company_info` holds the actual phone
(+1 778-814-1087), email (lewis@6ft8construction.com), and address (36 Scenic Rd NW, Calgary, AB T3L 1B1). The
`[licence-number]` placeholders are gone (see [Real company facts](#real-company-facts-from-the-old-website)) —
no licence *number* exists in any source, so the footer/FAQ state the licence type instead. `inc/patterns/contact-info.php` reads these dynamically via
`cc_get_company_phone()`/`cc_get_company_email()`/`cc_get_company_address()` (`inc/dynamic-blocks.php`);
`parts/header.html`/`parts/footer.html` are static block markup with no PHP execution (see the
templates/parts-PHP-doesn't-run rule below), so they carry the same values hardcoded. `parts/header.html` also has
a click-to-call phone number, which §9.2.1 calls for.

### Phase 5 — Content Population and SEO (underway)

**Data model gap found and fixed:**
- §14.3 defines `client_role_project`/`rating`/`permission_granted` for testimonials and
  `role_title`/`bio`/`display_order` for team members, but `class-custom-fields.php` never actually registered
  them — both CPTs were relying on just the post title and content, so every testimonial display duplicated bare
  title+content markup with no rating or role line. **Fixed**: both CPTs now have real meta + a classic meta box,
  and all four testimonial-rendering call sites share one helper, `cc_render_testimonial_card()`
  (`inc/dynamic-blocks.php`). `photo` for both CPTs uses the featured image (they already `support('thumbnail')`).
- Every testimonial display is gated on `cc_permission_granted = true` (§11.5 — names/photos published only with
  written permission), via a shared `cc_permission_granted_meta_query()` helper for listings, plus a direct meta
  check for the single-project page's editor-picked testimonial (an editor could pick one before permission is
  confirmed, so the gate applies even there).
- `cc/team-grid` and `cc/testimonial-grid` (new dynamic blocks) — team_member and testimonial have no single page
  by design (§14.1), so these are the only place that content renders. Used on the new About and Testimonials
  pages below.

**Content:**
- Entered **by explicit user choice**: realistic sample/demo content, not real client-supplied content. All 6
  services have real 400–800-word unique copy + included-items + FAQ; all 7 projects have full case-study meta,
  taxonomy terms, and GD-generated placeholder gallery/before-after images clearly labeled "(sample placeholder)"
  in their attachment titles/alt text; 5 testimonials and 4 team members (with GD-generated placeholder photos)
  were added.
- **Licence numbers and specific certifications were deliberately NOT fabricated** — consistent with never
  inventing real-sounding regulatory claims tied to 6ft8's real identity. The credentials now shown come from the
  contractor's own old website — see below.

#### Real company facts (from the old website)

Sourced 2026-12-03 from the contractor's previous site (`6ft8construction.com`, About/Carpentry/Renovations/
Heritage Projects/Contact pages), at the user's request:

- Established 2018; based in Scenic Acres, NW Calgary. Provincially licensed and bonded as a **Prepaid
  Contractor** (Alberta); registered business with the City of Calgary; current with **WCB Alberta**; **$2M
  liability insurance**; **Schluter Products Level 2** certified; licence/insurance copies on request. No licence
  number is given anywhere.
- Applied to: About page Certifications list + "Our Story" opener (DB, page 71), FAQ "licensed and insured"
  answer, footer licence line, stats bar (`$2M Liability Insurance` replaced an unsupported **COR** claim — don't
  reintroduce COR without evidence), Contact page photo tip.
- New services **Carpentry** and **Heritage Restoration** (DB posts + matching `service_type` terms, GD placeholder
  images). Copy states only what the old site does; the old site's heritage street addresses are clients' homes and
  were deliberately not published.
- DB-only changes aren't in git: the WP-CLI scripts that made them are in `.thoughts/content/` (run with
  `docker compose run --rm -T wpcli wp eval-file - < <script>`; the services script is idempotent).
- **Removed at the user's request** (`.thoughts/content/2026-12-03-remove-team-commercial-roofing.php`): the About
  page team section (the 4 `team_member` posts still exist but render nowhere; footer "Our Team" link removed)
  and the Commercial Construction / Roofing services (**trashed**, restorable). The HTML sitemap's services list
  was rebuilt from published services. Their `service_type` terms stay on 3 sample projects as plain "Services
  Used" labels (not links).
- **Commercial positioning removed** (user request): hero, about-intro, why-choose-us FAQ, service/project archive
  intros, About/Testimonials page copy and the homepage SEO description
  (`.thoughts/content/2026-12-03-remove-commercial-wording.php`). The 3 commercial/roofing sample projects and the
  3 testimonials naming them are **trashed** (`.thoughts/content/2026-12-03-trash-commercial-roofing-projects.php`).
  The quote form no longer asks Residential/Commercial: `CC_Lead_Handler` defaults a missing `projectType` to
  `residential` (the §15 enum, routing table and priority rule stay in code, just unused).
- **Quote form has no Service or Budget fields** (user request, 2026-12-04). `serviceId` is optional in
  `CC_Lead_Handler` (rejected only if it isn't a real `service` post); budget was already optional, so priority now
  comes from start timeframe alone. Email templates print Service/Budget lines only when set (`service_name` var
  in the client confirmation). Known cosmetic bug: `format_choice()` renders `1_3_months` as "1 3 Months".
- **Testimonials = live Google reviews only** (user request). `CC_Google_Reviews`
  (`6ft8-core/includes/class-google-reviews.php`) calls Places API (New) Place Details (`reviews` field) with the
  existing `cc_core_maps_api_key` and `cc_core_google_place_id` (`ChIJGygjicJpcVMRWlaeAfbu4AQ`), cached 6h in the
  `cc_google_reviews` transient (15 min after a failure). Review text is **never stored in the DB** — rendered as
  returned, unmodified, with the author linked + "Google review" label + a "Read all reviews on Google" summary
  (Google's attribution rules). `cc_core_google_reviews_exclude` hides the developer's own review. All
  `testimonial` posts (2 samples + 4 empty drafts) were **trashed**
  (`.thoughts/content/2026-12-03-google-reviews-only.php`), so service/project pages show no testimonials. The CPT,
  `cc_render_testimonial_card()` and the permission gate remain for any future hand-entered testimonial.
- **Still unsupported sample content** (flagged, not yet changed): "100+ Projects Completed". The old site's Square booking link couldn't be verified (bot check) and
  wasn't added; it used `info@`, the new site keeps `lewis@`.
- **Lead routing is live** (2026-12-04, `.thoughts/content/2026-12-04-lead-routing.php`): `cc_core_routing_table`
  had development test addresses (`residential@6ft8.example`); quotes (`residential`/`commercial`) and `contact` now
  go to lewis@6ft8construction.com. `job_application` has no entry and falls back to `admin_email` (the developer's
  address) — set it if Careers is ever re-enabled. Verified via `CC_Notifications::determine_recipient()`, not a real
  send. Outstanding contractor content is tracked in a shared checklist doc (claude.ai artifact), not in the repo.
- **Every public page now has a page-top hero banner below the header** (2026-12-04,
  `.thoughts/content/2026-12-04-testimonials-quote-pages.php`): Testimonials and Request a Quote got their own
  full-width templates (`page-testimonials.html`, `page-request-a-quote.html`, same as About/Contact) with a
  content-authored banner + H1; Request a Quote reuses the Contact layout (`.cc-contact-grid`: `quote-form` card +
  `contact-info` panel). Generic `page.html` (Privacy, Terms, Accessibility) renders `core/post-title` as the
  banner's H1 and the content in a 760px `.cc-prose` column. The Testimonials list's spacing moved from an inline
  style to `.cc-testimonial-list` (zeroed inside a `.cc-section`). Blog (`index.html`) is unlinked and untouched.
- **Contact page redesign** (`.thoughts/content/2026-12-03-contact-page-redesign.php`): `templates/page-contact.html`
  (same full-width template as About); hero banner, then the `contact-form` pattern (white card with intro) beside
  the `contact-info` pattern (dark sticky `.cc-contact-panel` with icons) in a `.cc-contact-grid`, then the new
  full-width `contact-map` pattern. The page's placeholder social icons were dropped (footer ones remain, still
  `[facebook-url]` placeholders). **Hours**: Mon–Fri 7:00am–7:00pm, Sat 9:00am–5:00pm, Sun closed — in
  `contact-info.php` *and* Rank Math's `opening_hours` (homepage `openingHours` JSON-LD;
  `.thoughts/content/2026-12-03-business-hours.php`). Keep both in sync.
- **Blog and Careers links removed** (user request) from the header nav, footer and the HTML sitemap page
  (`.thoughts/content/2026-12-03-remove-blog-careers-links.php`). The pages still exist and are in the XML sitemap.
- **About page redesign** (`.thoughts/content/2026-12-03-about-page-redesign.php`): own template
  `templates/page-about.html` (header, full-width `post-content` with class `cc-full-width-content`, footer — no
  constrained layout or auto post-title); content is full-width `.cc-section`s with a 1330px `.cc-container`: hero
  banner (H1), story + "At a Glance" `.cc-facts` panel, `.cc-values-grid` cards, `.cc-checklist` credentials. The
  dead `quote-cta` pattern reference is gone.
- New pages: About (`/about/`), Testimonials (`/testimonials/`), Terms of Use (`/terms/`), Accessibility Statement
  (`/accessibility-statement/`), HTML Sitemap (`/sitemap/`, §9.1). Privacy Policy was rewritten from WordPress's
  generic boilerplate to accurately describe what this codebase actually collects/stores/retains (matches
  §19/§14.4 exactly). **None of these three legal pages have had real legal review** — flag that before launch.
- Taxonomy terms seeded: `project_type`, `service_type` (for the 5 services that didn't have one yet),
  `project_city` (+Airdrie/Cochrane/Okotoks), `job_type` (+part-time/contract).
- **Reading settings fixed**: `show_on_front` was `'posts'` with no static front page ever configured, even
  though the theme is built entirely around a custom `front-page.html`. Block themes render `front-page.html` for
  `/` regardless of this setting, so the site *looked* fine, but `is_front_page()`/SEO-plugin homepage detection
  doesn't get the memo — Rank Math was applying its blog-archive title template as a direct symptom. Fixed by
  creating real `Home` and `Blog` pages and setting `page_on_front`/`page_for_posts` — this also fixed `/blog/`,
  which had been a dead 404 link in the header nav since Phase 2.

**SEO:**
- Rank Math installed and active, per explicit user choice — the one "use the recommended plugin" exception to
  this project's otherwise-custom-everything pattern (no ACF, no Gravity Forms).
  > **Gotcha**: Rank Math's entire frontend output (titles, meta description, Open Graph, JSON-LD) is silently
  > disabled — no error, no admin notice — until the `rank_math_registration_skip` option is set, because
  > `init_frontend()` bails before instantiating `RankMath\Frontend\Frontend` if it's not set. Installing via
  > WP-CLI skips the setup wizard that normally sets this, so a WP-CLI-only install needs
  > `wp option add rank_math_registration_skip true` or its frontend never does anything.

  Configured: Local SEO (real NAP data, GeneralContractor business type, Contact page linked) — verified live, the
  homepage outputs a real `GeneralContractor`/`Organization` JSON-LD node. Breadcrumbs turned on (were off by
  default, meaning no `BreadcrumbList` schema anywhere). WordPress core's native XML sitemap (`/wp-sitemap.xml`)
  works correctly.
- **Service, FAQPage and JobPosting schema (§23.8)** — generated by our own code, not Rank Math's per-post
  dropdown, since the free version has no built-in generator for those types. `includes/class-seo-schema.php`
  (`CC_SEO_Schema`) hooks the **public** `rank_math/json_ld` filter and builds real schema from
  `cc_short_description`/`cc_faq`/`cc_location`/`cc_closing_date`/the `job_type` taxonomy. Soft integration: if
  Rank Math isn't active, the class is simply inert. Verified live on a service page and a temporary test job
  posting.
- **GA4 (§23.9)** — wired up, but inert until a real Measurement ID exists. `inc/analytics.php` enqueues `gtag.js`
  only when **both** a Measurement ID is set **and** a `cc_analytics_consent=1` cookie is present. `forms.js`
  dispatches a generic `cc:lead-submitted` DOM event on successful submission (so it doesn't need to know
  analytics exists); `analytics.js` turns that into `generate_lead`/`contact_form_submit`/`job_application_submit`
  GA4 events, and tracks `tel:`/`mailto:` link clicks site-wide. Verified end-to-end with Playwright (stubbed
  `googletagmanager.com`, reading `window.dataLayer` directly). UTM capture into the lead record was already done
  in Phase 3.
- **Google Business Profile**: the real link now replaces the placeholder on the Contact page, and is also set as
  a Rank Math `social_additional_profiles` entry so the homepage's `Organization` schema carries it as `sameAs`.
- **Not applicable from §23.8/§23.9**: a 301 redirect map (no site migration); `robots.txt` staging/production
  rules (this is local dev, not a deployed environment).

### Phase 6 — Performance, Security and Accessibility (underway)

- **Cookie consent banner** (§19, §23.12) — `inc/cookie-consent.php` renders a simple Accept/Decline banner via
  `wp_footer` (skipped server-side once a choice exists), setting the `cc_analytics_consent` cookie
  `inc/analytics.php` checks. Verified end-to-end with a real GA4 Measurement ID.

**Security hardening** (`includes/class-security.php`, new):

- **XML-RPC**: `xmlrpc_enabled => false` alone does **not** disable the endpoint — confirmed live that
  `system.listMethods` still returned every method afterward. Hooking `xmlrpc_methods => []` (strips every
  registered method) is what actually removes the attack surface.
- Baseline security headers via `send_headers`: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  and `Strict-Transport-Security` gated behind `is_ssl()` (HSTS is never safe to send over local HTTP; starts
  automatically once production HTTPS exists).
- **No Content-Security-Policy**, despite §23.11 listing CSP "where feasible" — every pattern file relies on
  inline `style="..."` attributes, so a CSP without a broad `style-src 'unsafe-inline'` exception would break the
  site's visual design. Migrating inline styles to classes first is separate, larger work.
- Login-attempt rate limiting reuses the salted-IP-hash pattern from lead rate-limiting, in its own transient
  bucket (5 attempts / 15 minutes).
  > **Gotcha**: hooking `authenticate` at priority 1 doesn't work — `wp_authenticate_username_password()`
  > (priority 20) only short-circuits for an existing `WP_User`, not a `WP_Error`, so an earlier lockout error
  > just gets silently overwritten by core's "incorrect password" error. The filter has to run at priority 30 to
  > actually be the value `wp_signon()` receives.

  Verified live: 6 failed logins → 7th attempt blocked; a correct login clears the counter.
- 2FA: installed WordPress.org's official `two-factor` plugin (same "use a real plugin for something
  security-critical" reasoning as Rank Math). Ships as an `admin_notices` nudge, not a hard block — hard-enforcing
  against a single shared local-dev account risks a real lockout. Actual enforcement is a follow-up once real
  staff accounts exist.
- Automated core updates: `WP_AUTO_UPDATE_CORE` is undefined, so WordPress's own default already applies.
- Code review for escaping/nonces/capability checks: spot-checked every REST `permission_callback`,
  `current_user_can()`/`check_admin_referer()`/`wp_verify_nonce()` call, and the Sales-role row-scoping — all
  consistent. WPCS already enforces escaping/sanitization mechanically.

**Accessibility audit** — automated (axe-core via Playwright) across all 15 public page templates, iterated to
zero violations on every one. Real findings, in order fixed:

1. **Color contrast (serious, nearly every page)**: the brand accent orange (`#e8672b`) was ~3.3–3.5:1 against
   white/off-white — short of WCAG AA's 4.5:1. `theme.json` defined three tokens: `accent` (darkened to pass
   against white *and* off-white), `accent-dark` (hover state), and `accent-on-dark` (the brighter original,
   which passes AA the other direction) for text on dark backgrounds (`.cc-hero`, `.cc-footer`,
   `.cc-dark-section`). **These three values, plus `charcoal`/`charcoal-darker`, were revised again in the
   [visual refresh](#visual-refresh--color-palette-and-typography) below — the three-token architecture is
   unchanged, only the hex values are newer.**
2. **Landmark nesting + a functional discovery**: `parts/header.html`/`parts/footer.html` had their own literal
   `<header>`/`<footer>` tags, but `theme.json`'s template-part `"area"` declarations *already* wrap them in
   semantic `<header>`/`<footer>`, producing invalid double-nested landmarks. Fixed by changing the inner tags to
   plain `<div>`. **While fixing this, discovered WordPress core's "Skip to content" link targets a `<main>`
   element that never existed on 8 of our 12 templates** — silently non-functional the entire time.
3. **Missing `<main>` landmark** — fixed on all 8 affected templates (`front-page`, `single-service`,
   `single-project`, `archive-service`, `archive-project`, `single-job_posting`, `archive-job_posting`, `404`) by
   wrapping each template's body in literal `<main>`/`</main>` tags.
4. **Critical: missing accessible names** — the project-archive filter `<select>` elements had no label (added
   `<label class="screen-reader-text">`, a new utility class); the gallery lightbox trigger `<button>` relied on
   the wrapped image's alt text, empty for 5 attachments seeded before the Phase 5 alt-text helper existed —
   fixed both the data and the code (added an explicit `aria-label`).
5. **Heading order** — footer's `<h4>` demoted to `<h2>`; `page.html` now renders a real `<h1>`; the
   service/project-archive grids got a `screen-reader-text` `<h2>` inserted before them.

**Performance**: no new code needed — confirmed the theme already does most of §23.10 correctly by default.
Fonts were originally system fonts only (zero webfont requests); the [visual refresh](#visual-refresh--color-palette-and-typography)
below self-hosts two real webfonts instead, so that's no longer true as written. Images get WP core's automatic
responsive `srcset`/`sizes` plus `loading="lazy"`. All theme scripts load `in_footer`. Only three plugins are
active (`6ft8-core`, `seo-by-rank-math`, `two-factor`). Measured via Playwright's Navigation Timing API on
localhost (not a substitute for real field data once a production domain exists): ~280ms FCP, 7 requests, 13KB
transferred for the homepage document.

**Backup and restore test** (§23.10/§19): verified a real `mysqldump`/`mysql` cycle against the Docker `db`
service — dumped, corrupted a known value, restored, confirmed both the corruption was reverted and existing
content was untouched. This proves the *mechanism* works; it is not a substitute for a real automated, offsite
backup schedule.

**Deferred — all genuinely need a real production host, not more local-dev code**: a CDN; a full edge/network-level
WAF; uptime and error monitoring; file-permission hardening; an image-optimization service like
ShortPixel/Imagify.

### Visual refresh — color palette and typography

*(code complete; browser-verified 2026-12-03 except the Lighthouse comparison)*

- **Trigger**: an explicit user request to pull design inspiration from a third-party reference WordPress theme
  (ReacTheme's "Elevate" construction/renovation demo) — colors and fonts were extracted from that page's actual
  served CSS, not guessed from a screenshot.
- **First real use of this project's Research → Design → Plan → Implement pipeline** (see
  [Workflow Tooling](#workflow-tooling)): a research doc
  (`.thoughts/research/2026-12-03-reference-theme-colors-fonts.md`), a design doc with real WCAG contrast math
  (`.thoughts/design/2026-12-03-color-font-refresh.md`), and a 3-phase plan
  (`.thoughts/plan/2026-12-03-color-font-refresh/`).
- **Color tokens updated in `theme.json`**:

  | Token | Old | New |
  |---|---|---|
  | `accent` | `#b95222` | `#bb4c00` |
  | `accent-dark` | `#a3441a` | `#9a3f00` |
  | `accent-on-dark` | `#e8672b` | `#ff6600` |
  | `charcoal` | `#161616` | `#0c0a0a` |
  | `charcoal-darker` | `#0d0d0d` | `#040404` |

  The reference site's literal accent (`#ff6600`) fails WCAG AA on light backgrounds (2.94:1 on white) —
  `#bb4c00` keeps that color's exact hue/saturation and only reduces lightness, independently re-verified to pass
  (5.06:1 on white, 4.68:1 on off-white). The three-token light/dark architecture from the Phase 6 audit above is
  unchanged, only the values are newer.
- **Fonts self-hosted for the first time on this project** — Archivo (headings) and Titillium Web (body), via
  `theme.json`'s native `fontFace` array / `WP_Font_Face` API (WordPress 6.1+), not a live Google Fonts `<link>` —
  keeps zero third-party runtime requests, consistent with this project's "custom everything" pattern. Font
  binaries live in `wp-content/themes/6ft8-theme/assets/fonts/`: `Archivo-Variable.woff2` (weight axis 100–900),
  `TitilliumWeb-Regular.woff2`, `TitilliumWeb-Bold.woff2`, plus `FONTS-LICENSES.txt` (both SIL OFL 1.1). No
  `functions.php` change was needed.
- **Gotcha** (see the matching [Non-Obvious Design Rules](#non-obvious-design-rules) entry): Google Fonts' CSS2
  API now serves Archivo only as a single variable-font WOFF2 covering its full weight range; requesting three
  discrete weights returned the *same* file three times under three query strings — rendered correctly but
  silently tripled the download. Fixed with one `fontFace` entry using CSS Fonts Level 4 weight-*range* syntax
  (`"fontWeight": "100 900"`). Titillium Web was unaffected — still distributed as genuine per-weight static
  files.
- **Verification status**: `theme.json` JSON validity, PHPCS (42/42 clean), and a live `curl` of the rendered
  `<head>` across five page types all confirm the new color custom properties and correct `@font-face` rules —
  zero requests to Google's servers. **Browser re-verification done (2026-12-03, Claude in Chrome)**: axe-core
  4.14 across 19 public pages at both 1280px and 375px — zero violations after the fixes listed under
  [Post-refresh browser QA](#post-refresh-browser-qa-fixes) below; the new palette itself produced no contrast
  failures. 375px reflow: no horizontal overflow on any page, Archivo headings wrap cleanly. **Still not done**:
  a Lighthouse CLS/FCP comparison against the Phase 6 baseline.

#### Post-refresh browser QA fixes

- **Critical, pre-existing since the theme's first commit: every lead form had no submit button on mobile.**
  `.cc-header__cta` is reused as the generic button class far outside the header (form submit buttons in
  `quote-form.php`/`contact-form.php`/the job application form, hero/footer/404 buttons), but the `max-width:
  781px` media query hid it unscoped — so below 782px the quote, contact and job-application forms were
  unsubmittable. Fixed by scoping the rule to `.cc-header__bar > .cc-header__cta`. See the matching
  [Non-Obvious Design Rules](#non-obvious-design-rules) entry.
- Social icon links (`parts/footer.html`, `inc/patterns/contact-info.php`): visible abbreviations ("yt", "in") are now
  `aria-hidden`, with the full network name in a `screen-reader-text` span instead of an `aria-label` that didn't
  contain the visible text (axe `label-content-name-mismatch`). Their `href`s are still `[youtube-url]`-style
  placeholders awaiting real profile URLs.
- Process-step watermark numerals (`inc/patterns/process-steps.php`): rendered via `::before { content:
  attr(data-index) }` rather than as text — they're pure decoration (WCAG 1.4.3 exemption) at ~1.1:1 contrast;
  `aria-hidden` alone doesn't stop axe's contrast check.
- `templates/single-post.html`: `<main>` now wraps the post-meta header and related posts too, not just the
  content (axe `region`).

### Interaction effects (reference-theme behaviours)

*(done and browser-verified 2026-12-03)* — second use of the Research → Design → Plan → Implement pipeline:
`.thoughts/research|design|plan/2026-12-03-reference-theme-interactions*`. The user asked to match the
*behaviour* of the same ReacTheme "Elevate" demo used for the visual refresh; it was observed live in Chrome and
re-implemented as original vanilla CSS/JS — no jQuery/AOS/Swiper/counterUp (the reference's stack).

- **`assets/js/interactions.js`** (new, site-wide, in footer, no deps): header scroll state
  (`.cc-header--scrolled` past 50px → bar 88→72px + shadow; `--cc-header-height`/`main` margin deliberately
  unchanged, so no CLS), a JS-injected back-to-top button (offsets itself above the cookie banner while it's in
  the DOM), hero scroll-indicator smooth scroll, scroll-reveal, and stats count-up.
- **Buttons**: `.cc-header__cta` gets a slide-up `::before` fill (`isolation: isolate` + `z-index: -1` so it paints
  above inline backgrounds but below text). Already-orange CTAs carry `cc-header__cta--accent` → charcoal fill on
  light backgrounds, white fill + charcoal text inside `.cc-hero`/`.cc-footer`/`.cc-dark-section`/`.cc-cta-banner`.
- **Cards**: image zoom on hover (service 1.05, project 1.05, team `.cc-card__photo` 1.15 over 1.3s), titles →
  accent. Project cards (homepage, archive, "Projects Like This One") now render the featured image with
  `alt=""` — the card's own title already names it (axe `image-redundant-alt`).
- **FAQ**: exclusive-open via `<details name="...">`, height animated with `::details-content` +
  `interpolate-size` (Chromium/Safari; Firefox snaps — graceful).
  In why-choose-us the grid is `align-items: start` and the image is `.cc-why-media` (fixed 4:3, top-aligned
  with the H2, matching the reference) — a vertically centred image drifted ~13px on every FAQ click as the
  column height animated. It's still a gradient placeholder until a real photo exists.
- **Later layout tweaks (user requests)**: the stats bar has a `.cc-stats-bar__inner` 1330px content container
  (content-box, matching the other sections' `max-width:1330px` + side padding) inside the full-bleed dark band;
  the process section is now a dark band (`.cc-process-section.cc-dark-section` wrapper in
  `process-steps.php`, inverted palette in `style.css`) — on service pages it sits right above the footer, which
  stays distinguishable because the band is `charcoal` and the footer `charcoal-darker`.
- **Scroll-reveal**: `data-cc-reveal` (+ optional `data-cc-reveal-delay`) on section eyebrows/H2s in 6 patterns.
  Progressive enhancement: hidden only under `html.cc-reveal-ready` *and* `prefers-reduced-motion:
  no-preference`; elements in view at load or already scrolled past (End key, restored scroll) reveal
  immediately. **Counters**: `.cc-count[data-cc-count][data-cc-suffix]` in `stats-bar.php`; the real value stays in
  a `screen-reader-text` span, animated digits are `aria-hidden`.
- **Reduced motion**: every transition is either in the single `@media (prefers-reduced-motion: reduce)` block at
  the end of `style.css` or lives inside a `no-preference` block — keep it that way when adding motion.
- **Testimonial carousel** (`cc/testimonial`, homepage): the 3 newest Google reviews in a native CSS scroll-snap
  track (`.cc-carousel__track`, works without JS); `initCarousels()` in `interactions.js` adds prev/next arrows and
  dots synced to scroll position. **No autoplay** on purpose — auto-advancing content needs a pause control (WCAG
  2.2.2). `.cc-carousel__slide` must stay `position: relative`: absolutely positioned `screen-reader-text` spans in
  off-screen slides otherwise escape the track's overflow clip and widen the page (caught as 806px scrollWidth at 375px).
- **Verified** with Claude in Chrome: axe-core 4.14 zero violations on 20 pages at 1280px and 375px, no JS errors,
  no 375px overflow, each effect measured (header height, FAQ height samples, counter values, hover transforms).

**Next step**: finish Phase 6's deferred items once real hosting exists, then Phase 7 (QA, staff training, launch,
post-launch monitoring). All code-level work through Phase 5 is done.

---

## Workflow Tooling

Project follows a Research → Design → Plan → Implement workflow:

- `.claude/agents/` — subagent definitions for each stage (`researcher.md`, `designer.md`, `planner.md`,
  `developer.md`), adapted to this project's actual stack and spec.
- `.claude/commands/` — project-specific slash commands (`/research`, `/design`, `/plan`, `/implement`).

---

## Product (One-Paragraph Summary)

6ft8 Construction's website is a lead-generation and credibility site: visitors browse services and completed
projects, read testimonials, and submit a quote request or contact message. Leads are stored in MySQL, emailed to
staff, and managed from the WordPress dashboard. Staff can edit content, publish projects, and manage leads
without a developer. MVP excludes e-commerce, a client portal, online estimates, multi-language support, and CRM
integration (CSV export only) — see spec §4.

---

## Planned Architecture

**Stack**: WordPress (latest stable) + PHP 8.2+ + MySQL 8/MariaDB 10.6+ (utf8mb4) + a custom block theme + a
custom plugin for everything content-type- and lead-specific. No page builder (Elementor/Divi) — performance cost
(§6.2).

### Repo layout

Per spec §8:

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
      includes/class-google-reviews.php  # live Google reviews via Places API
                                          # (testimonial carousel + page)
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
      inc/dynamic-blocks.php    # server-rendered blocks, project/job_posting
      inc/archive-filters.php  # archive query filtering, consent-gated GA4
      inc/analytics.php        # loading, and the cookie consent banner
      inc/cookie-consent.php   # that unlocks it (§23.9/§23.12)
      templates/            # front-page, single/archive for service,
                            # project and job_posting, single-post, index,
                            # page, 404
      parts/                # header, footer
      inc/patterns/         # one file per reusable Home section (not patterns/ —
                            # see Non-Obvious Design Rules)
      assets/css|js/fonts/  # js/interactions.js: header scroll state, back-to-top,
                            # scroll-reveal, counters (site-wide)
```

### Core data flow

The single happy path the MVP must support (§28):

```
Visitor finds site → views services/projects → submits quote request → lead stored + emailed → staff follows up from dashboard
```

### Background tasks

Canonical hook names (§18.2), scheduled via `CC_Scheduler` — keep these stable. `cc_send_staff_notification` and
`cc_send_client_confirmation` are *intentionally* not on the recurring schedule — `CC_Lead_Handler::submit_lead()`
fires them synchronously via `do_action()` on form submit (to meet the 1-minute notification target in spec
§25.5), and the detail-view "resend" buttons / REST `resend-email` endpoint fire them the same way. **All 9 hooks
are scheduled, registered, and have real callback bodies** (verified via `wp cron event list` / `wp cron event
run`).

| Hook | What it does |
|---|---|
| `cc_send_staff_notification` / `cc_send_client_confirmation` | Fired synchronously on submit/resend, not on a schedule — see above. |
| `cc_retry_failed_emails` | `CC_Notifications::retry_failed_emails()` re-sends `wp_cc_email_log` rows with `status = 'failed'`, dispatching by template name (covers all 6 templates). |
| `cc_remind_unactioned_leads` (§11.3) | Emails the assignee (or admin) for any lead still `status = 'new'` after 24 hours. No dedicated "reminder sent" column — idempotency is checked via `CC_Leads_DB::has_event()` against `wp_cc_event_log` instead. |
| `cc_purge_spam_leads` (§11.4/§19) | **Permanently** deletes leads marked `is_spam = 1` older than `spam_days` (default 30), including attachments and notes. A real retention purge, distinct from the admin "delete" action — see [Non-Obvious Design Rules](#non-obvious-design-rules). |
| `cc_anonymize_old_leads` (§19) | Clears PII on `lost`/`archived` leads older than `lead_anonymize_months` (default 24), keeps the row. Idempotent: an already-anonymized row has `email = ''`, excluded by the selection query. |
| `cc_purge_expired_attachments` (§19) | Deletes attachment files + rows older than `attachment_months` (default 12) for any lead **not** `status = 'won'`. |
| `cc_close_expired_job_postings` (§9.8) | Flips `cc_is_active` to `false` for any `job_posting` whose `cc_closing_date` has passed. |
| `cc_weekly_leads_summary` (§18.2) | Emails the admin a digest (new leads in the last 7 days, by type/status). Scheduled on WP's generic `weekly` interval, not pinned to "Monday 8:00 local" as §18.3 recommends. |

### REST routes

All registered in `CC_REST_API` and fully implemented, verified live end-to-end (§16): the public `/leads` and
`/applications` endpoints (validation, spam/rate-limit/duplicate handling, file uploads) and all 6 admin endpoints
(`get_leads`, `get_lead`, `update_lead`, `add_note`, `resend_email`, `export_leads`, plus the authenticated
`attachments/{id}` download). `/projects` (a filterable project query) is still a `501` stub — the theme's
`pre_get_posts`-based archive filtering covers the same need server-rendered.

---

## Non-Obvious Design Rules

These come from the spec, or from bugs caught while building this, and are easy to get wrong.

### Theme, templates & blocks

- **The archive-template dynamic blocks (`cc/service-archive-grid`, `cc/project-archive-grid`) loop the global
  `$wp_query`** (`global $wp_query; while ( $wp_query->have_posts() ) { ... }`), not a fresh `get_posts()` call —
  unlike every other render-callback in `inc/dynamic-blocks.php`. Required so core pagination and
  `pre_get_posts` filtering (`inc/archive-filters.php`) keep working; a second query here would silently return
  the right posts but break both. `cc_filter_project_archive_query()` guards with
  `$query->is_main_query() && $query->is_post_type_archive( 'project' )` for the same reason.
- **`theme.json` custom properties use a double hyphen between category and slug** —
  `--wp--preset--color--accent`, not `--wp--preset--color-accent`. Getting this wrong fails silently (no console
  error, color/font just doesn't apply) — broke nearly every custom color/font in the theme once already.
- **A `service` post has no direct relation to projects/testimonials.** `service_type` taxonomy only attaches to
  `project`/`testimonial` (§14.2), not to `service` itself. `cc_find_service_type_term()` works around this by
  matching a service's post slug to a `service_type` term of the same slug — a convention, not something the spec
  states explicitly. Keep service slugs and their matching term slugs in sync.
- **"Services Used" on a single project reuses the `service_type` terms already attached to that project** —
  there is no separate "services used" field in §14.3 despite §9.4 asking for one.
- **"Team credits" on the single-project page (§9.4) has no backing field or relation anywhere in the data
  model.** It's intentionally not rendered rather than faked.
- **A `theme.json` `fontFace` entry's `fontWeight` can be a CSS Fonts Level 4 weight *range* string** (e.g.
  `"100 900"`), not just a single value — required when self-hosting a variable font. Google Fonts' CSS2 API now
  serves some families (Archivo, confirmed) only as a single variable-font WOFF2 covering a wide weight axis;
  requesting several discrete weights returns the *same* file multiple times under different query strings. One
  `fontFace` entry with the font's real axis range as `fontWeight` fixes it — confirmed against both Google's
  generated CSS and the font binary's `fvar` table. Titillium Web is unaffected — still distributed as genuine
  per-weight static files.

- **`.cc-header__cta` is the theme's generic button class, not header-only** — it's reused for form submit
  buttons, hero/footer CTAs and 404 links. Any style meant only for the header's own CTA must be scoped
  (`.cc-header__bar > .cc-header__cta`); an unscoped `display: none` once hid every lead form's submit button on
  mobile.

- **Pattern files live in `inc/patterns/`, not the theme's `patterns/` folder.** WordPress auto-scans
  `patterns/` and expects each file to start with a `Slug:` header comment; these files instead `return` an
  array and are registered manually in `functions.php`, so core logged (and, with debug display on, printed onto
  every page) a "'Slug' field missing" notice for each one whenever the pattern cache was rebuilt. Don't move
  them back, and add new ones to the `$patterns` list in `functions.php`.
- **Hover background changes on `.cc-header__cta` must come only from the sliding `::before` fill.** An instant
  `:hover { background: … }` on the button itself recolours it before the fill moves, hiding the slide (the
  "Request a Quote" buttons snapped while inline-background buttons slid). Instant swaps belong only in the
  `prefers-reduced-motion: reduce` block.
- **`.cc-hero__panel` is `box-sizing: border-box` with the header height in its top padding.** With content-box
  sizing its `min-height: 100vh` plus padding made it taller than the hero, so the vertically centred text sat
  low under the fixed header. The split hero uses `min-height` (not `height`) so short viewports don't clip it.
- **`main { margin-top: var(--cc-header-height) }` never applies** — `.wp-site-blocks > * { margin-block-start: 0 }`
  out-specifies it, so inner-page content starts behind the fixed header. Page-top `.cc-cta-banner` heroes carry
  the header offset themselves (`margin-top: var(--cc-header-height)`); inside block-rendered post content core's
  `:root :where(.is-layout-flow) > :first-child` (0,2,0) zeroes it, hence the higher-specificity
  `main .cc-full-width-content > .cc-cta-banner` rule.
- **Inline `!important` beats every stylesheet rule, including stylesheet `!important`.** Many buttons carried
  `style="background:...;color:#fff !important"`, which made a hover text-colour override impossible from CSS
  (white text on a white hover fill). Put colours on a class (e.g. `cc-header__cta--accent`), not inline styles,
  on anything that needs a hover state.
- **A `<details>` element's body can't be animated from `<details>` itself** — its non-summary content renders in
  the UA `::details-content` slot, which is content-visibility-toggled. `grid-template-rows: 0fr→1fr` on
  `<details>` silently does nothing; animate `::details-content` `block-size` with `interpolate-size:
  allow-keywords` and `content-visibility … allow-discrete` instead.
- **`aria-label` is prohibited on a role-less `<div>`/`<span>`** (axe `aria-prohibited-attr`) — use a
  `screen-reader-text` span for an accessible value instead.

### Leads, admin & permissions

- **`wp_cc_leads.service_id` doubles as the job_posting ID for `job_application` leads.** §14.4's schema only
  documents it as "wp_posts.ID of service"; there's no separate column for which posting an application targets.
  `CC_Lead_Handler::submit_application()` writes the (optional) `job_posting_id` there, and `CC_Lead_Admin`'s
  detail view swaps the row's label to "Position Applied For" when `lead_type === 'job_application'`. A general
  application leaves it `null`.
- **`budget_range` is hidden from public display by default** on both leads (§15) and projects (§14.3) — don't
  surface it in a template without checking this is actually wanted. The public quote form no longer collects it.
- **Leads never store raw IP addresses** — only a salted hash (`ip_hash = hash('sha256', $ip . wp_salt('auth'))`),
  used for rate limiting (§19, §11.4).
- **The Sales role's "assigned leads only" restriction is row-level application logic, not a WordPress
  capability.** `edit_cc_leads` just grants access to the feature generally. `CC_Lead_Admin::current_scope_user_id()`
  implements the actual scoping (current user's ID unless administrator/editor) and is applied consistently via
  the shared `deny_unless_accessible()` helper across the list table, detail view, CSV export, and every REST
  endpoint.
- **`created_at` is stored in site-local time** (`current_time('mysql')`), not UTC. Any cutoff/lookback comparison
  must compute the cutoff via `current_time('timestamp')`, not `time()`/`gmdate()` — mixing the two silently
  breaks the comparison with no error (this broke rate limiting and duplicate detection entirely the first time).
  Grep for `current_time( 'timestamp' )` in `class-leads-db.php` for the pattern to copy.
- **A custom `wp-admin` page callback (via `add_menu_page()`) cannot redirect or change response headers from
  inside the callback** — `admin-header.php` has already sent the HTML/200 status by then.
  `CC_Lead_Admin::render_detail_view()` processes its POSTs inline and re-renders the same page with a success
  notice, rather than post-redirect-getting. CSV export is a separate `admin_post_cc_export_leads` handler for the
  same reason — a bulk action runs inside the already-rendering list page and could never send
  `Content-Type: text/csv` in time.
- **The leads "delete" bulk action is a soft-delete** (`status` → `archived`), never a hard SQL `DELETE` — rows
  must never disappear, since `wp_cc_lead_notes`/`wp_cc_event_log` reference them by ID (§13.2). **This is
  different from `cc_purge_spam_leads`**, which *does* hard-delete, cascading notes and attachments — §11.4/§19
  explicitly say spam is deleted after the retention window, a distinct, intentional policy from the admin UI's
  casual "delete." Lost/archived leads past the *anonymization* window are anonymized, not deleted, for the same
  "rows must survive" reason.
- **`uninstall.php` must never delete lead data** unless an admin has explicitly opted in via the
  `cc_core_delete_data_on_uninstall` option — there is no UI for that option yet, so uninstalling today always
  preserves data.

### Email templates

- **A closing PHP tag (`?>`) swallows exactly one trailing newline.** `templates/emails/*.php` had spots where a
  label line sat in its own `<?php ?>` block immediately followed by another block with no blank line between
  them — PHP eats that one newline, running the label straight into the content with no separator. Fixed by
  keeping the label and the following output in the *same* `<?php ?>` block with an explicit `"\n"` in the
  string, rather than relying on source whitespace between tags.
- **Email templates rendered via `extract()` + `include` need explicit newlines.** Several `printf()` calls back
  to back inside one `<?php ?>` block with no literal text between them produced output with no line breaks at
  all — each format string now ends in `\n` explicitly.

### Testing

- **No automated tests exist yet**, despite PHPUnit being listed as a to-do in the spec's own task breakdown
  (§23.1, §23.13) — that's a planned checklist item, not something already set up. Everything above was verified
  by hand (WP-CLI, curl, and Playwright screenshots) rather than an automated suite.

---

## Status / Choice Enums

Status values are defined in §15 of the spec. Use the exact string values when writing code that touches them:

`lead_type`, `lead_status`, `lead_priority` (now just `high`/`normal` — `low` was removed since no rule ever
produced it), `contact_method`, `project_type`, `budget_range`, `start_timeframe`, `email_status`.

---

## Commands

Docker is required; there is no non-Docker local setup documented (see `README.md` for first-time install steps).

```bash
docker compose up -d                                   # start MySQL + WordPress
docker compose run --rm wpcli wp <command>              # any WP-CLI command against the running stack
docker compose logs wordpress --tail 50                 # check for PHP errors/warnings
docker compose down                                      # stop (add -v to also drop the DB volume)
```

**Linting** (PHPCS/WPCS via Composer, config in `phpcs.xml.dist`):

```bash
composer install                                         # one-time, per clone
./vendor/bin/phpcs --standard=phpcs.xml.dist              # check
./vendor/bin/phpcbf --standard=phpcs.xml.dist             # auto-fix what it can
```

**WP-CLI checks** when changing CPTs/taxonomies/cron:

```bash
docker compose run --rm wpcli wp post-type list --fields=name,public
docker compose run --rm wpcli wp taxonomy list --fields=name,hierarchical,object_type
docker compose run --rm wpcli wp cron event list --fields=hook,next_run_relative,schedule
docker compose run --rm wpcli wp cron event run <hook>          # trigger a scheduled task on demand
```

**Authenticated admin REST calls** — calling an authenticated `cc/v1/admin/*` endpoint with `curl` needs both the
login cookie **and** a REST nonce (cookie auth alone 401s with `rest_cookie_invalid_nonce` — this is WP core's
CSRF protection, not a bug):

```bash
COOKIEJAR=$(mktemp)
curl -s -c "$COOKIEJAR" -b "$COOKIEJAR" -L -X POST "http://localhost:8080/wp-login.php" \
  --data-urlencode "log=<user>" --data-urlencode "pwd=<pass>" --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=http://localhost:8080/wp-admin/" --data-urlencode "testcookie=1" -o /dev/null
NONCE=$(curl -s -b "$COOKIEJAR" "http://localhost:8080/wp-admin/admin-ajax.php?action=rest-nonce")
curl -s -b "$COOKIEJAR" -H "X-WP-Nonce: ${NONCE}" "http://localhost:8080/wp-json/cc/v1/admin/leads"
```

**Sales-role row scoping** — create a second user and check the same way:

```bash
docker compose run --rm wpcli wp user create sales.rep sales.rep@example.com --role=cc_sales --user_pass='...' --display_name="..."
```

No test suite exists yet (see [Non-Obvious Design Rules](#non-obvious-design-rules)). Until one exists, verify
changes by activating the plugin/theme, checking `docker compose logs wordpress` for PHP errors, and loading the
relevant page — for admin screens specifically, log in via Playwright/curl as above rather than assuming a code
read is enough. Several real bugs here (the local-time/UTC mismatch, the broken email templates, the post-submit
form not hiding) were only caught by actually exercising the feature in a browser.

**Deploy package** (production is GoDaddy cPanel hosting — full steps in `README.md` → Deploying):

```bash
rm -rf deploy && scripts/build-deploy-package.sh [https://www.6ft8construction.com]
```

DB-only content (pages, settings, routing, Rank Math) only reaches production through this export — re-running
the `.thoughts/content/` scripts is for rebuilding a local DB, not for deploying. Lead data is never shipped.
