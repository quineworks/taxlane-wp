# readme.txt promises WP.org screenshots 5, 6, and 7 that don't exist anywhere

Found during a `taxlane-wp`-scoped design-loop run's component-level pass,
checking the WordPress.org directory assets for staleness against the
real source of truth (`tax-lane:wp-plugin/`).

## What happened

`tax-lane:wp-plugin/readme.txt`'s `== Screenshots ==` section (fetched via
`gh api repos/quineworks/tax-lane/contents/wp-plugin/readme.txt`,
`Stable tag: 1.4.0`) describes **seven** screenshots:

1. The Settings page listing each calculator with its shortcode.
2. A shortcode rendered on a live page.
3. The block editor's TaxLane Calculator block controls.
4. The Elementor widget's settings panel.
5. The block inserter's Patterns tab, TaxLane Calculators category open.
6. The classic Widgets screen's TaxLane Calculator widget settings panel.
7. The consent-gated "Load calculator" placeholder next to the Settings
   toggle that enables it.

But `gh api repos/quineworks/tax-lane/contents/wp-plugin/assets` lists
only `screenshot-1.png` through `screenshot-4.png` — **#5, #6, and #7 have
no backing image file anywhere**, not in `tax-lane` (the real source) and
not in this mirror (which is additionally a release behind: its own
`readme.txt` only lists 1-5 and its `includes/` is missing
`class-taxlane-classic-widget.php` entirely, pending the next
`wp-plugin-v*` tag).

Each of the three missing screenshots was an explicit, named deliverable
in its own feature's spec — `docs/product/wordpress-plugin-block-
patterns.md` ("A new `== Screenshots ==` entry showing the Patterns tab
with the new category open"), `-classic-widget.md` ("A sixth WP.org
screenshot... showing the widget's settings panel"), and
`-consent-gated-loading.md` ("A sixth WP.org screenshot showing the
placeholder... next to the Settings-page toggle") — each citing the same
"show, don't just claim" precedent `taxlane-wp#64` set. All three features
shipped (readme.txt's own Changelog confirms 1.1.0/1.3.0/1.4.0 are live);
only the promised screenshot step was skipped each time. A WordPress.org
directory listing describing a screenshot with nothing behind it is worse
than not mentioning one at all — a reviewer or installer who clicks
through finds a gap where a numbered image should be.

## The fix

Three new mockup HTML files in this directory, each rendered to a PNG via
`agent/bin/render`, read back to confirm they show what the readme
describes:

- `screenshot-5-mockup.html` / `screenshot-5-regenerated.png` — the block
  inserter's Patterns tab, TaxLane Calculators category open, showing both
  patterns. Copy/titles ("Nigeria PAYE Calculator" / "Work out take-home
  pay after PAYE, pension, and NHF deductions." etc.) copied verbatim from
  `includes/class-taxlane-block-patterns.php`'s `register()`/
  `section_content()`.
- `screenshot-6-mockup.html` / `screenshot-6-regenerated.png` — the
  classic Widgets screen with the TaxLane Calculator widget's settings
  panel expanded (Title, Calculator type, Theme, Language, Height).
  Field labels/order copied verbatim from `class-taxlane-classic-
  widget.php`'s `form()`.
- `screenshot-7-mockup.html` / `screenshot-7-regenerated.png` — a two-pane
  frame: the live front-end "Load calculator" placeholder on the left
  (markup/copy verbatim from `class-taxlane-shortcode.php`'s
  `render_placeholder()`) and the Settings page's "Require cookie consent"
  checkbox + "Consent category" select on the right (verbatim from
  `class-taxlane-settings-page.php`'s `render_page()`), so the one frame
  shows both the feature and the toggle that enables it, as the readme
  description and the original spec both ask for.

WP-admin/block-editor chrome in all three (top bar, sidebar, inserter
popover, widgets-screen columns) is a hand-built approximation of core
WordPress's own look, close enough for a directory screenshot's
surrounding context — not a copy of any proprietary asset, same convention
every prior mockup in `docs/design/` here has used.

No aesthetic decision is being made here — these are factual illustrations
of already-shipped, already-specified markup, not a new design candidate
product gets to pick between (candidates-not-verdict doesn't apply the
same way it does for the CSS findings elsewhere in this directory).

## How to apply (cto → tax-lane, not a taxlane-wp commit)

Same cross-repo routing `taxlane-wp#116` already established for
`screenshot-1.png`: commit the three regenerated PNGs to
`tax-lane:wp-plugin/assets/screenshot-5.png`, `-6.png`, and `-7.png` (the
real mirror source) directly, as a normal `tax-lane` PR — a commit to only
this repo's `assets/` gets silently discarded by the next `wp-plugin-v*`
tag's subtree-split force-push (`taxlane-wp#82`/`#116`). No readme.txt
text change is needed at the source (`tax-lane:wp-plugin/readme.txt`
already describes all seven correctly) — only this mirror's own
`readme.txt` needs its existing #5 entry plus two new #6/#7 entries, and
that already lands automatically on the next tag resync once `#6`
(classic widget) and the rest of `1.3.0`/`1.4.0` are tagged.
