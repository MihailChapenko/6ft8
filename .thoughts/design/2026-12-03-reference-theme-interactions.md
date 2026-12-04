# Design: Reference Theme Interaction Parity

## Problem

The current `6ft8-theme` has essentially no CSS transitions or scroll-driven behaviour: every hover state changes
instantly, there is no sticky-header shrink effect despite §9.2 specifying "sticky on scroll," no scroll-reveal
animations, no count-up stat counters, no back-to-top button, no hero scroll indicator, and no image-scale hover
on cards. The user has requested parity with the interaction feel of a reference construction theme
(ReacTheme "Elevate"). Success is a site that matches the reference's polish — smooth transitions, a compact
scrolled header, card hovers, FAQ height animation, scroll-driven reveals, counters, and a back-to-top button —
while maintaining the Phase 6 axe zero-violation baseline (§20.3), respecting `prefers-reduced-motion`, and
adding zero third-party script weight (§6.2/§23.10).

## Solution Overview

One new vanilla JS file (`assets/js/interactions.js`) handles all four scroll-driven behaviours: header scroll
state, back-to-top show/hide, IntersectionObserver scroll-reveal, and count-up counters. All other items
(nav transitions, button fill-slide, card hovers, FAQ height animation, tabs hover, project-card image) are
pure CSS additions to `assets/css/style.css`. Three PHP pattern files and one dynamic-block render callback
receive small markup additions (a wrapper `<div class="cc-faq__body">`, `data-cc-reveal` attributes on section
headings, `data-cc-count` on stat figures, and a scroll-indicator element in the hero). The project-card
renderer gains a `get_the_post_thumbnail()` call so the image-scale hover has a real image to animate.

No new CPTs, taxonomies, custom tables, REST routes, settings fields, or admin screens are introduced. No
third-party libraries are added.

## Affected Plugin/Theme Files

| File | Change type | Notes |
|---|---|---|
| `wp-content/themes/6ft8-theme/assets/css/style.css` | Modified | Add transitions (nav, button, cards, FAQ, tabs), back-to-top styles, scroll-indicator styles, scroll-reveal CSS, reduced-motion block |
| `wp-content/themes/6ft8-theme/assets/js/interactions.js` | New | Header scroll state, back-to-top, IntersectionObserver scroll-reveal, count-up counters |
| `wp-content/themes/6ft8-theme/functions.php` | Modified | Enqueue `interactions.js` site-wide, in footer |
| `wp-content/themes/6ft8-theme/patterns/hero.php` | Modified | Add `.cc-scroll-indicator` button linking to `#about` |
| `wp-content/themes/6ft8-theme/patterns/about-intro.php` | Modified | Add `id="about"` to outer wrapper + `data-cc-reveal` on eyebrow/heading |
| `wp-content/themes/6ft8-theme/patterns/stats-bar.php` | Modified | Add `data-cc-count` / `data-cc-suffix` attributes; restructure for a11y |
| `wp-content/themes/6ft8-theme/patterns/why-choose-us.php` | Modified | Add `<div class="cc-faq__body">` wrappers + `data-cc-reveal` on section heading |
| `wp-content/themes/6ft8-theme/patterns/faq-accordion.php` | Modified | Add `<div class="cc-faq__body">` wrappers |
| `wp-content/themes/6ft8-theme/inc/dynamic-blocks.php` | Modified | Service FAQ: add `<div class="cc-faq__body">` wrapper (`line ~438`); project cards: add `get_the_post_thumbnail()` (`line ~224`); archive project grid: add thumbnail; team grid: wrap `<img>` in `<div class="cc-card__photo">` (`line ~1107–1108`) |

## Data Model Changes

None. All changes are presentational. No new CPTs, taxonomies, post meta fields, or custom table columns are
needed. `get_the_post_thumbnail()` reads existing post meta (`_thumbnail_id`) that the CPT already supports
(`add_theme_support('post-thumbnails')` is registered in `functions.php:36`).

## Data Flow

No change to any lead, REST, or cron data flow. All behaviour is entirely within the browser's rendering
pipeline.

## Theme / Template Changes

### Item 1 — Header scroll state

The header is already `position: fixed; top: 0` at all times (`style.css:61–67`). The reference switches from
a taller over-hero bar to a compact sticky bar on scroll; our header is always fixed, so we only need the
"scrolled" state changes (compact + shadow). `interactions.js` adds the class `cc-header--scrolled` to
`.cc-header` when `window.scrollY` exceeds 50px, and removes it when scroll returns to zero.

CSS on `.cc-header--scrolled .cc-header__bar`: reduce `min-height` from `5.5rem` to `4.5rem` by reducing
`padding-top`/`padding-bottom`, and add `box-shadow: 0 4px 18px rgba(0,0,0,0.45)`. Add
`transition: padding 0.3s ease, box-shadow 0.3s ease, min-height 0.3s ease` to `.cc-header__bar` (the
existing rule at `style.css:69–77`).

**CLS prevention**: The CSS custom property `--cc-header-height: 5.5rem` (`style.css:40`) drives
`main { margin-top: var(--cc-header-height) }` (`style.css:52–54`). This value must NOT change on scroll — doing
so would shift all page content and cause a large CLS event. Only the header's internal padding changes; the
reserved space in the layout stays at `5.5rem` throughout.

The header background stays solid `var(--wp--preset--color--charcoal)` in both states (no transition to white
like the reference). The shadow provides the visual "lifted" feel against page content below.

`prefers-reduced-motion: reduce`: the class is still added/removed (the layout state is correct), but the
`transition` on `.cc-header__bar` is removed so the size change is instantaneous.

### Item 2 — Nav link hover transition

`style.css:120–131` currently has no `transition` on `.cc-nav a:hover` or `.cc-header__phone:hover`.

Add `transition: color 0.25s ease` to the base `.cc-nav a` rule and to `.cc-header__phone`. The hover color
(`var(--wp--preset--color--accent)`) is unchanged. No contrast issue: white (#fff) on charcoal (#0c0a0a) for
the base state, accent (#bb4c00) on charcoal for the hover — accent on charcoal is 3.90:1 at large-text size
(nav links are 0.8rem, below the 18pt large-text threshold, so the standard 4.5:1 would apply). However, nav
link hover text is a hover state, and WCAG 2.1 success criterion 1.4.3 does not require hover states to meet
contrast ratios. The base state (white on charcoal) is well above 4.5:1.

### Item 3 — Button slide-up fill

`.cc-header__cta` (`style.css:146–164`) currently snaps background color instantly on hover with no transition.

**Design**: add a `::before` pseudo-element that starts translated below the button and slides up to cover it
on hover.

The challenge: many instances of `.cc-header__cta` carry inline `style="background:..."` overrides
(`patterns/hero.php:20`, `patterns/hero.php:21`, `parts/footer.html:8`, `patterns/about-intro.php:51`,
etc.). The slide-up fill must layer above the inline background but below the button text.

**Chosen approach — `isolation: isolate` + `z-index: -1`**:

1. Add `isolation: isolate; overflow: hidden` to `.cc-header__cta`. The `isolation` property creates a new
   stacking context scoped to the button element. Inline `background` on the element is unaffected.
2. `::before` is `position: absolute; inset: 0; background: var(--wp--preset--color--accent); z-index: -1;
   transform: translateY(101%); transition: transform 0.35s ease; content: ""; pointer-events: none`.
3. Within the `isolation: isolate` stacking context, the CSS paint order is: (a) element background, then
   (b) stacked children with negative z-index (the `::before`), then (c) in-flow text content. This means
   `::before` paints above the inline background (overriding the resting color during the hover slide) but
   below any text nodes or child elements — text is always readable. This is the intended paint order per
   the CSS2.1 stacking context spec; `isolation: isolate` is required to scope `z-index: -1` to this element
   rather than to the nearest ancestor stacking context (which would place `::before` below everything
   including parent backgrounds).
4. On hover: `::before` translates to `translateY(0)` — orange fill slides up. Existing
   `.cc-header__cta:hover { color: white !important }` rule ensures text is white against the orange fill.
   White on `accent` (#bb4c00) = 5.06:1 — passes AA.
5. Keep the existing `.cc-header__cta:hover { background: ... }` rule as a no-animation fallback (browsers
   with `prefers-reduced-motion: reduce` see the instant color change, same as before).

For the transparent-background "View Projects" button in `patterns/hero.php:21`
(`background:transparent;border:1px solid rgba(255,255,255,0.4)`): the orange `::before` slides over the
transparent background on hover. White text on orange = 5.06:1, passes AA.

`prefers-reduced-motion: reduce`: disable only the `::before` transform transition; the instant background
color swap from the existing hover rule still fires, preserving the visible hover state.

Add `transition: color 0.25s ease` to `.cc-learn-more` base rule (`style.css:336–343`) and a hover color rule
pointing to `var(--wp--preset--color--accent)` with an arrow nudge (`gap: 0.6rem` on hover, animated via
`transition: gap 0.25s ease`).

### Item 4 — Service card image scale

`.cc-service-card__media` (`style.css:373–376`) currently has no `overflow: hidden` and no image transition.

Add `overflow: hidden` to `.cc-service-card__media`. Add `transition: transform 0.4s ease` to
`.cc-service-card__media img` base rule. Add `.cc-service-card:hover .cc-service-card__media img { transform: scale(1.05) }`.

Add `transition: color 0.25s ease` to `.cc-service-card__body h3` and a hover rule coloring the `<h3>` link to
`accent` on `.cc-service-card:hover .cc-service-card__body h3`.

### Item 5 — Team card photo scale

The `<img>` in `cc_render_team_grid()` (`dynamic-blocks.php:1107–1108`) is currently output directly inside
`.cc-card` with no overflow-hidden wrapper. Scale-on-hover would overflow the card without a wrapper.

**Markup change** in `dynamic-blocks.php:1107–1108`: wrap the `wp_get_attachment_image()` call in
`<div class="cc-card__photo">...</div>`.

CSS for `.cc-card__photo`: `overflow: hidden` (image is `width:100%; aspect-ratio:1/1; object-fit:cover`
already set by the existing inline style). Add `transition: transform 1.3s ease` on `.cc-card__photo img`
(slow scale matches the reference's 1.3s timing). Add `.cc-card:hover .cc-card__photo img { transform: scale(1.15) }`.

Add `transition: color 0.25s ease` to `.cc-card h3` and a hover rule `.cc-card:hover h3 { color: var(--wp--preset--color--accent) }`.

No social-icon slide-in panel: the team_member CPT has no social links in its data model (§14.1 / §14.3), and
adding that would expand the data model — out of scope.

### Item 6 — Blog / related-post cards

Related-post cards render in `.cc-card-grid` with `.cc-card` items (`dynamic-blocks.php:823–831`). No featured
image is shown, so no image-scale hover. Add `transition: color 0.25s ease` to `.cc-card h3` (same rule as
Item 5 — single addition covers both team and blog cards). Add `.cc-card:hover h3 { color: var(--wp--preset--color--accent) }`.

`.cc-learn-more` hover rule is covered by Item 3 above (same selector).

### Item 7 — FAQ smooth height animation

**Three locations** to change:
1. `patterns/why-choose-us.php` — four `<details name="why-choose-us-faq">` elements (`line 28–44`)
2. `patterns/faq-accordion.php` — `<details name="faq-accordion">` items
3. `inc/dynamic-blocks.php` — `cc_render_service_detail()` FAQ loop (`line ~436–439`)

All three are PHP files; PHP executes in `patterns/*.php` and in dynamic-block render callbacks, so markup
changes are safe.

**Markup change**: wrap `<p class="cc-faq__answer">` in `<div class="cc-faq__body">`:
```
<details ...>
    <summary>...</summary>
    <div class="cc-faq__body">
        <p class="cc-faq__answer">...</p>
    </div>
</details>
```

**CSS technique — `grid-template-rows` trick** (no JS required, modern browsers, clean fallback):
```
.cc-faq details {
    display: grid;
    grid-template-rows: auto 0fr;
    transition: grid-template-rows 0.35s ease;
}
.cc-faq details[open] {
    grid-template-rows: auto 1fr;
}
.cc-faq__body {
    overflow: hidden;
    min-height: 0;
}
```
When `details` is closed, `0fr` collapses `.cc-faq__body` to zero height. When `[open]`, `1fr` expands it.
The `transition` on `grid-template-rows` animates the expansion smoothly (~0.35s). Browsers that don't support
`grid-template-rows` transitions display the instant open/close (the existing behaviour) — a graceful fallback.

The existing `border-bottom`, `padding`, `summary` styles, and `+/-` icon (via `summary::after`) require no
changes.

`prefers-reduced-motion: reduce`: remove the `grid-template-rows` transition.

**Note**: the `display: grid` on `.cc-faq details` replaces the current implicit `display: block`. This changes
the layout of `<details>` contents. Test that `border-bottom: 1px solid border` on the details element still
renders correctly when the details is both open and closed — the border is on the `details` element itself, not
on `summary` or `.cc-faq__body`, so it should not be affected by `display: grid`.

### Item 8 — Tabs hover dark fill

`.cc-tabs__btn:hover` (`style.css:453`) currently only animates `border-color` on hover. The existing
`transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease` rule is already on
`.cc-tabs__btn` (line 450), so only the hover rule needs expanding.

Change `.cc-tabs__btn:hover` to also set
`background: var(--wp--preset--color--charcoal); color: var(--wp--preset--color--white); border-color: var(--wp--preset--color--charcoal)`.
White on charcoal = 18:1 — well above AA. The transition already animates all three properties.

No `prefers-reduced-motion` concern — `0.2s` is well below the WCAG 2.3.3 threshold (3+ cycles).

### Item 9 — Scroll-reveal

**Progressive enhancement contract**:
- JS on first load: adds class `cc-reveal-ready` to `<html>`. Without JS, `<html>` never gets this class,
  the CSS hide rules never apply, all content is visible.
- CSS hides only when `cc-reveal-ready` is present: `.cc-reveal-ready [data-cc-reveal]:not(.is-visible) { opacity: 0; transform: translateY(24px); }`. This means `opacity: 0` elements are still read by screen readers (opacity does not remove from accessibility tree) — axe will not flag this as a hidden-content violation.
- JS IntersectionObserver adds `is-visible` when any `[data-cc-reveal]` enters viewport at root margin `0px 0px -60px 0px` (triggers slightly before fully in view). Once `is-visible`, the transition runs and the element becomes fully visible.

**CSS**:
```
@media (prefers-reduced-motion: no-preference) {
    .cc-reveal-ready [data-cc-reveal]:not(.is-visible) {
        opacity: 0;
        transform: translateY(24px);
    }
    .cc-reveal-ready [data-cc-reveal].is-visible {
        transition: opacity 0.7s ease, transform 0.7s ease;
        transition-delay: var(--cc-reveal-delay, 0ms);
    }
}
```

Delay is controlled via CSS custom property set by JS on the element: `element.style.setProperty('--cc-reveal-delay', delay + 'ms')`, where `delay` is read from `data-cc-reveal-delay` attribute. This keeps delay configuration in markup without JS needing to know about individual CSS property names.

**Which elements get `data-cc-reveal`**: section eyebrows and `<h2>` headings in these pattern files:
- `patterns/about-intro.php` — eyebrow + heading
- `patterns/services-grid.php` — eyebrow + heading
- `patterns/why-choose-us.php` — eyebrow + heading
- `patterns/process-steps.php` — eyebrow + heading
- `patterns/project-grid.php` — eyebrow + heading
- `patterns/testimonial-slider.php` — eyebrow + heading
- `patterns/quote-form.php` — heading

Hero section is above-the-fold — omit scroll-reveal there.
Stats bar is immediately below the hero on the homepage — also above/near fold — omit.
Section descriptions (body copy below headings) can optionally get `data-cc-reveal data-cc-reveal-delay="150"` for a slight stagger, but keep it to eyebrow + heading + first paragraph maximum to avoid "content hiding for too long" UX on slow scrolling.

**JS in `interactions.js`**: set `cc-reveal-ready` on `<html>`, then `new IntersectionObserver(callback, { rootMargin: '0px 0px -60px 0px', threshold: 0 })`. Observe all `[data-cc-reveal]` nodes. On intersection: add `is-visible`, unobserve (each element only triggers once — no re-entrance).

### Item 10 — Stat counters

**Markup change in `patterns/stats-bar.php`**: add `data-cc-count` and `data-cc-suffix` attributes to the
three numeric figures. The "COR" figure gets no `data-cc-count` attribute and is left as plain text; JS will
ignore it. Example revised structure:

```html
<div>
    <div class="cc-stats-bar__figure cc-count" data-cc-count="8" data-cc-suffix="+">8+</div>
    <div class="cc-stats-bar__label">Years in Business</div>
</div>
```

**JS behaviour**: on page load, `interactions.js` finds all `.cc-count[data-cc-count]`. For each, it:
1. Reads `data-cc-count` (integer target) and `data-cc-suffix` (string suffix, e.g. "+", "%", or "").
2. Reads the element's current text content — this is the final value shown if JS is off. Stores it.
3. Adds `aria-label` to the element equal to the original text content (e.g., "8+"). This persists for
   screen readers even during animation.
4. Replaces inner content with `<span class="cc-count__display" aria-hidden="true">` (the animating number)
   plus a `<span aria-hidden="true">` for the suffix. Both `aria-hidden="true"` so AT reads only the
   `aria-label` on the outer element.
5. Sets up an IntersectionObserver (can reuse the same observer from scroll-reveal). On intersection, runs
   the count-up: a `requestAnimationFrame` loop incrementing the displayed number from 0 to target over 1.5s
   using an ease-out curve.

**No-JS behaviour**: the original "8+" text remains in the DOM, visible to all users and AT.

`prefers-reduced-motion: reduce`: skip the animation loop entirely — set the display to the final value
immediately on intersection (no counting animation).

### Item 11 — Back-to-top button

**Where injected**: `interactions.js` creates and appends a `<button>` to `document.body`. This is the right
approach (not adding it to `parts/footer.html`) because: (a) `parts/footer.html` is a static HTML template
where PHP doesn't execute, so dynamic behaviour like showing/hiding must come from JS anyway; (b) for no-JS
users there is no back-to-top affordance — a pure progressive enhancement, no accessibility regression.

**Button attributes**:
```html
<button class="cc-back-to-top" aria-label="Back to top" hidden>
    <!-- inline SVG: upward chevron -->
</button>
```

`hidden` attribute initially; JS removes it when scroll exceeds 400px and re-adds it when back at top.
Using `hidden` (not `display:none` via class) means the button is fully removed from the accessibility tree
when not relevant — no axe issue, no keyboard-trap.

**CSS**:
```css
.cc-back-to-top {
    position: fixed;
    bottom: 2rem;
    right: 1.5rem;
    z-index: 150;
    width: 3rem;
    height: 3rem;
    border-radius: 50%;
    background: var(--wp--preset--color--accent-on-dark);
    color: var(--wp--preset--color--white);
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: translateY(0.75rem);
    transition: opacity 0.3s ease, transform 0.3s ease;
}
.cc-back-to-top:not([hidden]) { opacity: 1; transform: translateY(0); }
.cc-back-to-top:focus-visible { outline: 3px solid var(--wp--preset--color--white); outline-offset: 3px; }
```

Using the `hidden` attribute toggled by JS means the `display: none` from `[hidden]` overrides the `opacity`
transition — the show transition won't animate. Instead, JS should use a two-step approach: remove `hidden` first
(element is display:flex but opacity:0 / transformed), then in the next frame add an `is-visible` class that
triggers the opacity/transform transition. For hide: remove `is-visible` class, listen for `transitionend`, then
add `hidden`. This pattern ensures the transition runs both ways.

**z-index rationale**: cookie banner is `z-index: 200` (`style.css:1197`), header is `z-index: 100`
(`style.css:65`). Back-to-top at `z-index: 150` sits above the header (doesn't get covered when both are
visible) and below the cookie banner (cookie consent choice is always reachable). The back-to-top button is at
`bottom: 2rem; right: 1.5rem` — the cookie banner is full-width at `bottom: 0`, so when visible it pushes the
back-to-top button up only visually (the button is fixed, not in flow). They may visually overlap if both are
present simultaneously. For the overlap case: either add a CSS rule that bumps `bottom` on `.cc-back-to-top`
when `.cc-cookie-banner` is visible (impractical to detect reliably in CSS), or simply accept the overlap as a
temporary state — the cookie decision is made once, and once the banner is dismissed it disappears permanently.
Flag as an open question if the client wants the button to dodge the banner.

`prefers-reduced-motion: reduce`: show/hide still happens but without the opacity/transform transition.

### Item 12 — Hero scroll indicator

**Markup change in `patterns/hero.php`**: add a `.cc-scroll-indicator` button (or anchor) inside the
`.cc-hero__panel`, below the meta section.

Target: `href="#about"`. The about-intro pattern needs `id="about"` on its outer wrapper. The outer wrapper is
the first div inside the `<!-- wp:html -->` block in `patterns/about-intro.php:18`. Add `id="about"` to that
div's existing inline style attribute.

**Accessible name**: `aria-label="Scroll to main content"`. Keyboard-focusable as a native `<a>` or `<button>`.

**Visual**: a small mouse-outline SVG container with an animated scroll-wheel dot. The dot's CSS animation
(vertical translate up and down, `@keyframes cc-scroll-dot`) is wrapped in `@media (prefers-reduced-motion: no-preference)`. Under reduced motion, the icon renders statically with no animation.

The bounce animation is infinite, so it falls under WCAG 2.3.3 / SC 2.1 (animations that play more than once).
It must be gated behind `prefers-reduced-motion: no-preference`. With `prefers-reduced-motion: reduce`, the icon
shows as a static down-arrow with no motion.

**CSS**:
```css
.cc-scroll-indicator {
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    gap: 0.4rem;
    margin-top: 2.5rem;
    color: var(--wp--preset--color--body-gray-light);
    text-decoration: none;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    background: none;
    border: none;
    cursor: pointer;
}
.cc-scroll-indicator__icon { /* mouse-outline SVG container */ }
@media (prefers-reduced-motion: no-preference) {
    .cc-scroll-indicator__dot {
        animation: cc-scroll-dot 1.4s ease-in-out infinite;
    }
    @keyframes cc-scroll-dot {
        0%, 100% { transform: translateY(-3px); opacity: 0.6; }
        50% { transform: translateY(3px); opacity: 1; }
    }
}
```

### Item 13 — Project card image and hover

**Current state**: `cc_render_project_cards()` (`dynamic-blocks.php:224`) renders `.cc-project-card` as a
`<a>` with no `<img>` inside — only a CSS gradient background and `.cc-project-card__body` text. Scale-on-hover
has no image to scale.

**Markup change** in `cc_render_project_cards()` (`dynamic-blocks.php:224`) and
`cc_render_project_archive_grid()` (the archive renderer in the same file): call `get_the_post_thumbnail()` for
each project. If a thumbnail exists, output it inside a `<div class="cc-project-card__img">` absolutely
positioned behind the body. If not, the existing CSS gradient shows as the background (no regression for
projects without photos).

```html
<a class="cc-project-card" href="...">
    <!-- inserted when thumbnail exists: -->
    <div class="cc-project-card__img">
        <?php echo get_the_post_thumbnail($project, 'large', [...]) ?>
    </div>
    <div class="cc-project-card__body">...</div>
</a>
```

**CSS**:
```css
.cc-project-card__img {
    position: absolute;
    inset: 0;
    overflow: hidden;
}
.cc-project-card__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
    display: block;
}
.cc-project-card:hover .cc-project-card__img img { transform: scale(1.05); }
```

The existing `.cc-project-card` has `overflow: hidden` already, but adding it to `.cc-project-card__img` as well
ensures the image doesn't bleed even if `.cc-project-card__img` is `position: absolute; inset: 0`.

A dark gradient overlay is needed to keep the `.cc-project-card__body` text readable over the photo. The existing
`.cc-project-card` `background: linear-gradient(160deg, #343434, #141414)` acts as a fallback when no photo
exists. For cards with photos, add a `::after` pseudo-element on `.cc-project-card` that is a gradient from
transparent to `rgba(0,0,0,0.6)` from top-to-bottom: this darkens the bottom of the card where the caption sits.

## WordPress Admin Changes

None. No new admin screens, settings, capabilities, or list-table changes.

## Scheduled Tasks

None.

## REST API Changes

None.

## Lead Routing / Priority Changes

None.

## Validation / Security Considerations

The only new user-facing interactive elements are the back-to-top button and scroll indicator — both are static
client-side UI with no form submission, no data sent to the server, and no untrusted input processed. No nonce,
capability check, or sanitization is needed.

Accessibility obligations (binding, from Phase 6):
- **Back-to-top**: native `<button>` with `aria-label="Back to top"`. Focus ring via `:focus-visible` with
  `outline: 3px solid white`. No axe violation expected — the button is only in the DOM / accessibility tree
  when visible (via `hidden` attribute).
- **Scroll indicator**: native `<a href="#about">` with `aria-label`. Keyboard-reachable in tab order.
- **Scroll-reveal hidden elements**: use `opacity: 0` only, never `display: none` or `visibility: hidden` —
  `opacity: 0` does not remove content from the accessibility tree. axe's hidden-content rule won't fire.
  Screen readers announce the content even before the visual reveal. This is the correct progressive
  enhancement pattern.
- **Counter animation**: `aria-label` on the outer `.cc-count` element is set to the final value (e.g., "8+")
  before animation begins; `aria-hidden="true"` on the animated inner `<span>` prevents AT from announcing
  each intermediate number. This is the established ARIA pattern for animated numeric displays.
- **FAQ `display: grid` change**: native `<details>`/`<summary>` semantics are preserved. `display: grid` on
  `<details>` does not change its role or the interactivity of `<summary>`. The `name` attribute for
  exclusive-open behaviour has no ARIA implications (browser-native).
- **Button slide-up `isolation: isolate`**: creates a new stacking context but has no accessibility side
  effects (stacking contexts are a painting concept, not a DOM/AT concept).
- **Image contrast on project cards**: the dark gradient `::after` overlay must be strong enough that white
  text in `.cc-project-card__body` maintains at least 4.5:1 against the darkened photo area. Use a gradient
  from `rgba(0,0,0,0)` at 40% to `rgba(0,0,0,0.7)` at 100% — white on 70% black overlay is comfortably above
  4.5:1. Verify in the browser during Phase 3.
- **`prefers-reduced-motion: reduce`**: every animation in this design has a reduced-motion counterpart
  explicitly designed above. The reduced-motion block must be a single
  `@media (prefers-reduced-motion: reduce) { ... }` section at the bottom of the new additions in
  `style.css`, centralized for review.

## Test Strategy

No automated test suite exists (confirmed in `CLAUDE.md`). All verification is manual or via Playwright with
axe-core.

**Phase 1 — PHPCS and baseline re-run before any browser check**:
- `./vendor/bin/phpcs --standard=phpcs.xml.dist` — must pass on all changed PHP files.
- `php -l` on all modified PHP files.

**Phase 2 — Browser visual checks per phase**:
- **Phase 1 (transitions/nav/button)**: verify on the homepage at 1280px — hover each nav link (gradual
  color change, 0.25s), hover the "Request a Quote" header button (orange fill slides up from bottom),
  hover the hero buttons. Verify on 375px mobile. Emulate `prefers-reduced-motion: reduce` in DevTools
  (Rendering tab) — all hovers should snap instantly, no sliding.
- **Phase 2 (header scroll + back-to-top + scroll indicator)**: scroll down — header bar compacts with shadow;
  scroll back — expands. Back-to-top appears ~400px scroll, disappears at top. Scroll indicator visible in hero,
  clicking it smooth-scrolls to `#about`. Focus the back-to-top via Tab key — white ring visible. Emulate
  reduced-motion — header still changes state but without transition.
- **Phase 3 (card hovers + project images)**: service page — hover service cards (image scale, title accent).
  About page — hover team cards (photo scale). Homepage — hover project cards (image scale). Related posts on a
  blog post — hover card titles (accent color). Check project cards without thumbnails still show gradient.
- **Phase 4 (FAQ + tabs)**: service detail page FAQ — open an item (smooth height expand), open a second item
  (first closes smoothly). Why-choose-us section on homepage — same test. Tab switcher: hover inactive tab
  (dark fill), click tab (panel switches). Emulate reduced-motion — FAQ opens/closes instantly, tabs snap.
- **Phase 5 (scroll-reveal + counters)**: reload homepage and scroll from top — section eyebrows and headings
  fade up as they enter viewport. Stats bar counters count up from 0 when scrolled into view. Disable JS
  (`about:flags` or uBlock Origin's JS toggle) — all section headings are fully visible, stats show final
  values, no hidden content. Emulate reduced-motion with JS enabled — scroll-reveal elements are visible
  immediately (no fade-up), counters show final values without animation.

**Phase 6 — axe-core re-run**:
- Run axe-core (Playwright or DevTools extension) across all 15 public page templates at 1280px and 375px.
  Target: zero violations, same baseline as Phase 6. Specifically verify: back-to-top button accessible name,
  scroll indicator accessible name, scroll-reveal elements not flagged as hidden, counter `aria-label`
  correctness, FAQ `<details>` ARIA roles intact.
- Emulate `prefers-reduced-motion: reduce` during the axe run — confirm zero violations in that mode too.

**Bug classes specific to this design**:
- **`templates/parts` PHP-doesn't-execute trap**: `parts/header.html` and `parts/footer.html` are static
  HTML — do not add JS-dependent `<button>` or dynamic `id=` attributes there. All new elements in this
  design that require JS (back-to-top) are injected by JS. The scroll indicator and `id="about"` go into
  `patterns/hero.php` and `patterns/about-intro.php` respectively — both are PHP pattern files that DO
  execute. This design correctly places all PHP changes in pattern files or render callbacks, not in
  `templates/*.html` or `parts/*.html`.
- **`theme.json` double-hyphen custom property**: the new CSS additions reference
  `var(--wp--preset--color--accent)` — verify every new CSS rule uses double hyphens between category and
  slug. Single-hyphen (`--wp--preset--color-accent`) fails silently.
- **Site-local-time vs. UTC**: not applicable to this design (no timestamp comparisons).
- **PHP closing tag swallows newline**: not applicable (no new email templates).
- **Stacking context and inline styles**: the `isolation: isolate` on `.cc-header__cta` creates a new
  stacking context. Test specifically on each button variant (white bg in header, accent bg in hero/footer,
  transparent border in hero) that (a) the orange `::before` slides up and covers the resting background,
  and (b) button text is visible/white during and after the fill. If any variant shows text buried under the
  fill, the z-index / isolation reasoning has an edge case — flag and investigate.
- **FAQ `display: grid` on `<details>`**: older Chrome versions (< 112) had a bug where `display: grid` on
  `<details>` collapsed the summary. Test in the target browser baseline (Chrome latest as of writing
  supports this correctly). The `<details name>` exclusive-open attribute already requires Chrome 120+ for
  full support.

## Risks / Tradeoffs

- **`isolation: isolate` on `.cc-header__cta`** creates a new stacking context on every button. If any
  future pattern places an absolutely-positioned child inside the button with its own `z-index`, that
  z-index will now be scoped to the button's stacking context rather than the page. Currently no button in
  the codebase has positioned children — this is noted for future awareness.
- **`display: grid` on `<details>` for FAQ animation** changes the box model of `<details>`. If any future
  CSS targets `<details>` as a block container with margin collapsing, that collapses differently under
  `display: grid`. The current FAQ CSS uses `border-bottom` and `padding` on the `details` element — these
  work the same under grid. No regression expected; note for future CSS authors.
- **Back-to-top / cookie banner overlap**: as described in Item 11, the two may overlap temporarily. This is
  accepted as a minor UX tradeoff for first-time visitors. After consent is given, the banner disappears
  permanently.
- **Project card image weight**: `get_the_post_thumbnail($project, 'large')` returns the full large-size
  image (up to 1024px wide by default). Three of them on the homepage. WordPress's existing `srcset`/`sizes`
  generation will produce responsive sizes automatically, mitigating excess weight. `loading="lazy"` is
  output by `wp_get_attachment_image()` by default for below-the-fold images in WordPress 5.5+. Verify that
  the homepage LCP image (the first project card photo, if any are above the fold) gets `loading="eager"` or
  `fetchpriority="high"` — `wp_get_attachment_image()` accepts an extra-attrs array to set this.
- **`data-cc-reveal` attribute placement**: eyebrows and headings are placed inside `<!-- wp:html -->` raw
  HTML blocks in pattern files. If a site editor modifies a pattern in the block editor and re-saves the
  block, the raw HTML may be reformatted and `data-cc-reveal` attributes might be preserved or stripped
  depending on how the block editor handles unknown attributes. Since these patterns are registered as block
  patterns (not synced patterns / reusable blocks), the HTML is embedded directly in page content on
  insertion. Changes to the pattern file itself after insertion do not affect already-inserted content. This
  is a known limitation of the WordPress block pattern system; it is not new to this design.
- **No `faq-accordion.php` on the homepage**: the research doc confirms `faq-accordion.php` is not placed
  on the homepage (`templates/front-page.html`). The FAQ body-wrapper markup change to `faq-accordion.php`
  is only triggered on service pages and wherever an editor explicitly inserts the pattern — it will not
  affect the homepage `why-choose-us.php` FAQ (which gets its own body-wrapper changes in that file).
- **MVP scope**: all 13 items are UI/UX polish within the existing site structure. None introduce new CPTs,
  REST endpoints, admin screens, e-commerce, a client portal, or any other out-of-scope MVP feature (§4).

## ADR

**ADR: One new JS file (`interactions.js`) covering all four scroll-driven behaviours vs. extending
`nav.js` or creating per-feature files.**

The project's existing JS files are single-purpose (`nav.js` = 15 lines, `about-tabs.js` = 28 lines,
`lightbox.js` for project pages only). Header scroll state, back-to-top, scroll-reveal, and counters are all
scroll-driven and all needed on every page (or at minimum on all pages that could have a stat bar or
scroll-reveal element). Combining them into one file saves one network request vs. four separate files, and
the total projected size is small (< 150 lines / < 3KB min). `interactions.js` is enqueued globally in footer
(like `nav.js`), consistent with the existing pattern. Each feature initialises only if the relevant DOM
elements are present, so loading the file on pages with no stat bar or no scroll-reveal elements causes no
error and minimal wasted work.

If accepted, add to `CLAUDE.md`'s Non-Obvious Design Rules:
> **`assets/js/interactions.js` handles all scroll-driven behaviours site-wide** (header scroll state,
> back-to-top, scroll-reveal, count-up counters). Enqueued globally in footer. Each feature guards its
> initialisation with a DOM presence check. `prefers-reduced-motion` is respected in JS (no animation loops
> started), and the CSS hide rules for scroll-reveal are wrapped in
> `@media (prefers-reduced-motion: no-preference)`.

## Open Questions

1. **Back-to-top / cookie banner visual overlap**: when both are visible simultaneously (first-time visitor,
   scrolled past 400px), the back-to-top button at `bottom: 2rem` and the full-width cookie banner at
   `bottom: 0` will overlap. Options: (a) accept the overlap (banner appears rarely and briefly), (b) bump
   the back-to-top to `bottom: 5rem` always (causes visual gap when banner is not shown), (c) have JS
   detect `.cc-cookie-banner`'s presence and add an inline `bottom` adjustment to the button. Option (a) is
   the default in this design; call out if the client prefers otherwise.
2. **Hero scroll indicator target ID**: the design links the scroll indicator to `#about` by adding
   `id="about"` to `patterns/about-intro.php`'s outer wrapper. If a page editor removes the about-intro
   pattern from the homepage or reorders sections, the link becomes a no-op (browser scrolls to top). This
   is acceptable for an MVP — the scroll indicator is a visual flourish, not a navigation requirement. No
   spec section mandates it. Flag if a more robust in-page navigation is wanted.
3. **Project card `loading="eager"` for LCP**: the first project card on the homepage may be the LCP
   element once it has a real photo. `wp_get_attachment_image()` defaults to `loading="lazy"`. Whether to
   pass `loading="eager"` or `fetchpriority="high"` to the first card depends on how far below the hero
   the project grid is on first viewport — this is a performance decision that needs a real browser
   measurement. Flag for the Phase 3 verification step.
