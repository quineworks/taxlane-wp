# WordPress plugin: a PHP template tag for theme developers

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — this repo doesn't define an
`agent-product` label at all (confirmed via `gh label list --repo
quineworks/taxlane-wp`) and `gh issue list --repo quineworks/taxlane-wp
--state open` returned `[]` at the start of this run (2026-12-07,
scheduled product loop, `platform#314`/`#317`/`#318`). Self-initiated,
grounded in a direct read of this plugin's own `TaxLane_Shortcode::render()`
(the one shared rendering path the shortcode, Gutenberg block, Elementor
widget, and paste-link handler already all converge on) plus competitive
research below. No new tax/domain fact introduced — this is
plugin-distribution/UX scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as every prior spec in this repo (`taxlane-wp#59`/`#63`/`#65`/
`#68`/`#71`/`#75`/`#77`/`#83`/`#93`/`#100`/`#102`/`#108`): this run is
scoped to `quineworks/taxlane-wp` only. Unlike several of those priors,
this feature needs **no change outside this plugin at all** — it's a new
thin wrapper around code that already lives entirely in
`wp-plugin/includes/`. But the file it adds still has to land in
`quineworks/tax-lane:wp-plugin/includes/` (the real source of truth; this
repo is a generated, force-pushed `git subtree split` mirror per
`taxlane-wp#82` — only `docs/product/` and `docs/design/` are preserved
across a `wp-plugin-v*` resync, not plugin PHP), so the spec and its
paired issue still stay here and hand implementation to `cto` → `tax-lane`,
the same cross-repo routing every prior spec above already used.

## The gap (verified 2026-12-07)

- Today this plugin ships **four** placement routes for a theme/page
  author editing content in wp-admin: the `[taxlane_calculator]`
  shortcode, a native Gutenberg block, a native Elementor widget, and a
  paste-a-link auto-embed. All four are aimed at someone editing a page or
  post. There is **no documented route for a theme developer** who wants
  to hardcode a calculator into a template file (e.g. a child theme's
  `page-tax-tools.php`, or a landing-page template built for a client site)
  — the only option is `echo do_shortcode( '[taxlane_calculator
  type="paye"]' )`, which works but is undocumented (the readme never
  mentions `do_shortcode()` at all) and is not how WordPress plugin
  developers idiomatically expose PHP-level integration.
- **WordPress's own developer guidance ranks a direct PHP call above
  `do_shortcode()`.** Per a developer walkthrough of this exact pattern
  (checked 2026-12-07): "If a plugin offers both a shortcode and a PHP
  function, prioritize using the PHP function [...] calling a PHP function
  directly is more performance-friendly. [...] use `do_shortcode()`" only
  "when no PHP function exists." A plugin that only ever offers
  `do_shortcode()` as its theme-integration story is, by this standard,
  incomplete — it's asking every theme developer to fall back to the
  slower, less-discoverable escape hatch because the fast path doesn't
  exist.
- **A real, named comparator already ships exactly this.** Ecreate's
  WordPress.org-listed loan/mortgage/BMI calculator plugin (checked
  2026-12-07) documents a shortcode, a Gutenberg block, an Elementor
  widget — the same three routes TaxLane already has — **plus a fourth: a
  template tag for theme files**, called directly as `eccalc_calculator(
  'loan' )`. TaxLane currently matches that comparator on three of four
  routes and is missing the one aimed specifically at theme/template-level
  integration, the exact audience a WordPress tax-calculator plugin
  installed on an accountant's or SME's custom-themed site is likely to
  include.
- **This plugin's own architecture already makes the fix nearly free.**
  `TaxLane_Shortcode::render( array $atts )` is already the one shared
  method the shortcode, the Gutenberg block (`class-taxlane-block.php`),
  and the Elementor widget (`class-taxlane-elementor-widget.php`) all call
  for their actual output — a template tag is a fourth caller of the same
  method, not a new rendering path to keep in sync.

## What ships

- **A new global function `taxlane_calculator( array $atts = array(), bool
  $echo = true )`**, defined in a new `includes/template-tags.php`
  (loaded from `taxlane-calculators.php` alongside the existing
  `includes/*.php` requires), guarded with `function_exists(
  'taxlane_calculator' )` before definition — standard WordPress
  template-tag defensive convention, in case another active plugin
  happens to define the same function name first.
  - `$atts` takes the exact same keys as the shortcode's own attributes —
    `type`, `theme`, `height`, `locale` — and is passed straight to
    `TaxLane_Shortcode::render( $atts )`. No second attribute-parsing
    implementation; one call site, same defaults
    (`TaxLane_Shortcode::DEFAULT_HEIGHT`, etc.), same unknown-type/
    unsupported-locale admin-only notices, same site-wide-default/
    Polylang/WPML locale fallback order as every other surface.
  - `$echo` defaults to `true` — matching the convention of WordPress
    core template tags built for direct template use (e.g. `the_title()`,
    `wp_login_form()`): a theme developer writes `<?php taxlane_calculator(
    array( 'type' => 'paye' ) ); ?>` in a template file with no extra
    `echo`. Passing `false` returns the markup as a string instead (for a
    caller that needs to filter or concatenate it before output, e.g.
    inside a shortcode of the *theme's* own).
  - Output is already-escaped markup coming straight from
    `TaxLane_Shortcode::render()` (same `esc_url()`/`esc_attr()`/
    `esc_html()` calls that function already makes) — the template tag
    adds no new unescaped surface.
- **readme.txt**: add one bullet under Features ("A `taxlane_calculator()`
  PHP template tag for theme developers who want to hardcode a calculator
  into a template file instead of using the shortcode, block, or
  Elementor widget") and one FAQ entry ("Can I call this from my theme's
  PHP template files directly?") with the exact call shape and the
  `$echo`/return-string note, mirroring the existing Elementor-widget FAQ
  entry's shape. Add a matching Changelog line under the next version.
- **A PHPUnit test** in `tests/` (new `TaxLaneTemplateTagTest.php`,
  mirroring the existing `TaxLaneShortcodeTest.php`/
  `TaxLaneElementorWidgetTest.php` structure) asserting: `$echo = true`
  (default) prints identical markup to `TaxLane_Shortcode::render()` for
  the same `$atts`; `$echo = false` returns that same markup as a string
  with nothing printed; an unknown `type` with `$echo = false` returns the
  same admin-only notice string `TaxLane_Shortcode::render()` would return
  for a logged-in editor, and an empty string for a non-editor — no
  divergent behavior from the shortcode path.

## Non-goals (explicit cut)

- **No separate `get_taxlane_calculator()` return-only sibling function.**
  WordPress core's own `the_title()`/`get_the_title()` split exists partly
  for legacy/filter reasons specific to post data; a single function with
  an `$echo` parameter (the same pattern `wp_login_form( $args )` already
  uses) covers both the "print it" and "give me the string" use cases
  without doubling the plugin's public API surface for a niche feature.
- **No new shortcode attribute or calculator-selection UI.** This is
  purely a fourth way to invoke the *same* existing rendering path with
  the *same* existing attributes — no new `type`/`theme`/`height`/`locale`
  behavior, no change to the shortcode, block, Elementor widget, or
  paste-link handler.
- **No block-editor or Elementor-panel exposure of the template tag
  itself.** It is PHP-only, aimed at theme/child-theme developers editing
  template files directly, not at page authors using wp-admin — those
  three audiences already have their own dedicated routes.

## Test cases for the implementer

- `<?php taxlane_calculator( array( 'type' => 'paye' ) ); ?>` in a
  template file prints the same `<iframe>` markup
  `[taxlane_calculator type="paye"]` would render on the same page.
- `taxlane_calculator( array( 'type' => 'paye' ), false )` returns that
  same markup as a string and prints nothing.
- Omitting `$atts` entirely (`taxlane_calculator()`) behaves exactly like
  an attribute-less shortcode instance — admin-only "unknown type" notice
  for a logged-in editor (since `type` defaults to `''`, which
  `TaxLane_Catalog::find()` won't match), empty output for a logged-out
  visitor.
- Calling it twice on the same template (two different `type` values)
  still only enqueues the shared resize script once, same idempotent
  `wp_enqueue_script()` behavior the shortcode already relies on for
  multiple shortcode instances on one page.
- On a site where another active plugin/theme already defines a global
  `taxlane_calculator()` function: this plugin's own definition is
  skipped (the `function_exists()` guard), no fatal "cannot redeclare"
  error — same discipline as the plugin's existing optional-integration
  guards (`class_exists( '\Elementor\Widget_Base' )`,
  `function_exists()` checks in `TaxLane_Multilingual`).
- `composer test`'s existing PHPUnit suite still passes unchanged (no
  behavior change to `TaxLane_Shortcode::render()` itself — the new
  function is a caller of it, not an editor of it).
