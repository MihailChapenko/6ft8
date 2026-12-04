# Phase 1: CSS Foundations — Transitions, Button Fill-Slide, Nav, Tabs

## Goal

Add all pure-CSS interaction improvements to `assets/css/style.css` that require no markup changes: nav link
transitions, button slide-up fill via `::before`, tab hover dark fill, `cc-learn-more` hover, and the global
`prefers-reduced-motion` reduced block. No JS file changes, no PHP file changes.

## Files to change

| File | Action | What changes |
|---|---|---|
| `wp-content/themes/6ft8-theme/assets/css/style.css` | Modify | Nav transitions, button fill-slide pseudo-element, tab hover, learn-more hover, reduced-motion block |

## Implementation notes

**Nav link transitions** (currently at `style.css:120–131`):
- Add `transition: color 0.25s ease` to the base `.cc-nav a` rule (line ~127, the existing property block).
- Add `transition: color 0.25s ease` to `.cc-header__phone` base rule (line ~133–140).
- These selectors already have hover color rules; the transition just smooths them.

**Button slide-up fill** (currently at `style.css:146–164`):
- Add `isolation: isolate; overflow: hidden` to `.cc-header__cta` base rule.
  `isolation: isolate` creates a stacking context that scopes `::before`'s `z-index: -1` to this element —
  making it paint above the element's own background but below in-flow text. See design doc for the full
  stacking context rationale.
- Add a new CSS rule block immediately after:
  ```
  .cc-header__cta::before {
      content: "";
      position: absolute;
      inset: 0;
      background: var(--wp--preset--color--accent);
      z-index: -1;
      transform: translateY(101%);
      transition: transform 0.35s ease;
      pointer-events: none;
  }
  .cc-header__cta:hover::before { transform: translateY(0); }
  ```
- Keep the existing `.cc-header__cta:hover { background: ...; color: ... }` rules unchanged — they serve as a
  no-animation fallback when `prefers-reduced-motion: reduce` is active (the `::before` transition is disabled
  there, so the instant background swap takes over).
- Add `position: relative` to `.cc-header__cta` if it isn't already set. Currently no `position` is declared
  (`style.css:146–159`) — `::before { position: absolute }` requires a positioned ancestor.

**Tab hover dark fill** (currently at `style.css:453`):
- Change `.cc-tabs__btn:hover { border-color: var(--wp--preset--color--charcoal); }` to also include
  `background: var(--wp--preset--color--charcoal); color: var(--wp--preset--color--white);`. The existing
  `transition` on `.cc-tabs__btn` already covers all three properties.

**`.cc-learn-more` hover** (currently at `style.css:336–343`, no hover rule):
- Add `transition: color 0.25s ease, gap 0.25s ease` to the base `.cc-learn-more` rule.
- Add `.cc-learn-more:hover { color: var(--wp--preset--color--accent); gap: 0.6rem; }`. The `gap` nudge
  animates the arrow rightward (the arrow is part of the flex row via the `→` or SVG in the gap).

**`prefers-reduced-motion` reduced block** — add a new section at the end of the file additions:
```css
@media (prefers-reduced-motion: reduce) {
    .cc-header__cta::before { transition: none; }
    .cc-nav a,
    .cc-header__phone { transition: none; }
    .cc-tabs__btn { transition: none; }
    .cc-learn-more { transition: none; }
}
```
This block will be expanded in later phases as more transitions are added. Keep all reduced-motion rules
centralized in this single block at the end of the interaction additions for easy auditing.

**double-hyphen custom property check**: every new CSS rule using a color token must use the form
`var(--wp--preset--color--<slug>)` with double hyphens between category and slug. Incorrect single-hyphen
form fails silently — axe will not catch it, only visual inspection will.

## Acceptance criteria

- [ ] Hovering a nav link: color transitions smoothly to `accent` over ~0.25s (no instant snap)
- [ ] Hovering the header "Request a Quote" button: orange fill slides upward from the bottom, text turns white
- [ ] Hovering the transparent "View Projects" hero button: same orange fill slide-up, text already white
- [ ] Hovering the footer "Request a Quote" button (accent background): orange fill slides up over accent bg
- [ ] Hovering an inactive tab on the About section: dark charcoal fill with white text (animated 0.2s)
- [ ] Hovering a `.cc-learn-more` link: color turns accent, arrow nudges right
- [ ] Under `prefers-reduced-motion: reduce` (DevTools Rendering > Emulate): all hovers snap instantly — no slides, no transitions
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- [ ] `php -l` on `style.css` is not applicable (CSS); no PHP files changed in this phase
- [ ] No browser console errors introduced

## Tests required

Browser visual check at 1280px desktop width:
- Load the homepage
- Hover each nav link
- Hover the "Request a Quote" button in the header
- Hover both hero buttons
- Hover the footer button
- Scroll to the About section and hover inactive tab buttons

Reduced-motion check: DevTools → Rendering → Emulate CSS media feature `prefers-reduced-motion: reduce`.
Repeat all hovers — confirm instant state changes, no animated fills.

axe-core (DevTools): run on the homepage. Target: zero violations. Focus specifically on new interactive
elements (all pre-existing, no new elements added this phase).

Spec references: §9.2 item 1 (sticky header), §20.3 (WCAG 2.1 AA), §23.10 (no new script weight this phase).

## Rollback

Revert `assets/css/style.css` to the state before this phase's changes. All additions in this phase are
additive CSS rules — no existing rules are deleted. `git checkout wp-content/themes/6ft8-theme/assets/css/style.css`
restores the previous state.
