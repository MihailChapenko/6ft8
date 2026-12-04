# Phase 5: Scroll-Reveal and Count-Up Counters

## Goal

Extend `interactions.js` with IntersectionObserver scroll-reveal and count-up counter logic. Add `data-cc-reveal`
attributes to section eyebrows/headings in pattern PHP files. Add `data-cc-count`/`data-cc-suffix` attributes
to `patterns/stats-bar.php`. Add scroll-reveal CSS to `style.css`.

## Files to change

| File | Action | What changes |
|---|---|---|
| `wp-content/themes/6ft8-theme/assets/js/interactions.js` | Modify | Add `initScrollReveal()` and `initCounters()` functions |
| `wp-content/themes/6ft8-theme/assets/css/style.css` | Modify | Scroll-reveal CSS rules (gate behind `.cc-reveal-ready` class); expand reduced-motion block |
| `wp-content/themes/6ft8-theme/patterns/about-intro.php` | Modify | Add `data-cc-reveal` to eyebrow + heading (outer wrapper already has `id="about"` from Phase 2) |
| `wp-content/themes/6ft8-theme/patterns/stats-bar.php` | Modify | Add `data-cc-count`/`data-cc-suffix` attributes; a11y restructure for counter elements |
| `wp-content/themes/6ft8-theme/patterns/services-grid.php` | Modify | Add `data-cc-reveal` to eyebrow + heading |
| `wp-content/themes/6ft8-theme/patterns/why-choose-us.php` | Modify | Add `data-cc-reveal` to eyebrow + heading |
| `wp-content/themes/6ft8-theme/patterns/process-steps.php` | Modify | Add `data-cc-reveal` to eyebrow + heading |
| `wp-content/themes/6ft8-theme/patterns/project-grid.php` | Modify | Add `data-cc-reveal` to heading |
| `wp-content/themes/6ft8-theme/patterns/testimonial-slider.php` | Modify | Add `data-cc-reveal` to heading |
| `wp-content/themes/6ft8-theme/patterns/quote-form.php` | Modify | Add `data-cc-reveal` to heading |

## Implementation notes

### Scroll-reveal CSS

Add before the existing reduced-motion block:
```css
/* Scroll-reveal — only active when JS has run and added cc-reveal-ready to <html> */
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

Wrapping in `@media (prefers-reduced-motion: no-preference)` means: under `prefers-reduced-motion: reduce`,
elements with `data-cc-reveal` are always fully visible, even if JS has added `cc-reveal-ready` to `<html>`.
This is intentional — the reduced-motion block in this rule set is handled by this outer media query,
not by the centralized block at the bottom. No duplicate entry needed in the centralized block.

**Screen reader / accessibility**: `opacity: 0` does NOT remove elements from the accessibility tree.
Screen readers announce `.cc-reveal-ready [data-cc-reveal]:not(.is-visible)` elements even before they
visually reveal. The IntersectionObserver adds `is-visible` for sighted users; AT users are not affected
by this.

### `interactions.js` additions

**`initScrollReveal()`**:
1. Add class `cc-reveal-ready` to `document.documentElement` (the `<html>` element).
2. Find all `[data-cc-reveal]` nodes.
3. If none exist, return early (no-op on pages without reveal elements).
4. For each, read `data-cc-reveal-delay` attribute (number string, e.g. `"150"`) and set CSS custom property
   `element.style.setProperty('--cc-reveal-delay', delay + 'ms')` if delay is set.
5. Create `new IntersectionObserver(callback, { rootMargin: '0px 0px -60px 0px', threshold: 0 })`.
6. Observer callback: add `is-visible` class and `observer.unobserve(entry.target)` (each element reveals once only).
7. Observe all `[data-cc-reveal]` elements.

**`initCounters()`**:
1. Find all `.cc-count[data-cc-count]` elements. If none, return.
2. For each element:
   a. Store original text content (e.g., "8+") as the accessible label.
   b. Set `element.setAttribute('aria-label', originalText)` on the outer `.cc-stats-bar__figure` element
      (not the `.cc-count` itself, since the outer div is what screen readers encounter in the flex context).
      Actually: set `aria-label` on `.cc-count` element itself since it's the target.
   c. Read `data-cc-count` (integer) and `data-cc-suffix` (string, default "").
   d. Clear inner content; insert:
      `<span class="cc-count__display" aria-hidden="true">0</span><span class="cc-count__suffix" aria-hidden="true">${suffix}</span>`
   e. Set up IntersectionObserver (can share the same observer as scroll-reveal, or use a separate one with
      `threshold: 0.5` so counters start when at least half the bar is visible). On intersection:
      - Check `window.matchMedia('(prefers-reduced-motion: reduce)').matches` — if true, set display to
        final value immediately and return.
      - Otherwise: run `requestAnimationFrame` count-up loop over 1500ms using an ease-out curve:
        `count = Math.round(target * easeOut(elapsed / duration))` where `easeOut(t) = 1 - Math.pow(1 - t, 3)`.
      - Unobserve after triggered.
3. No dependency on `initScrollReveal()` — the two observers are independent.

**`patterns/stats-bar.php` markup change** — add attributes to the three numeric figures:
```html
<div>
    <div class="cc-stats-bar__figure cc-count" data-cc-count="8" data-cc-suffix="+">8+</div>
    <div class="cc-stats-bar__label">Years in Business</div>
</div>
<div>
    <div class="cc-stats-bar__figure cc-count" data-cc-count="100" data-cc-suffix="+">100+</div>
    <div class="cc-stats-bar__label">Projects Completed</div>
</div>
<div>
    <div class="cc-stats-bar__figure cc-count" data-cc-count="100" data-cc-suffix="%">100%</div>
    <div class="cc-stats-bar__label">Licensed &amp; Insured</div>
</div>
<div>
    <div class="cc-stats-bar__figure">COR</div>  <!-- no data-cc-count: JS ignores it -->
    <div class="cc-stats-bar__label">Certified Safety Program</div>
</div>
```

The "COR" stat has no `data-cc-count` and no `.cc-count` class — JS will not touch it. It always displays
as the plain "COR" text string.

**`data-cc-reveal` attribute placement** — add to the eyebrow `<span class="cc-eyebrow">` and `<h2>` heading
in each pattern. Use `data-cc-reveal` with no value (presence-only attribute). For staggered delays, add
`data-cc-reveal-delay="150"` on the heading (after the eyebrow):

Example (`patterns/about-intro.php`):
```html
<span class="cc-eyebrow" data-cc-reveal>Who We Are</span>
<h2 ... data-cc-reveal data-cc-reveal-delay="150">Quality You Can See...</h2>
```

Pattern files to update: `about-intro.php`, `services-grid.php`, `why-choose-us.php`, `process-steps.php`,
`project-grid.php`, `testimonial-slider.php`, `quote-form.php`.

**Hero section**: do NOT add `data-cc-reveal` to `patterns/hero.php`. The hero is above the fold on page
load; elements visible on initial load should not fade in after a scroll observer fires — they would flash
invisible momentarily as `cc-reveal-ready` is set by JS.

**Stats bar**: do NOT add `data-cc-reveal` to stats bar heading/eyebrow. The stats bar is immediately below
the hero on the homepage; on most screen heights it's partially visible on initial load. Scroll-reveal on
elements that are already in the initial viewport (before any scroll) causes an undesirable
"pop-in" effect. The counter animation already handles the reveal timing for the stats bar.

### Reduced-motion note

Scroll-reveal CSS is already wrapped in `@media (prefers-reduced-motion: no-preference)` — no entry needed
in the centralized reduced-motion block. Counter animation check is in JS:
`window.matchMedia('(prefers-reduced-motion: reduce)').matches`.

## Acceptance criteria

- [ ] Homepage: scroll down from the top — section eyebrows and headings fade upward into view as each section enters viewport
- [ ] Homepage: stats bar counters count up from 0 to their final values when scrolled into view
- [ ] "COR" stat remains static ("COR" text, no animation)
- [ ] With JS disabled: all section headings are fully visible (no `cc-reveal-ready` class on `<html>`, CSS hide rules inactive); stats bar shows "8+", "100+", "100%", "COR" as plain text
- [ ] Screen reader test (or axe check): headings and eyebrows with `opacity: 0` (before reveal) are still announced by AT (opacity: 0 does not remove from AT)
- [ ] Under `prefers-reduced-motion: reduce` with JS enabled: scroll-reveal elements are always visible (no fade-up); counters show final values immediately without counting animation
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- [ ] `php -l` on all 8 modified pattern files passes

## Tests required

Browser checks at 1280px:
- Reload homepage from the top
- Slowly scroll down — verify each section's eyebrow/heading reveals on entry
- Scroll to stats bar — verify counter animation (8, 100, 100% count up; COR static)
- Reload homepage with JS disabled (uBlock or DevTools Network > block JS): confirm all headings visible,
  stats show final values

Reduced-motion check:
- Emulate `prefers-reduced-motion: reduce` — scroll down — no fading, all headings immediately visible;
  scroll to stats bar — counters show final values without animation

axe-core run on homepage — zero violations. Confirm elements with `opacity: 0` (pre-reveal) are not flagged
as "hidden content" (axe's hidden-content rule checks `display: none`/`visibility: hidden`, not `opacity: 0`).

Spec references: §6.2 (no AOS/jQuery — using vanilla IntersectionObserver instead), §20.3 (§23.10 no new
libraries), WCAG 2.3.3 (prefers-reduced-motion for animations that run more than once).

## Rollback

- Revert `assets/js/interactions.js` (remove `initScrollReveal()` and `initCounters()` functions; leave
  Phase 2 functions intact)
- Revert `assets/css/style.css` (remove scroll-reveal CSS block)
- Revert all 8 modified pattern PHP files (remove `data-cc-reveal` attributes)
- Revert `patterns/stats-bar.php` (remove `data-cc-count`/`data-cc-suffix` attributes and `.cc-count` class)
