# WordPress plugin: native Elementor widget for the TaxLane calculator

Status: **shipped** (tax-lane#3651/#3656/#3658/#3667, merged 2026-12-06;
`class-taxlane-elementor-widget.php` is live in `quineworks/tax-lane:
wp-plugin/includes/`). Stale "proposed" status corrected 2026-12-07
(scheduled product loop, `platform#314`/`#317`) — see `taxlane-wp#107`
for the separate finding that this and three sibling features aren't yet
in a tagged release, so this repo's own mirror/zip still lack them.
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]` at
the start of this run (2026-12-06, scheduled product loop,
`platform#314`/`#317`/`#318`; this repo doesn't even define an
`agent-product` label, confirmed via `gh label list`). Self-initiated,
grounded in fresh competitive research plus a direct read of the shipped
`[taxlane_calculator]` shortcode, `taxlane/calculator` Gutenberg block, and
Settings page code (verified 2026-12-06). No new tax/domain fact
introduced — this is plugin-distribution/UX scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#59`/`#63`/`#64`/`#65`/`#68`/`#71`/`#75`/
`#77`: this run is scoped to `quineworks/taxlane-wp` only. The fix has to
land in `quineworks/tax-lane:wp-plugin/includes/` (this repo is a
generated, force-pushed mirror with no independent commit history once a
`wp-plugin-v*` tag resyncs it — see `taxlane-wp#82`, filed this same run,
for why that resync has in fact already destroyed every prior spec doc
written directly here). This spec and its paired issue stay in this repo;
the paired issue hands implementation to `cto` → `tax-lane`, the same
cross-repo routing the prior specs listed above already used.

## The gap (verified 2026-12-06)

- Today the plugin ships three ways to place a calculator: the
  `[taxlane_calculator]` shortcode, a native **TaxLane Calculator**
  Gutenberg block (dropdown-driven: calculator type, theme, language,
  height — `taxlane-wp#60`), and the Settings → TaxLane Calculators page's
  ready-to-copy shortcode list. The readme's own claim for page builders is
  narrower: *"Works everywhere: the native block editor block, the classic
  editor, the block editor's generic Shortcode block, and any page builder
  that renders shortcodes (Elementor, Divi, and others)."* In practice,
  on Elementor specifically, that means dragging in Elementor's generic
  **Shortcode** widget and hand-typing
  `[taxlane_calculator type="paye" theme="dark" locale="ha"]` from memory
  or by tabbing back to the Settings page to copy a `type` value — none of
  the Gutenberg block's dropdown-driven `type`/`theme`/`locale`/`height`
  controls exist inside Elementor's own widget panel.
- **Elementor is the dominant WordPress page builder, not a niche one** —
  WordPress.org's own plugin API reports a `90/100` rating across 7,336+
  ratings (checked 2026-12-06 via `api.wordpress.org/plugins/info/1.0/
  elementor.json`); third-party 2026 roundups and Wikipedia's own entry
  both put active installs at 10M+, consistently described as the single
  most-used WordPress page builder. A meaningful share of the sites this
  plugin targets build pages in Elementor's own editor, not the native
  block editor — exactly the surface where today's experience is the
  weakest of the three.
- **The closest real comparator already ships a native Elementor widget.**
  `bangladesh-income-tax-calculator` — the same single-country tax-
  calculator comparator this repo's own prior specs (`taxlane-wp#59`,
  `#63`, `#65`) have already used — documents three integration routes on
  its own WordPress.org listing (checked 2026-12-06): a shortcode, a block-
  editor block with live preview, **and an Elementor widget** ("search the
  widget panel for 'Tax Calculator Bangladesh,' then set the title and
  theme in the widget settings," optional/gracefully absent when Elementor
  isn't installed). `Calcopolis` (calculator/form builder, checked
  2026-12-06) likewise ships a Gutenberg block, a native Elementor widget,
  and a shortcode as three parallel routes, not shortcode-only for
  Elementor. TaxLane is the only one of the three that makes an Elementor
  user drop down to raw shortcode-typing while its closest direct
  competitor gives Elementor users the same dropdown-driven settings panel
  non-Elementor users already get from the Gutenberg block.
- **WPBeginner's 2026 "Best Tax Calculator Plugins for WordPress" roundup**
  (checked 2026-12-06) judges tax-calculator plugins partly on how easily a
  non-technical site owner can configure one — its top pick is praised
  specifically for a "visual builder" and "premade templates" over raw
  shortcode editing. A native widget with the same visual, dropdown-driven
  configuration Elementor users already expect from every other widget on
  the canvas is squarely the kind of ease-of-configuration gap that roundup
  rewards.

## What ships

All of it lands in `quineworks/tax-lane:wp-plugin/`, mirroring the existing
`TaxLane_Block` pattern exactly (`wp-plugin/includes/class-taxlane-block.php`):
one new thin class that renders through the *same* shared code path, not a
second implementation of the embed.

- **A new `includes/class-taxlane-elementor-widget.php`**, defining
  `TaxLane_Elementor_Widget extends \Elementor\Widget_Base` (loaded only
  when `class_exists( '\Elementor\Widget_Base' )` — see Non-goals; this
  plugin has no hard Elementor dependency, same optional-integration
  discipline `TaxLane_Multilingual::current_page_locale()` already uses for
  Polylang/WPML via `function_exists()` guards).
  - `get_name()` → `taxlane-calculator`; `get_title()` → "TaxLane
    Calculator"; `get_icon()` → the same inserter glyph as the Gutenberg
    block's "colored tile" icon (`taxlane-wp#61`/`#62` Candidate B,
    `assets/js/block-editor.js`'s `inserterIcon`), registered as a proper
    Elementor icon font/SVG per Elementor's own widget-icon convention so
    the widget panel entry visually matches the block-inserter entry
    instead of using a generic dashicon; `get_categories()` → `general`
    (Elementor has no narrower stock "calculators" category to join).
  - `register_controls()` declares four controls in one "Calculator
    Settings" section, same four fields and same option shapes as the
    Gutenberg block's `InspectorControls` panel
    (`assets/js/block-editor.js`): a `SELECT` for **Calculator type**
    (options populated from `TaxLane_Catalog::get_cached()`, exactly the
    block's own `catalog.map(...)` source — no second fetch, no hardcoded
    list), a `SELECT` for **Theme** (`Site default` / `Light` / `Dark`), a
    `SELECT` for **Language** (`Site default` plus whichever locales the
    selected calculator's `locales` array supports — same
    `localesFor()`/`LOCALE_LABELS` logic as the block, re-implemented in
    PHP since Elementor's control registration is server-side, not a JS
    bundle), and a `NUMBER` for **Height (px)** (default `700`, same as
    `TaxLane_Shortcode::DEFAULT_HEIGHT`).
  - `render()` maps Elementor's `$this->get_settings_for_display()` onto
    the shortcode's attribute shape and calls
    `TaxLane_Shortcode::render( $atts )` directly — identical output,
    identical unknown-type/unsupported-locale admin notices, identical
    shared resize-script enqueue, to the shortcode and the Gutenberg block,
    since all three now call the same one method. No second rendering
    path to keep in sync.
- **Registration**: hook `TaxLane_Elementor_Widget::register()` onto
  Elementor's own `elementor/widgets/register` action (the current
  Elementor 3.5+ API; Elementor's own widget-registration docs are the
  reference, not a guess), called from `plugins_loaded` alongside the
  existing `TaxLane_Shortcode::init()`/`TaxLane_Settings_Page::init()`/
  `TaxLane_Block::init()` calls in `taxlane-calculators.php` — but only
  ever firing that hook registration if Elementor itself is active; on a
  site without Elementor, this is dead code that never runs, not a
  warning or a forced dependency.
- **readme.txt**: replace the current "any page builder that renders
  shortcodes (Elementor, Divi, and others)" line with two sentences —
  Elementor now gets its own native widget (named, with the dropdown
  controls listed), while Divi/Beaver Builder/others remain
  shortcode-based as before (no native widget proposed for those in this
  spec — see Non-goals). Add one FAQ entry: "Does this plugin have a
  native Elementor widget?" mirroring the existing Polylang/WPML FAQ
  entry's shape.
- **A fourth WP.org screenshot** (this repo's `assets/screenshot-4.png` +
  a `== Screenshots ==` entry) showing the widget's settings panel inside
  Elementor's editor — same "show, don't just claim" precedent
  `taxlane-wp#64` already set for the other three screenshots.

## Non-goals (explicit cut)

- **No native widget for Divi, Beaver Builder, or any other page
  builder.** Elementor's install-base size and its closest comparator
  already shipping this exact feature are what justify the build cost
  here; no comparable evidence currently supports doing the same for a
  second page builder in this pass. Divi/Beaver Builder users keep today's
  shortcode-in-a-text-module path, unchanged. A future dispatch can revisit
  this if real demand surfaces (e.g. a feedback-table submission once
  `docs/product/feedback-suggest-a-calculator.md` ships, per
  `memory/reference/product-scheduled-dispatch.md`'s sweep).
- **No live iframe preview inside Elementor's editor canvas.** Same
  reasoning the Gutenberg block spec already applied to its own canvas
  (`docs/product/wordpress-plugin-gutenberg-block.md` Non-goals, cited via
  `class-taxlane-block.php`'s own render-callback docblock): a third-party
  origin loading on every settings change inside wp-admin is a real
  cross-origin/performance cost for no MVP benefit. Elementor's own
  `render()` output is the same static embed every other surface already
  renders — a site owner previews it the same way they'd preview any other
  Elementor widget's real output, by viewing the page.
- **No change to the existing shortcode or Gutenberg block.** This is a
  third parallel entry point onto the same `TaxLane_Shortcode::render()`
  path, not a replacement or a behavior change for either existing
  surface.
- **No Elementor Pro-only functionality.** Every control and the widget
  itself must work on free Elementor, matching the plugin's own "zero
  configuration, zero paid dependencies" positioning; nothing here is
  gated behind Elementor Pro.

## Test cases for the implementer

- On a site with Elementor active: the widget panel lists "TaxLane
  Calculator" under a search for "TaxLane", "Tax Calculator", or
  "calculator" (parity with the Gutenberg block's own inserter-search
  terms); dragging it onto the canvas and publishing the page renders the
  same iframe markup a `[taxlane_calculator type="paye"]` shortcode with
  equivalent attributes would.
- Changing **Calculator type** in the widget panel updates the **Language**
  control's available options to that calculator's own `locales` list,
  same behavior as the block's `onChangeType()` — selecting a calculator
  that doesn't support the currently-chosen language resets it to "Site
  default" rather than silently carrying over an unsupported code.
- Leaving **Theme**/**Language** at "Site default" on an instance follows
  `TaxLane_Settings_Page::default_theme()`/`default_locale()` (and, for
  language, Polylang/WPML's current-page locale ahead of the site-wide
  default, exactly as `TaxLane_Shortcode::resolve_locale_path()` already
  resolves it for the shortcode and block) — no divergent fallback order
  for the Elementor surface.
- Selecting an invalid/removed `type` (e.g. the catalog refreshed and
  dropped an id an already-published widget instance still references)
  shows the same admin-only "unknown type" notice as the shortcode/block,
  to a logged-in editor only; a logged-out visitor sees nothing, matching
  `TaxLane_Shortcode::admin_notice_unknown_type()`'s existing behavior.
- On a site **without** Elementor active: no fatal error, no admin notice,
  no PHP warning in the debug log — `class_exists( '\Elementor\Widget_Base'
  )` being false means `TaxLane_Elementor_Widget` is never defined or
  hooked at all, and nothing else about the plugin changes.
- `composer test`'s existing PHPUnit suite still passes unchanged (no
  behavior change to `TaxLane_Shortcode::render()` itself — the new class
  is a caller of it, not an editor of it).
