# Phase 6: Verification

## Goal

Re-run the full axe-core accessibility audit across all 15 public page templates at both 1280px and 375px,
verify every interaction effect visually, test with JS disabled, test with `prefers-reduced-motion: reduce`
emulated, and confirm PHPCS still passes.

## Files to change

None — this is a verification-only phase. Code changes may result from findings, in which case they are
treated as bug-fixes within this phase.

## Implementation notes

**Scope of verification**: every effect introduced across Phases 1–5 must be verified end-to-end. Use the
checklist below as a structured walkthrough. If any effect is broken or creates an axe violation, fix it
in this phase before marking the phase complete.

**15 public page templates to cover**:
1. Homepage (`/`)
2. Services archive (`/services/`)
3. Single service (any, e.g. `/services/general-contracting/`)
4. Projects archive (`/projects/`)
5. Single project (any)
6. Blog index (`/blog/`)
7. Single post (any)
8. Contact page (`/contact/`)
9. Quote Request page (`/request-a-quote/`)
10. About page (`/about/`)
11. Testimonials page (`/testimonials/`)
12. Careers archive (`/careers/`)
13. Single job posting (any, if one exists)
14. 404 page (request a non-existent URL)
15. Any plain page (e.g. `/terms/` or `/accessibility-statement/`)

**axe-core run**: use the axe DevTools browser extension or the Playwright + axe-core script from Phase 6
(if still available). Run at both 1280px and 375px viewport widths. Target: zero violations on all 15
templates.

**Key things axe will catch** that this design is at risk of:
- Back-to-top button: must have accessible name (`aria-label="Back to top"`) — verify this
- Scroll indicator: must have accessible name (`aria-label="Scroll to main content"`) — verify
- Project card `::after` overlay: does not create a new interactive/landmark element — verify
- `.cc-card__photo` wrapper: does not change team member image alt text handling — verify
- `isolation: isolate` on `.cc-header__cta`: no accessibility impact — axe does not check stacking contexts

**Interaction visual check list**:
- [ ] Nav links: smooth color transition on hover (0.25s)
- [ ] Phone number in header: smooth color transition on hover
- [ ] "Request a Quote" button (header): orange fill slides up from bottom
- [ ] Hero "Request a Quote" button (accent bg): orange fill slides up
- [ ] Hero "View Projects" button (transparent bg): orange fill slides up
- [ ] Footer "Request a Quote" button: orange fill slides up
- [ ] About section "Learn More" button: orange fill slides up
- [ ] Any `.cc-learn-more` link: color transitions to accent, arrow nudges right
- [ ] Tab buttons: dark fill + white text on hover (0.2s)
- [ ] Active tab: unchanged (dark fill already)
- [ ] Service cards: image scales 1.05x on hover, title color transitions to accent
- [ ] Team cards: photo scales 1.15x on hover (slow 1.3s), name turns accent
- [ ] Project cards (homepage): image scales 1.05x; caption readable over gradient overlay
- [ ] Project archive: same as above
- [ ] Related-post cards (single post): title turns accent on hover
- [ ] Homepage FAQ (Why Choose Us): open/close items smoothly (~0.35s height)
- [ ] Service page FAQ: same smooth height
- [ ] Header: compacts on scroll (shadow appears, padding reduces)
- [ ] Header: returns to full size on scroll back to top
- [ ] Back-to-top button: appears at ~400px scroll, disappears at top
- [ ] Back-to-top button: click scrolls to top
- [ ] Scroll indicator: visible in hero; click scrolls to About section
- [ ] Scroll-reveal: section eyebrows and headings fade-up as they enter viewport
- [ ] Stat counters: count up when stats bar enters viewport

**Reduced-motion verification** (emulate via DevTools Rendering → Emulate CSS media feature):
- All CSS transitions: instant state changes (no sliding, no fading, no scaling)
- Scroll-reveal: elements immediately visible (no opacity-0 state)
- Counter animation: final values displayed immediately
- Scroll indicator dot: static (no bounce animation)
- Back-to-top show/hide: instant (no opacity/transform transition)
- Header scroll state: instant compact/expand

**JS-disabled verification** (disable in DevTools Network or uBlock):
- All section headings and eyebrows: fully visible (no `cc-reveal-ready` on `<html>`)
- Stats bar: shows "8+", "100+", "100%", "COR" (original text, no animated spans)
- Back-to-top button: not injected (no button in DOM)
- Header: no `.cc-header--scrolled` class added (stays full-height on scroll)
- FAQ: opens/closes natively via browser `<details>` behavior (no regression — it was always native)

**PHPCS final check**: run `./vendor/bin/phpcs --standard=phpcs.xml.dist` on the full codebase scope.
Confirm 0 errors and 0 warnings across all 42+ PHP files.

**WP-CLI sanity checks** (confirm nothing changed about data model):
```bash
docker compose run --rm wpcli wp post-type list --fields=name,public
docker compose run --rm wpcli wp taxonomy list --fields=name,object_type
docker compose run --rm wpcli wp cron event list --fields=hook,next_run_relative,schedule
```
All three outputs should be identical to their pre-Phase-1 baseline (no new post types, taxonomies, or cron tasks).

## Acceptance criteria

- [ ] Zero axe violations on all 15 templates at 1280px
- [ ] Zero axe violations on all 15 templates at 375px
- [ ] Zero axe violations under `prefers-reduced-motion: reduce` emulation
- [ ] All 25 visual checks in the interaction check list above pass
- [ ] All reduced-motion checks pass
- [ ] All JS-disabled checks pass
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- [ ] `wp post-type list`, `wp taxonomy list`, `wp cron event list` outputs unchanged
- [ ] No console errors on any page

## Tests required

All verification is in-browser (Playwright or manual as described above). No automated test suite exists
(confirmed in `CLAUDE.md`).

If any axe violation is found: fix in this phase, re-run axe on the affected templates only, re-verify
the full checklist. Do not mark Phase 6 complete until zero violations on all 15 templates.

Spec references: §20.3 (WCAG 2.1 AA), §23.10 (performance — no new script weight beyond `interactions.js`,
verify no measurable FCP regression), §28 (golden path: visitor → services/projects → quote form → lead
captured — verify this end-to-end path still works after all changes).

## Rollback

If a show-stopping regression is found and cannot be quickly fixed:
- Each Phase 1–5 can be reverted independently (see each phase's Rollback section).
- The safest rollback is reverting `assets/css/style.css` and `assets/js/interactions.js` (the CSS/JS
  changes are the most likely sources of a visual regression) while keeping the PHP markup changes
  (`.cc-faq__body`, `data-cc-reveal`, `data-cc-count` attributes are inert without the CSS/JS and do
  not affect display).
- `functions.php` enqueue of `interactions.js` can be reverted to remove the script entirely while
  keeping the file on disk.
