# Gutenberg block editor-canvas placeholder + inserter icon

Three candidates for the `taxlane/calculator` block's editor-canvas
placeholder card, plus two candidates for its block-inserter icon — see
the paired issue for the gap this addresses. Open each `.html` file
directly or view the matching PNG under `screenshots/`.

## Why this exists

`tax-lane` PR #3472 (merged 2026-12-04, closing `taxlane-wp#60`/spec PR
#59) shipped the native Gutenberg block the spec in
`docs/product/wordpress-plugin-gutenberg-block.md` called for, including
its "static placeholder card" — but that card shipped as plain generic
`wp-admin` neutral styling (`#f6f7f7` background, `#c3c4c7` dashed border,
no TaxLane mark or accent) and the block's inserter icon is the built-in
generic `calculator` dashicon (`wp-plugin/block.json`'s `"icon"` field),
not TaxLane's own mark. Confirmed by reading the actual shipped diff
(`wp-plugin/assets/css/block-editor.css`, `wp-plugin/block.json`) rather
than assuming from the spec text. The spec itself only described the
placeholder's *behavior* ("calculator title + note"), not its visual
design — this fills that gap, consistent with every other TaxLane surface
(Settings page, website, social-preview card, `docs/product/
wordpress-calculator-plugin.md`'s own icon/banner candidates in
`taxlane-wp#1`) using the brand mark + accent rather than
platform-default neutral styling.

Mark geometry and colors match `quineworks/platform`'s `brand/BRAND.md`
"Bracket Bars" spec, same source already used by this repo's social-preview
candidates (`docs/design/social-preview/README.md`): `rect x=6/13.5/21`,
`width=5`, `rx=1.5`, heights `9/14/20`, bottom-aligned in a `32×32`
viewBox, tallest (rightmost) bar filled with the TaxLane product accent
(`#0B8457`), the other two dark text color / `currentColor`.

## Placeholder-card candidates (rendered at 620px, the Gutenberg
block-editor's typical default content width)

- **A — branded dashed** (`candidate-a-branded-dashed.html`): keeps the
  exact shipped dashed-border/neutral-gray treatment (so it still reads as
  a native, in-place WP block placeholder, not an out-of-context marketing
  card) and only adds the brand mark + the selected calculator's name in
  the title. Smallest, safest change from what's already shipped.
- **B — config chip** (`candidate-b-config-chip.html`): a white card with
  an accent-green left border, the mark + selected calculator as a
  heading, and pill chips summarizing the block's current attribute values
  (theme / locale / height) so the editor gets useful at-a-glance feedback
  about what's configured, not just a static generic sentence. Most
  informative, but departs furthest from WP's native dashed-placeholder
  convention.
- **C — native pattern** (`candidate-c-native-pattern.html`): follows the
  same icon-in-a-circle + bold label + description pattern core blocks
  (e.g. Embed) already use for their own placeholders, so it reads as
  idiomatic `wp-admin` UI to an admin who already knows that pattern, plus
  a secondary "Preview `<Calculator>` on taxlane.ng ↗" link — useful since
  there's deliberately no live canvas preview (spec's explicit non-goal),
  so a one-click way to see the real thing is the next best thing.

## Inserter-icon candidates (`icon-options-preview.html`)

`block.json`'s `"icon"` field currently ships the stock WordPress
`calculator` dashicon — blends in with every other block in the inserter
list, no TaxLane identity at all.

- **A — monochrome glyph**: the mark as a single-color `currentColor` SVG,
  matching the flat, single-tone look of WordPress's own native dashicons
  used by every core block — safest, most "built-in" looking option.
- **B — colored tile**: the mark on a small accent-green rounded square,
  the same colored-icon-tile convention several established third-party
  plugin blocks (Jetpack, WooCommerce) already use to stand out from the
  native monochrome icons in a long inserter list.

Implementation note (not a design decision, just scope-of-work
visibility): `block.json`'s native `"icon"` property only accepts a
dashicon slug string, not inline SVG markup — wiring in either candidate
needs a small `block_type_metadata_settings` filter in
`wp-plugin/includes/class-taxlane-block.php` to override the icon with
these SVGs, same pattern WordPress core documents for custom block icons.

## Out of scope here

- Actually wiring any candidate into `wp-plugin/assets/css/block-editor.css`,
  `wp-plugin/assets/js/block-editor.js`, and `wp-plugin/block.json` —
  needs `tax-lane` write access, out of this run's scope (this repo is a
  generated, force-pushed mirror with no `wp-plugin/` content of its own
  until a release tag is cut, per this repo's own `README.md`).
- Re-opening any decision already settled in `tax-lane` PR #3472 (the
  block's functional scope, attributes, non-goals) — this is purely the
  two visual assets the spec left undesigned.

Candidates, not a verdict — `product` decides, per #257.
