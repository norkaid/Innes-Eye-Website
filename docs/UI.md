# Public website UI

The public site, booking, shop, sign-in and account pages use a hand-written design system:
`public/css/site.css` (classes start with `ie-`) and `public/js/site.js`. The admin dashboard keeps the
older look (`public/css/app.css`). Public layouts load both stylesheets, so the few Tailwind utility classes
that shared components use (`h-4 w-4` on icons, alert colours) still work, but **new markup uses `ie-` classes**.

References the design follows:

| Area | Reference | What we took |
|---|---|---|
| Overall look, motion, layout | boafo.ai | Geist type at light weights with tight tracking, sticky full-screen video hero covered by the next section, square chalk cards, mono eyebrows, word-by-word statement on a dark grain band, pinned picture with a dark text panel, carousel with dots and arrows, gradient stats band, quiet footer |
| Restraint | neuralink.com | Lots of white space, plain page headings (no coloured bands), image tiles with a title and a small arrow link |
| Product grid | warbyparker.com | Sticky filter sidebar with collapsible groups and radio options, warm off-white image tiles, badge top-left, serif product name with price on the right, outline pill button, an editorial tile inside the grid |
| Product page | jimmyfairly.com | 50/50 split: tall stacked pictures on the left, sticky panel on the right with name, price, swatches, square black main button, outlined secondary button, underlined tabs |
| Booking | baileynelson.com.au | One decision per screen, no site navigation: branch list with photos, service list, week strip of date circles, times grouped Morning/Afternoon, details form |

## Building blocks

- Layouts: `layouts/public` (`title`, `description`, `image`, `noindex`, `overHero` for a transparent header over a hero,
  `pad` to add space under the fixed header when the page has no `ie-pagehead`), `layouts/focus` (booking: no navigation).
- Page heading (Neuralink-plain), first thing on most pages:
  ```php
  <section class="ie-pagehead"><div class="ie-container">
      <ol class="ie-crumbs"><li><a href="/">Home</a></li><li>Services</li></ol>
      <p class="ie-eyebrow">Eye care</p>
      <h1 class="ie-h1">Eye-care services</h1>
      <p class="ie-lead">…</p>
  </div></section>
  ```
- Sections: `ie-section` (large vertical padding), `ie-section--tight`, backgrounds `ie-bg-chalk`, `ie-bg-warm`, `ie-on-dark`;
  `ie-container`, `ie-narrow`; heading row `ie-head` (title left, button right).
- Type: `ie-display`, `ie-h1`, `ie-h2`, `ie-h3`, `ie-h4`, `ie-lead`, `ie-small`, `ie-xs`, `ie-muted`, `ie-eyebrow`, `ie-num`, `ie-serif`, `ie-prose` (article bodies).
- Grids: `ie-grid ie-grid-2|3|4`, `ie-split` (two columns, stacks on mobile), `ie-row`, `ie-stack`.
- Buttons: `ie-btn` + `--accent` (main action, teal), `--ghost` (outline), `--light`, `--glass` (on photos), `--pill`, `--lg`, `--sm`, `--block`;
  text link with arrow `ie-link` (`<a class="ie-link"><span>All branches</span> <svg class="ie-arrow">…</svg></a>`).
- Cards: `ie-card` (chalk square, icon top, text at the bottom), `ie-card--tall`, `ie-card--line`; image tile `ie-tile` (+ `__img`, `__title`, `__text`,
  `__tags` with `ie-tag`, `--square`, `--portrait`); photo with caption `ie-photo` (+ `__cap`); tags `ie-tag`, `ie-tag--dark|accent|soft`; chips `ie-chip`, `--ok`, `--warn`.
- Products: `ie-shop` (sidebar + grid), `ie-filters` with `<details class="ie-filters__group">` and `ie-opt` radio-style links (`aria-current="true"` when chosen),
  `ie-products`, `ie-products__bar`, `ie-pgrid`, `components/product-card`, `ie-editorial` (wide picture tile in the grid).
- Product page: `ie-pdp`, `ie-pdp__gallery` (figures; `class="is-product"` for a cut-out product shot), `ie-pdp__panel`, `ie-pdp__inner`, `ie-pdp__title`,
  `ie-pdp__price`, `ie-pdp__row`, `ie-swatches`/`ie-swatch`, `ie-pdp__actions`, `ie-tabs` + `ie-tabpanel`.
- Booking: `ie-focus-head`, `ie-progress`, `ie-book`, `ie-choice`, `ie-week`, `ie-day`, `ie-slots`, `ie-slot`, `ie-summary`, `ie-note`.
- Forms: the shared `components/form/*` are restyled automatically on public pages; wrap fields in `ie-form` (gap) or `ie-form-2` (two columns); boxed area `ie-panel`.
- Tables of facts (opening hours, order lines): `<table class="ie-rows">` with `<th>` labels; `tr.is-today` highlights today.
- Motion: add `data-reveal` (optional `style="--d:.1s"`) to fade/slide in on scroll; `data-words` on a paragraph in an `ie-on-dark ie-grain`
  band for the word-by-word reveal; `data-carousel` with `[data-track]`, `[data-prev]`, `[data-next]`, `[data-dots]`. Reduced-motion is respected.
- Pictures: `picture($path, $alt, $stockGroup, $seed)` returns the uploaded picture or a royalty-free stock photo
  (`config/media.php`, groups `exam`, `store`, `people`, `frames`, `flatlay`) or a placeholder; print it with `img_tag($pic, $class, $sizes)`.
  Stock media can be switched off with `STOCK_MEDIA=false` and is off in tests.

Keep every page accessible: one `h1`, labelled forms, visible focus, alt text, `aria-current` on the active item.
