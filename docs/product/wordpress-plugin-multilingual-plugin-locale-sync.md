# WordPress plugin: sync calculator locale with the page's own Polylang/WPML language

Status: **proposed**
Owner: `product`

Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-06, scheduled product loop, #314/#317/
#318). Self-initiated, grounded in fresh competitive research (below) and
the actual shipped code in `quineworks/tax-lane:wp-plugin/` (read
2026-12-06, after `taxlane-wp#69`'s site-wide-default feature,
`tax-lane#3528`-era settings branding, and the WordPress.org
submission-readiness chain — `#63`/`#64`/`#65`/`#67`/`#70`-`#74` — all
closed). No new tax/domain fact introduced; this is pure plugin-UX scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#6`/`#20`/`#59`/`#63`/`#64`/`#65`/`#67`/
`#69`/`#71`/`#74`: this run is scoped to `quineworks/taxlane-wp` only.
The fix is entirely inside `quineworks/tax-lane:wp-plugin/includes/
class-taxlane-shortcode.php` (plus a small new helper class) — this repo
is a generated, force-pushed mirror with no `wp-plugin/` content of its
own until the first `wp-plugin-v*` release tag is cut (`taxlane-wp#1`,
CEO-gated, still not cut as of 2026-12-06). This spec and its paired
issue stay here; the paired issue hands the implementation to `cto` →
`tax-lane`, the same cross-repo routing every prior spec in this repo has
used.

## The gap (competitive research, 2026-12-06)

- `taxlane-wp#69`'s now-shipped site-wide default (`tax-lane#3528`-era
  work, `docs/product/wordpress-plugin-sitewide-defaults.md`) solved
  "every embed defaults to one language for the whole site," citing
  `gainly-calculators`' single sitewide language/theme pair as the
  comparator. It explicitly did **not** address the case this spec
  covers: a site running a translation plugin (Polylang or WPML) that
  already has a *per-page* language — a Hausa translation of a PAYE
  explainer post, a Yorùbá landing page, etc. — where the embedded
  calculator should follow *that specific page's* language, not one
  single site-wide value. A Nigerian multilingual site that publishes
  parallel Hausa/Yorùbá/Igbo/Pidgin content (exactly TaxLane's own target
  readership, per `docs/product/embed-widget-locale-selection.md`) and
  uses Polylang or WPML to manage those translations today has no way to
  make the embedded calculator follow the page's language short of every
  single translator remembering to hand-type the matching `locale=`
  attribute on every translated copy of every shortcode/block — the
  exact same "one missed attribute silently reverts to the wrong
  language with no visible error" failure mode `#69`'s own spec
  identified, just one layer further in: it happens *within* a
  multilingual workflow this time, not instead of one.
- **Verified no comparator plugin on wordpress.org documents this
  specifically for a calculator-style embed.** Web research this run
  found Polylang's own public API (`pll_current_language()`, returning
  the current post/page's language code) is the standard integration
  point other plugins use to sync content to the page's language, and a
  WPML-specific calculator plugin ("Cost Calculator") advertises WPML
  compatibility in vendor marketing — but that claim isn't verified on
  its own wordpress.org listing, and no calculator plugin found
  documents Polylang support at all. TaxLane shipping both would be a
  genuine, verifiable differentiator the moment either lands, the same
  "currently-unique until proven otherwise" framing
  `[[project_taxlane_wp_plugin_never_tagged_stuck_behind_freeze]]` used
  for the plugin's existence itself.
- **Read directly against the shipped code** (`class-taxlane-
  shortcode.php::resolve_locale_path()`, verified 2026-12-06): the
  resolution ladder today is exactly two rungs — explicit `locale`
  attribute, then (since `#69`) the site-wide default option, then
  English. There is no rung that reads anything about the *current
  page*. That's precisely where a multilingual-plugin check slots in,
  with zero change to either existing rung.

## What ships

All of it lands in `quineworks/tax-lane:wp-plugin/`, no dependency on
`taxlane-wp` having any content yet. No new npm/Composer dependency and
no paid service — both integration points are free, already-public hook
APIs on plugins a site chooses to run; this plugin only reads them
conditionally when they exist, exactly the "build it ourselves against
what's already there, free over paid" preference order.

- **New resolution rung in `TaxLane_Shortcode::resolve_locale_path()`**,
  inserted between the existing explicit-attribute check and the
  site-wide-default fallback from `#69`:
  - When the `locale` attribute is `''` **and** either Polylang's
    `pll_current_language()` function or WPML's
    `apply_filters( 'wpml_current_language', null )` filter exists and
    returns a non-empty code for the current request, resolve that code
    the same way an explicit attribute would: if it's in the
    calculator's own `locales` list, render that locale (no admin
    notice — a multilingual plugin's page language not matching one
    calculator's supported set is an expected outcome, same silent-
    English-fallback precedent `#69` already established for the
    site-wide default, not an authoring mistake). If it doesn't match,
    fall through to the site-wide default exactly as today.
  - **Polylang checked first, then WPML** — a site is extremely unlikely
    to run both simultaneously (they're competing multilingual
    solutions); checking both with simple `function_exists`/
    `apply_filters` guards costs nothing when neither is active, which
    is true for the overwhelming majority of installs.
  - **New `TaxLane_Multilingual::current_page_locale()` static helper**
    (new file, `includes/class-taxlane-multilingual.php`) holding both
    checks, so `resolve_locale_path()` stays readable and so the two
    integration points are unit-testable in isolation via the existing
    `tests/wp-stubs.php` stub pattern (adding `pll_current_language()`/
    a `wpml_current_language` filter stub there, same way other WP
    functions are already stubbed for this suite).
  - **A detected-but-unmapped code is still treated as "no multilingual
    signal," not an error.** Polylang/WPML language codes are whatever a
    site admin configures — Nigerian Pidgin has no standard ISO 639-1
    code, so a site's own Polylang/WPML slug for it may not literally be
    `pcm`. Rather than guessing at site-specific slug conventions, this
    spec only ever compares the *exact* code the multilingual plugin
    returns against TaxLane's own supported-locale set
    (`en`/`pcm`/`ha`/`yo`/`ig`), the identical exact-match discipline
    `resolve_locale_path()` already applies to the explicit `locale`
    attribute and to the `#69` site-wide default. A site that wants
    Pidgin auto-sync can configure its Polylang/WPML language slug as
    `pcm` to get it, same as any other code in the set — no special-
    casing needed or added.
  - **Still fully overridable.** An explicit `locale=` attribute on any
    individual shortcode/block instance keeps winning over both this new
    rung and the site-wide default, unchanged — covers the rare case
    where one specific embed should deliberately differ from the page's
    own language (e.g. a bilingual comparison post).
  - **Same rung order, read-only, no settings UI.** This is detection,
    not configuration — nothing to add to Settings → TaxLane Calculators;
    the existing Default theme/Default language fields from `#69` remain
    the only UI, now simply one rung further down the fallback chain for
    sites not running a multilingual plugin or not on a page it's
    tagged.

## Non-goals (explicit cut)

- **No bundled Polylang/WPML dependency, no "install Polylang" prompt.**
  Both integration points are purely conditional reads of a hook a site
  already has if and only if it already runs that plugin; nothing is
  required, suggested, or installed by this plugin.
- **No theme sync from a multilingual plugin.** Polylang/WPML manage
  *language*, not light/dark theme preference — this spec only adds a
  locale rung, leaving `#69`'s theme resolution (explicit attribute →
  site default → visitor device) completely untouched.
- **No admin UI to disable this behavior per-site.** The resolution order
  (explicit attribute always wins) already gives every author a
  per-instance escape hatch; a site that genuinely never wants this can
  simply keep typing an explicit `locale=` attribute, same as today. A
  dedicated on/off toggle is speculative complexity for a need no
  comparator or TaxLane user has surfaced.
- **No support for other multilingual plugins** (e.g. TranslatePress,
  Weglot) in this pass — Polylang and WPML are the two with a documented,
  stable, widely-used PHP filter/function API for "what language is this
  page." A future pass can add another rung the same way if a comparator
  or user demand surfaces one.
- **No change to the block editor's own Locale `<SelectControl>`** — it
  keeps the "Site default" label `#69` already gave its blank option;
  this spec's new rung only changes what that blank value resolves to at
  render time, not any editor-facing copy.

## Test cases for the implementer

- Fresh install, no Polylang/WPML active, no defaults saved: a
  `[taxlane_calculator type="paye"]` with no attributes renders
  byte-identical to today — zero regression for every existing install.
- Polylang active, current page tagged `ha` (Hausa) via Polylang, no
  `locale` attribute, no site-wide default saved: the calculator renders
  Hausa.
- Same setup, but the calculator's own `locales` catalog entry doesn't
  include `ha`: falls through to the `#69` site-wide default (or English
  if no default saved), with no admin notice — same silent-degrade
  precedent as an unmatched site-wide default.
- Polylang active, current page tagged with a code not in TaxLane's
  supported set (e.g. `fr`): falls through to the site-wide default
  exactly as if Polylang weren't active at all.
- WPML active (via the `wpml_current_language` filter) on a site with no
  Polylang: resolves identically to the Polylang case above, confirming
  the two checks are independent and either alone is sufficient.
- Both an explicit `locale="en"` attribute **and** an active Polylang
  Hausa-tagged page: renders English — explicit attribute still wins
  over this new rung, same override guarantee `#69` already gives
  against the site-wide default.
- Neither Polylang nor WPML active (the common case, `function_exists`/
  the filter both absent or returning nothing): resolution is unchanged
  from today, falling straight through to the `#69` site-wide default
  path — confirms the new rung is a true no-op absent either plugin.
- New `TaxLaneMultilingualTest` PHPUnit coverage for
  `TaxLane_Multilingual::current_page_locale()` directly (both plugins
  absent, Polylang present and returning a code, WPML filter present and
  returning a code, both "present" but returning empty/false). Existing
  `TaxLaneShortcodeTest`/`TaxLaneBlockTest`/`TaxLaneSettingsPageTest`
  coverage still passes unmodified.
- Plugin Check still passes — no new external HTTP call, no new enqueued
  asset, no new user-facing settings field; this is a pure PHP read of an
  optional third-party function/filter.
