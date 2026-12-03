# Design: Color Palette and Font Refresh (Archivo + Titillium Web)

## Problem

The current `6ft8-theme` uses a system-font-only stack (zero webfont requests) and an orange accent palette
that was derived during the Phase 6 accessibility audit from a too-bright original. The user has asked to
adopt the visual aesthetic of a reference construction theme demo (ReacTheme "Elevate") — specifically its
vivid orange accent (`#ff6600`) and its Google Fonts pairing of Archivo (headings) + Titillium Web (body).
The current palette is documented in `theme.json:12–23` and in `CLAUDE.md`'s Phase 6 "Accessibility audit"
section. The current fonts are documented in `theme.json:28–38`. The spec has no section mandating a
specific palette or font; this is a pure design decision (§23.0 lists "Finalize branding — logo, colours,
fonts" as a Phase 0 deliverable, confirming it is in-scope). Success is a refreshed theme that (a) passes
the same zero-violations axe-core baseline established in Phase 6 and (b) degrades gracefully when webfonts
fail to load.

## Solution Overview

Two independent changes are made to `theme.json` and to a new `assets/fonts/` directory:

**Colors.** The three accent tokens (`accent`, `accent-dark`, `accent-on-dark`) are replaced with new
values derived from `#ff6600`'s hue and saturation but darkened to pass WCAG AA 4.5:1 for light-background
contexts. The token slugs and the three-token split that Phase 6 established remain unchanged — only the
hex values update. `charcoal` and `charcoal-darker` receive a minor optional update toward the reference's
near-black. All CSS in `assets/css/style.css` and all patterns already reference `var(--wp--preset--color--*)`
custom properties throughout; no CSS or PHP pattern files need changes.

**Fonts.** Two font family tokens replace the current system-font stacks. Self-hosted WOFF2 files are
declared via the `fontFace` array in `theme.json` — WordPress 6.1+'s built-in `WP_Font_Face` API emits the
`@font-face` rules automatically, so no manual CSS or new PHP in `functions.php` is needed. The fallback
stacks remain so text is never invisible during load or if the WOFF2 files are unavailable.

No plugin files, CPTs, taxonomies, custom tables, REST routes, or scheduled tasks are touched.

## Affected Plugin/Theme Files

| File | Change type | Notes |
|---|---|---|
| `wp-content/themes/6ft8-theme/theme.json` | Modified | 3 color token values + optional charcoal update + 2 font family definitions + fontFace entries |
| `wp-content/themes/6ft8-theme/assets/fonts/` | New directory | 5 WOFF2 files downloaded from Google Fonts: Archivo 400/700/800, Titillium Web 400/700 |

No other files require code changes. The CSS (`assets/css/style.css:48–989`) and all 14 pattern files
(`patterns/*.php`) already reference tokens exclusively via `var(--wp--preset--color--*)` and
`var(--wp--preset--font-family--*)` custom properties. The only hardcoded hex values in pattern files are
`#fff` (unchanged) and two dark-neutral decorative gradient values in `patterns/why-choose-us.php:16`
(`#2c2c2c`, `#101010`) that are not brand colors.

## Data Model Changes

None. This change touches no CPTs, taxonomies, post meta, custom tables, or plugin code.

## Data Flow

No runtime data flow is involved. `theme.json` is a static config file read by WordPress's theme engine on
each request. The `fontFace` entries cause WordPress to inject `@font-face` blocks into `<head>` via
`WP_Font_Face::generate_and_print()` (called from `wp_enqueue_block_assets`). This happens automatically
on theme activation — no migration, no `dbDelta()`, no cron.

## Theme / Template Changes

**`theme.json` — settings.color.palette**

Three token values change. The token slugs are identical to today's (`accent`, `accent-dark`,
`accent-on-dark`), so no CSS or markup needs updating anywhere.

| Token slug | Current value | New value | Rationale |
|---|---|---|---|
| `accent` | `#b95222` | `#bb4c00` | See contrast math below |
| `accent-dark` | `#a3441a` | `#9a3f00` | Hover/error; same hue, darker |
| `accent-on-dark` | `#e8672b` | `#ff6600` | Reference's literal value; passes on dark |

Optional additional updates (aesthetic only, not accessibility-driven):

| Token slug | Current value | Proposed value | Rationale |
|---|---|---|---|
| `charcoal` | `#161616` | `#0c0a0a` | Reference's primary dark; barely perceptible shift |
| `charcoal-darker` | `#0d0d0d` | `#040404` | Reference's deepest dark; matches footer aesthetic |

**Contrast-ratio math (WCAG relative luminance formula)**

The formula: linearise each sRGB channel (divide by 12.92 if ≤ 0.04045, else `((v + 0.055) / 1.055)^2.4`),
compute `L = 0.2126·R + 0.7152·G + 0.0722·B`, then `ratio = (L_lighter + 0.05) / (L_darker + 0.05)`.

Reference candidate `#ff6600` on the two critical light backgrounds:

| Background | Background L | `#ff6600` L | Ratio | AA (4.5:1)? |
|---|---|---|---|---|
| White `#ffffff` | 1.000 | 0.3076 | 2.94:1 | FAILS |
| Off-white `#f6f6f4` | 0.9208 | 0.3076 | 2.72:1 | FAILS |

`#ff6600` fails decisively on both light backgrounds, confirming it cannot be used as a light-bg `accent`
value. It passes on charcoal: 6.16:1 on `#161616` and 6.73:1 on `#0c0a0a`.

The binding constraint for a new light-bg `accent` is off-white (the lower luminance of the two):
`L_fg ≤ 0.1657` for 4.5:1 on off-white.

**Derivation of `#bb4c00`**: take `#ff6600` (HSL 24°, 100 %, 50 %) and reduce lightness until passing.
`#bb4c00` (HSL 24.4°, 100 %, 36.7 %) is the recommended new `accent`:

| Background | `#bb4c00` L = 0.1574 | Ratio | AA? |
|---|---|---|---|
| White | 1.000 | 5.06:1 | PASSES |
| Off-white | 0.9208 | 4.68:1 | PASSES (comfortable margin) |
| White text on `#bb4c00` (button) | — | 5.06:1 | PASSES |

This preserves the same hue and full saturation as `#ff6600`; only lightness drops (50 % → 36.7 %). It is
visually a vivid deep orange, distinctly brighter and more saturated than the current brownish-red
`#b95222` (HSL 19°, 69 %, 43 %).

`#9a3f00` (HSL 24.5°, 100 %, 30.2 %) as `accent-dark`:

| Background | `#9a3f00` L = 0.1043 | Ratio | AA? |
|---|---|---|---|
| White | — | 6.80:1 | PASSES |
| Off-white | — | 6.29:1 | PASSES |

`#ff6600` as `accent-on-dark` on updated charcoal `#0c0a0a` (L = 0.00317):

| Background | `#ff6600` L = 0.3076 | Ratio | AA? |
|---|---|---|---|
| Charcoal `#0c0a0a` | — | 6.73:1 | PASSES |

Large-text check for `.cc-logo__mark` ("6FT8", `font-size: 2.7rem` = 43 px ≈ 32 pt) using `--accent` on
the dark header. At ≥ 18 pt, WCAG AA requires only 3:1. `#bb4c00` on `#0c0a0a` = 3.90:1 — passes large-text
AA. (This is a pre-existing condition: the current `#b95222` on `#161616` is 3.70:1, also within large-text
tolerance.)

**`theme.json` — settings.typography.fontFamilies**

Both font family entries change. The slug, the `name`, the `fontFamily` string (with new web font first
and existing system-font fallbacks retained), and a `fontFace` array are updated.

| Slug | Current fontFamily | New fontFamily |
|---|---|---|
| `heading` | `'Arial Black', 'Helvetica Neue', Arial, ui-sans-serif, system-ui, sans-serif` | `'Archivo', 'Arial Black', 'Helvetica Neue', Arial, sans-serif` |
| `body` | `ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif` | `'Titillium Web', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif` |

Each entry gains a `fontFace` array. Example structure for `heading`:

```json
"fontFace": [
    {
        "fontFamily": "Archivo",
        "fontWeight": "400",
        "fontStyle": "normal",
        "fontDisplay": "swap",
        "src": ["file:./assets/fonts/Archivo-Regular.woff2"]
    },
    {
        "fontFamily": "Archivo",
        "fontWeight": "700",
        "fontStyle": "normal",
        "fontDisplay": "swap",
        "src": ["file:./assets/fonts/Archivo-Bold.woff2"]
    },
    {
        "fontFamily": "Archivo",
        "fontWeight": "800",
        "fontStyle": "normal",
        "fontDisplay": "swap",
        "src": ["file:./assets/fonts/Archivo-ExtraBold.woff2"]
    }
]
```

The `file:./` prefix is the WordPress `theme.json` convention for paths relative to the theme root.
WordPress emits these as absolute URLs via `WP_Font_Face`. No changes to `functions.php` are required.

**Weights rationale:** `theme.json:79` sets `fontWeight: "800"` for all headings. The CSS nav and form
labels use `font-weight: 700`. Body text is `font-weight: 400` (default). No CSS rule in `style.css`
uses weight 500, 600, or 300 — those weights are intentionally not downloaded to avoid unnecessary
bytes. If an editor applies a different weight in the block editor, the browser will synthesise it.

**New font files** (to be downloaded from Google Fonts and committed to the theme):

| File | Font | Weight |
|---|---|---|
| `assets/fonts/Archivo-Regular.woff2` | Archivo | 400 |
| `assets/fonts/Archivo-Bold.woff2` | Archivo | 700 |
| `assets/fonts/Archivo-ExtraBold.woff2` | Archivo | 800 |
| `assets/fonts/TitilliumWeb-Regular.woff2` | Titillium Web | 400 |
| `assets/fonts/TitilliumWeb-Bold.woff2` | Titillium Web | 700 |

Approximate total WOFF2 size: ~90–120 KB (Latin subset). With `font-display: swap`, text renders in the
fallback stack immediately and swaps to the webfont on load — no invisible text ("flash of invisible
text") and no layout shift once the swap occurs (both fonts are geometrically similar in width to the
current Arial Black / system-UI fallbacks, so CLS impact is expected to be minimal but should be
verified in Phase 3).

## WordPress Admin Changes

None. This change is entirely within the theme's visual layer. No new admin screens, settings fields,
capabilities, or `WP_List_Table` changes.

## Scheduled Tasks

None. No new cron hooks and no existing hooks are affected.

## REST API Changes

None.

## Lead Routing / Priority Changes

None.

## Validation / Security Considerations

None specific to this change. WOFF2 files are static binary assets served by Apache/Nginx directly
with no server-side execution. The `assets/fonts/` directory carries no `.htaccess` directives — unlike
`cc-private/` (which carries deny-all), font files are intentionally public. PHPCS/WPCS linting does
not scan binary font files.

## Font Loading Strategy Decision

This design recommends **self-hosted WOFF2 via `theme.json` fontFace** over a live Google Fonts
`<link>`. Both are technically viable; the rationale for the recommendation:

**Self-hosted** (recommended):
- Keeps the established "custom everything, minimal third-party dependency" project pattern documented
  in `CLAUDE.md`'s Non-Obvious Design Rules — the two documented exceptions are Rank Math (SEO) and the
  two-factor plugin (security-critical), both justified by complexity; a webfont load is not.
- No visitor IP or User-Agent is sent to Google's servers on page load (aligns with §19's minimal-data
  principle and the Privacy Policy's claim that "no analytics/cookies currently in use" before consent).
- No external DNS dependency; works in the local Docker environment and on any future host.
- WordPress's `WP_Font_Face` API (6.1+) handles `@font-face` injection automatically — no extra PHP.
- `font-display: swap` is set declaratively in `theme.json`.

**Live Google Fonts** `<link>` (simpler but not recommended):
- Adds one `fonts.googleapis.com` and one `fonts.gstatic.com` DNS lookup per page load.
- Introduces the project's first external runtime font dependency — if Google Fonts is unreachable,
  visitors see the fallback stack rather than the intended fonts.
- Requires a preconnect hint for optimal performance, adding two extra `<link>` tags to `<head>`.
- The Phase 6 performance measurement ("zero webfont requests") becomes invalid without re-running
  Navigation Timing tests.
- Simpler implementation: a single `wp_enqueue_style()` call in `functions.php`'s `wp_enqueue_scripts`
  hook replaces the `fontFace` entries in `theme.json`.

If the team prefers Google Fonts for simplicity, this is a one-line change to `functions.php` instead
of the `fontFace` additions to `theme.json` and the font files in `assets/fonts/`. The token and color
changes are identical in both cases. Flag as an open question if there is a preference.

## Test Strategy

No automated test suite exists (confirmed in `CLAUDE.md`). Verification steps:

**Phase 1 (color tokens) — WP-CLI and browser:**
- `docker compose run --rm wpcli wp eval 'echo get_theme_mod("custom_css");'` — not needed; check that
  `theme.json` is valid JSON before activating by running `python3 -m json.tool theme.json` or
  equivalent.
- Load each of the 15 public page templates in a browser and run axe-core (Playwright or the browser
  extension) — target zero violations, same as the Phase 6 baseline.
- Spot-check the specific accent-color use cases that drive the three-token split: an eyebrow label on
  a white-background section (needs `--accent`, 4.68:1 on off-white), the footer link (needs
  `--accent-on-dark`, 6.73:1 on dark charcoal), and an active pagination `page-numbers.current` button
  (white text on `--accent`, 5.06:1).
- Check `.cc-logo__mark` on the dark header: large text (43 px), AA large-text threshold is 3:1,
  `#bb4c00` on `#0c0a0a` = 3.90:1.
- **Applies here**: the double-hyphen custom property gotcha (`--wp--preset--color--accent`, not
  `--wp--preset--color-accent`). If the accent token value change fails silently — no console error,
  color just doesn't update — the first place to check is a stray single-hyphen reference in any CSS
  selector that was edited alongside the token file. This project has been burned by this before.

**Phase 2 (font acquisition and integration) — browser visual check:**
- Load the homepage and confirm Archivo renders for the hero headline, stats figures, and logo mark,
  and Titillium Web renders for body paragraphs and nav links. The DevTools Network panel should show
  WOFF2 requests from `/wp-content/themes/6ft8-theme/assets/fonts/` (not from `fonts.gstatic.com`).
- Verify `font-display: swap` by throttling the network in DevTools — text should render immediately
  in the fallback stack and swap in without invisible-text flash.
- **CLS check:** Archivo is metrically similar to Arial but noticeably wider than Arial Black. The
  heading fallback (`Arial Black`) is condensed; Archivo is not. After the font swap, long headings
  may reflow (wrap onto an extra line). Check the hero headline and project card `<h3>` elements on
  mobile viewport widths where wrapping is most likely. If CLS is measurable, adjust heading
  `font-size` or `line-height` to reduce the reflow. This cannot be fully evaluated without rendering
  the actual fonts.
- Titillium Web is slightly wider-spaced than the system-UI fallback stack but very close in x-height.
  Body CLS is expected to be negligible.
- **Phase 6 performance regression:** The homepage had 7 requests and 13 KB transferred. Adding 5 WOFF2
  files adds ~90–120 KB to the total transferred, but they are render-non-blocking (served in parallel,
  `font-display: swap`). Re-run the Navigation Timing check to confirm FCP is not materially affected.

**Phase 3 (re-verification) — full axe-core run:**
- Run the Phase 6 accessibility audit's exact Playwright script across all 15 templates (or manually
  with axe DevTools if the script is not still available).
- Target: zero violations on all 15 templates, same baseline as Phase 6.

## Risks / Tradeoffs

- **New accent at the AA margin.** `#bb4c00` on off-white (`#f6f6f4`) is 4.68:1 — passes, but not by
  a wide margin. If the off-white background changes to a lighter value in the future, the contrast
  would need re-checking. The current `accent` (#b95222) was at 4.52:1 on off-white, so this is an
  improvement, but neither value has the comfortable headroom of `--accent-dark`.
- **Archivo heading width.** Arial Black is exceptionally condensed; Archivo is moderately wide. Any
  layout that was sized exactly to fit Arial Black headings could overflow or wrap differently with
  Archivo. The hero headline (`clamp(2.25rem, 5vw, 3.75rem)` — `style.css:238`) and project card
  `<h3>` (`1.15rem` — `style.css:464`) are the most likely candidates for reflow. Visual QA on
  mobile widths is required before marking Phase 2 complete.
- **Adding binary font files to the git repo.** WOFF2 files are ~15–25 KB each, amounting to ~90–120 KB
  total. These are small; the tradeoff is acceptable. For compliance: Google Fonts distributes these
  under the SIL Open Font License (Archivo) and the SIL OFL (Titillium Web), both of which permit
  self-hosting.
- **charcoal update is optional.** Updating `charcoal` from `#161616` to `#0c0a0a` changes the
  background of the header, hero, CTA banner, and footer sections. The visual difference is subtle
  but real. It is included as an optional recommendation in Phase 1 — the implementer should decide
  whether to include it in the same commit or defer.
- **body-gray not updated.** The reference's `#6e777d` passes AA at 4.57:1 on white — right at the
  floor. The current `#5b5f66` passes at 6.4:1. Lightening body text to match the reference would
  reduce readability. This design recommends keeping `body-gray` unchanged.

## ADR

**ADR: Self-hosted WOFF2 via `theme.json` fontFace over Google Fonts `<link>`.**

This project has consistently chosen to build custom solutions over third-party dependencies (documented
in `CLAUDE.md`: "this project has consistently built custom functionality in `6ft8-core`/`6ft8-theme`
rather than reaching for a plugin"). Adding a live Google Fonts `<link>` would introduce the first
external font server dependency, an additional DNS lookup on every page load, and a data-flow to
Google's servers that runs before any consent decision — a marginal but real tension with §19's
minimal-data principle and the site's own Privacy Policy. WordPress 6.1+'s `WP_Font_Face` API provides
a first-party mechanism to accomplish the same result with self-hosted files. That path is chosen here.

If accepted, add to `CLAUDE.md`'s Non-Obvious Design Rules:
> **Fonts are self-hosted WOFF2 via `theme.json` fontFace entries** (not a live Google Fonts `<link>`),
> using the `file:./assets/fonts/` relative-path convention. WordPress's `WP_Font_Face` API emits the
> `@font-face` rules automatically — no manual CSS or `wp_enqueue_style()` call in `functions.php` is
> needed. Font files carry an SIL OFL license; check license before adding any new family.

## Open Questions

1. **Charcoal update optional or required?** The design marks the `charcoal`/`charcoal-darker` update
   as optional. If the user wants the full reference aesthetic match, include it. If they want the
   minimal-diff change, omit it. Needs a human decision.
2. **Font loading strategy confirmation.** The design recommends self-hosted WOFF2. If the team prefers
   a Google Fonts `<link>` for simplicity, the implementation changes (one line in `functions.php`
   instead of `fontFace` entries and font files). No spec section addresses this; it is a pure
   engineering tradeoff.
3. **Archivo heading weight.** The spec §20.1 says "preload critical fonts". With self-hosting, a
   `<link rel="preload">` for the Archivo-ExtraBold.woff2 (the heading weight used above-the-fold)
   would improve LCP. This is a performance enhancement beyond the core scope of this design — flag
   for Phase 3 verification. If LCP degrades materially, add a `wp_head` preload hint in `functions.php`.
