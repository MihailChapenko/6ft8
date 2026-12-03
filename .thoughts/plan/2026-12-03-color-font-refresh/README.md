# Code Plan: Color Palette and Font Refresh (Archivo + Titillium Web)

## Overview

Implements the color and typography changes designed in
`.thoughts/design/2026-12-03-color-font-refresh.md`. The three accent color tokens in `theme.json`
are updated to new values derived from the reference theme's `#ff6600` orange (hue-faithful but
darkened to pass WCAG AA 4.5:1 on light backgrounds). The two font family tokens are updated to
Archivo (heading) and Titillium Web (body), with self-hosted WOFF2 files declared via the
`theme.json` fontFace API so WordPress emits the `@font-face` rules automatically.

## Phase Strategy

**Data-first (modified for a pure theme change):** tokens → assets → verification.

Phase 1 applies the color changes only (no font changes). Separating phases lets the contrast
re-verification run against the new colors before font rendering introduces a second set of visual
variables. Phase 2 acquires and integrates the font files. Phase 3 runs the full accessibility and
performance re-audit across all 15 public page templates.

## Phases

| # | Phase | Layer | Depends on | Status |
|---|---|---|---|---|
| 1 | Color token updates | theme.json | — | ☐ |
| 2 | Font acquisition and integration | theme.json + assets/fonts/ | Phase 1 | ☐ |
| 3 | Re-verification (axe-core + visual) | QA | Phase 1, 2 | ☐ |

## File Map

### New files

- `wp-content/themes/6ft8-theme/assets/fonts/Archivo-Regular.woff2` — Archivo weight 400
- `wp-content/themes/6ft8-theme/assets/fonts/Archivo-Bold.woff2` — Archivo weight 700
- `wp-content/themes/6ft8-theme/assets/fonts/Archivo-ExtraBold.woff2` — Archivo weight 800
- `wp-content/themes/6ft8-theme/assets/fonts/TitilliumWeb-Regular.woff2` — Titillium Web weight 400
- `wp-content/themes/6ft8-theme/assets/fonts/TitilliumWeb-Bold.woff2` — Titillium Web weight 700

### Modified files

- `wp-content/themes/6ft8-theme/theme.json` — accent color values + optional charcoal update + font
  family definitions with fontFace entries pointing to new WOFF2 files

### Unchanged files (confirmed no code changes needed)

- `wp-content/themes/6ft8-theme/assets/css/style.css` — fully tokenized via
  `var(--wp--preset--color--*)` and `var(--wp--preset--font-family--*)`; no hardcoded brand-color
  hex values exist in this file beyond neutral decorative grays
- `wp-content/themes/6ft8-theme/functions.php` — no new enqueue calls; `WP_Font_Face` handles
  font loading automatically from `theme.json` fontFace entries
- `wp-content/themes/6ft8-theme/parts/header.html` — no hardcoded colors; all color via CSS classes
- `wp-content/themes/6ft8-theme/parts/footer.html` — same
- `wp-content/themes/6ft8-theme/patterns/*.php` — all accent references use token vars; `#fff` and
  neutral grays in inline styles are unaffected

## Success Criteria

- All phases ☑
- `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes (no PHP changes, but run as a sanity check)
- `theme.json` is valid JSON (verify with `python3 -m json.tool theme.json` before activating)
- New accent `#bb4c00` verified at ≥ 4.5:1 on white and off-white in a live browser (axe-core)
- New `accent-on-dark` `#ff6600` verified at ≥ 4.5:1 on the dark charcoal header/footer/hero
- WOFF2 files load from `/wp-content/themes/6ft8-theme/assets/fonts/` (not from Google's servers) —
  confirmed in browser DevTools Network panel
- `font-display: swap` active — text renders in fallback stack during font load, no FOIT
- Zero axe-core violations across all 15 public page templates (same zero-violations baseline as
  Phase 6)
- No visible heading reflow / CLS regression on mobile viewport widths (hero headline, project cards)
- Golden path verified: visitor loads the homepage → views a service page → views a project → submits
  quote request → all page sections render with correct new colors and fonts
