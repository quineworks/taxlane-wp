# WordPress plugin: native sidebar/footer widget (`WP_Widget`) for the TaxLane calculator

Status: **proposed**. Owner: `product`.

Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]` at
the start of this run (2026-12-08, scheduled product loop, `platform#314`/
`#317`); this repo doesn't define an `agent-product` label at all (`gh
label list`, same run), and `taxlane-wp` has zero open issues of any kind
(the one tracked issue, `#112`, closed earlier the same day). Self-
initiated, grounded in fresh competitive/market research plus a direct
read of the shipped `[taxlane_calculator]` shortcode, `taxlane/calculator`
Gutenberg block, Elementor widget, and Settings page code (verified
2026-12-08). No new tax/domain fact introduced — this is plugin-
distribution/UX scope, same category as the Elementor-widget and
template-tag specs before it.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as every prior spec in this directory (`taxlane-wp#1`/`#59`/
`#63`/`#64`/`#65`/`#68`/`#71`/`#75`/`#77`/`#94`/`#100`/`#102`/`#108`/
`#111`): this run is scoped to `quineworks/taxlane-wp` only. The fix has
to land in `quineworks/tax-lane:wp-plugin/includes/` (this repo is a
generated, force-pushed mirror — `taxlane-wp#82`). This spec and its
paired issue stay in this repo; the paired issue hands implementation to
`cto` → `tax-lane`, the same cross-repo routing the prior specs used. No
tax-lane-side (main site/catalog) change is needed at all — everything
here is pure `wp-plugin/` code reading the catalog that's already fetched
and cached, the same self-contained shape the Elementor widget and
template-tag specs had.

## The gap (verified 2026-12-08)

- The plugin ships four placement routes today: the `[taxlane_calculator]`
  shortcode, a native **TaxLane Calculator** Gutenberg block
  (`taxlane-wp#60`), a native Elementor widget (`taxlane-wp#84`-`#92`), and
  a zero-syntax paste-link auto-embed (`taxlane-wp#94`). **None of them is
  a sidebar/footer widget-area route that doesn't require either the block
  editor's own Widgets screen or hand-typing a shortcode into core's
  generic "Shortcode" widget.**
- Since WordPress 5.8 (this plugin's own `Requires at least`), the
  **Widgets** screen itself is block-based, so the Gutenberg block already
  works there in principle — but only on a site that kept that default.
  WordPress.org's own official **Classic Widgets** plugin, maintained by
  the WordPress core team specifically to let site owners revert to the
  pre-5.8 widgets screen, has **2,000,000 active installs** (checked
  2026-12-08 via `api.wordpress.org/plugins/info/1.2/?action=
  plugin_information&request[slug]=classic-widgets`, `active_installs:
  2000000`, 98% positive rating across 274 reviews) — a large, durable
  population of real WordPress sites where the Gutenberg block's own
  widget-area route **does not exist at all**. On every one of those
  sites, a site owner who wants a "PAYE calculator" in a sidebar or footer
  today has exactly one option: core's generic "Shortcode" widget,
  hand-typing `[taxlane_calculator type="paye"]` from memory or by
  tabbing back to the Settings page to copy a `type` value — the exact
  same raw-shortcode friction the Elementor-widget spec (`docs/product/
  wordpress-plugin-elementor-widget.md`) already identified and fixed for
  Elementor's canvas, just on a different surface.
- **A native `WP_Widget` class also pays off on block-widget sites,
  independent of the Classic Widgets install base.** WordPress core wraps
  every third-party classic widget in a "Legacy Widget" block
  automatically, so a `register_widget()`'d TaxLane widget would appear as
  a selectable, dropdown-driven option in the block-based Widgets screen
  too — a second, equally-easy way to reach a sidebar/footer from the
  *same* editor the Gutenberg block already lives in, not a
  Classic-Widgets-only feature.
- **Sidebars and footers are a natural placement for this specific
  product.** A finance/accounting blog, an HR consultancy's site, or a
  Nigerian SME's "resources" page commonly runs a persistent "Quick PAYE
  calculator" or "VAT calculator" promo in its sidebar or footer across
  every post — unlike the Elementor widget or the block, which place a
  calculator inside page content, a widget area is the one place a
  calculator shows up on *every* page of a site at once with a single
  configuration step, which is exactly the kind of persistent-utility
  placement WPBeginner's 2026 "Best Tax Calculator Plugins for WordPress"
  roundup calls out when it favors tools reviewers can configure once and
  forget (same roundup already cited in the Elementor-widget spec).
- **No comparator evidence either way** — `bangladesh-income-tax-
  calculator` and `Calcopolis` (this repo's established direct comparators,
  checked again 2026-12-08) ship a shortcode, a block, and an Elementor
  widget each, but neither documents a dedicated sidebar-widget class.
  This spec's justification rests entirely on the Classic Widgets
  install-base number and the Legacy-Widget-block side benefit above, not
  on "a comparator already does this" — called out explicitly since the
  Elementor-widget spec leaned on comparator precedent and this one
  doesn't have that same leg to stand on.

## What ships

Lands in `quineworks/tax-lane:wp-plugin/`, mirroring the existing
`TaxLane_Block`/`TaxLane_Elementor_Widget` pattern exactly: one new thin
class that renders through the *same* shared code path, not a second
implementation of the embed.

- **A new `includes/class-taxlane-classic-widget.php`**, defining
  `TaxLane_Classic_Widget extends WP_Widget` (WordPress's own base widget
  class — always loaded by WP core by the time `widgets_init` fires, no
  `class_exists()` guard needed, unlike the Elementor widget's optional
  integration).
  - Constructor registers with id base `taxlane_calculator`, name
    `__( 'TaxLane Calculator', 'taxlane-calculators' )`, and a
    `widget_description` naming the same four controls below, following
    WP core's own `WP_Widget` constructor convention
    (`parent::__construct( ... )`).
  - `form( $instance )` renders five fields in the widget-settings panel:
    a free-text **Title** field (standard `WP_Widget` convention — every
    core/third-party widget has one; empty by default, matching the block/
    Elementor widget's own lack of a heading), then the same four fields
    as the Elementor widget's "Calculator Settings" section — a `<select>`
    for **Calculator type** (options from `TaxLane_Catalog::get_cached()`,
    no second fetch), a `<select>` for **Theme** (`Site default` / `Light`
    / `Dark`), a `<select>` for **Language** (`Site default` plus whichever
    locales the currently-saved `type`'s `locales` array supports, same
    `locales_for()` logic `TaxLane_Settings_Page` already has — falls back
    to `['en']` when no type is saved yet), and a number input for
    **Height (px)** (default `700`).
  - `update( $new_instance, $old_instance )` sanitizes and persists all
    five fields — `sanitize_text_field()` for the title, `sanitize_key()`
    for type/theme/locale (same whitelist discipline
    `TaxLane_Settings_Page::sanitize_default_theme()`/
    `sanitize_default_locale()` already applies, re-used directly rather
    than re-implemented), `absint()` for height.
  - `widget( $args, $instance )` prints `$args['before_widget']`, the
    widget title (via `$args['before_title']`/`after_title`, only when
    non-empty — standard `WP_Widget` convention, e.g. `WP_Widget_Pages`),
    the result of `TaxLane_Shortcode::render( $atts )` with `$instance`
    mapped onto the shortcode's attribute shape exactly like
    `TaxLane_Block::to_shortcode_atts()` already does, then
    `$args['after_widget']` — identical embed output (including the
    unknown-type/unsupported-locale admin notices, shown only to the
    logged-in visitor viewing that widget area, and the shared
    resize-script enqueue) to every other surface, since this is now a
    fourth caller of that one method.
- **Registration**: `register_widget( 'TaxLane_Classic_Widget' )` hooked
  onto WordPress's own `widgets_init` action, called from
  `taxlane-calculators.php` alongside the existing `plugins_loaded`
  callback's `TaxLane_Shortcode::init()`/etc. calls (a sibling
  `add_action( 'widgets_init', ... )`, not nested inside the existing
  closure, since `widgets_init` fires independently of `plugins_loaded`'s
  own timing).
- **`tests/wp-stubs.php`**: add a minimal `WP_Widget` stub (constructor
  storing `id_base`/`name`/`widget_options`, plus a no-op
  `register_widget()` global function) — the same kind of addition
  `tests/elementor-stubs.php` already made for `\Elementor\Widget_Base`,
  so `TaxLaneClassicWidgetTest.php` can instantiate the real class under
  `composer test` without a full WordPress install.
- **readme.txt**: one new Features bullet ("A native **TaxLane Calculator**
  widget for the Appearance → Widgets screen — the same Calculator type,
  Theme, Language, and Height controls as the block and Elementor widget,
  for sidebars and footers; works on both the block-based Widgets screen
  (as a Legacy Widget) and the classic Widgets screen, including sites
  running the official Classic Widgets plugin."), one new FAQ entry ("Can I
  add a calculator to my sidebar or footer widget area?"), one Changelog
  line.
- **A sixth WP.org screenshot** (`assets/screenshot-6.png` + a
  `== Screenshots ==` entry) showing the widget's settings panel in the
  classic Widgets screen — same "show, don't just claim" precedent
  `taxlane-wp#64` set for the other surfaces.

## Non-goals (explicit cut)

- **No live preview inside the widget-editing panel.** Same reasoning the
  Gutenberg block and Elementor widget specs already applied to their own
  canvases: a third-party-origin iframe loading on every settings change
  inside wp-admin is a real cross-origin/performance cost for no MVP
  benefit. A site owner previews the real output the same way they'd
  preview any other widget, by viewing the page.
- **No change to the existing shortcode, block, Elementor widget, or
  paste-link embed.** This is a fourth parallel entry point onto the same
  `TaxLane_Shortcode::render()` path, not a replacement or a behavior
  change for any existing surface.
- **No WP Multisite network-wide widget-area provisioning** (e.g.
  auto-adding the widget to every site in a network). No evidence this
  plugin's install base skews multisite; out of scope absent that
  evidence.
- **No new catalog/tax-lane-side work.** Everything here reads the catalog
  this plugin already fetches and caches; no new field, no new endpoint.

## Test cases for the implementer

- `register_widget( 'TaxLane_Classic_Widget' )` is called on `widgets_init`
  — "TaxLane Calculator" appears in the classic Widgets screen's available-
  widgets list, and as a "Legacy Widget" block option (named "TaxLane
  Calculator") in the block-based Widgets screen.
- Saving a widget instance with **Calculator type** = `paye`, **Theme** =
  `Light`, **Language** = `Site default`, **Height** = `800` and no title
  renders the same iframe markup a `[taxlane_calculator type="paye"
  theme="light" height="800"]` shortcode would — no `before_title`/
  `after_title` markup printed when the title field is empty.
- Changing **Calculator type** in `form()` updates the **Language**
  dropdown's rendered options to that type's own `locales` list on the next
  page load (server-rendered, not live-JS, unlike the block/Elementor
  controls — `form()` only re-renders on save, which is an acceptable,
  explicitly-noted difference from the JS-driven block/Elementor controls,
  not a bug).
- Leaving **Theme**/**Language** at "Site default" resolves through
  `TaxLane_Settings_Page::default_theme()`/`default_locale()` and, for
  language, Polylang/WPML's current-page locale ahead of the site-wide
  default — identical fallback order to every other surface, confirmed by
  reusing `TaxLane_Shortcode::render()` directly rather than re-implementing
  resolution.
- An instance referencing a `type` the catalog has since dropped shows the
  same admin-only "unknown type" notice as the shortcode/block/Elementor
  widget, visible only to a logged-in user who can `edit_posts` and who is
  viewing a page where that widget area renders; a logged-out visitor sees
  nothing.
- `update()` rejects/sanitizes a tampered POST value the same way
  `TaxLane_Settings_Page::sanitize_default_theme()`/
  `sanitize_default_locale()` already do — an invalid `theme`/`locale`
  degrades to `''`/`'en'` rather than persisting unsanitized input.
- `composer test`'s existing PHPUnit suite still passes unchanged (no
  behavior change to `TaxLane_Shortcode::render()` itself — the new class
  is a caller of it, not an editor of it); the new `WP_Widget` stub doesn't
  change behavior for any other test file.

## Definition of done

- `TaxLane_Classic_Widget` ships, registered on `widgets_init`, rendering
  through `TaxLane_Shortcode::render()` with no duplicated attribute-
  parsing or notice logic.
- New `tests/TaxLaneClassicWidgetTest.php` passes; `composer test` suite
  otherwise unchanged/green.
- readme.txt bullet + FAQ entry + changelog line added; screenshot-6
  captured and referenced.
- Ships in the next `wp-plugin-v*` tag so this mirror (`taxlane-wp`) picks
  it up (`taxlane-wp#107`'s untagged-features gap already flagged
  separately — this spec doesn't re-raise it, just notes the same release
  step applies here).
