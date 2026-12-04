# Phase 4: FAQ Smooth Height Animation and Markup Wrappers

## Goal

Add a smooth height animation to the `<details>` FAQ accordion using the `grid-template-rows` CSS technique.
Requires adding a `<div class="cc-faq__body">` wrapper around the answer content in three PHP files, plus CSS
changes in `style.css`.

## Files to change

| File | Action | What changes |
|---|---|---|
| `wp-content/themes/6ft8-theme/assets/css/style.css` | Modify | FAQ `display: grid` and `grid-template-rows` animation, `.cc-faq__body` rule |
| `wp-content/themes/6ft8-theme/patterns/why-choose-us.php` | Modify | Wrap `<p class="cc-faq__answer">` in `<div class="cc-faq__body">` in each of the 4 `<details>` elements |
| `wp-content/themes/6ft8-theme/patterns/faq-accordion.php` | Modify | Same `<div class="cc-faq__body">` wrapper in each `<details>` |
| `wp-content/themes/6ft8-theme/inc/dynamic-blocks.php` | Modify | Service FAQ renderer (~line 436–439): wrap `<p class="cc-faq__answer">` in `<div class="cc-faq__body">` |

## Implementation notes

**How the `grid-template-rows` trick works**: a `<details>` with `display: grid` has two implicit row tracks:
the `<summary>` element (auto-sized) and everything after it. By setting `grid-template-rows: auto 0fr`
(closed) and `grid-template-rows: auto 1fr` (open), and adding a transition on `grid-template-rows`, the
browser interpolates between the two states. For this to work, the content after `<summary>` must be a single
child with `overflow: hidden; min-height: 0` — otherwise `0fr` does not collapse it to zero height.

**Markup change required**: the current structure is `<details><summary/><p.cc-faq__answer/></details>`. The
`<p>` is a block element that cannot collapse to `0fr` via CSS because it has an intrinsic minimum size. The
`<div class="cc-faq__body">` wrapper with `overflow: hidden; min-height: 0` absorbs the collapse.

**New structure** (each `<details>` in all three files):
```html
<details name="..." [open]>
    <summary>...</summary>
    <div class="cc-faq__body">
        <p class="cc-faq__answer">...</p>
    </div>
</details>
```

**CSS changes** (replace existing `.cc-faq details { ... }` block at `style.css:579–581`):
```css
.cc-faq details {
    display: grid;
    grid-template-rows: auto 0fr;
    transition: grid-template-rows 0.35s ease;
    border-bottom: 1px solid var(--wp--preset--color--border);
    padding: 1.25rem 0;
}
.cc-faq details[open] {
    grid-template-rows: auto 1fr;
}
.cc-faq__body {
    overflow: hidden;
    min-height: 0;
}
```

The existing rules `.cc-faq summary`, `summary::after`, `details[open] summary::after`, and
`.cc-faq .cc-faq__answer` are unchanged. The `.cc-faq__body` rule is new.

**Why `display: grid` does not break existing styles**: the existing `.cc-faq details` rules are `border-bottom`
and `padding` — these apply to the `details` element itself and work correctly regardless of `display: block`
or `display: grid`. The `<summary>` and `.cc-faq__body` are grid items; `<summary>` already has its own styling
and is not affected by being a grid item. The `+/-` icon via `summary::after` is an inline pseudo-element of
`<summary>` — unaffected.

**Fallback for browsers without `grid-template-rows` transition support**: older browsers that don't support
animating `grid-template-rows` will display instant open/close — the same behaviour as before this phase. No
JS fallback needed; the content is never hidden from these browsers.

**Service FAQ in `dynamic-blocks.php` (~line 436–439)**: the service FAQ uses a PHP `foreach` loop:
```php
<details name="service-faq" <?php echo 0 === $i ? 'open' : ''; ?>>
    <summary><?php echo esc_html( $pair['question'] ?? '' ); ?></summary>
    <p class="cc-faq__answer"><?php echo esc_html( $pair['answer'] ?? '' ); ?></p>
</details>
```
Change to:
```php
<details name="service-faq" <?php echo 0 === $i ? 'open' : ''; ?>>
    <summary><?php echo esc_html( $pair['question'] ?? '' ); ?></summary>
    <div class="cc-faq__body">
        <p class="cc-faq__answer"><?php echo esc_html( $pair['answer'] ?? '' ); ?></p>
    </div>
</details>
```

**`why-choose-us.php`** is a PHP pattern file; the content string uses single-quoted PHP. The four `<details>`
entries are at lines ~28–44. Each needs `<div class="cc-faq__body">...</div>` added around the
`<p class="cc-faq__answer">...</p>`.

**`faq-accordion.php`** similarly. Read the file before editing to confirm the exact structure.

**Reduced-motion** addition to the centralized block:
```css
/* Phase 4 additions: */
.cc-faq details { transition: none; }
```

**PHP closing tag gotcha**: `patterns/why-choose-us.php` and `patterns/faq-accordion.php` are PHP files
where the HTML is embedded in a PHP string. No `?>` closing tags are inside the string, so the newline-
swallowing issue doesn't apply here. Standard string editing applies.

## Acceptance criteria

- [ ] Homepage "Why Choose Us" section: click to open an FAQ item — height expands smoothly (~0.35s)
- [ ] Opening a second item while first is open: first collapses smoothly while second expands (native `name=` exclusive-open behaviour)
- [ ] Service detail page FAQ: same smooth open/close behaviour
- [ ] `faq-accordion.php` pattern (wherever it is inserted, e.g. a service page or standalone): same behaviour
- [ ] Under `prefers-reduced-motion: reduce`: FAQ items open/close instantly (no animated height change)
- [ ] `+` / `−` icon still toggles correctly on `<summary>`
- [ ] No broken layout: `border-bottom` dividers still visible between all items
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- [ ] `php -l` on `patterns/why-choose-us.php`, `patterns/faq-accordion.php`, `inc/dynamic-blocks.php` passes
- [ ] No console errors

## Tests required

Browser checks at 1280px and 375px:
- Homepage: Why Choose Us section — open/close each FAQ item; open two in sequence
- Service detail page (any): open/close service FAQ items
- Wherever `faq-accordion.php` is used (check the homepage or a service page it's inserted into)

Reduced-motion check: emulate `prefers-reduced-motion: reduce` — confirm instant open/close.

axe-core on homepage and a service page — zero violations. Confirm `<details>`/`<summary>` ARIA roles
(role="group" / button) are intact; `display: grid` does not break `<details>` semantics in any known
browser.

Spec references: §20.3 (WCAG — `<details>` is native keyboard-accessible disclosure; no extra ARIA needed).

## Rollback

- Revert `assets/css/style.css` (restore `.cc-faq details { display: block; ... }`, remove `.cc-faq__body`,
  remove `details[open] { grid-template-rows: ... }`)
- Revert `patterns/why-choose-us.php` (remove `.cc-faq__body` wrappers)
- Revert `patterns/faq-accordion.php` (remove `.cc-faq__body` wrappers)
- Revert `inc/dynamic-blocks.php` (remove `.cc-faq__body` wrapper in service FAQ renderer)
