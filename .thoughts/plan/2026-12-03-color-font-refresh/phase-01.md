# Phase 1: Color Token Updates

## Goal

Update the three accent color tokens (and optionally the two charcoal tokens) in `theme.json` so the
new orange values propagate automatically to every element that references `var(--wp--preset--color--*)`.

## Files to change

| File | Action | What changes |
|---|---|---|
| `wp-content/themes/6ft8-theme/theme.json` | Modify | Replace values for `accent`, `accent-dark`, `accent-on-dark` in `settings.color.palette`; optionally update `charcoal` and `charcoal-darker` |

## Implementation notes

**Exact new values** (from design document contrast math):

| slug | Current value | New value | Contrast on off-white | Contrast on white |
|---|---|---|---|---|
| `accent` | `#b95222` | `#bb4c00` | 4.68:1 ✓ | 5.06:1 ✓ |
| `accent-dark` | `#a3441a` | `#9a3f00` | 6.29:1 ✓ | 6.80:1 ✓ |
| `accent-on-dark` | `#e8672b` | `#ff6600` | — (dark-bg only) | 6.16:1 on `#161616` ✓ |
| `charcoal` (optional) | `#161616` | `#0c0a0a` | — | — |
| `charcoal-darker` (optional) | `#0d0d0d` | `#040404` | — | — |

**Token structure to edit** (`theme.json:12–23`). Only the `"color"` field of each matching entry
changes — the `"slug"` and `"name"` fields stay exactly as-is. Example:
```json
{ "slug": "accent", "name": "Accent Orange", "color": "#bb4c00" }
```

**Double-hyphen gotcha** (documented in `CLAUDE.md` Non-Obvious Design Rules): `theme.json` color
slugs are referenced in CSS as `--wp--preset--color--<slug>` with two hyphens between each segment.
This change edits only the JSON `"color"` values, not any CSS — but verify that no CSS selector was
accidentally edited alongside the JSON in the same commit, since a single-hyphen typo in CSS fails
silently.

**No CSS changes required.** `assets/css/style.css` has no hardcoded brand-color hex values. The only
hex values in that file are dark neutral decorative gradients (`#3a3a3a`, `#1f1f1f`, `#141414`,
`#343434`, `#141414` in `style.css:229` and `style.css:443`) — these are not brand colors and are
unchanged. `#fff`/white hardcoded in a few inline styles in pattern files is unchanged.

**No PHP changes required.** `functions.php` has no color logic.

**charcoal update is optional**: if updating, replace `#161616` with `#0c0a0a` and `#0d0d0d` with
`#040404`. Both updates are aesthetically subtle (near-black vs. near-black) and have no accessibility
impact — white text contrast improves marginally (18.5:1 → 19.75:1 on `charcoal`). Include them in
this phase if the goal is a full reference-aesthetic match; defer them if only the accent update is
wanted.

## Acceptance criteria

- [ ] `theme.json` is valid JSON — run `python3 -m json.tool theme.json` (or `node -e "JSON.parse(require('fs').readFileSync('theme.json','utf8'))"`) with zero errors before activating
- [ ] Homepage renders with the new accent orange visible in at least one eyebrow label, one CTA button, and one pagination active state
- [ ] Footer links render in `#ff6600` (the new `accent-on-dark`) on the dark charcoal footer background
- [ ] Browser DevTools CSS inspector confirms `--wp--preset--color--accent` resolves to `#bb4c00`
- [ ] axe-core run on the homepage reports zero color-contrast violations
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes (no PHP changed, but run as sanity check)
- [ ] `php -l` passes on every changed PHP file (N/A — no PHP files changed in this phase)

## Tests required

**Contrast spot-checks** (the specific cases that drove the three-token split — per Phase 6 accessibility
audit logic documented in `CLAUDE.md`):

1. Load any page with a light (white/off-white) background section. Inspect an `.cc-eyebrow` element.
   DevTools should show color `#bb4c00` and report contrast ≥ 4.5:1 against the section background.
2. Load the footer (dark section). Inspect an `<a>` element. Color should be `#ff6600`; axe-core should
   report ≥ 4.5:1 on the charcoal footer background.
3. Load the project archive page. The active `page-numbers.current` pagination button should have
   background `#bb4c00` and white text; axe-core: ≥ 4.5:1 for white on `#bb4c00`.
4. Load the homepage header. The `.cc-logo__mark` ("6FT8") renders in `#bb4c00` on the dark charcoal
   header. This is large text (43 px / ~32 pt) — WCAG AA large-text threshold is 3:1, not 4.5:1. axe-core
   may flag it at 3.9:1; confirm it is a large-text element and the ratio is above 3:1 (it is: 3.90:1).

**Site-local-time vs. UTC note:** does not apply (no date comparisons in this change).

## Rollback

Revert `theme.json` to its previous state (restore the five token values). No database, no plugin state,
no migration to undo. If using git: `git checkout wp-content/themes/6ft8-theme/theme.json`.
