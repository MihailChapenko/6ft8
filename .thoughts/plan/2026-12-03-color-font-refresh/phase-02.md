# Phase 2: Font Acquisition and Integration

## Goal

Acquire the Archivo and Titillium Web WOFF2 font files, commit them to `assets/fonts/`, and wire them
into `theme.json` via `fontFace` entries so WordPress's `WP_Font_Face` API emits the `@font-face` rules
automatically on every page.

## Files to change

| File | Action | What changes |
|---|---|---|
| `wp-content/themes/6ft8-theme/assets/fonts/Archivo-Regular.woff2` | New | Archivo weight 400 |
| `wp-content/themes/6ft8-theme/assets/fonts/Archivo-Bold.woff2` | New | Archivo weight 700 |
| `wp-content/themes/6ft8-theme/assets/fonts/Archivo-ExtraBold.woff2` | New | Archivo weight 800 |
| `wp-content/themes/6ft8-theme/assets/fonts/TitilliumWeb-Regular.woff2` | New | Titillium Web weight 400 |
| `wp-content/themes/6ft8-theme/assets/fonts/TitilliumWeb-Bold.woff2` | New | Titillium Web weight 700 |
| `wp-content/themes/6ft8-theme/theme.json` | Modify | Update `fontFamily` strings to prepend Archivo/Titillium Web with fallbacks; add `fontFace` arrays to both family entries |

## Implementation notes

**Acquiring font files.** Download WOFF2 files from Google Fonts. The canonical way is the
`google-webfonts-helper` tool (`https://gwfh.mranftl.com/`) — select Latin subset, WOFF2 format only
(no WOFF/TTF/EOT needed for this project's browser targets), exact weights 400/700/800 for Archivo and
400/700 for Titillium Web. Download the zip, extract, rename to match the filenames expected in
`fontFace` entries, copy to `assets/fonts/`. Do not download italic variants unless the design requires
them — the CSS has no `font-style: italic` rules for heading or body text.

License: Archivo is SIL OFL 1.1, Titillium Web is SIL OFL 1.1. Both permit self-hosting without
attribution requirements in the served page. Add a `FONTS-LICENSES.txt` file to `assets/fonts/` if the
project has a policy of including license files alongside third-party assets.

**`theme.json` fontFamily structure.** The two entries under `settings.typography.fontFamilies`
(`theme.json:28–38`) change as follows:

For the `heading` family (slug `heading`), `fontFamily` becomes:
```
"'Archivo', 'Arial Black', 'Helvetica Neue', Arial, sans-serif"
```
Add a `fontFace` array with three entries (weights 400, 700, 800), each following this structure:
```json
{
    "fontFamily": "Archivo",
    "fontWeight": "400",
    "fontStyle": "normal",
    "fontDisplay": "swap",
    "src": ["file:./assets/fonts/Archivo-Regular.woff2"]
}
```

For the `body` family (slug `body`), `fontFamily` becomes:
```
"'Titillium Web', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif"
```
Add a `fontFace` array with two entries (weights 400, 700).

**`file:./` path prefix.** This is the WordPress `theme.json` convention for paths relative to the
theme root. WordPress resolves these to full URLs using `get_theme_file_uri()` internally inside
`WP_Font_Face`. Do not use an absolute URL or a relative path without the `file:./` prefix — both
fail silently (the `@font-face` rule is simply not emitted).

**No changes to `functions.php`.** The `wp_enqueue_scripts` action in `functions.php:36–54` does not
need a new `wp_enqueue_style()` for fonts. `WP_Font_Face` hooks into `wp_enqueue_block_assets` (block
themes only) and runs independently. No preconnect hints are needed since the fonts are served from the
same origin.

**Archivo vs. Arial Black width difference.** Archivo is geometrically wider than Arial Black. The hero
headline (`style.css:238`, `font-size: clamp(2.25rem, 5vw, 3.75rem)`) and the logo mark
(`style.css:82`, `font-size: 2.7rem`) are the two most likely places to show reflow after the font
swap. Inspect these on a 375 px mobile viewport width specifically. If the hero headline wraps to an
extra line and the new wrap looks bad, adjust the `clamp()` minimum value slightly. This is a visual
QA item for Phase 3, not a code change to make speculatively.

**`theme.json` heading font weight.** `theme.json:79` already declares `fontWeight: "800"` for all
heading elements. The Archivo-ExtraBold.woff2 file must be present and correctly declared in `fontFace`
at weight `"800"` or the browser will synthesise bold from a lower weight. Verify in DevTools:
`font-weight: 800` on a heading should resolve to the Archivo ExtraBold WOFF2, not a synthesised bold.

**Site Editor (block editor).** This project does not rely on editing templates via the Site Editor UI
(confirmed in `CLAUDE.md`'s accessibility audit section: "this project doesn't rely on editing these
files via the Site Editor UI"). However, adding `fontFace` entries makes Archivo and Titillium Web
available as font choices in the block editor — this is a side effect, not a goal, and is harmless.

## Acceptance criteria

- [ ] `theme.json` is valid JSON — run `python3 -m json.tool theme.json` with zero errors
- [ ] 5 WOFF2 files exist at the correct paths under `assets/fonts/`
- [ ] Browser DevTools Network panel shows WOFF2 requests to `/wp-content/themes/6ft8-theme/assets/fonts/` and NOT to `fonts.gstatic.com` or `fonts.googleapis.com`
- [ ] Archivo renders for the hero headline, stats-bar figures, and `.cc-logo__mark` on the homepage
- [ ] Titillium Web renders for body paragraph text and nav links on the homepage
- [ ] `font-display: swap` is active — throttle the network in DevTools, confirm fallback text is visible before Archivo loads (no "flash of invisible text")
- [ ] `theme.json` `fontWeight: "800"` on headings resolves to Archivo ExtraBold (not synthesised) — confirm in DevTools Computed > font
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- [ ] `php -l` passes on every changed PHP file (N/A — no PHP files changed in this phase)

## Tests required

**Font rendering check** (the class of bug most likely here: the `file:./` prefix missing or the
`fontFace` entry having wrong weight, causing the `@font-face` rule to silently not emit):
1. Open a page source or use `view-source:`. Search for `@font-face`. Confirm entries appear for all 5
   weight/family combinations.
2. In DevTools Elements → Computed, select an `<h1>` or `<h2>` and confirm font-family resolves to
   Archivo (not Arial Black or any fallback) when fonts have loaded.
3. Select a `<p>` element and confirm font-family resolves to Titillium Web.

**Heading reflow check** (CLS risk — the specific real-bug class the design flags):
4. At 375 px viewport, inspect the hero section headline. Confirm it does not overflow its container or
   wrap in a way that pushes other elements (the two CTA buttons below it) out of the visible area.
5. Inspect `cc-project-card h3` elements in the project archive at 375 px — confirm text is not
   clipped.

**No `fonts.gstatic.com` DNS lookup:**
6. In DevTools Network panel, filter by domain. Confirm zero requests to `fonts.gstatic.com` or
   `fonts.googleapis.com` on any page load.

## Rollback

Remove the 5 WOFF2 files from `assets/fonts/`. Revert the two font family entries in `theme.json` to
their Phase 1 state (which kept the system-font fallback stacks). The browser immediately falls back to
Arial Black / system-UI; no database state to revert. If using git:
```bash
git checkout wp-content/themes/6ft8-theme/theme.json
git rm wp-content/themes/6ft8-theme/assets/fonts/*.woff2
```
