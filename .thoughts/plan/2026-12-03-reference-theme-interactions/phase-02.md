# Phase 2: Scroll-Driven JS — Header State, Back-to-Top, Scroll Indicator

## Goal

Create `assets/js/interactions.js` with the header scroll state and back-to-top logic. Add the
`.cc-scroll-indicator` button to `patterns/hero.php`. Add CSS for the back-to-top button and scroll
indicator to `style.css`. Enqueue `interactions.js` site-wide in `functions.php`.

## Files to change

| File | Action | What changes |
|---|---|---|
| `wp-content/themes/6ft8-theme/assets/js/interactions.js` | New | Header scroll state (`cc-header--scrolled`), back-to-top inject/show/hide, scroll indicator smooth scroll |
| `wp-content/themes/6ft8-theme/assets/css/style.css` | Modify | `.cc-header--scrolled` bar styles, back-to-top CSS, scroll indicator CSS, expanded reduced-motion block |
| `wp-content/themes/6ft8-theme/functions.php` | Modify | Enqueue `interactions.js` site-wide in footer |
| `wp-content/themes/6ft8-theme/patterns/hero.php` | Modify | Add `.cc-scroll-indicator` anchor element inside `.cc-hero__panel` after `.cc-hero__meta` |
| `wp-content/themes/6ft8-theme/patterns/about-intro.php` | Modify | Add `id="about"` to the outer wrapper div (the scroll indicator links to `#about`) |

## Implementation notes

**`interactions.js` structure**: the file should be a plain IIFE or module-less top-level script (consistent
with `nav.js`, `about-tabs.js` — no `import`/`export`, no `type="module"`). Three named init functions:
`initHeaderScroll()`, `initBackToTop()`, and `initScrollIndicator()` — each guarded by a DOM presence check
so they silently no-op on pages where the relevant element doesn't exist.

**Header scroll state**:
- Throttle the scroll listener — use `requestAnimationFrame` or a simple `let ticking = false` flag to
  avoid running on every pixel of scroll.
- Add `cc-header--scrolled` to `document.querySelector('.cc-header')` when `window.scrollY > 50`.
- Remove it when `window.scrollY <= 50`.
- CSS on `.cc-header__bar`: add `transition: padding 0.3s ease, box-shadow 0.3s ease` to the base rule (this
  is a CSS change, not a JS change). Add `.cc-header--scrolled .cc-header__bar { padding-top: 0.5rem; padding-bottom: 0.5rem; box-shadow: 0 4px 18px rgba(0,0,0,0.45); }`.
- Do NOT change `--cc-header-height` or `main`'s `margin-top` — that causes CLS. Only the internal padding
  changes.

**Back-to-top button**:
- Create a `<button class="cc-back-to-top" aria-label="Back to top" type="button">` with an inline SVG
  up-chevron. Append to `document.body`.
- Show/hide pattern to allow CSS transition to run:
  - **Show** (scroll > 400px): remove `hidden` attribute (makes button display:flex at opacity:0 / translated),
    then `requestAnimationFrame(() => button.classList.add('is-visible'))` triggers the CSS transition.
  - **Hide** (scroll ≤ 400px): remove `is-visible` class (opacity/transform transition runs), then listen for
    `transitionend` once and add `hidden` attribute back.
- Click handler: `window.scrollTo({ top: 0, behavior: 'smooth' })`. Under `prefers-reduced-motion: reduce`
  use `window.scrollTo({ top: 0, behavior: 'auto' })` — detect via
  `window.matchMedia('(prefers-reduced-motion: reduce)').matches`.

**Back-to-top CSS** in `style.css`:
```css
.cc-back-to-top {
    position: fixed;
    bottom: 2rem;
    right: 1.5rem;
    z-index: 150; /* above header (100), below cookie banner (200) */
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
.cc-back-to-top.is-visible {
    opacity: 1;
    transform: translateY(0);
}
.cc-back-to-top:focus-visible {
    outline: 3px solid var(--wp--preset--color--white);
    outline-offset: 3px;
}
```

**`[hidden]` and CSS conflict**: CSS `display: flex` on `.cc-back-to-top` will NOT apply when `[hidden]` is
set, because `[hidden] { display: none !important }` is part of browser default stylesheets (high specificity).
The JS show sequence (remove `hidden`, then add `is-visible` in next frame) is required because: without
removing `hidden` first, the button has `display: none` and no transition can run. The two-step (unhide →
next frame → add class) ensures the transition animates.

**Scroll indicator in `patterns/hero.php`**: this is a PHP pattern file — PHP executes here. Add the scroll
indicator after the closing `</div>` of `.cc-hero__meta`, inside `.cc-hero__panel`:
```html
<a class="cc-scroll-indicator" href="#about" aria-label="Scroll to main content">
    <svg class="cc-scroll-indicator__icon" ...><!-- mouse-outline, 20×32px --></svg>
    <span aria-hidden="true">Scroll</span>
</a>
```

The `href="#about"` requires `id="about"` on the outer wrapper of `patterns/about-intro.php`. The about-intro
outer wrapper is the first `<div class="cc-split-2col" style="...">` at `about-intro.php:18`. Add `id="about"`
to that div's existing attributes.

**Scroll indicator CSS** in `style.css`:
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
.cc-scroll-indicator__icon {
    width: 24px;
    height: 36px;
    border: 2px solid currentColor;
    border-radius: 12px;
    position: relative;
    display: block;
}
.cc-scroll-indicator__dot {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: currentColor;
    position: absolute;
    left: 50%;
    top: 6px;
    transform: translateX(-50%);
}
@media (prefers-reduced-motion: no-preference) {
    .cc-scroll-indicator__dot {
        animation: cc-scroll-dot 1.4s ease-in-out infinite;
    }
    @keyframes cc-scroll-dot {
        0%, 100% { transform: translateX(-50%) translateY(0); opacity: 0.5; }
        50% { transform: translateX(-50%) translateY(8px); opacity: 1; }
    }
}
```

**`prefers-reduced-motion` additions** to the existing block from Phase 1:
```css
/* Phase 2 additions: */
.cc-back-to-top { transition: none; }
.cc-header__bar { transition: none !important; }
/* scroll-dot animation already gated in prefers-reduced-motion: no-preference above */
```

**`functions.php` enqueue** — add after the existing `nav.js` enqueue (`functions.php:53`):
```php
wp_enqueue_script(
    '6ft8-theme-interactions',
    get_theme_file_uri( 'assets/js/interactions.js' ),
    array(),
    cc_theme_asset_version( 'assets/js/interactions.js' ),
    true
);
```
No jQuery dependency. `true` = in footer.

**PHP closing tag gotcha**: `patterns/hero.php` and `patterns/about-intro.php` are PHP files where changes
are made to the string content of the `'content'` array key. The HTML is a PHP heredoc-style string using
single quotes. When adding the scroll indicator HTML, ensure the string concatenation / embedding is correct
and that no PHP closing `?>` is used mid-string (which would swallow a trailing newline). The existing
pattern files use a `return array(... 'content' => '...' ...)` structure — keep the same style.

## Acceptance criteria

- [ ] Scroll down 50+ px on any page: `.cc-header` gains `cc-header--scrolled` class (verify in DevTools Elements)
- [ ] Header bar visually compacts (less padding), shadow appears below header
- [ ] Scroll back to top: class removed, header returns to full size
- [ ] Back-to-top button appears (opacity transition from 0 to 1) after scrolling ~400px
- [ ] Back-to-top button disappears (opacity transition) when scrolled back to top
- [ ] Back-to-top button click: smooth scroll to top of page (or instant with reduced-motion)
- [ ] Back-to-top button is keyboard-reachable via Tab key when visible; focus ring visible (white outline)
- [ ] Back-to-top button does NOT appear in the accessibility tree when `hidden` (verify in DevTools Accessibility panel)
- [ ] Scroll indicator visible in hero section on homepage
- [ ] Clicking scroll indicator scrolls to `#about` (the About section below the hero)
- [ ] Scroll indicator dot animates vertically under `prefers-reduced-motion: no-preference`; dot is static under `prefers-reduced-motion: reduce`
- [ ] `main { margin-top: var(--cc-header-height) }` value is unchanged (5.5rem) — no CLS when scrolling
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- [ ] `php -l patterns/hero.php`, `php -l patterns/about-intro.php`, `php -l functions.php` pass

## Tests required

Browser checks at 1280px:
- Homepage: scroll slowly from top — header compacts at ~50px; scroll back — returns to full size
- Homepage: scroll to 500px — back-to-top appears; click it — smooth scroll to top
- Homepage: Tab key from header to scroll indicator — verify focus ring on scroll indicator; Enter key scrolls to about section
- Homepage: Tab key to back-to-top (when visible) — focus ring; Enter key scrolls to top
- Any interior page (service, project, blog): back-to-top works; no console errors from missing `#about`

Reduced-motion check:
- Emulate `prefers-reduced-motion: reduce` — header still compacts on scroll but transition is instantaneous; back-to-top still shows/hides but without opacity/transform transition; `scrollTo` behavior is `auto` (instant, not smooth)

axe-core run on homepage — target: zero violations. Confirm back-to-top is not flagged (it's `hidden` when
out of scope). Confirm scroll indicator has accessible name.

Spec references: §9.2 item 1 (sticky on scroll), §20.3 (keyboard-navigable, focus states, skip link).

## Rollback

- Delete `assets/js/interactions.js`
- Revert `functions.php` (remove the `interactions.js` enqueue line)
- Revert `assets/css/style.css` (remove `.cc-header--scrolled`, `.cc-back-to-top`, `.cc-scroll-indicator` additions)
- Revert `patterns/hero.php` (remove scroll indicator element)
- Revert `patterns/about-intro.php` (remove `id="about"`)
