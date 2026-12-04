# WordPress plugin: bring the native Gutenberg block forward, pre-launch

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-04, scheduled product loop). This is a
self-initiated addendum to the already-shipped
`tax-lane:docs/product/wordpress-calculator-plugin.md` spec (status:
shipped, PR#2708), triggered by fresh competitive research, not a new
tax/domain fact.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`, `#6`, and `#20`: this run is scoped to
`quineworks/taxlane-wp` only. The actual implementation — a new
`block.json` + `render_callback` in `wp-plugin/includes/` — has to land
in `quineworks/tax-lane`, the plugin's real source (this repo is a
generated, force-pushed mirror with no `wp-plugin/` content of its own
until a release tag is cut, per this repo's own `README.md`). This spec
and its paired issue stay here; the paired issue hands the implementation
to `cto` → `tax-lane`, the same cross-repo routing `taxlane-wp#20` already
used for `tax-lane#3391`/`PR#3392`.

## Current state (verified 2026-12-04)

- The plugin (`wp-plugin/` in `tax-lane`, mirrored here) shipped
  `[taxlane_calculator type="paye" theme="dark" height="800" locale="ha"]`
  — a shortcode usable in the classic editor, the block editor's generic
  **Shortcode** block, and any shortcode-rendering page builder
  (Elementor, Divi). There is no native Gutenberg block.
- The original spec
  (`tax-lane:docs/product/wordpress-calculator-plugin.md`, "Non-goals")
  explicitly cut a native block from v1: *"a legitimate fast-follow once
  the shortcode version has real install numbers to justify the extra
  surface."* That gate assumed peer country-specific tax-calculator
  plugins ship shortcode-only too, and that a block is an earned upgrade,
  not table stakes. See below — that assumption no longer holds.
- The plugin itself is **still unreleased**: no `wp-plugin-v*` tag has
  ever been cut (`taxlane-wp#1`, CEO-gated, parked), so
  `taxlane.ng/developers`' download card still shows "Not yet available"
  (`taxlane-wp#20`, fixed/confirmed 2026-11-09). This means the block
  proposed here ships **before** the plugin's first public release, not
  as a v1.1 update to an already-reviewed listing.

## The opportunity (fresh competitive research, 2026-12-04)

- **`wordpress.org/plugins/bangladesh-income-tax-calculator`** — the
  closest real comparator to TaxLane's plugin that exists today: a free,
  single-country income-tax calculator plugin, same shape (shortcode,
  optional `theme`, informational-only disclaimer). It ships **three**
  integration surfaces at v1.0.0, not one: a shortcode, a native block
  searchable in the block inserter with `title`/`theme` controls in the
  block settings panel, and a dedicated Elementor widget (gracefully
  absent when Elementor isn't active). One Taiwanese plugin-directory
  mirror noted it has few or no installs and no ratings yet — so this
  comparator built the block **before** proving demand, not after, which
  is exactly the opposite order the original spec's gate assumed.
- **`CalculatePilot`** (general WP calculator plugin, broader category
  than tax-specific) ships a Gutenberg block, a classic widget, a
  universal shortcode, *and* a native Elementor widget as its baseline
  feature set, not a paid-tier upsell (via WPBeginner/JetFormBuilder
  comparison roundups, 2026-12-04 search).
- **Still no Nigeria-specific competitor exists** on `wordpress.org`
  (re-confirmed 2026-12-04 — same gap the original spec found in
  2026-10-06; closest hits are Bangladesh/Pakistan/India single-country
  tax tools, none for Nigeria). TaxLane is not racing a rival feature
  set; it's about to make its first impression on `wordpress.org`'s
  manual human reviewer and on directory search, where "Shortcode block
  only" now reads as a half-finished submission next to the category's
  current norm.
- **No calendar cost to building this now.** The original spec's own
  Distribution section already established that building the plugin
  isn't blocked on `wordpress.org`'s review queue or the separate
  `wp-plugin-v*` tag-cut decision (`taxlane-wp#1`, still correctly
  CEO-gated and untouched by this proposal) — engineering can ship this
  in parallel, the same way the shortcode + settings page + `.zip`
  fallback already did.

## What ships

A single new Gutenberg block, **"TaxLane Calculator"** (namespace
`taxlane/calculator`), registered via `block.json` +
`register_block_type()` in a new `wp-plugin/includes/class-taxlane-block.php`,
alongside the existing shortcode (not replacing it — the shortcode stays
for classic-editor/page-builder use, same as the Bangladesh comparator
keeps its own shortcode alongside its block).

- **Block inserter entry**: category "Widgets", icon reusing the plugin's
  existing icon asset, searchable as "TaxLane Calculator" / "Tax
  Calculator" / "PAYE".
- **Edit (editor UI) controls**, in the block settings sidebar — one
  control per existing shortcode attribute, so there is no feature gap
  between the block and the shortcode:
  - **Calculator type**: a `<SelectControl>` populated from the exact
    same cached catalog data the Settings page's dropdown and
    `TaxLane_Catalog::refresh()` already fetch (`taxlane.ng/embeddable-
    calculators.json`, 24h WP transient) — no new endpoint, no second
    hardcoded list, same single-source-of-truth discipline the original
    spec required for the shortcode.
  - **Theme**: a 3-way `<SelectControl>` (Auto / Light / Dark), mapped
    1:1 to the shortcode's `theme` attribute.
  - **Locale**: a `<SelectControl>` populated from the selected
    calculator's own `locales` array (English always first/default) —
    mirrors `TaxLane_Shortcode::resolve_locale_path()`'s existing
    supported-locales check, so a type/locale combo the block lets you
    pick is always one the backend can actually render.
  - **Height**: a `<NumberControl>`, default `700`, same as the
    shortcode's default.
- **Editor-canvas preview**: a static placeholder card (calculator title
  + "Calculator preview renders on the published page" note), **not** a
  live iframe of `taxlane.ng` rendered inside `wp-admin` — loading a
  third-party origin's iframe inside the block editor canvas on every
  keystroke is a real cross-origin/performance cost for no MVP benefit;
  this keeps the original spec's already-decided "no live canvas preview"
  cut, only bringing the block *mechanics* forward, not the heavier
  live-preview feature.
- **Save/render**: the block's `render_callback` builds the exact
  `[taxlane_calculator type="..." theme="..." height="..." locale="..."]`
  shortcode string from its attributes and calls
  `TaxLane_Shortcode::render()` directly — one rendering code path for
  both surfaces, so a future change to the iframe markup or resize
  protocol (Part C of the original spec) can't drift between "block
  output" and "shortcode output" the same way `EMBEDDABLE_CALCULATOR_PATHS`
  and the `/embed` gallery once did (tax-lane#2690/platform#3322).
- **Attribution**: unchanged — the block's rendered output is the
  shortcode's rendered output, so the non-removable "Calculator by
  TaxLane" footer link ships automatically, nothing new to build or
  verify here.

## Non-goals (explicit cut, unchanged from the original spec unless noted)

- **No live editor-canvas preview** — see above; this is the actual
  "fast-follow" now deliberately deferred again, distinct from the block
  *registration* mechanics this spec brings forward.
- **No native Elementor/Divi widgets.** Both page builders already
  render the shortcode correctly via their own Shortcode/HTML
  elements, and now also via WordPress's block editor integration where
  applicable (Elementor's "Editor" widget type can embed arbitrary
  blocks). A dedicated native widget per builder remains extra polish,
  same reasoning the original spec gave, not required for the block to
  function. (This is the one place TaxLane's plugin will still trail the
  Bangladesh comparator's Elementor widget — call it out honestly as a
  real, accepted gap rather than silently matching feature-for-feature.)
- **No per-site analytics/usage dashboard** — unchanged cut from the
  original spec; out of scope here too.
- **No classic (widgets.php) sidebar widget.** Gutenberg's own "Legacy
  Widget" block already lets a classic-widget area host any block,
  including this one, on any theme still running the widgets screen —
  a second, separate widget registration would be pure duplication.

## Test cases for the implementer

- Block inserted with only "Calculator type" set (PAYE) → renders
  identically to `[taxlane_calculator type="paye"]` on the published
  page (same iframe `src`, height, attribution footer).
- Block with Theme = Dark, Height = 800, Calculator type =
  `lagos-land-use-charge` → iframe `src` includes `&theme=dark`, `height`
  attribute is `800` (state calculator, not a federal one — same
  non-hardcoded-list check the original spec's test cases required for
  the shortcode).
- Block with Locale = Hausa on a calculator whose catalog entry has no
  `locales` key (a cache fetched before locale support shipped) → falls
  back to English with the same admin-only "not available in this
  locale" notice `TaxLane_Shortcode::resolve_locale_path()` already
  renders for the shortcode — confirms the block doesn't bypass that
  guard.
- Two "TaxLane Calculator" blocks on the same page, different calculator
  types → both resize independently; the shared resize-listener script
  (`assets/js/resize-listener.js`) is enqueued exactly once, same
  dedupe behavior already verified for the shortcode.
- Catalog fetch failure / empty cached catalog → the block's "Calculator
  type" dropdown in the editor shows a clear "couldn't load calculator
  list" state rather than an empty/broken `<SelectControl>`; an
  already-published page with a block instance keeps rendering from its
  saved attributes regardless (same "shortcode doesn't depend on a live
  fetch at render time" guarantee the original spec required).
- Plugin deactivated and reactivated with existing "TaxLane Calculator"
  blocks already saved in post content → blocks still render correctly
  on the front end (block markup/attributes persist in post content
  independent of the PHP registration being temporarily absent, same as
  any WP block).

## MVP cut line (the one line to flag upward)

Ship the block's registration/attributes/render-callback mechanics now,
reusing the shortcode's rendering code path entirely — explicitly **not**
the live editor-canvas preview, which stays cut for the same reason the
original spec cut it (real cross-origin/performance cost, no MVP
benefit). This closes the one concrete, evidence-backed gap between
TaxLane's still-unreleased submission and the current `wordpress.org`
norm for this exact plugin category, at zero calendar cost since it
doesn't block or get blocked by the separate CEO-gated release-tag
decision (`taxlane-wp#1`).
