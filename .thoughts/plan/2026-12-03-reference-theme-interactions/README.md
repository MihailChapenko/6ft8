# Code Plan: Reference Theme Interaction Parity

## Overview

Implements all 13 interaction improvements from the reference theme analysis.
Full design specification at `.thoughts/design/2026-12-03-reference-theme-interactions.md`.

## Phase Strategy

**Vertical slice** — features are ordered smallest → largest blast radius:
- Phase 1 covers pure CSS additions with no markup changes: nav transitions, button fill-slide, tab hover, global transition foundations. Zero markup changes means zero risk of breaking existing layouts.
- Phase 2 adds the scroll-driven JS file (header state, back-to-top, scroll indicator + its hero markup change). Can be verified in isolation before touching any card or FAQ markup.
- Phase 3 adds card hovers, which require small markup changes in two PHP render callbacks (team card photo wrapper, project card thumbnail). Isolated to those two dynamic blocks.
- Phase 4 covers the FAQ height animation and the `.cc-faq__body` wrapper addition across three PHP files.
- Phase 5 adds the scroll-reveal attributes and counter data attributes across pattern PHP files, and the interactions.js counter/reveal logic (the JS file is created in Phase 2 but extended here).
- Phase 6 is the full axe-core + visual re-verification pass.

Phases 1 and 4 can be verified without running interactions.js. Phases 3 and 5 have no dependency on each other and could be done in either order.

## Phases

| # | Phase | Layer | Depends on | Status |
|---|---|---|---|---|
| 1 | CSS foundations — transitions, button fill-slide, nav, tabs | CSS only | — | ☑ |
| 2 | Scroll JS (header state, back-to-top, scroll indicator + hero markup) | JS + hero pattern | Phase 1 | ☑ |
| 3 | Card hovers + markup (service, team, project, blog) | CSS + PHP render callbacks | Phase 1 | ☑ |
| 4 | FAQ height animation + markup wrappers | CSS + PHP patterns + render callback | Phase 1 | ☑ |
| 5 | Scroll-reveal + counters (interactions.js extended + pattern attributes) | JS + PHP patterns | Phase 2 | ☑ |
| 6 | Verification — axe-core, reduced-motion, visual checks | QA | Phase 1–5 | ☑ |

## File Map

### New files

- `wp-content/themes/6ft8-theme/assets/js/interactions.js` — header scroll state, back-to-top, scroll-reveal IntersectionObserver, count-up counters (created in Phase 2, extended in Phase 5)

### Modified files

- `wp-content/themes/6ft8-theme/assets/css/style.css` — transitions (nav, button, service card, team card, project card, learn-more), button fill-slide `::before`, tab hover dark fill, FAQ grid-row animation, back-to-top styles, scroll indicator styles, scroll-reveal CSS, reduced-motion block
- `wp-content/themes/6ft8-theme/functions.php` — enqueue `interactions.js` site-wide in footer
- `wp-content/themes/6ft8-theme/patterns/hero.php` — add `.cc-scroll-indicator` button (Phase 2)
- `wp-content/themes/6ft8-theme/patterns/about-intro.php` — add `id="about"` to outer wrapper + `data-cc-reveal` on eyebrow/heading (Phase 5)
- `wp-content/themes/6ft8-theme/patterns/stats-bar.php` — add `data-cc-count`/`data-cc-suffix` attributes + a11y restructure (Phase 5)
- `wp-content/themes/6ft8-theme/patterns/why-choose-us.php` — add `<div class="cc-faq__body">` wrappers + `data-cc-reveal` on heading (Phase 4 + Phase 5)
- `wp-content/themes/6ft8-theme/patterns/faq-accordion.php` — add `<div class="cc-faq__body">` wrappers (Phase 4)
- `wp-content/themes/6ft8-theme/patterns/services-grid.php` — add `data-cc-reveal` on eyebrow/heading (Phase 5)
- `wp-content/themes/6ft8-theme/patterns/process-steps.php` — add `data-cc-reveal` on eyebrow/heading (Phase 5)
- `wp-content/themes/6ft8-theme/patterns/project-grid.php` — add `data-cc-reveal` on heading (Phase 5)
- `wp-content/themes/6ft8-theme/patterns/testimonial-slider.php` — add `data-cc-reveal` on heading (Phase 5)
- `wp-content/themes/6ft8-theme/patterns/quote-form.php` — add `data-cc-reveal` on heading (Phase 5)
- `wp-content/themes/6ft8-theme/inc/dynamic-blocks.php` — service FAQ `<div class="cc-faq__body">` wrapper (Phase 4); project card `get_the_post_thumbnail()` (Phase 3); archive project card thumbnail (Phase 3); team card `<div class="cc-card__photo">` wrapper (Phase 3)

## Success Criteria

- All phases ☑
- `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- `php -l` passes on every changed PHP file
- All 15 public page templates pass axe-core at 1280px and 375px (zero violations)
- All 15 templates pass axe-core with `prefers-reduced-motion: reduce` emulated
- Hover transitions visible at 1280px and 375px (hover states verified on desktop)
- `interactions.js` does not throw console errors on any page
- With JS disabled: all section headings are fully visible, stats bar shows final values, no content is hidden
- Emulating `prefers-reduced-motion: reduce` with JS enabled: no animations run, all content immediately visible
- `wp cron event list` output unchanged (no new tasks)
- `wp post-type list` and `wp taxonomy list` unchanged (no new types)
- Matches golden path: visitor lands on homepage → all interactions work → scrolls to quote form → submits → lead captured (§28)
