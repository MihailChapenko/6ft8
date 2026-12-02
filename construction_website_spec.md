# [6ft8] Construction Website - Final Project Specification and Execution Plan

**Version:** 1.0
**Date:** 2026-12-02
**Primary stack:** WordPress, MySQL (MariaDB-compatible), PHP, custom theme + small custom plugin
**Initial market:** Residential and commercial construction clients in the company's service area

> Placeholders in [brackets] (company name, domain, service area, phone) must be replaced before build starts.

---

## 1. Project Overview

[6ft8] Construction needs a professional, fast, search-friendly website that presents its services and past
projects, builds trust, and turns visitors into qualified quote requests.

The site is a lead-generation and credibility website. Visitors browse services and completed projects, read
testimonials, and submit a quote request or contact message. Leads are stored in MySQL, emailed to staff, and managed
from the WordPress dashboard.

The internal operations interface is the WordPress admin area. Staff can edit pages, publish projects, manage leads and
update team and testimonial content without a developer. An online store, client portal or estimating tool can be added
later once the core site is validated.

---

## 2. Product Goals

The website should:

1. Present the company's services clearly (one page per service).
2. Showcase completed projects in a filterable gallery with before/after images.
3. Let visitors request a quote through a structured, multi-field form.
4. Store every lead in MySQL and notify staff by email immediately.
5. Send visitors an automatic confirmation email.
6. Build trust with testimonials, certifications, licences, insurance and team pages.
7. Rank for local search ("[Renovation] in [Calgary]") through technical and on-page SEO.
8. Load fast and work well on mobile (most visitors will be on phones).
9. Let non-technical staff update content, projects, testimonials and job postings.
10. Let staff track lead status (new, contacted, quoted, won, lost) in the dashboard.
11. Meet accessibility (WCAG 2.1 AA) and Canadian privacy/anti-spam expectations.
12. Provide analytics on visits, form submissions and phone-call clicks.

---

## 3. MVP Scope

The MVP will support:

- Single-language (English) public marketing website.
- Pages: Home, About, Services (overview + individual pages), Projects (archive + single), Testimonials, Careers,
  Contact, Request a Quote, Blog/News, Privacy Policy, Terms, 404.
- Custom post types for Services, Projects, Testimonials, Team Members and Job Postings.
- Project gallery with filters by service type and location.
- Quote request form with file/photo upload.
- Contact form.
- Lead storage in a custom MySQL table plus email notification.
- Lead management screen in WordPress admin (status, notes, assignment, CSV export).
- Spam protection (honeypot, reCAPTCHA/Turnstile, rate limiting).
- Click-to-call and click-to-email tracking.
- Google Maps embed and Google Business Profile links.
- SEO plugin configuration, schema markup (LocalBusiness, Service, Review).
- Cookie consent banner and privacy policy.
- Automated backups, SSL, caching and security hardening.
- Staging site and production site.

---

## 4. Explicitly Out of Scope for MVP

The MVP will not:

- Include an e-commerce store or online payments.
- Include a client login portal or project-tracking dashboard.
- Provide automatic cost estimates or online price calculators.
- Support multiple languages.
- Build a mobile app.
- Integrate with a full CRM or estimating software (export to CSV only).
- Include online booking or calendar scheduling.
- Include live chat or chatbots.
- Include a bidding or tender portal.
- Run paid advertising campaigns (tracking will be ready, campaigns are separate).
- Include membership, forums or community features.

---

## 5. Main Users

### 5.1 Visitor / Prospective Client

The visitor uses the public website.

The visitor can:

- Browse services and projects.
- Filter projects by service type, location and year.
- Read testimonials and about information.
- Submit a quote request with photos or plans.
- Submit a general contact message.
- Call or email the company with one tap.
- Apply for a job posting.
- Read blog articles.

### 5.2 Staff Editor

The editor uses the WordPress admin area.

The editor can:

- Edit page content and publish blog posts.
- Add and edit projects, testimonials, team members and job postings.
- Upload and organize media.
- View and update leads (status, notes).
- Export leads to CSV.

### 5.3 Administrator (Owner / Developer)

The administrator can do everything the editor can, and also:

- Manage users and roles.
- Install and update plugins and themes.
- Configure forms, SEO, caching, security and backups.
- Manage notification recipients and routing rules.
- View audit/activity logs.

### 5.4 System

The system performs:

- Form validation and spam filtering.
- Lead storage in MySQL.
- Email notifications and auto-replies.
- Image optimization and lazy loading.
- Sitemap generation and schema output.
- Scheduled backups and update checks.
- Scheduled data retention clean-up.
- Activity logging.

---

## 6. Recommended Technology Stack

### 6.1 Core

- WordPress (latest stable release)
- PHP 8.2 or newer
- MySQL 8.0 or MariaDB 10.6+ with InnoDB and utf8mb4
- HTTPS everywhere (Let's Encrypt or host-provided certificate)

### 6.2 Theme

- Custom lightweight theme (preferred) or a block theme with a child theme
- Block editor (Gutenberg) with custom block patterns
- Alternative: GeneratePress/Kadence/Astra + child theme if budget is limited
- No heavy page builders (Elementor/Divi) unless required, because of performance cost

### 6.3 Plugins

Core plugins (final selection confirmed in Phase 0):

| Purpose | Recommended plugin |
|---|---|
| Custom fields | Advanced Custom Fields (ACF) or Meta Box |
| Forms | Gravity Forms, WPForms or Fluent Forms (with file upload) |
| SEO | Yoast SEO or Rank Math |
| Caching / performance | WP Rocket or LiteSpeed Cache |
| Image optimization | ShortPixel or Imagify (WebP/AVIF) |
| Security | Wordfence or Solid Security + Cloudflare |
| Backups | UpdraftPlus or host-level backups to offsite storage |
| Anti-spam | Cloudflare Turnstile or Google reCAPTCHA v3 |
| Cookie consent | Complianz or CookieYes |
| Redirects | Redirection |
| SMTP email | WP Mail SMTP with Postmark/SendGrid/Google Workspace |
| Background tasks | Action Scheduler (bundled with many plugins) |
| Activity log | WP Activity Log or Simple History |
| Custom functionality | Company-owned plugin `[company]-core` (CPTs, lead table, admin screens) |

Rule: avoid more than ~15 active plugins; every plugin needs a stated reason.

### 6.4 Analytics

- Google Analytics 4 (via consent-aware tag) and Google Search Console
- Optional: Google Tag Manager for call-click and form-submit events

### 6.5 File Storage

MVP:

- Local `wp-content/uploads` with optimization

Production:

- Same, plus offsite backups; optional CDN (Cloudflare) for static assets
- Lead attachments (client plans/photos) stored outside the public uploads path or with randomized, non-indexable
  names

### 6.6 Hosting

- Managed WordPress host (Kinsta, WP Engine, SiteGround, Cloudways) or a VPS with Nginx + PHP-FPM + MySQL
- Data centre in Canada if available (improves speed and supports privacy expectations)

---

## 7. System Architecture

```text
Visitor (browser / phone)
   |
   v
Cloudflare (DNS, CDN, WAF, Turnstile)
   |
   v
Web server (Nginx/Apache + PHP-FPM)
   |
   v
WordPress
   |
   +--> Custom theme (templates, patterns, styles)
   +--> [company]-core plugin
   |       +--> Custom post types and taxonomies
   |       +--> Lead capture and lead admin screens
   |       +--> REST endpoints / AJAX handlers
   |       +--> Scheduled tasks (retention, reminders)
   +--> Forms plugin
   +--> SEO / cache / security plugins
   |
   +--> MySQL
          |
          +--> WordPress core tables (posts, postmeta, users...)
          +--> Custom table: wp_cc_leads
          +--> Custom table: wp_cc_lead_notes
          +--> Custom table: wp_cc_event_log
```

Outbound services:

```text
WordPress --> SMTP provider (staff alerts, auto-replies)
WordPress --> Google Analytics / Search Console
WordPress --> Google Maps / reCAPTCHA or Turnstile
Nightly   --> Offsite backup storage
```

---

## 8. Code Structure (Theme and Plugin)

Recommended structure:

```text
wp-content/
  themes/
    [company]-theme/
      style.css
      theme.json
      functions.php
      templates/
        front-page.html
        page.html
        single-project.html
        archive-project.html
        single-service.html
        archive-service.html
        single-post.html
        404.html
      parts/
        header.html
        footer.html
        cta-banner.html
      patterns/
        hero.php
        services-grid.php
        project-grid.php
        testimonial-slider.php
        stats-bar.php
        quote-cta.php
      assets/
        css/  js/  img/  fonts/
  plugins/
    [company]-core/
      [company]-core.php
      includes/
        class-post-types.php
        class-taxonomies.php
        class-leads-db.php
        class-lead-handler.php
        class-lead-admin.php
        class-notifications.php
        class-rest-api.php
        class-scheduler.php
        class-activity-log.php
        class-settings.php
      templates/emails/
        staff-new-lead.php
        client-confirmation.php
      uninstall.php
```

Rules:

- Site-specific functionality lives in `[company]-core`, never in the theme, so changing the theme does not remove
  content types or leads.
- All custom code follows WordPress Coding Standards (PHPCS) and uses prepared statements, nonces and escaping.
- No edits to WordPress core or third-party plugin files.

---

## 9. Site Map and Page Specifications

### 9.1 Site Map

```text
Home
About
  Our Story
  Team
  Certifications and Licences
Services
  [Service 1: e.g. Residential Construction]
  [Service 2: e.g. Renovations]
  [Service 3: e.g. Commercial Construction]
  [Service 4: e.g. Design-Build]
  [Service 5: e.g. Project Management]
Projects
  [Project detail pages]
Testimonials
Blog / News
Careers
  [Job detail pages]
Request a Quote
Contact
Privacy Policy
Terms of Use
Accessibility Statement
Sitemap (HTML)
```

Not shown above (built, but intentionally excluded from navigation): 404 and Search Results pages — both
`noindex`, see §20.2.

### 9.2 Home

Sections, in order:

1. Header: logo, main navigation, phone number (click-to-call), "Request a Quote" button (sticky on scroll).
2. Hero: headline, one-sentence value proposition, primary CTA (Request a Quote), secondary CTA (View Projects),
   background image or short muted video.
3. Trust bar: years in business, projects completed, licences, insurance, safety record, association logos.
4. Services grid: 4-6 cards linking to service pages.
5. Featured projects: 3-6 projects with images.
6. Why choose us: 3-4 differentiators.
7. Process: 4-5 steps (consultation, quote, planning, build, handover).
8. Testimonials: 3 featured reviews with star rating.
9. Service area: map and list of cities served.
10. Latest news: 3 recent posts.
11. Final CTA banner and quote form teaser.
12. Footer: contact details, hours, social links, licence number, privacy links.

### 9.3 Service Page (template)

- Hero with service name and short description.
- Overview text (400-800 words, unique per page for SEO).
- What's included / typical scope (list).
- Process for this service.
- Related projects (auto-pulled by taxonomy).
- Related testimonials.
- FAQ block (with FAQ schema).
- CTA: Request a Quote.

### 9.4 Project Archive and Single Project

Archive:

- Grid with filters: service type, project type (residential/commercial), city, year.
- Pagination or "load more".

Single project:

- Title, location (city only, no street address), completion year, size, duration, budget range (optional).
- Gallery with lightbox; before/after slider where available.
- Challenge, solution and result sections.
- Services used and team credits.
- Testimonial from the client (if any).
- CTA and links to next/previous project.

### 9.5 About, Team, Certifications

- Company story, mission, values.
- Team members: photo, name, role, short bio.
- Certifications, licences, insurance, WCB/WSIB (or provincial equivalent) clearance, safety programs (COR or
  equivalent), manufacturer certifications. Show licence numbers where legally appropriate.

### 9.6 Testimonials

- List with name, project, rating, quote, optional photo.
- Link to the related project.
- Review schema only where reviews are genuine and verifiable.

### 9.7 Blog / News

- Categories: Project Updates, Tips and Guides, Company News.
- Author, date, reading time, related posts, CTA at end of each post.

### 9.8 Careers

- List of open positions with title, type, location, summary.
- Job detail page with description, requirements, application form (name, email, phone, resume upload, message).
- JobPosting schema.
- "No openings" state with general application form.

### 9.9 Request a Quote

Form fields:

| Field | Type | Required |
|---|---|---|
| Full name | text | yes |
| Email | email | yes |
| Phone | tel | yes |
| Preferred contact method | radio (phone/email/text) | no |
| Service needed | select (from Services) | yes |
| Project type | radio (residential/commercial) | yes |
| Project location (city / postal code) | text | yes |
| Estimated budget range | select | no |
| Desired start timeframe | select | no |
| Project description | textarea (max 2000 chars) | yes |
| Upload plans/photos | file (max 5 files, 10 MB each; jpg, png, pdf) | no |
| How did you hear about us | select | no |
| Consent to be contacted | checkbox | yes |
| Spam protection | honeypot + Turnstile/reCAPTCHA | yes |

After submission:

```text
Thank you, [Name]. We received your request and will contact you within [1 business day].
```

### 9.10 Contact

- Contact form (name, email, phone, subject, message).
- Phone, email, address, hours, map.
- Links to Google Business Profile and social media.

---

## 10. Product Workflows

### 10.1 Quote Request Workflow

1. Visitor opens Request a Quote (from any CTA).
2. Visitor completes the form and uploads optional files.
3. Browser-side validation runs; Turnstile/reCAPTCHA token is attached.
4. Server validates all fields, nonce, file types and sizes.
5. Spam checks run (honeypot, rate limit, token verification, keyword filter).
6. Lead is saved to `wp_cc_leads` with status `new`.
7. Attachments are stored in a protected folder and linked to the lead.
8. Staff notification email is sent immediately (synchronous first attempt on submit, not queued for the next
   cron tick). If that attempt fails, it is queued for the `cc_retry_failed_emails` task (see §18.3).
9. Auto-reply confirmation email is sent the same way (immediate attempt, queued retry on failure).
10. Visitor sees the thank-you page (tracked as a conversion event).
11. Staff opens the lead in WordPress admin and updates status.

### 10.2 Contact / Job Application Workflow

1. Visitor submits the contact or application form.
2. Validation and spam checks run as in 10.1.
3. Record is saved to the leads table with `lead_type` = `contact` or `job_application`.
4. Email goes to the correct recipient (general inbox or HR).
5. Auto-reply is sent.

### 10.3 Lead Management Workflow

1. Staff opens Leads in the admin menu.
2. Staff filters by status, service, date, source or assignee.
3. Staff opens a lead, reviews details and attachments.
4. Staff assigns the lead to a team member.
5. Staff adds internal notes and changes status:
   `new -> contacted -> site_visit -> quoted -> won / lost`.
6. System logs each change with user and timestamp.
7. Staff exports filtered leads to CSV when needed.

### 10.4 Project Publishing Workflow

1. Editor opens Projects, then Add New.
2. Editor fills project fields and uploads images (auto-optimized).
3. Editor assigns services, project type and city.
4. Editor optionally links a testimonial.
5. Editor saves as draft, previews, then publishes.
6. Sitemap, schema and related-content blocks update automatically.

### 10.5 Content Review Workflow

1. Contributor role submits content for review.
2. Editor reviews, edits and publishes.
3. Admin is notified of failed updates, backups or security alerts.

---

## 11. Business Rules

### 11.1 Lead Routing

```text
quote request, residential  -> residential@[domain]
quote request, commercial   -> commercial@[domain]
contact message             -> info@[domain]
job application             -> careers@[domain]
fallback if recipient fails -> admin email
```

Routing rules are editable in plugin settings (no code change needed).

### 11.2 Lead Priority (optional scoring)

High priority:

```text
Budget >= [threshold] OR commercial project OR start timeframe <= 1 month
```

Normal priority:

```text
All other quote requests
```

Priority is displayed as a label and used for sorting; it never blocks a lead.

### 11.3 Response Targets

```text
Auto-reply: immediately
First human response: within 1 business day
Unactioned lead reminder: leads with status = new after 24 hours trigger a reminder email to the assignee/admin
```

### 11.4 Duplicate and Spam Handling

- Same email + same message within 10 minutes: treated as duplicate, stored once.
- More than 5 submissions per IP per hour: blocked and logged.
- Honeypot filled or token invalid: rejected silently, logged as spam.
- Spam is kept for 30 days for review, then deleted.

### 11.5 Content Rules

- Project pages show city only, never exact street addresses of client homes.
- Client names and photos are published only with written permission.
- Testimonials are genuine and attributable; no fabricated reviews.
- Licence and insurance claims must match current documents; review quarterly.

### 11.6 Messaging Rules

Use:

```text
We will review your request and contact you to discuss next steps.
```

Do not use:

```text
We guarantee a fixed price / We guarantee start dates.
```

No pricing is promised on the site; all quotes are issued after review of the project.

---

## 12. Email Templates

### 12.1 Client Confirmation

```text
Subject: We received your request - [CompanyName]

Hi [Name],

Thank you for contacting [CompanyName]. We received your request for [Service] in [City].

A member of our team will contact you within [1 business day] to discuss your project.

Summary of your request:
Service: [Service]
Location: [City]
Timeframe: [Timeframe]

If your request is urgent, call us at [phone].

[CompanyName]
[Licence number] | [Address] | [Website]
```

### 12.2 Staff Notification

```text
Subject: New [residential/commercial] quote request - [Name] ([City])

Name: [Name]
Phone: [Phone]
Email: [Email]
Service: [Service]
Location: [City / postal code]
Budget: [Budget]
Start: [Timeframe]
Source: [Referral source / UTM]

Description:
[Description]

Attachments: [n files]

Open in dashboard: [admin lead URL]
```

### 12.3 Unactioned Lead Reminder

```text
Subject: Reminder: lead from [Name] still marked New

This lead was received [hours] hours ago and has not been updated.
Open in dashboard: [admin lead URL]
```

---

## 13. WordPress Admin Interface

### 13.1 Admin Menu

The admin menu should expose:

- Dashboard (with a "Leads summary" widget).
- Leads.
- Projects.
- Services.
- Testimonials.
- Team.
- Job Postings.
- Posts, Pages, Media.
- Forms.
- SEO.
- Settings (Company Settings, Notification Routing).
- Activity Log.

### 13.2 Leads Screen

Features:

- List table with columns: date, name, type, service, city, status, priority, assignee.
- Filters: status, type, service, date range, assignee, source.
- Search by name, email, phone, message text.
- Bulk actions: change status, assign, mark as spam, delete (soft-delete — sets `status` to `archived`, see §15;
  rows are never hard-deleted outside the retention jobs in §18, so `wp_cc_lead_notes` and `wp_cc_event_log`
  references stay valid), export CSV.
- Detail view: all submitted fields, attachments (authenticated download), notes timeline, status history.
- Quick actions: reply by email, call (tel link), add note.
- Dashboard widget: new leads this week, conversion counts by status.

### 13.3 Content Screens

- Projects: gallery field, service/type/city taxonomies, featured toggle, linked testimonial, sort order.
- Services: icon, short description, long content, FAQ repeater, related projects.
- Testimonials: name, role/project, rating, quote, photo, permission checkbox, linked project.
- Team: photo, role, bio, order, show-on-site toggle.
- Job Postings: type, location, closing date, description, active toggle.

### 13.4 Company Settings

- Company name, phone, email, address, hours, licence numbers.
- Social media links.
- Service area cities.
- Analytics and tag IDs.
- Notification routing table (see 11.1).
- Global CTA text and phone number (updated once, shown everywhere).

### 13.5 Roles and Permissions

| Role | Capabilities |
|---|---|
| Administrator | Everything |
| Editor | Publish content; view and edit leads |
| Sales (custom role) | View and edit assigned leads only; no content or plugin access |
| Author / Contributor | Draft posts and projects for review |

The "assigned leads only" restriction for Sales is row-level, not a WordPress capability — `edit_cc_leads` grants
access to the leads feature in general, but both the leads list table and the REST endpoints in §16.2 additionally
filter/restrict queries to `assigned_to = current_user_id` when the requesting user holds only the Sales role.

---

## 14. Data Model Draft

WordPress core tables store pages, posts, media and users. The items below are custom post types (CPTs), taxonomies and
custom MySQL tables. Actual code must use proper escaping, `$wpdb->prepare()`, indexes and `dbDelta()` migrations.

### 14.1 Custom Post Types

```text
service        (public, archive, slug: /services/)
project        (public, archive, slug: /projects/)
testimonial    (public, no single page by default)
team_member    (public, no single page by default)
job_posting    (public, archive, slug: /careers/)
```

### 14.2 Taxonomies

```text
service_type   -> attached to: project, testimonial     (hierarchical)
project_type   -> attached to: project                  (residential, commercial, industrial)
project_city   -> attached to: project                  (non-hierarchical)
job_type       -> attached to: job_posting              (full-time, part-time, contract)
```

### 14.3 Custom Fields (ACF / Meta Box)

Project:

```text
completion_year      number
project_size         text (e.g. "2,400 sq ft")
duration             text (e.g. "6 months")
project_budget_range select (optional, hidden by default) -- distinct from the lead's budget_range (§14.4);
                                                            -- this one is the project's actual historical budget
challenge            wysiwyg
solution             wysiwyg
result               wysiwyg
gallery              gallery (images with alt text)
before_after_pairs   repeater (before image, after image, caption)
client_testimonial   post object (testimonial)
is_featured          true/false
```

Service:

```text
icon                 image / SVG
short_description    textarea
included_items       repeater (text)
faq                  repeater (question, answer)
```

Testimonial:

```text
client_name          text
client_role_project  text
rating               number (1-5)
quote                textarea
photo                image
permission_granted   true/false (required before publishing)
related_project      post object (project)
```

Team member:

```text
role_title           text
photo                image
bio                  textarea
display_order        number
```

Job posting:

```text
location             text
closing_date         date
summary              textarea
is_active            true/false
```

### 14.4 Table: wp_cc_leads

```sql
CREATE TABLE wp_cc_leads (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_type       VARCHAR(32)  NOT NULL,            -- quote, contact, job_application
  status          VARCHAR(32)  NOT NULL DEFAULT 'new',
  priority        VARCHAR(16)  NOT NULL DEFAULT 'normal',
  full_name       VARCHAR(255) NOT NULL,
  email           VARCHAR(255) NOT NULL,
  phone           VARCHAR(64)  NOT NULL,
  contact_method  VARCHAR(16)  NULL,
  service_id      BIGINT UNSIGNED NULL,             -- wp_posts.ID of service
  project_type    VARCHAR(32)  NULL,
  location        VARCHAR(255) NULL,
  budget_range    VARCHAR(64)  NULL,
  start_timeframe VARCHAR(64)  NULL,
  message         TEXT         NULL,
  referral_source VARCHAR(64)  NULL,
  utm_source      VARCHAR(128) NULL,
  utm_medium      VARCHAR(128) NULL,
  utm_campaign    VARCHAR(128) NULL,
  page_url        VARCHAR(500) NULL,
  consent_given   TINYINT(1)   NOT NULL DEFAULT 0,
  consent_at      DATETIME     NULL,
  ip_hash         CHAR(64)     NULL,                -- hashed, not raw IP
  assigned_to     BIGINT UNSIGNED NULL,             -- wp_users.ID
  is_spam         TINYINT(1)   NOT NULL DEFAULT 0,
  created_at      DATETIME     NOT NULL,
  updated_at      DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_status (status),
  KEY idx_type_created (lead_type, created_at),
  KEY idx_email (email),
  KEY idx_assigned (assigned_to),
  KEY idx_service (service_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
```

### 14.5 Table: wp_cc_lead_notes

```sql
CREATE TABLE wp_cc_lead_notes (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id     BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  note        TEXT NOT NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lead (lead_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
```

### 14.6 Table: wp_cc_lead_attachments

```sql
CREATE TABLE wp_cc_lead_attachments (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id       BIGINT UNSIGNED NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_path   VARCHAR(500) NOT NULL,   -- randomized name, protected directory
  mime_type     VARCHAR(100) NOT NULL,
  size_bytes    BIGINT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lead (lead_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
```

### 14.7 Table: wp_cc_event_log

```sql
CREATE TABLE wp_cc_event_log (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_type   VARCHAR(32)  NOT NULL,     -- user, system, visitor
  actor_id     VARCHAR(64)  NULL,
  action       VARCHAR(255) NOT NULL,     -- lead_status_changed, email_failed, spam_blocked
  entity_type  VARCHAR(64)  NOT NULL,
  entity_id    BIGINT UNSIGNED NULL,
  before_json  JSON NULL,
  after_json   JSON NULL,
  created_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_entity (entity_type, entity_id),
  KEY idx_created (created_at)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
```

### 14.8 Table: wp_cc_email_log

```sql
CREATE TABLE wp_cc_email_log (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id        BIGINT UNSIGNED NULL,
  recipient      VARCHAR(255) NOT NULL,
  template       VARCHAR(64)  NOT NULL,
  status         VARCHAR(32)  NOT NULL,   -- queued, sent, failed
  error_message  TEXT NULL,
  sent_at        DATETIME NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lead (lead_id),
  KEY idx_status (status)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
```

---

## 15. Status and Choice Values

```text
lead_type:       quote | contact | job_application
lead_status:     new | contacted | site_visit | quoted | won | lost | spam | archived
lead_priority:   high | normal          -- see §11.2; no rule currently produces "low"
contact_method:  phone | email | text
project_type:    residential | commercial | industrial
budget_range:    under_25k | 25k_100k | 100k_500k | over_500k | not_sure
start_timeframe: asap | within_1_month | 1_3_months | 3_6_months | planning_only
email_status:    queued | sent | failed
publish_status:  draft | pending | published | private   (WordPress core)
```

---

## 16. API Draft

The MVP works mostly through server-rendered pages and form handlers. REST endpoints are used for AJAX form
submission, project filtering and admin actions.

### 16.1 Public Endpoints

```http
POST /wp-json/cc/v1/leads                 (submit quote/contact; nonce + captcha token)
POST /wp-json/cc/v1/applications          (submit job application with resume)
GET  /wp-json/cc/v1/projects              (filter: service, type, city, year, page)
GET  /wp-json/wp/v2/posts                 (core, for blog "load more")
```

Public endpoints are rate-limited, validated, and return only non-sensitive data.

### 16.2 Authenticated Admin Endpoints

```http
GET   /wp-json/cc/v1/admin/leads
GET   /wp-json/cc/v1/admin/leads/{id}
PATCH /wp-json/cc/v1/admin/leads/{id}                (status, priority, assignee)
POST  /wp-json/cc/v1/admin/leads/{id}/notes
POST  /wp-json/cc/v1/admin/leads/{id}/resend-email
GET   /wp-json/cc/v1/admin/leads/export              (CSV)
GET   /wp-json/cc/v1/admin/attachments/{id}          (authenticated download)
```

All admin endpoints check capabilities (`edit_cc_leads`) and use WordPress nonces / cookie authentication. For
users holding only the Sales role (§13.5), the lead endpoints additionally restrict reads/writes to leads where
`assigned_to` matches the authenticated user — this row-level scoping is application logic, not a separate
capability.

---

## 17. Content and Data Schemas

### 17.1 Lead Submission Payload

```json
{
  "leadType": "quote",
  "fullName": "string",
  "email": "string (valid email)",
  "phone": "string",
  "contactMethod": "phone | email | text | null",
  "serviceId": 123,
  "projectType": "residential | commercial | industrial",
  "location": "string",
  "budgetRange": "string | null",
  "startTimeframe": "string | null",
  "message": "string (max 2000)",
  "referralSource": "string | null",
  "consent": true,
  "captchaToken": "string",
  "honeypot": "",
  "utm": { "source": "", "medium": "", "campaign": "" },
  "pageUrl": "string"
}
```

Validation rules:

- Name: 2-120 characters.
- Email: RFC-valid, max 255.
- Phone: 7-20 characters, digits and common separators only.
- Message: 10-2000 characters, HTML stripped.
- Files: jpg, jpeg, png, pdf, (docx for resumes); 10 MB max each; 5 files max; MIME type verified server-side, not
  by extension alone.
- Consent must be true.

### 17.2 Structured Data (JSON-LD)

- `LocalBusiness` / `GeneralContractor` on all pages (name, address, phone, hours, geo, area served, sameAs).
- `Service` on service pages.
- `BreadcrumbList` on inner pages.
- `FAQPage` on service pages with FAQs.
- `Review` / `AggregateRating` only for verifiable reviews.
- `JobPosting` on job pages.
- `Article` on blog posts.

---

## 18. Background Tasks and Scheduling

### 18.1 Task Categories

- Email sending and retry.
- Unactioned lead reminders.
- Data retention clean-up.
- Backups and update checks.
- Broken-link and uptime checks.
- Sitemap and cache refresh.

### 18.2 Task List

```text
cc_send_staff_notification
cc_send_client_confirmation
cc_retry_failed_emails
cc_remind_unactioned_leads
cc_purge_spam_leads
cc_purge_expired_attachments
cc_anonymize_old_leads
cc_close_expired_job_postings
cc_weekly_leads_summary
```

### 18.3 Scheduling

Use Action Scheduler (or WP-Cron with a real server cron hitting `wp-cron.php` every 5 minutes; disable
page-load-triggered cron).

`cc_send_staff_notification` and `cc_send_client_confirmation` are dispatched synchronously on form submit and
do not wait for this cron tick (required to meet the 1-minute notification target in §25.5); the schedule below
covers retries and other periodic/background tasks only.

Recommended server cron:

```bash
*/5 * * * * curl -s https://[domain]/wp-cron.php?doing_wp_cron > /dev/null 2>&1
```

Schedule:

| Task | Frequency |
|---|---|
| Retry failed emails | every 15 minutes |
| Unactioned lead reminders | hourly |
| Purge spam leads (older than 30 days) | daily |
| Close expired job postings | daily |
| Anonymize/purge old leads per retention policy | weekly |
| Weekly leads summary email to owner | Monday 8:00 local time |
| Backups | nightly (database), weekly (full files) |

---

## 19. Security and Privacy Requirements

The site stores contact details, project descriptions and uploaded plans, which may be personal information.

Requirements:

- HTTPS enforced site-wide with HSTS.
- Strong admin passwords and two-factor authentication for all admin/editor accounts.
- Limit login attempts; rename or protect `/wp-login.php` if needed.
- Unique admin usernames (no "admin"); least-privilege roles.
- Keep WordPress core, theme and plugins updated; critical security updates applied within 48 hours.
- Disable file editing in the dashboard (`DISALLOW_FILE_EDIT`).
- Disable XML-RPC unless required.
- Web Application Firewall (Cloudflare/Wordfence).
- Prepared statements for all custom SQL; sanitize input, escape output, verify nonces and capabilities.
- Validate uploads by MIME type and size; store lead attachments outside the public web root or behind authenticated
  download; randomized file names; no script execution in upload directories.
- Do not store raw IP addresses (store a salted hash for rate limiting).
- Collect only data needed for the purpose; do not require unnecessary fields.
- Consent checkbox on every form with a link to the privacy policy.
- Privacy policy covering what is collected, why, retention, third-party services and how to request access/deletion
  (PIPEDA, and provincial laws such as Quebec Law 25 or Alberta PIPA where applicable).
- Marketing email only with express consent (CASL); lead confirmation and reply emails are transactional.
- Cookie consent banner; analytics and marketing tags load only after consent where required.
- Retention policy: spam 30 days; lost/archived leads anonymized after [24] months; attachments deleted after [12]
  months unless the lead is won.
- Automated offsite backups, restore tested at least quarterly.
- Activity logging for admin actions on leads and settings.
- Error and uptime monitoring with alerts to the admin.

---

## 20. Performance, SEO and Accessibility Requirements

### 20.1 Performance Targets

```text
Largest Contentful Paint (mobile): under 2.5 s
Interaction to Next Paint:         under 200 ms
Cumulative Layout Shift:           under 0.1
PageSpeed Insights mobile score:   85+ on Home, Service and Project pages
Time to First Byte:                under 600 ms
```

Measures: page caching, object caching (Redis if host supports), WebP/AVIF images with responsive `srcset`, lazy
loading below the fold, preloaded fonts (limit to 2 families), minified/deferred JS and CSS, no unnecessary plugins,
CDN for static assets.

### 20.2 SEO Requirements

- One H1 per page; logical heading hierarchy.
- Unique title tag and meta description for every page.
- Clean URLs: `/services/[service]/`, `/projects/[project]/`.
- XML sitemap submitted to Google Search Console.
- Local SEO: consistent NAP (name, address, phone) everywhere, service-area pages if justified, Google Business
  Profile linked, embedded map.
- Descriptive image file names and alt text.
- Internal linking between services, projects and blog posts.
- 301 redirects from any old site URLs (redirect map prepared during migration).
- Canonical tags; noindex on thank-you, search results and admin-related pages.
- Open Graph and Twitter card metadata.

### 20.3 Accessibility Requirements (WCAG 2.1 AA)

- Colour contrast at least 4.5:1 for body text.
- Keyboard-navigable menus, forms and galleries; visible focus states.
- Alt text on all meaningful images; decorative images use empty alt.
- Labels and error messages on all form fields; errors announced to screen readers.
- Skip-to-content link; semantic landmarks.
- No autoplaying media with sound; video has captions where it carries information.
- Publish an accessibility statement and contact route for issues.

---

## 21. Deployment Plan

### 21.1 Environments

```text
Local:       Docker or LocalWP for development
Staging:     password-protected copy at staging.[domain], noindex
Production:  https://[domain]
```

### 21.2 MVP Deployment

```text
Hosting:    Managed WordPress host (Canada region if available)
DNS/CDN:    Cloudflare
Email:      SMTP provider with SPF, DKIM and DMARC configured
Backups:    Nightly DB + weekly files, offsite, 30-day retention
Monitoring: Uptime monitor + error alerts
```

### 21.3 Production Setup (VPS option)

```text
Web:        Nginx + PHP-FPM 8.2
Database:   MySQL 8 / MariaDB, separate DB user with least privilege
Cache:      Redis object cache, full-page cache
TLS:        Let's Encrypt with auto-renew
Deploy:     Git-based theme/plugin deploy (no editing on production)
Logs:       PHP/Nginx logs + error tracking (Sentry optional)
```

### 21.4 Go-Live Steps

1. Content freeze on the old site (if any).
2. Final backup of the old site.
3. Deploy theme, plugin and database from staging.
4. Configure SSL, redirects, robots.txt and sitemap.
5. Test forms, emails, tracking and uploads on production.
6. Switch DNS; verify propagation.
7. Submit sitemap to Search Console; verify Google Business Profile link.
8. Monitor errors, 404s and form submissions for 7 days.

---

## 22. Execution Plan

### Phase 0 - Discovery and Setup

Goal: confirm requirements, content and technical decisions.

Deliverables:

- Finalize company name, domain and branding (logo, colours, fonts).
- Collect content: services list, project photos, testimonials, team bios, licences, insurance, certificates.
- Keyword and competitor research for local SEO.
- Choose host, theme approach and plugin list.
- Set up staging, repository and backups.
- Configure email domain (SPF/DKIM/DMARC).
- Sign-off on sitemap and wireframes.

### Phase 1 - Foundation

Goal: working WordPress install with the structure in place.

Deliverables:

- WordPress installed and hardened on staging.
- Database created with utf8mb4 and least-privilege user.
- Custom theme skeleton and design tokens (`theme.json`).
- `[company]-core` plugin with CPTs, taxonomies and settings.
- Custom fields registered.
- Roles and capabilities created (including Sales role).
- Seed content for services and sample projects.

### Phase 2 - Design and Templates

Goal: build the visual design and all page templates.

Deliverables:

- Header, footer, navigation and sticky CTA.
- Home, Service, Project archive/single, About, Team, Testimonials, Blog, Careers, Contact templates.
- Block patterns for reuse.
- Responsive layouts (mobile first) and design review.
- Gallery, lightbox and before/after components.

### Phase 3 - Lead Capture

Goal: reliable forms and lead storage.

Deliverables:

- Quote, contact and job application forms.
- Server-side validation, nonce, captcha and honeypot.
- File upload handling to protected storage.
- `wp_cc_leads`, notes, attachments, event log and email log tables.
- Staff notification and client confirmation emails.
- Thank-you pages with conversion tracking.

### Phase 4 - Lead Management in Admin

Goal: staff can manage leads without leaving WordPress.

Deliverables:

- Leads list table with filters, search and bulk actions.
- Lead detail view with notes, attachments and status history.
- Assignment and priority.
- CSV export.
- Dashboard widget.
- Notification routing settings.

### Phase 5 - Content Population and SEO

Goal: finished, search-ready content.

Deliverables:

- All pages and services written and reviewed.
- Minimum [10-20] projects with optimized photos.
- Testimonials, team and certifications entered.
- Meta titles/descriptions, schema, sitemap, redirects.
- Local SEO setup (NAP consistency, Google Business Profile link).
- Blog with at least [3-5] starter posts.

### Phase 6 - Performance, Security and Accessibility

Goal: make the site fast, safe and compliant.

Deliverables:

- Caching, image optimization and CDN.
- Core Web Vitals targets met.
- Security hardening, 2FA, WAF and login protection.
- Privacy policy, cookie banner, terms and accessibility statement.
- Accessibility audit and fixes.
- Backup and restore test.

### Phase 7 - Testing, Launch and Stabilization

Goal: launch safely and verify.

Deliverables:

- Full QA on staging (devices, browsers, forms, emails).
- Staff training session and short admin guide.
- Go-live (see 21.4).
- 7-day post-launch monitoring.
- 30-day review of analytics, leads and Search Console errors.

---

## 23. Detailed Task Breakdown

### 23.0 Discovery and Setup (Phase 0)

- [ ] Finalize company branding (logo, colour palette, fonts) for [6ft8].
- [ ] Register/confirm the production domain; replace every `[domain]` placeholder in this document once set.
- [ ] Collect content inputs: services list, project photos, testimonials, team bios, licences, insurance,
  certificates.
- [ ] Run keyword and competitor research for local SEO (target service area and search terms).
- [ ] Choose hosting provider, theme approach (custom vs. GeneratePress/Kadence/Astra) and final plugin list
  (§6.3) — keep to ≤15 active plugins.
- [ ] Decide the remaining open placeholders before they block downstream phases: lead-priority budget
  threshold (§11.2), retention periods (§19: `[24]`/`[12]` months), minimum project/blog counts (Phase 5).
- [ ] Set up Git repository, staging environment and backup strategy.
- [ ] Configure email domain records (SPF, DKIM, DMARC) for the chosen SMTP provider.
- [ ] Get client sign-off on the site map (§9.1) and wireframes before Phase 2 design work starts.

### 23.1 Repository and Development Environment

- [ ] Create Git repository (theme + plugin only; exclude core and uploads).
- [ ] Set up local environment (Docker or LocalWP).
- [ ] Add `.gitignore`, `.editorconfig`, README.
- [ ] Add PHPCS with WordPress Coding Standards.
- [ ] Add PHPUnit (with `wp-phpunit`/Brain Monkey) for unit tests on the leads DB layer, lead validation,
  routing/priority logic and scheduled retention jobs.
- [ ] Add Composer for dev tooling.
- [ ] Add Node build tooling if using SCSS/JS bundling.
- [ ] Define deployment method (Git pull, CI/CD or host tooling).

### 23.2 WordPress Setup

- [ ] Install WordPress on staging.
- [ ] Set permalink structure to `/%postname%/`.
- [ ] Configure timezone, date format and site title.
- [ ] Set `WP_DEBUG` off in production, on in development.
- [ ] Disable file editing and set secure salts.
- [ ] Configure SMTP and test mail delivery.
- [ ] Set up SSL and force HTTPS.
- [ ] Configure `robots.txt` (staging: disallow all).

### 23.3 Database

- [ ] Create database with utf8mb4 and unicode collation.
- [ ] Create dedicated DB user with minimum privileges.
- [ ] Create custom tables via `dbDelta()` on plugin activation.
- [ ] Add indexes (status, type/date, email, assigned, service).
- [ ] Add migration/version option for future schema changes.
- [ ] Set table prefix other than default if the host allows.
- [ ] Configure automated DB backups and test restore.

### 23.4 Theme

- [ ] Create theme skeleton and `theme.json` (colours, typography, spacing).
- [ ] Build header, footer and navigation.
- [ ] Build front page and block patterns.
- [ ] Build service, project, team, testimonial and job templates.
- [ ] Build archive pages with filters.
- [ ] Build blog templates.
- [ ] Add mobile menu and sticky CTA bar.
- [ ] Add 404 and search results templates.
- [ ] Test across browsers and devices.

### 23.5 Custom Plugin ([company]-core)

- [ ] Register CPTs: service, project, testimonial, team_member, job_posting.
- [ ] Register taxonomies.
- [ ] Register custom fields (ACF JSON or code).
- [ ] Create lead tables and database layer class.
- [ ] Implement lead submission handler with validation.
- [ ] Implement notification and auto-reply emails.
- [ ] Build leads admin screens.
- [ ] Add REST endpoints.
- [ ] Add settings page (company info, routing, retention).
- [ ] Add activity logging.
- [ ] Add scheduled tasks.
- [ ] Add `uninstall.php` that does NOT delete leads unless explicitly configured.

### 23.6 Forms and File Uploads

- [ ] Build quote form with all fields.
- [ ] Build contact form.
- [ ] Build job application form.
- [ ] Add client-side validation and accessible error messages.
- [ ] Add Turnstile/reCAPTCHA and honeypot.
- [ ] Add rate limiting per hashed IP.
- [ ] Validate MIME types and sizes server-side.
- [ ] Store attachments in protected directory with random names.
- [ ] Block script execution in upload directories.
- [ ] Add authenticated download for attachments.

### 23.7 Content Entry

- [ ] Write home, about, service and contact copy.
- [ ] Write unique content per service (400-800 words).
- [ ] Prepare and optimize project photos (rename, alt text, compress).
- [ ] Enter projects with all fields and taxonomies.
- [ ] Collect permissions for client names/photos.
- [ ] Enter testimonials and team members.
- [ ] Add licences, insurance, certifications and association logos.
- [ ] Write privacy policy, terms and accessibility statement.
- [ ] Write starter blog posts.

### 23.8 SEO

- [ ] Configure SEO plugin and sitemap.
- [ ] Write titles and meta descriptions for all pages.
- [ ] Add JSON-LD schema (LocalBusiness, Service, FAQ, JobPosting, Breadcrumb).
- [ ] Add Open Graph images.
- [ ] Prepare 301 redirect map from old URLs.
- [ ] Set up Google Search Console and submit sitemap.
- [ ] Link and verify Google Business Profile.
- [ ] Verify NAP consistency across the site and directories.
- [ ] Set noindex on thank-you and utility pages.

### 23.9 Analytics and Tracking

- [ ] Install GA4 (consent-aware).
- [ ] Track events: quote form submit, contact submit, phone click, email click, job application.
- [ ] Mark quote submissions as conversions.
- [ ] Capture UTM parameters into the lead record.
- [ ] Set up a simple monthly report (visits, leads, top pages).

### 23.10 Performance

- [ ] Configure page and object caching.
- [ ] Enable WebP/AVIF and responsive images.
- [ ] Lazy-load images and embeds (YouTube/Maps facade).
- [ ] Limit fonts and preload critical ones.
- [ ] Minify and defer CSS/JS.
- [ ] Remove unused plugins and scripts.
- [ ] Run PageSpeed/Lighthouse and fix issues.

### 23.11 Security

- [ ] Enforce 2FA for administrators and editors.
- [ ] Install WAF/security plugin and configure.
- [ ] Limit login attempts.
- [ ] Disable XML-RPC if not needed.
- [ ] Set correct file permissions.
- [ ] Add security headers (HSTS, X-Content-Type-Options, X-Frame-Options, CSP where feasible).
- [ ] Review all custom code for escaping, nonces and capability checks.
- [ ] Configure automated updates for minor core and security releases.
- [ ] Configure uptime and error monitoring.

### 23.12 Privacy and Compliance

- [ ] Add consent checkbox and privacy link to all forms.
- [ ] Configure cookie banner and consent mode.
- [ ] Implement retention clean-up tasks.
- [ ] Implement a way to export/delete a lead on request.
- [ ] Review CASL wording for any newsletter or marketing signup.
- [ ] Accessibility audit (automated + manual keyboard and screen-reader checks).

### 23.13 Testing

- [ ] Automated unit tests for lead validation, routing, priority scoring and retention jobs (run in CI before
  each deploy).
- [ ] Form tests: valid, invalid, spam, oversized file, wrong file type.
- [ ] Email deliverability tests (Gmail, Outlook, spam folder check).
- [ ] Lead admin tests: filters, status changes, notes, export.
- [ ] Role and permission tests (Sales sees only assigned leads).
- [ ] Cross-browser tests (Chrome, Safari, Firefox, Edge).
- [ ] Device tests (iPhone, Android, tablet, desktop).
- [ ] Redirect and broken-link tests.
- [ ] Backup and restore test.
- [ ] Load test of key pages (basic).
- [ ] Manual end-to-end test: submit quote, receive emails, manage lead.

### 23.14 Deployment and Launch

- [ ] Prepare production environment.
- [ ] Deploy theme, plugin and database.
- [ ] Configure SSL, DNS and CDN.
- [ ] Configure SPF, DKIM, DMARC.
- [ ] Configure cron and scheduled tasks.
- [ ] Create production admin and staff accounts.
- [ ] Run smoke tests.
- [ ] Remove staging indexing block carefully; ensure production is indexable.
- [ ] Submit sitemap and monitor.
- [ ] Hand over admin guide and credentials securely.

### 23.15 Training and Handover

- [ ] Short admin guide (add project, edit page, manage leads, update settings).
- [ ] 60-minute training session with staff.
- [ ] Document update policy and who is responsible.
- [ ] Document backup/restore procedure.
- [ ] Define support and maintenance arrangement.

---

## 24. Recommended Implementation Order

Build in this order:

1. Hosting, staging, repository and WordPress install.
2. Hardening basics (SSL, 2FA, backups).
3. Theme skeleton and design tokens.
4. Custom plugin: CPTs, taxonomies, custom fields.
5. Header, footer, navigation and Home page.
6. Service pages and templates.
7. Project archive and single templates.
8. Database tables for leads.
9. Quote and contact forms with validation and spam protection.
10. Email notifications and auto-replies.
11. Lead admin screens.
12. About, Team, Testimonials, Careers and Blog.
13. Content population.
14. SEO, schema and redirects.
15. Analytics and conversion tracking.
16. Performance optimization.
17. Privacy, cookie consent and accessibility fixes.
18. Full QA and staff training.
19. Launch and monitoring.

---

## 25. MVP Acceptance Criteria

The MVP is complete when:

1. All pages in the site map exist and are reviewed by the client.
2. The site works and looks correct on mobile, tablet and desktop in current browsers.
3. A visitor can submit a quote request with photo/plan uploads.
4. The lead is saved in MySQL with correct fields and status `new`.
5. Staff receive an email notification within 1 minute of submission.
6. The visitor receives an auto-reply confirmation email.
7. Spam submissions are blocked without blocking real users (tested with honeypot and rate limit).
8. Staff can view, filter, search, assign, annotate and update leads in WordPress admin.
9. Staff can export leads to CSV.
10. Editors can add/edit projects, services, testimonials, team members and job postings without developer help.
11. The project gallery filters by service type and city.
12. Each page has unique title/meta description, and schema validates in Google's Rich Results Test.
13. XML sitemap is live and submitted to Search Console.
14. Core Web Vitals pass on Home, a Service page and a Project page (mobile).
15. Accessibility audit shows no critical WCAG 2.1 AA failures.
16. Privacy policy, cookie banner and consent checkboxes are in place.
17. 2FA is enabled for all admin users; security headers and WAF are active.
18. Automated backups run, and a restore has been tested successfully.
19. Phone-click and form-submit events are tracked in analytics.
20. Production site is live over HTTPS with correct redirects and no console or 404 errors on key pages.

---

## 26. Maintenance Plan (Post-Launch)

Monthly:

- Update WordPress core, theme and plugins (test on staging first).
- Review security and activity logs.
- Verify backups and uptime reports.
- Review lead report: volume, sources, conversion by status.
- Check Search Console for errors and top queries.

Quarterly:

- Test backup restore.
- Review licences/insurance claims on the site.
- Audit plugins (remove unused).
- Re-run performance and accessibility checks.
- Add new projects and testimonials.

Annually:

- Domain, SSL and hosting renewal check.
- Content refresh of service pages.
- Privacy policy and retention policy review.

---

## 27. Future Enhancements

Possible future features:

- Client portal with project updates and document sharing.
- CRM integration (HubSpot, Zoho, Jobber, Procore, Buildertrend).
- Online booking for consultations or site visits.
- Project cost estimator / budget calculator.
- Live chat or chatbot for first response.
- Review automation (request Google reviews after project completion).
- Multi-language support.
- Video project tours and drone footage.
- Financing information and calculators.
- Service-area landing pages for additional cities.
- Newsletter with CASL-compliant signup.
- Subcontractor/supplier pre-qualification forms.
- Bid/tender request intake for commercial clients.
- WooCommerce for selling materials, merchandise or deposits.

---

## 28. Recommended MVP Focus

The MVP should focus on one core path:

```text
Visitor finds site -> views services and projects -> submits quote request -> lead stored and emailed -> staff follows up from dashboard
```

Everything else should support that path: build trust, rank locally, load fast, and make sure no lead is lost.
