# Phase 3: Re-verification (axe-core + Visual + Performance)

## Goal

Confirm that the combined color and font changes produce zero axe-core accessibility violations across
all 15 public page templates, that heading reflow is acceptable on mobile, and that there is no
meaningful LCP regression.

## Files to change

None. This phase is pure verification. If a finding requires a code fix, that fix is scoped to the
specific failing file (most likely a minor `clamp()` or line-height tweak in `style.css` or `theme.json`
if heading reflow is severe).

## Implementation notes

**The 15 public page templates to check** (from the Phase 6 audit as described in `CLAUDE.md`):
1. Home (`/`)
2. About (`/about/`)
3. Services archive (`/services/`)
4. Each individual service page — check at least one representative service (e.g. `/services/kitchen-remodeling/`)
5. Projects archive (`/projects/`)
6. A single project page (e.g. one with a gallery and before/after)
7. Testimonials (`/testimonials/`)
8. Blog archive (`/blog/`)
9. A single blog post
10. Careers archive (`/careers/`)
11. A single job posting page
12. Request a Quote (`/request-a-quote/`)
13. Contact (`/contact/`)
14. A static page (e.g. Privacy Policy `/privacy-policy/` or Terms `/terms/`)
15. 404 (navigate to any non-existent URL)

**Re-running the axe-core audit.** If the Phase 6 Playwright script still exists, run it unchanged.
If not, use the axe DevTools browser extension: open each URL, run the Full Page Scan, and confirm
zero violations. Focus on the specific violation classes the Phase 6 audit previously fixed:
- **Color contrast**: the new `--accent` and `--accent-on-dark` values should resolve all pre-existing
  findings. If axe flags `.cc-logo__mark` on the dark header, verify it is reporting a large-text
  element (43 px ≈ 32 pt; threshold is 3:1 for large text, and the new value is 3.90:1 — passes).
- **New potential violation**: if heading CLS fix required reducing font-size, re-check heading
  contrast at the new size. A smaller heading that drops below 18 pt / 24 px would shift from the 3:1
  large-text threshold to the 4.5:1 normal-text threshold.

**Heading CLS / reflow check.** Use Chrome DevTools device emulation at 375 px × 812 px (iPhone SE
viewport). Load the homepage. Record a Lighthouse performance run to get a CLS score. If CLS > 0.1
(the §20.1 target), inspect which element causes the shift. The most likely candidates are:
- The hero headline (`.cc-hero__title`) — Archivo is wider than Arial Black; the swap may cause the
  headline to wrap onto an extra line and push the sub-headline/CTA buttons down.
- If CLS is caused by the heading swap, options in increasing order of invasiveness:
  1. Reduce the `clamp()` minimum font-size for `.cc-hero__title` by ~10 % (e.g. from `2.25rem` to
     `2rem`). This reduces the initial system-font render size, so the Archivo swap produces less
     reflow.
  2. Add a `<link rel="preload" as="font" type="font/woff2" crossorigin>` for the Archivo ExtraBold
     file in `functions.php`'s `wp_head` hook. This causes the font to load before the first paint,
     eliminating the swap entirely but potentially delaying FCP slightly.
  3. Adjust letter-spacing in `theme.json`'s `styles.elements.heading.typography.letterSpacing` —
     Archivo at the same metrics may need a slight negative value to tighten the width.

**Performance regression check.** The Phase 6 baseline was ~280 ms FCP, 7 requests, 13 KB transferred
for the homepage document. Adding 5 WOFF2 files adds ~90–120 KB transferred, but they are parallel
non-blocking requests. Re-run the Navigation Timing check:
```javascript
// In browser DevTools console after full page load:
const t = performance.getEntriesByType('navigation')[0];
console.log('FCP-proxy TTFB:', t.responseEnd - t.startTime);
console.log('DOM ready:', t.domContentLoadedEventEnd - t.startTime);
```
Or use a Playwright `page.evaluate()` call. If FCP increases by more than 200 ms on a cold load
(throttled 4G), consider adding the `<link rel="preload">` for Archivo ExtraBold (the above-the-fold
heading weight) in `functions.php`.

**Site-local-time vs. UTC note:** does not apply to this phase.

**templates/parts PHP-doesn't-execute trap:** does not apply — no template or part file is changed in
this refresh.

## Acceptance criteria

- [ ] Zero axe-core violations across all 15 public page templates
- [ ] `.cc-logo__mark` ("6FT8") contrast flagged by axe (if at all) only as large-text at ≥ 3:1 — not a failure
- [ ] Hero headline does not overflow its container or clip on a 375 px mobile viewport
- [ ] Project card `<h3>` text does not clip on a 375 px mobile viewport in the project archive
- [ ] WOFF2 requests visible in DevTools Network, all served from the theme's own origin
- [ ] No requests to `fonts.gstatic.com` or `fonts.googleapis.com`
- [ ] FCP regression < 200 ms vs. Phase 6 baseline on a throttled load (or add preload hint if it exceeds this)
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes on any CSS/PHP files touched during remediation

## Tests required

The specific tests are enumerated in the Implementation notes above. Summary:
1. axe-core full scan on all 15 URLs (Playwright or browser extension). Spec reference: §20.3
   (WCAG 2.1 AA), and the Phase 6 zero-violations baseline documented in `CLAUDE.md`.
2. Mobile viewport reflow check at 375 px for hero headline and project cards. No spec section
   mandates this explicitly; it is a CLS/UX quality gate from §20.1 (Core Web Vitals, CLS < 0.1).
3. Navigation Timing FCP measurement. Spec reference: §20.1 (LCP < 2.5 s, FCP is a proxy for LCP
   on this site since the hero headline is the LCP element).
4. DevTools Network panel to confirm self-hosted font loading. ADR from design document: no live
   Google Fonts dependency.

## Rollback

No code is written in this phase. If a remediation change is made (e.g. a `clamp()` tweak in
`style.css`), the rollback is to revert that specific line. Use `git diff` to review exactly what
changed before committing.
