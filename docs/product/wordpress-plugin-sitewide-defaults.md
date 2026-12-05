# WordPress plugin: site-wide default theme + locale

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-05, scheduled product loop, #314/#318).
Self-initiated, grounded in fresh competitive research into comparable
WordPress calculator plugins (below). No new tax/domain fact introduced
— this is pure plugin-UX scope, verified against the actual shipped code
in `quineworks/tax-lane:wp-plugin/` (read 2026-12-05, same day the
Settings-page branding pass, `tax-lane#3528`, landed).

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#59`/`#62`/`#63`/`#64`/`#66`: this run is
scoped to `quineworks/taxlane-wp` only. The fix has to land in
`quineworks/tax-lane:wp-plugin/includes/class-taxlane-shortcode.php` +
`class-taxlane-settings-page.php` (this repo is a generated, force-pushed
mirror with no `wp-plugin/` content of its own until a release tag is
cut, per this repo's own `README.md`). This spec and its paired issue
stay here; the paired issue hands the implementation to `cto` →
`tax-lane`, the same cross-repo routing the prior specs in this repo
already used.

## The gap (verified against comparable WordPress calculator plugins, 2026-12-05)

- **`wordpress.org/plugins/gainly-calculators`** (multi-calculator
  plugin, broader category than tax-specific, but the closest real
  "many calculators, many embeds per site" comparator to TaxLane's
  shape) ships a **Settings → Gainly Calculators page that sets a
  site-wide default language and colour theme applied to every
  calculator on the site**, with per-instance shortcode/block attributes
  only needed to override that default. TaxLane's plugin has no
  equivalent: every single `[taxlane_calculator]` shortcode or block
  instance needs its own `theme=`/`locale=` attribute typed by hand, on
  every page, every time.
- **This is a real, not hypothetical, gap for TaxLane's actual
  audience.** A Hausa-, Yorùbá-, Igbo-, or Pidgin-first Nigerian site —
  exactly the readership the plugin's four supported locales exist for —
  that wants every embedded calculator on the site to default to its own
  language today has no way to do that short of asking every contributor
  to remember `locale="ha"` on every shortcode they ever paste in. One
  missed attribute (a guest author, a less careful editor, a shortcode
  copied from an old English-language tutorial post) silently reverts
  that one embed to English with no indication anything is
  inconsistent — there's no error, just a quiet mismatch with the rest of
  the site.
- **Read directly against the shipped code** (`class-taxlane-
  shortcode.php`, `class-taxlane-settings-page.php`, `block.json`,
  verified 2026-12-05): `theme`/`locale` already resolve through exactly
  one method (`TaxLane_Shortcode::render()` — the block's
  `render_callback` converts its own attributes to the same shortcode
  attribute shape and calls it directly, per `taxlane-wp#60`'s own
  "one rendering code path" discipline). An empty `theme`/`locale`
  attribute today falls through to a hardcoded default (no `theme`
  query param → visitor's OS preference; `''` locale → English) with no
  site-level override point anywhere in the codebase. That single choke
  point is exactly where a site-wide default slots in with no change to
  either calling surface.

## What ships

All of it lands in `quineworks/tax-lane:wp-plugin/`, no dependency on
`taxlane-wp` having any content yet.

- **Two new fields on Settings → TaxLane Calculators**, in a small new
  "Defaults" section (own `<form>`, own `admin_post` action
  `taxlane_calculators_save_defaults`, same nonce + `current_user_can(
  'manage_options' )` pattern the existing "Refresh calculator list"
  button already uses — no Settings API migration needed for two
  fields):
  - **Default theme** — a 3-option `<select>`: "Follow visitor's device"
    (value `''`, the current behavior, and the default for a fresh
    install), "Light", "Dark".
  - **Default language** — a `<select>` using the exact same
    `LOCALE_LABELS` list (`en`/`pcm`/`ha`/`yo`/`ig`) the per-row language
    dropdown already renders; `en` is the default for a fresh install.
  - Both stored as plain options (`taxlane_calculators_default_theme`,
    `taxlane_calculators_default_locale`), `sanitize_key()`'d and
    whitelist-checked against the same valid-value sets the shortcode
    attribute handling already enforces, before `update_option()` —
    a tampered or stale option value degrades to "follow visitor
    device" / English, never to a fatal error or an unsanitized string
    reaching output.
  - Saving redirects back to the settings page with a success notice,
    reusing `maybe_render_notice()`'s existing transient-notice
    mechanism (`NOTICE_TRANSIENT`) rather than inventing a second notice
    system.
- **`TaxLane_Shortcode::render()`'s existing theme resolution**: when the
  `theme` attribute is `''` (the overwhelming majority of existing
  shortcode instances — unchanged), read
  `get_option( 'taxlane_calculators_default_theme', '' )` instead of
  leaving the iframe `src` with no `theme` param. An explicit `theme=`
  attribute always wins over the site default, unchanged from today.
- **`resolve_locale_path()`'s existing locale resolution**: when the
  `locale` attribute is `''`, resolve against
  `get_option( 'taxlane_calculators_default_locale', 'en' )` instead of
  unconditionally returning the calculator's plain English path. Two
  sub-cases, both silent (no admin notice — a site-wide default applying
  to a calculator that doesn't yet support that language is an expected,
  not erroneous, outcome, unlike an author mistyping an explicit
  `locale=` attribute):
  - Site default is a locale the calculator's own `locales` list
    supports → render in that locale.
  - Site default is a locale the calculator doesn't support (or the
    cached catalog entry predates the `locales` key entirely) → render
    English, exactly like today's unconditional fallback.
  - An **explicit** `locale=` attribute on a given shortcode/block
    instance always overrides the site default, including overriding
    back to `locale="en"` on a site whose default is Hausa — unchanged
    resolution order, override still wins.
- **Block editor nice-to-have** (`assets/js/block-editor.js`, cosmetic
  only, no new block attribute): the Theme and Locale `<SelectControl>`s'
  currently-blank "unset" option gets the label "Site default" instead of
  an empty string, so an editor placing a block understands that leaving
  it blank is deliberate, not an omission — the exact same `''` attribute
  value ships either way; this is presentation text only.

## Non-goals (explicit cut)

- **No per-calculator-type defaults** (e.g. a different default locale
  for the PAYE calculator vs. the Land Use Charge calculator on the same
  site). Gainly's own shipped precedent is one sitewide pair, not a
  matrix; a combinatorial per-type settings UI is real added complexity
  for a need no comparator plugin or TaxLane user has actually
  surfaced yet.
- **No default `height` setting.** Gainly's comparator feature covers
  language/theme only, not iframe height, and height is a layout concern
  distinct from content/branding — out of scope here, not a cut this
  spec invents independently.
- **No change to the shortcode/block attribute API or its documented
  behavior.** `theme=`/`locale=` attributes keep working exactly as
  today and always take priority over the site default — every
  shortcode already embedded in already-published content keeps
  rendering identically; this is strictly additive for the common case
  (no attributes specified) that today has no customization point at
  all.
- **No bulk-rewrite tool** that goes back and strips now-redundant
  `locale="ha"` attributes from existing content once a site sets that
  as its default. Leaving old explicit attributes in place is harmless
  (they already equal the new default) and rewriting post content is a
  meaningfully riskier, unrelated feature.

## Test cases for the implementer

- Fresh install, no defaults ever saved: a `[taxlane_calculator
  type="paye"]` with no attributes renders byte-identical to today
  (`theme` param absent from the iframe `src`, English path) — zero
  regression for every existing embed on every existing site.
- Site saves default theme = Dark, default locale = Hausa. A
  `[taxlane_calculator type="paye"]` with no attributes now renders the
  dark theme and the Hausa path.
- Same site: a shortcode explicitly written as `[taxlane_calculator
  type="paye" locale="en"]` still renders English — explicit attribute
  overrides the site default, both directions (explicit non-default →
  default, and explicit default-matching value → unaffected).
- Site's default locale is set to a locale a specific calculator's
  `locales` catalog entry does not include: that calculator (with no
  explicit `locale` attribute) renders English, with **no** admin
  notice — distinct from an explicit unsupported `locale=` attribute,
  which still shows `admin_notice_unsupported_locale()` as it does today.
- Saving the Defaults form with a tampered/invalid `theme` or `locale`
  value (e.g. a crafted POST body) is rejected by the same
  `sanitize_key()` + whitelist check the shortcode attribute already
  uses, before `update_option()` — never reaches the option table as an
  arbitrary string.
- A freshly inserted `taxlane/calculator` block with Theme/Locale left
  at "Site default" produces the exact same rendered output as the
  equivalent no-attribute shortcode (confirms the block → shortcode
  attribute mapping in `class-taxlane-block.php` needed no change for
  this feature to apply to both surfaces).
- Existing `TaxLaneShortcodeTest`/`TaxLaneBlockTest`/
  `TaxLaneSettingsPageTest` PHPUnit coverage still passes; add new cases
  for each bullet above rather than modifying what's already asserted.
- Plugin Check still passes — the new form follows the same enqueued
  CSS/nonce/admin_post pattern already in place, no new inline
  script/style.
