# Phase 3: Card Hovers and Markup — Service, Team, Project, Blog

## Goal

Add image-scale and title-color hover effects to service, team, project, and blog/related-post cards. Requires
small markup changes in `inc/dynamic-blocks.php` for the team card photo wrapper and project card thumbnail,
plus CSS additions to `style.css`.

## Files to change

| File | Action | What changes |
|---|---|---|
| `wp-content/themes/6ft8-theme/assets/css/style.css` | Modify | Service card, team card, project card, blog card hover rules; add `cc-card__photo`, `cc-project-card__img` styles; expand reduced-motion block |
| `wp-content/themes/6ft8-theme/inc/dynamic-blocks.php` | Modify | Team grid: wrap `<img>` in `<div class="cc-card__photo">` (line ~1107–1108); project cards: add thumbnail (line ~224); archive project grid: add thumbnail |

## Implementation notes

**Service card image scale** (`style.css:373–383`):
- Add `overflow: hidden` to `.cc-service-card__media` (line ~373–376). Currently missing.
- Add `transition: transform 0.4s ease` to `.cc-service-card__media img` base rule (line ~378–383).
- Add `.cc-service-card:hover .cc-service-card__media img { transform: scale(1.05); }`.
- Add `transition: color 0.25s ease` to `.cc-service-card__body h3` and
  `.cc-service-card:hover .cc-service-card__body h3 { color: var(--wp--preset--color--accent); }`.
- NOTE: `.cc-service-card` currently has no `overflow: hidden`. The image is in a 6.5rem fixed-height wrapper
  (`.cc-service-card__media`). The scale is small (1.05) and contained within the wrapper — adding `overflow:
  hidden` only to `.cc-service-card__media` (not the entire card) is correct.

**Team card photo wrapper** (`dynamic-blocks.php:1107–1108`):
- Wrap the `wp_get_attachment_image()` call in a `<div class="cc-card__photo">`.
- Current code (line 1107–1108):
  ```php
  <?php if ( $photo_id ) : ?>
      <?php echo wp_get_attachment_image( $photo_id, 'medium', false, array( 'style' => 'width:100%;height:auto;aspect-ratio:1/1;object-fit:cover;' ) ); ?>
  <?php endif; ?>
  ```
- Change to:
  ```php
  <?php if ( $photo_id ) : ?>
      <div class="cc-card__photo">
          <?php echo wp_get_attachment_image( $photo_id, 'medium', false, array( 'style' => 'width:100%;height:auto;aspect-ratio:1/1;object-fit:cover;' ) ); ?>
      </div>
  <?php endif; ?>
  ```
- CSS for `.cc-card__photo`: `overflow: hidden; display: block;`
- CSS for `.cc-card__photo img`: `transition: transform 1.3s ease; display: block; width: 100%;`
- CSS hover: `.cc-card:hover .cc-card__photo img { transform: scale(1.15); }`
- Also add `.cc-card h3 { transition: color 0.25s ease; }` and `.cc-card:hover h3 { color: var(--wp--preset--color--accent); }`.

**Blog/related-post card hovers**: `.cc-card h3` transition and `.cc-card:hover h3` rules above cover blog
cards too (same `.cc-card` component). No image in related-post cards, so no image-scale rule needed there.

**Project card thumbnail** (`dynamic-blocks.php:204–239`):
- Add `get_the_post_thumbnail()` to `cc_render_project_cards()`. The card anchor is at line ~224.
- After the opening `<a class="cc-project-card" href="...">`, before `.cc-project-card__body`, add:
  ```php
  <?php if ( has_post_thumbnail( $project ) ) : ?>
      <div class="cc-project-card__img">
          <?php echo get_the_post_thumbnail( $project, 'large', array( 'alt' => esc_attr( get_the_title( $project ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() escapes its own output. ?>
      </div>
  <?php endif; ?>
  ```
- Apply the same change to `cc_render_project_archive_grid()` (the archive renderer that loops `$wp_query` per
  CLAUDE.md's archive-grid rule). Find the project-card anchor in the archive renderer and add the same wrapper.
- CSS for `.cc-project-card__img`:
  ```css
  .cc-project-card__img {
      position: absolute;
      inset: 0;
      overflow: hidden;
  }
  .cc-project-card__img img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
      transition: transform 0.5s ease;
  }
  .cc-project-card:hover .cc-project-card__img img { transform: scale(1.05); }
  ```
- The existing `.cc-project-card` already has `overflow: hidden; position: relative` — the image wrapper
  sits inside it correctly as `position: absolute; inset: 0`.
- Add a gradient overlay via `::after` on `.cc-project-card` (or strengthen the existing background) so the
  caption text is readable over photos:
  ```css
  .cc-project-card::after {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(to bottom, transparent 40%, rgba(0,0,0,0.65) 100%);
      z-index: 1;
      pointer-events: none;
  }
  .cc-project-card__body { position: relative; z-index: 2; }
  ```
  The `.cc-project-card__body` already has `position: relative` from `style.css:639` — it needs `z-index: 2`
  to sit above the new `::after` overlay. For cards without a thumbnail photo, the existing
  `background: linear-gradient(160deg, #343434, #141414)` on `.cc-project-card` still shows through (the
  `::after` just darkens the bottom).

**Reduced-motion additions** to the centralized block from Phase 1:
```css
/* Phase 3 additions: */
.cc-service-card__media img,
.cc-card__photo img,
.cc-project-card__img img { transition: none; }
.cc-service-card__body h3,
.cc-card h3 { transition: none; }
```

**PHPCS note**: the `echo get_the_post_thumbnail(...)` call needs the `phpcs:ignore` comment for
`WordPress.Security.EscapeOutput.OutputNotEscaped` because `get_the_post_thumbnail()` does its own escaping
and WPCS cannot detect this. The same pattern already exists on line 1108 of `dynamic-blocks.php` for
`wp_get_attachment_image()`.

## Acceptance criteria

- [ ] Homepage services section: hover a service card — featured image scales to 1.05x; card title turns accent color
- [ ] About page team section: hover a team card — photo scales to 1.15x (slow, 1.3s); member name turns accent color
- [ ] Homepage project grid: hover a project card that has a featured image — image scales 1.05x; caption still readable (dark gradient overlay)
- [ ] Project archive: same scale behavior on project card thumbnails
- [ ] Project cards without featured images: gradient background shows, `::after` overlay still visible, no errors
- [ ] Single-post page (related posts): hover a `.cc-card` — title turns accent color (no image present, no image-scale)
- [ ] `./vendor/bin/phpcs --standard=phpcs.xml.dist` passes
- [ ] `php -l wp-content/themes/6ft8-theme/inc/dynamic-blocks.php` passes
- [ ] No new console errors
- [ ] Under `prefers-reduced-motion: reduce`: all card hovers show instant color change only, no scale transforms

## Tests required

Browser checks at 1280px and 375px:
- Homepage: hover service cards (desktop only — hover states don't apply on mobile touch)
- About page: hover team member cards
- Homepage: hover project cards (with and without featured images)
- `/projects/` archive: hover project cards
- Any blog post: hover related-post cards

axe-core run on homepage, about page, and project archive — target: zero violations. Specifically verify that
the new `.cc-project-card__img` absolutely-positioned element does not create an unlabelled landmark or
reachable non-interactive element.

Spec references: §23.10 (`object-fit: cover` already used elsewhere, consistent with existing patterns).

## Rollback

- Revert `assets/css/style.css` (remove card hover additions and `.cc-project-card__img` CSS)
- Revert `inc/dynamic-blocks.php` (remove `<div class="cc-card__photo">` wrapper and `get_the_post_thumbnail()` calls)
