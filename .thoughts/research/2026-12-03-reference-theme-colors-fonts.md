# Research: Reference theme colors/fonts for 6ft8-theme refresh

## Summary

User asked to pull design/style inspiration from a third-party WordPress theme demo
(ReacTheme "Elevate" construction/renovation theme, one-page variant) and adopt its
color palette and fonts into `6ft8-theme`. This is external-reference research, not
codebase research — findings below are from the external page's actual served CSS and
a structural read of the page, verified by downloading and grepping the real
stylesheets rather than guessing from a screenshot.

## External reference findings

Source: `https://reactheme.com/products/wordpress/elevate/renovation/onepage-three/`

**Colors** (ranked by frequency across all 38 linked stylesheets, ~1.46MB combined CSS):

- `#ff6600` (`#f60`) — 324 occurrences. Primary accent/CTA color — vivid saturated orange.
- `#0c0a0a` — 231 occurrences. Primary dark/near-black background.
- `#040404` / `#171717` / `#111` — darker variants, likely deepest footer/section backgrounds.
- `#6e777d` — 61 occurrences. Muted body-text gray.
- Many other high-frequency hex values (`#0d6efd`, `#dc3545`, `#198754`, `#ffc107`,
  `#0dcaf0`, `#6c757d`, `#212529`, `#7f54b3`) are confirmed Bootstrap 5 default
  utility colors and WooCommerce's brand purple, loaded as library boilerplate —
  **not** this page's deliberate brand palette. Excluded from the findings above.

**Fonts**: Google Fonts link in the page `<head>` loads `Archivo` (weights
300/400/500/600/700) and `Titillium Web` (weights 400/600/700) — both geometric
sans-serifs. No serif or display font in use.

**Page structure** (single-page, section order top to bottom): sticky nav header →
hero (background image, centered headline/subhead, single "Let's Talk" CTA, a
secondary promo banner above the header) → tabbed About section (Skills/Experience/
Destination tabs) → 6-card services grid → FAQ accordion ("Why People Choose Us?") →
team member cards (3, with social icons) → stats counters (4 stats: 25+ years, 38+
countries, 100+ team members, 80% success rate) → portfolio/project cards (3, with
category tags) → 4-step connected process timeline (Consultation → Detailed Proposal
→ Project Installation → Final Inspection) → blog cards (3 latest posts) →
testimonial carousel → contact section (text-only address/email/phone sidebar + a
single "Get Started" CTA — **no visible contact form and no map embed** in the
fetched markup) → footer with quick links and copyright.

## Current 6ft8-theme state (for comparison — from `theme.json` and `CLAUDE.md`)

- Current palette (`theme.json` `settings.color.palette`): `charcoal` `#161616`,
  `charcoal-darker` `#0d0d0d`, `white` `#ffffff`, `off-white` `#f6f6f4`, `accent`
  `#b95222`, `accent-dark` `#a3441a`, `accent-on-dark` `#e8672b`, `body-gray`
  `#5b5f66`, `body-gray-light` `#a7a9ad`, `border` `#e3e3e0`.
- `accent` (`#b95222`) was deliberately *darkened* from a brighter original
  (`#e8672b`, now kept as `accent-on-dark`) during the Phase 6 accessibility audit —
  per `CLAUDE.md`'s Phase 6 section, the original brighter orange measured ~3.3–3.5:1
  contrast against white/off-white backgrounds, short of WCAG AA's 4.5:1. `accent` is
  used for light-background contexts (body text links, light-bg buttons);
  `accent-on-dark` is reserved for text on `.cc-hero`/`.cc-cta-banner`/`.cc-footer`/
  `.cc-dark-section`, where the brighter value passes AA the other direction.
- `charcoal` (`#161616`) is already very close to the reference site's `#0c0a0a` —
  both are nearly-black; the reference's value is marginally darker and slightly
  warmer (pure near-black vs. our very-dark neutral gray).
- Typography (`theme.json` `settings.typography`): `--wp--preset--font-family--heading`
  is `'Arial Black', 'Helvetica Neue', Arial, ui-sans-serif, system-ui, sans-serif`;
  `--wp--preset--font-family--body` is `ui-sans-serif, system-ui, -apple-system,
  'Segoe UI', Roboto, Helvetica, Arial, sans-serif`. **Both are system-font stacks —
  zero webfont requests.** `CLAUDE.md`'s Phase 6 Performance section explicitly notes
  this as a deliberate, already-verified-good state: "Fonts are system fonts only...
  zero webfont requests, so 'limit fonts/preload critical ones' doesn't apply."
  Adopting Archivo/Titillium Web would end that state and introduce real webfont
  loading for the first time.

## Unknowns / Risks

- The reference site's exact accent orange (`#ff6600`) has not been contrast-checked
  against our own backgrounds (white `#ffffff`, off-white `#f6f6f4`, charcoal
  `#161616`) — given our existing `accent` was deliberately darkened from a *less*
  saturated `#e8672b` to pass AA, `#ff6600` (more saturated/brighter) likely fails AA
  on light backgrounds even more decisively than the original `accent-on-dark` value
  did. This needs real contrast-ratio math before any token is set, not a visual
  guess — the design stage must address this explicitly (spec has no section on
  this; it's purely the Phase 6 accessibility rule already established in the
  codebase).
- Adding Archivo + Titillium Web means a new Google Fonts request — needs a decision
  on self-hosting vs. a `<link>` to Google Fonts (self-hosting matches this project's
  "custom everything, minimal third-party dependency" pattern noted in `CLAUDE.md`'s
  Non-Obvious Design Rules; a live `fonts.googleapis.com` request would be the
  project's first external font dependency and reopens the performance findings in
  Phase 6, which assumed zero webfont requests).
- No spec section addresses visual brand palette/typography choice directly — this is
  a pure design decision, not a product-requirement one. `construction_website_spec.md`
  does not mandate a specific color/font; `CLAUDE.md`'s charcoal/white/orange palette
  description is a record of what was already built, not a hard requirement, so
  changing it does not cross any MVP/spec boundary.
- Whether to literally adopt `#ff6600`/`#0c0a0a` verbatim, or treat them as directional
  inspiration (warmer/brighter orange, slightly darker near-black) adjusted to pass
  the project's AA contrast rule, is an open design question for the next stage.
