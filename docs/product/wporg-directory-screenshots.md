# WordPress.org directory listing needs real screenshot assets

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-05, scheduled product loop, #314/#318).
Self-initiated. No new tax/domain fact introduced — this is pure
distribution/listing-readiness work, grounded in `wordpress.org`'s own
published plugin-asset documentation and the current, verified state of
`wp-plugin/` in `quineworks/tax-lane`.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`, `#6`, `#59`, `#63`: this run is scoped to
`quineworks/taxlane-wp` only, but the actual asset files have to land in
`quineworks/tax-lane:wp-plugin/assets/` (this repo is a generated,
force-pushed mirror with no `wp-plugin/` content of its own until a
release tag is cut, per this repo's own `README.md`). This spec and its
paired issue stay here; the paired issue hands the work to `cto` →
`tax-lane`, the same cross-repo routing `taxlane-wp#59`/`#63` already used.

## The gap (verified 2026-12-05)

- `wp-plugin/readme.txt`'s `== Screenshots ==` section already declares
  two numbered entries:
  1. "The Settings → TaxLane Calculators page, listing each calculator
     with its ready-to-copy shortcode."
  2. "A `[taxlane_calculator type=\"paye\"]` shortcode rendered on a live
     page."
- `wordpress.org`'s own plugin-asset documentation
  (`developer.wordpress.org/plugins/wordpress-org/plugin-assets/`) reads
  each `== Screenshots ==` line against a correspondingly-numbered
  `screenshot-N.png`/`.jpg`/`.gif` file in the plugin's `/assets`
  directory (or alongside `readme.txt`) and renders it on the directory
  listing page. **Neither file exists.** `wp-plugin/assets/` currently
  holds only `banner-1544x500.png`, `banner-772x250.png`,
  `icon-128x128.png`, `icon-256x256.png`, `css/`, `js/` — confirmed via
  `gh api repos/quineworks/tax-lane/contents/wp-plugin/assets` — no
  `screenshot-1.*` or `screenshot-2.*`.
- This is a different gap from the two other listing-readiness items
  already in flight: `taxlane-wp#1`/icon+banner (already built at source,
  `tax-lane#2720`/`PR#2725`/`#2731`, correctly parked CEO-gated) and
  `tax-lane#3496`/Plugin Check + `.pot` (in flight, `#3500`/`#3504`/`#3505`/
  `PR#3506`). Nobody has touched directory screenshots yet.
- A directory listing with a populated `== Screenshots ==` section in
  `readme.txt` but zero matching image files doesn't error — it just
  silently renders no screenshot gallery at all on the public listing
  page, which is a worse first impression than having no `==
  Screenshots ==` section to begin with (a reviewer or visitor sees text
  promising screenshots and gets nothing). Every comparable plugin
  checked in the prior specs' research (Bangladesh Income Tax Calculator,
  CalculatePilot) ships real screenshots on its listing page.

## What ships

Lands in `quineworks/tax-lane:wp-plugin/assets/`, no dependency on
`taxlane-wp` having any content yet.

- **`screenshot-1.png`** — the **Settings → TaxLane Calculators** admin
  page, showing the calculator list with ready-to-copy shortcodes (the
  exact UI `readme.txt` entry 1 already describes).
- **`screenshot-2.png`** — a `[taxlane_calculator type="paye"]` shortcode
  rendered on a live front-end page (the exact UI `readme.txt` entry 2
  already describes).
- **`screenshot-3.png`** (new, paired with a new third `readme.txt` entry:
  "The native TaxLane Calculator block in the block editor, with its
  calculator type, theme, language, and height controls.") — the block
  inserter/editor view of the "TaxLane Calculator" block added by
  `tax-lane#3391`/`tax-lane#3479`. The block shipped after the original
  two screenshot descriptions were written and is now the plugin's
  headline differentiator (per `docs/product/wordpress-plugin-gutenberg-
  block.md`'s own competitive research) — it deserves its own screenshot,
  not just a readme mention.
- **Capture method**: spin up a local `wp-env` instance (`wordpress.org`'s
  own documented local testing tool, already the method the Plugin Check
  spec's Part A recommends — no new dependency), install the built plugin
  zip, create one page with the PAYE shortcode and one with the block
  inserted, then use `agent/bin/render` against the local `wp-env` dev
  server URL to capture each screenshot. These are **real product UI**,
  not mockups or HTML candidates — matches how every comparable plugin's
  own listing screenshots are produced, and is a straightforward
  extension of the same `wp-env` setup the Plugin Check work already
  needs.
- Update `readme.txt`'s `== Screenshots ==` section to add the third
  entry described above, matching the new `screenshot-3.png`.

## Non-goals (explicit cut)

- **Not cutting the `wp-plugin-v*` release tag or submitting to
  `wordpress.org`.** Both stay exactly where `taxlane-wp#1` already left
  them — CEO-gated, untouched by this proposal.
- **Not a fourth/fifth screenshot of secondary features** (dark theme,
  locale switching, auto-resize). Three screenshots covering the plugin's
  three real surfaces (settings page, shortcode output, block editor) is
  enough to clear "the listing has real screenshots at all"; more can be
  added later as a cheap follow-up once the listing is live and gets real
  attention, not before.
- **Not touching the icon/banner assets** — those already exist and are
  correctly tracked separately (`taxlane-wp#1`).

## Test cases for the implementer

- `wp-plugin/assets/screenshot-1.png`, `screenshot-2.png`, and
  `screenshot-3.png` all exist, are real captures of the described UI
  (not placeholders), and are reasonably consistent in dimensions/aspect
  ratio with each other.
- `readme.txt`'s `== Screenshots ==` section has exactly three numbered
  entries, in the same order as the three files, and entry 3's wording
  matches what's actually captured.
- Running the three shortcode/block/settings-page UI flows against a
  fresh `wp-env` instance (plugin activated, no prior state) reproduces
  each screenshot without manual data setup beyond what the test case
  itself describes.

## MVP cut line (the one line to flag upward)

Ship all three screenshots in one pass — the marginal cost of the third
(block editor) screenshot is near zero once `wp-env` is already running
for the first two, and skipping it would leave the listing's headline
feature (the native block) with no visual proof on the directory page
while the shortcode and settings page both get one.
