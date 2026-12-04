# Research: Reference Theme Interactions and Current Codebase Counterparts

## Summary

This document records (a) the external reference findings observed live in Chrome on the ReacTheme "Elevate"
renovation one-page demo, and (b) a full codebase audit of the current `6ft8-theme` for each of the 13
interaction items. All findings come from direct file reads; no guessing. Items 1–13 have both a reference
observation and an exact codebase location. No existing JS file implements scroll-reveal (AOS-style),
back-to-top, or count-up counters — those three features are absent from the codebase entirely. Performance
§23.10 and accessibility §20.3 / CLAUDE.md's axe zero-violation baseline are the binding constraints any
additions must respect.

---

## External Reference Findings (observed live in Chrome, 2026-12-03)

Reference uses Elementor + jQuery + AOS + counterUp + Swiper + Bootstrap collapse. Accent #ff6600,
dark #0c0a0a.

1. **Header**: at scroll 0, header sits over the hero (not fixed; nearly-white translucent bar in their case,
   height ~160px incl. padding). After ~200px scroll a `.sticky` class is added: `position: fixed; top: 0`,
   solid background, `box-shadow: 0 7px 18px rgba(24,16,16,0.05)`, height shrinks to ~114px, a sticky-specific
   logo swaps in, `transition: 0.3s ease-in-out`. No slide-in keyframe animation.
2. **Nav links**: `transition: 0.3s`; hover → link color becomes accent orange. Dropdown submenus reveal via
   `opacity 0→1; transform: scaleY(0)→scaleY(1); visibility` on li:hover (the reference has submenus; our nav
   does not).
3. **Primary buttons** (`.react-button a`): `position: relative; overflow: hidden; transition: 0.3s`; a
   `::after` layer in accent orange, `z-index: -1`, full button size, starts `translateY(100%)` (pushed below),
   on hover `translateY(0)` → orange fill slides UP from the bottom, text white.
4. **Service cards**: `.thumbnail-area:hover img { transform: scale(1.05) }` (img transition 0.3s, inside
   overflow-hidden wrapper); title link hover → accent; "Read more" link hover → accent and its arrow icon gets
   `margin-left: 10px` (arrow nudges right).
5. **Team cards**: `.thumbnail:hover img { transform: scale(1.15) }` with a slow `transition: 1.3s`; social
   icons panel slides in from the right on card hover (`right` offset animates to 30px); name hover → accent.
6. **Blog cards**: image `scale(1.15)` on hover; title hover → accent; read-more icon background → accent.
7. **FAQ accordion**: Bootstrap collapse, ONLY ONE item open at a time (data-bs-parent), first open by default;
   each row = question + "+" icon on the right, open row shows "−"; thin horizontal divider lines between rows;
   body expands with smooth height animation (~0.35s). Button hover → accent background/white text.
8. **Tabs** ("Skills/Experience/Destination" segmented buttons): active tab dark filled, inactive outlined; tab
   hover → dark bg (#171717) + white text.
9. **Scroll-reveal (AOS)**: section eyebrow ("sub-text") and section title get `fade-up`, duration 800ms,
   delays 200ms (eyebrow) / 300ms (title) / 350ms (description). Applied to essentially every section heading
   on the page (hero, about, services, why-choose-us, team, case studies, process, blog, CTA).
10. **Counters (stats)**: count up from 0 when scrolled into view (jQuery counterUp).
11. **Back-to-top**: fixed round accent-orange button, bottom 40px / right 40px, up-chevron icon; positioned
    off-screen at top of page and appears once scrolled.
12. **Hero**: a "scroll down" mouse-outline indicator linking to the next section (#about); huge outlined
    watermark text — our site already has watermark headings and outline hero text.
13. **Portfolio slider**: centered active slide shows a white caption card (title + categories) overlapping the
    image bottom; prev/next nav buttons hover → accent bg/white. No other hover.

---

## Codebase Findings: Items 1–13

### Item 1 — Header (sticky behavior, over-hero, background, shadow)

**Location**: `wp-content/themes/6ft8-theme/parts/header.html:1–30` (markup);
`wp-content/themes/6ft8-theme/assets/css/style.css:60–190` (CSS).

**Markup**: `.cc-header` wraps `.cc-header__bar`. Contents in bar: `.cc-logo` (text mark only, no second
sticky-state logo), `.cc-nav`, `.cc-header__phone`, `.cc-header__cta` CTA button, `.cc-nav-toggle` (mobile).
The template-part `area` is set to `"header"` in `theme.json` — WordPress wraps the part in a semantic
`<header>` element automatically; `parts/header.html` deliberately uses a plain `<div class="cc-header">` (not
a literal `<header>` tag) to avoid the double-landmark issue documented in CLAUDE.md Phase 6.

**Current sticky behavior**: `.cc-header` is **already `position: fixed; top: 0; z-index: 100`** at all times
(`style.css:61–67`). It does not start over the hero and become sticky on scroll — it is fixed from page load
onward. There is no JavaScript scroll listener, no `.sticky` class toggling, no `box-shadow` on scroll, and no
height-shrink transition. `--cc-header-height: 5.5rem` (`style.css:40`) is the single height value; it never
changes. The header background is always solid `var(--wp--preset--color--charcoal)`.

**Over-hero exception**: The homepage hero is designed to flow behind the fixed header. This is done purely
with CSS: `main { margin-top: var(--cc-header-height) }` on all pages (`style.css:52–54`) but
`body.home main { margin-top: 0 }` overrides it on the front page (`style.css:56–58`). No JS involved.

**Nav hover**: `.cc-nav a:hover { color: var(--wp--preset--color--accent) }` (`style.css:129–131`). No CSS
`transition` on this rule — the color change is instantaneous.

**Nav script**: `assets/js/nav.js` (15 lines) — toggles `.is-open` on `.cc-nav` and flips `aria-expanded` on
the toggle button. Enqueued globally on all pages (in footer) via `functions.php:53`.

**Mobile nav**: at ≤781px `.cc-nav.is-open` is `position: absolute; top: 100%; left: 0; right: 0;
background: charcoal-darker; padding: 1.5rem` (`style.css:183–188`). `.cc-header__bar > .cc-header__cta`
and `.cc-header__phone` are hidden at mobile (`style.css:178–179`).

---

### Item 2 — Nav link hover

**Location**: `wp-content/themes/6ft8-theme/assets/css/style.css:120–131`.

`.cc-nav a` base: `color: white; font-size: 0.8rem; font-weight: 700; letter-spacing: 0.06em;
text-transform: uppercase` (`style.css:120–127`). `.cc-nav a:hover { color: var(--wp--preset--color--accent) }`
(`style.css:129–131`). No `transition` property on the nav link — the hover color changes with zero duration.
The reference uses `transition: 0.3s`; ours has none. No dropdown submenus exist on this site.

`.cc-header__phone:hover { color: var(--wp--preset--color--accent) }` (`style.css:142–144`). Same — no
transition.

---

### Item 3 — Primary buttons (`.cc-header__cta`, form submit buttons)

**Location**: `wp-content/themes/6ft8-theme/assets/css/style.css:146–164`.

`.cc-header__cta` base: `display: inline-flex; align-items: center; gap: 0.5rem;
background: var(--wp--preset--color--white); color: charcoal !important; padding: 0.65rem 1.25rem;
font-size: 0.8rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase;
text-decoration: none !important; white-space: nowrap` (`style.css:146–159`).

`.cc-header__cta:hover { background: var(--wp--preset--color--accent); color: white !important }`
(`style.css:161–164`). No `transition`, no `::after` pseudo-element, no overflow-hidden fill-slide — the
background color switches instantly on hover with no animation.

The same class is used as the form submit button in `patterns/quote-form.php:158` (with inline
`style="background:accent;color:#fff"` override) and `inc/dynamic-blocks.php:1063` (job application), and
as the hero's "Request a Quote" button in `patterns/hero.php:20` (with inline accent background).
The "Learn More About Us" button in `patterns/about-intro.php:51` also uses `.cc-header__cta` with an inline
`style="background:charcoal;color:#fff"`.

There is no `.cc-btn` class; `.cc-header__cta` is the only button component in the theme.

`.cc-learn-more` is a plain `<a>` / `<span>` text link with arrow, defined at `style.css:336–343` —
`display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700; font-size: 0.9rem;
text-decoration: none`. No hover rule exists for `.cc-learn-more` in `style.css` — color inherits from the
surrounding context. No transition.

---

### Item 4 — Service cards

**Markup location**: `inc/dynamic-blocks.php:180–197` (`cc_render_service_cards()` callback for `cc/service-cards`
block, registered at `dynamic-blocks.php:97–99`).

**Structure**: each card is a `<div class="cc-service-card">` containing a `<div class="cc-service-card__media">`
(when the service has a featured image) + a `<div class="cc-service-card__body">`. The `__media` div holds
`get_the_post_thumbnail()` output — an `<img>`. CSS for `.cc-service-card__media img`: `display: block;
width: 100%; height: 6.5rem; object-fit: cover` (`style.css:378–383`). The wrapper `.cc-service-card__media`
has no `overflow: hidden` rule and no `transition`. There is no image scale transform on hover — the image
just sits in the fixed-height container. No hover rule exists for `.cc-service-card` or `.cc-service-card__media`
in `style.css`.

**"Learn More" link**: `<a class="cc-learn-more">Learn More →</a>` (`dynamic-blocks.php:191–193`). No hover
rule in CSS — no color change, no arrow nudge.

---

### Item 5 — Team cards

**Markup location**: `inc/dynamic-blocks.php:1106–1118` (`cc_render_team_grid()`).

**Structure**: each member is a `<div class="cc-card">` containing an inline-styled `<img>` with
`style="width:100%;height:auto;aspect-ratio:1/1;object-fit:cover;"` (no wrapping overflow-hidden container),
then `<h3>` name, role (accent colored), bio paragraph. `.cc-card` base CSS (`style.css:312–318`):
`background: white; padding: 2rem; display: flex; flex-direction: column; gap: 0.9rem`. No hover rule, no
overflow: hidden on the image wrapper, no scale transform, no social-icon panel. The team grid uses
`.cc-card-grid` (same grid as related-posts and other icon-card contexts).

---

### Item 6 — Blog / related-posts cards

**Markup location**: `inc/dynamic-blocks.php:823–831` (`cc_render_related_posts()`).

**Structure**: related posts are rendered as `<div class="cc-card" style="border:1px solid border;
background:white">` inside a `.cc-card-grid`. Each card contains a date `<span>`, `<h3>` title, and
`<a class="cc-learn-more">Read More →</a>`. No featured image is shown on related-post cards. No hover rule
on `.cc-card`, `.cc-learn-more`, or the title link. The blog archive and `single-post.html` templates use
WordPress core blocks (`core/query`, etc.) — no custom card component is defined for the blog index beyond
this related-posts context.

---

### Item 7 — FAQ accordion

**Three locations**:

1. Homepage FAQ — `patterns/faq-accordion.php` (but note: `faq-accordion.php` is NOT placed on the homepage
   per `templates/front-page.html` — it is registered as a reusable pattern but the homepage uses
   `why-choose-us` instead, which now also embeds a `.cc-faq` accordion, see item below).
2. Homepage "Why Choose Us" accordion — `patterns/why-choose-us.php:27–44` (working-tree uncommitted state,
   per `git diff`). Contains four `<details name="why-choose-us-faq">` elements, first one `open`.
3. Service detail FAQ — `inc/dynamic-blocks.php:434–442` (`cc_render_service_detail()`). Contains
   `<details name="service-faq">` per item, first one `open`.

**Markup**: native HTML `<details>`/`<summary>` elements, no JavaScript. The working-tree diff (committed
to the index as `git diff` output confirms) adds `name="faq-accordion"` / `name="why-choose-us-faq"` /
`name="service-faq"` to all `<details>` elements. This is the HTML `name` attribute on `<details>`, which
implements the browser-native exclusive-open behaviour (only one item open at a time within the same name
group) — no JavaScript required, supported in Chrome 120+ / Safari 17.2+ / Firefox 130+.

**CSS** (`style.css:579–611`):
- `.cc-faq details`: `border-bottom: 1px solid border; padding: 1.25rem 0` — thin divider between rows.
- `.cc-faq summary`: `cursor: pointer; list-style: none; display: flex; justify-content: space-between;
  align-items: center; gap: 1rem; font-weight: 700; font-size: 1.05rem`.
- `summary::after { content: "+"; font-size: 1.3rem; color: accent }` — the plus icon on the right.
- `details[open] summary::after { content: "\2212" }` — switches to minus (−) when open.
- `.cc-faq .cc-faq__answer`: `margin-top: 0.9rem; color: body-gray; max-width: 50ch`.

**No CSS animation on the answer panel** — `<details>` expand/collapse without a height transition. There is
no `transition`, `max-height` tween, or `@keyframes` applied to the answer content. The browser's native
instant show/hide is what fires. The reference used Bootstrap's `collapse` with a ~0.35s height animation;
our implementation has none.

---

### Item 8 — Tabs (Approach/Experience/Guarantee)

**Markup location**: `patterns/about-intro.php:27–42`.

**Structure**: a `<div class="cc-tabs" data-cc-tabs>` wrapper containing `.cc-tabs__nav` (three
`<button type="button" class="cc-tabs__btn">` elements, first has `is-active`) and three
`<div class="cc-tabs__panel">` / `<div class="cc-tabs__panel is-active">` content panels.

**CSS** (`style.css:435–463`):
- `.cc-tabs__btn`: `background: white; border: 1px solid border; color: charcoal; font-weight: 700;
  font-size: 0.9rem; padding: 0.85rem 1.5rem; cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease`.
- `.cc-tabs__btn:hover { border-color: var(--wp--preset--color--charcoal) }` — border darkens on hover.
  Background and text color do NOT change on hover (only on `.is-active`).
- `.cc-tabs__btn.is-active { background: charcoal; border-color: charcoal; color: white }` — dark fill.
- `.cc-tabs__panel { display: none }` / `.cc-tabs__panel.is-active { display: block }`.

**JS** (`assets/js/about-tabs.js:1–28`): toggles `is-active` on buttons and panels on click via
`data-tab` / `data-tab-panel` attributes. Enqueued only on `is_front_page()` via `functions.php:68–70`.

**Difference from reference**: the reference hover shows dark background + white text; ours shows only a
border-color change. The `transition` exists on our button but only animates the border. No panel
show/hide animation (display:none → display:block is instantaneous).

---

### Item 9 — Scroll-reveal (AOS-style section-heading animations)

**Current state**: absent entirely from the codebase. No AOS library, no IntersectionObserver in any JS file,
no `data-aos` attributes in any pattern/template/dynamic-block, no `@keyframes fade-up` or equivalent in
`style.css`. The only existing IntersectionObserver usage in this theme would be browser-native `loading="lazy"`
on images and iframes. `assets/js/` contains: `about-tabs.js`, `analytics.js`, `before-after.js`,
`cookie-consent.js`, `forms.js`, `lightbox.js`, `nav.js` — none implement scroll-based animation.

---

### Item 10 — Stats counter (count-up from 0)

**Markup location**: `patterns/stats-bar.php:16–33`. The stats bar renders as a `<div class="cc-stats-bar">`
with four `<div>` children, each containing `<div class="cc-stats-bar__figure">` (the number, e.g. "8+",
"100+", "100%", "COR") and `<div class="cc-stats-bar__label">` (descriptive text). The figures are plain text
nodes — no `data-target` attribute, no JS counter.

**CSS** (`style.css:267–293`): `.cc-stats-bar` is a flex row with charcoal-darker background, white text.
`.cc-stats-bar__figure` uses heading font-family, weight 800, `font-size: clamp(2.5rem, 6vw, 3.75rem)`. No
animation. No count-up JavaScript exists in the theme.

---

### Item 11 — Back-to-top button

**Current state**: absent entirely from the codebase. No `.cc-back-to-top` or equivalent CSS selector, no
back-to-top `<button>` in any template, pattern, template part, or dynamic block render callback. No JS that
adds or toggles a scroll-based fixed button. `parts/footer.html` and `parts/header.html` contain no such
element.

---

### Item 12 — Hero scroll-down indicator / watermark

**Scroll-down indicator**: absent from the codebase. `patterns/hero.php` contains the hero markup
(`cc-hero`, `cc-hero__panel`, `cc-hero__visual`) with no scroll-down mouse-outline element or anchor link
to the next section. No `.cc-scroll-indicator` selector in `style.css`.

**Watermark / outline text**: the outline text already exists on the hero. `patterns/hero.php:17`:
`<span class="is-outline">On Budget.</span>` — CSS in `style.css:255–258`:
`.cc-hero__title .is-outline { color: transparent; -webkit-text-stroke: 1px body-gray-light }`. This matches
the reference's visual treatment.

**Section watermarks**: the `.cc-about-heading::before` pseudo-element (`style.css:408–421`) renders a large
semi-transparent word behind section headings using `content: attr(data-watermark)`. Used in `patterns/about-intro.php:23`
(`data-watermark="Trust"`), `patterns/services-grid.php:16` (`data-watermark="Project"`),
`patterns/why-choose-us.php:22` (`data-watermark="Quality"`). `.cc-process-intro::before`
(`style.css:471–485`) hard-codes the word "Process". `.cc-process__index` (`style.css:554–565`) renders
large transparent numerals behind each process step. All watermarks are CSS `::before` pseudo-elements —
decorative, not read by screen readers.

---

### Item 13 — Portfolio/project cards hover

**Markup location**: homepage project cards via `cc_render_project_cards()` (`inc/dynamic-blocks.php:204–239`).
Archive project cards via `cc_render_project_archive_grid()` (loops `$wp_query` per CLAUDE.md's
archive-grid rule, `inc/dynamic-blocks.php:759–763`). Each card: `<a class="cc-project-card" href="...">`.

**CSS** (`style.css:628–653`): `.cc-project-card { position: relative; aspect-ratio: 4/5; overflow: hidden;
background: linear-gradient; display: flex; align-items: flex-end; color: white;
text-decoration: none !important }`. The card is `overflow: hidden` and has an aspect-ratio container.

No hover rule exists for `.cc-project-card` in `style.css` — no image scale transform, no caption-card
slide-in, no background overlay change. The gradient background is always visible (no background image is
placed inside the card — the card itself IS the placeholder). No `transition` on the card.

The reference's portfolio card shows an actual photo with a white caption card overlapping the image
bottom, prev/next slider buttons — our project grid is a static responsive grid, not a slider (per
`patterns/project-grid.php`'s own comment: "ships as a static responsive grid for the MVP, can be
upgraded to a slider later").

---

## Cross-Cutting Observations

### Existing hover transitions inventory

| Selector | Property animated | Duration / easing | Location |
|---|---|---|---|
| `.cc-nav a` | `color` | none (instant) | `style.css:129` |
| `.cc-header__phone` | `color` | none (instant) | `style.css:142` |
| `.cc-header__cta` | `background`, `color` | none (instant) | `style.css:161` |
| `.cc-tabs__btn` | `background`, `color`, `border-color` | `0.2s ease` | `style.css:450` |
| `.cc-tabs__btn:hover` | `border-color` only (bg/text unchanged) | `0.2s ease` | `style.css:453` |
| `.cc-footer a` | `color` | none (instant) | `style.css:787` |
| `.cc-footer__bottom a` | `color` | none (instant) | `style.css:844` |

No `transition` exists on any card, button (except tabs), or nav link. The `0.2s ease` on `.cc-tabs__btn`
is the only CSS transition in the entire stylesheet.

### Existing JS enqueue map

| Script | Pages | In footer |
|---|---|---|
| `nav.js` | all | yes |
| `forms.js` | all | yes |
| `cookie-consent.js` | all (until consent given) | yes |
| `about-tabs.js` | front page only (`is_front_page()`) | yes |
| `lightbox.js` | single project only (`is_singular('project')`) | yes |
| `before-after.js` | single project only | yes |
| `analytics.js` | loaded by `inc/analytics.php` when consent cookie + Measurement ID | yes |

No third-party libraries are loaded (no jQuery, no AOS, no Swiper, no Bootstrap). This is by design —
see CLAUDE.md's "No page builder (Elementor/Divi) — performance cost" note (§6.2) and the Phase 6
performance section noting "Only three plugins active".

### Accessibility constraints (binding for any additions)

From CLAUDE.md Phase 6 / spec §20.3:
- **axe zero-violations baseline**: established across all 15 public page templates.
- **`prefers-reduced-motion`**: no existing CSS or JS handles it. Any scroll-reveal animation or CSS
  transition added must include a `@media (prefers-reduced-motion: reduce)` rule that disables or stills
  the motion (WCAG 2.3.3 / SC 2.1 AA for animations that play more than once).
- **Keyboard access**: the skip link targets `<main>` (present on 8 templates after Phase 6 fix). Any
  back-to-top button must be keyboard-reachable and have an accessible name.
- **Heading order**: already audited. `.cc-eyebrow` elements are `<span>`s, not headings — safe to animate.
- **Color contrast**: accent tokens are `#bb4c00` (5.06:1 on white) / `#9a3f00` (hover) / `#ff6600`
  (on dark). Any hover state that changes text color must be re-checked.
- **`<details>`/`<summary>` with `name` attribute**: the exclusive-open behavior is native browser behavior,
  no ARIA changes required.

### Relevant spec sections

- §6.2: "No heavy page builders (Elementor/Divi) unless required, because of performance cost" — the
  no-jQuery / no-AOS / no-Swiper posture flows from this.
- §20.3: WCAG 2.1 AA — keyboard-navigable, visible focus states, skip link / semantic landmarks, no
  autoplaying media with sound.
- §23.10: "Limit fonts and preload critical ones. Minify and defer CSS/JS. Remove unused plugins and
  scripts." — adding AOS.js (~7KB min+gz) or counterUp would be new script weight to justify.
- §9.2 item 1: "Header: logo, main navigation, phone number (click-to-call), 'Request a Quote' button
  (sticky on scroll)." — spec explicitly says "sticky on scroll", so a scroll-triggered sticky behavior
  (shrink/shadow on scroll) is a spec item, not just a cosmetic improvement.

---

## Unknowns / Risks

- **`<details name>` browser support**: the HTML `name` attribute for exclusive-open `<details>` is
  supported in Chrome 120+, Safari 17.2+, Firefox 130+. Older browsers silently ignore the attribute
  and allow multiple items open — no JS fallback exists in the codebase. This is an existing state
  introduced by the uncommitted working-tree diff.
- **`prefers-reduced-motion` gap**: no existing animation in `style.css` currently needs it (only the
  `0.2s` tab transition), but any scroll-reveal or CSS transition added for items 1/2/3/4/5/6/7/9 would
  need a `prefers-reduced-motion: reduce` block to maintain the axe zero-violation baseline.
- **FAQ height animation**: the reference's smooth height expansion is a Bootstrap CSS feature; replicating
  it on `<details>` requires either a `grid-template-rows` trick (CSS-only, modern browsers) or a small JS
  snippet — neither exists yet. The spec does not mandate animation on the FAQ; this is purely a visual
  match request.
- **Stats counter "COR" value**: `.cc-stats-bar__figure` for the safety certification is the string "COR",
  not a number — a count-up script that expects a numeric target would need to skip this item.
- **Back-to-top / scroll indicator**: fully absent; no HTML hook exists yet.
- **Project card background image**: `.cc-project-card` renders with a CSS gradient background; no `<img>`
  sits inside the card anchor in the homepage grid (`cc_render_project_cards()` does not call
  `get_the_post_thumbnail()`). Image scale on hover would have no effect until an image is added to that
  card structure.
