# WordPress plugin: optional consent-gated loading for embedded calculators

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]` at
the start of this run (2026-12-08, scheduled product loop,
`platform#314`/`#317`/`#318`); this repo in fact has no open issues at all
of any label as of this run. Self-initiated, grounded in a direct read of
the shipped `TaxLane_Shortcode::render()`/catalog/settings-page code
(verified 2026-12-08) plus competitive/standard-practice research below.
No new tax/domain fact introduced — this is plugin-distribution/privacy-
interop/UX scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#59`/`#63`/`#64`/`#65`/`#68`/`#71`/`#75`/
`#77`/`#83`/`#93`/`#100`/`#102`/`#108`/`#111`/`#113`: this run is scoped to
`quineworks/taxlane-wp` only. Like the Elementor-widget and settings-search
specs before it, the fix has to land in `quineworks/tax-lane:wp-plugin/`
(this repo is a generated, force-pushed mirror resynced from a
`wp-plugin-v*` tag — `taxlane-wp#82`). This spec and its paired issue stay
in this repo; the paired issue hands implementation to `cto` → `tax-lane`,
the same cross-repo routing every prior spec here has used.

## The gap (verified 2026-12-08)

- `TaxLane_Shortcode::render()` (`includes/class-taxlane-shortcode.php`)
  always prints a live `<iframe src="https://taxlane.ng/...">` unconditionally
  — on every shortcode, block, Elementor-widget, and pasted-link instance,
  on every page load, for every visitor, with no gate of any kind. The
  iframe's `loading="lazy"` attribute defers it until near-viewport (good,
  already shipped), but nothing defers it for *consent* reasons — only for
  scroll position.
- That iframe loads `taxlane.ng` directly in the visitor's browser, and
  taxlane.ng itself runs Google Analytics (GA4, measurement id
  `G-SN7M2VCY43`, confirmed live per `memory/reference/live-products.md`'s
  TaxLane section) via `gtag.js`. So every WordPress site that installs
  this plugin and publishes even one `[taxlane_calculator]` is — with no
  setting, no disclosure beyond the readme's "External Services" section,
  and no opt-out — causing a third-party analytics request to fire in its
  own visitors' browsers on page load, for every visitor, everywhere in the
  world this plugin is installed, regardless of that visitor's cookie
  consent choice on the embedding site.
- **This is a real, well-known WordPress ecosystem concern, not a
  speculative one.** The WP Consent API (`wp-consent-api` on WordPress.org,
  checked 2026-12-08) exists precisely to let a plugin that loads
  third-party, cookie-setting content ask "has this visitor actually
  consented to this category?" before doing so — and it's not a fringe
  project: its own adoption list includes **Google Site Kit**, **WooCommerce**,
  and **WP Statistics**, three of the most widely installed plugins in the
  entire directory, each gating their own third-party/analytics loading
  behind it. Separately, the two leading consent-management plugins
  (**Complianz** and **Cookiebot**, both checked 2026-12-08) each document a
  "placeholder for blocked iframes" pattern specifically for third-party
  embeds like ours: a site owner using either one can manually configure
  their consent tool to block an iframe whose `src` matches a domain
  pattern, but **only if the embedding plugin gives them something sane to
  show in its place** — today, a site owner who blocks `taxlane.ng` via
  Complianz's Script Center gets a blank, broken box where the calculator
  was, because this plugin has no placeholder markup, no CSS class, and no
  documented hook for a consent tool to target.
- **No comparator plugin checked for the Elementor-widget spec
  (`bangladesh-income-tax-calculator`, `Calcopolis`) offers any consent-
  aware loading mode either** (re-checked 2026-12-08 via their WP.org
  listings and readme "External Services" sections) — neither even
  discloses that their embed sets third-party cookies, let alone gates it.
  Shipping this would make TaxLane the only calculator-embed plugin in this
  comparison set that treats its own third-party iframe as something a
  privacy-conscious site owner should get real control over, not merely
  catching up to a comparator.
- This matters more for TaxLane specifically than for a generic embed
  plugin: the plugin is distributed worldwide via wordpress.org (any
  country's site owner can install it), and Nigeria's own NDPR (Nigeria
  Data Protection Regulation) imposes GDPR-like consent expectations on
  Nigerian sites too — TaxLane's own core market. (Flagging this as
  motivation only, not asserting a specific legal conclusion — whether any
  given installing site is itself legally required to gate this is that
  site owner's call, same as it is for every other third-party embed
  WordPress ships.)

## What ships

Lands in `quineworks/tax-lane:wp-plugin/`, following the same "thin
addition to the existing single render path" discipline every prior spec
here has used — `TaxLane_Shortcode::render()` stays the one place that
decides what markup a calculator instance produces; this adds a condition
at its *top*, not a second parallel render path.

- **A new Settings → TaxLane Calculators toggle**, in the existing
  "Defaults" card (`TaxLane_Settings_Page::render_page()`), alongside the
  current Default theme/Default language fields:
  - **"Require cookie consent before loading calculators"** — a checkbox,
    **default unchecked** (today's unconditional-load behavior, completely
    unchanged for every site that doesn't opt in — this plugin's own
    "Zero configuration" readme claim stays true for the default state).
  - When checked, a second field appears: **"Consent category"** — a
    `select` of `Statistics` (default) / `Marketing` / `Functional`,
    mapping 1:1 to the WP Consent API's own category strings
    (`statistics`/`marketing`/`functional`) — `Statistics` is the sane
    default since the gated content is GA4 analytics, not ad retargeting.
  - Both persist via the same `update_option()`/`sanitize_*()` whitelist
    pattern `OPTION_DEFAULT_THEME`/`OPTION_DEFAULT_LOCALE` already use
    (`OPTION_REQUIRE_CONSENT` bool, `OPTION_CONSENT_CATEGORY` whitelisted
    string).
- **`TaxLane_Shortcode::render()` gains one new branch**, consulted only
  when `TaxLane_Settings_Page::require_consent()` is true:
  - Server-side: if `function_exists( 'wp_has_consent' )` (the WP Consent
    API, or any consent-management plugin that implements its PHP side —
    Complianz and Cookiebot both do) **and** `wp_has_consent( $category )`
    is already true for the stored category, render the live iframe
    exactly as today — a returning visitor who already consented never
    sees a placeholder flash.
  - Otherwise (no WP Consent API present at all, *or* present but not yet
    consented), render a placeholder instead of the iframe: a bordered box
    reserving the configured `height` (no layout shift once the iframe
    swaps in), the calculator's title, one sentence ("This calculator
    loads from taxlane.ng, which uses analytics cookies — click to load
    it."), and a **"Load calculator"** button. `class="taxlane-calculator-
    placeholder"` plus a `data-taxlane-type`/`data-taxlane-src` pair
    carrying everything the swap-in script needs — the exact kind of
    stable, documented class/attribute contract Complianz's own "Placeholders
    for iFrames" guidance asks third-party plugins to provide, so a site
    owner who *also* runs a manual Script Center rule gets a real
    placeholder instead of a blank box, independent of whether this
    plugin's own JS ever runs.
  - A small addition to the existing shared `resize-listener.js` (still one
    script, still enqueued once per page, same `enqueue_resize_script()`
    call site): on load, if `window.wp_has_consent` exists, check it and
    swap any placeholder whose category already shows consent; then attach
    a listener for the WP Consent API's own `wp_listen_for_consent_change`
    event (fired by every compliant consent plugin, including Complianz
    and Cookiebot, the instant a visitor accepts/changes a category) and
    swap any remaining placeholder the moment its category is granted —
    no page reload needed. The swap itself replaces the placeholder
    `<div>` with the identical `<iframe>` markup `render()` would have
    printed originally (embedded as a `data-` attribute at render time, not
    reconstructed in JS, so PHP stays the single source of truth for the
    `src` URL/attributes). The **"Load calculator"** button does the same
    swap unconditionally on click, with no consent-API dependency at all —
    the always-available manual fallback for a site with no consent-
    management plugin, or one that doesn't implement the WP Consent API.
- **readme.txt**: one new Features bullet, one new FAQ entry ("Does this
  plugin support cookie-consent tools like Complianz or Cookiebot?"), a
  `== External Services ==` addition noting the new opt-in gating option
  and that it defaults off, and a Changelog line. No new network
  destination is introduced — this only changes *when* the existing
  disclosed iframe load happens, never adds a new one.
- **A sixth WP.org screenshot** showing the placeholder (title + sentence +
  "Load calculator" button) next to the Settings-page toggle that enables
  it — same "show, don't just claim" precedent `taxlane-wp#64` set for
  every other screenshot.

## Non-goals (explicit cut)

- **No bundled consent-banner UI of our own.** This plugin doesn't become a
  cookie-consent plugin — it only *interoperates* with whichever one (if
  any) a site already runs, via the WP Consent API's existing, documented
  contract. A site with no consent-management plugin installed and this
  toggle turned on gets the placeholder + manual click-to-load only, which
  is still strictly better than today's zero-gating default for a site
  owner who turned this on specifically because they want it, and is never
  the default behavior for a site that didn't ask for it.
- **No per-instance (shortcode/block attribute) override of the site-wide
  consent toggle in this pass.** One global Settings-page switch, same
  "simplest thing that solves the real gap" cut the sitewide-defaults spec
  (`taxlane-wp#69`) already made for theme/locale. A future pass can add a
  per-instance `require_consent="false"` escape hatch if real usage shows a
  site wants some instances gated and others not.
- **No attempt to detect or support every consent-management plugin
  individually** (there are dozens). The WP Consent API is the correct
  integration point precisely because it's the shared abstraction Site
  Kit/WooCommerce/WP Statistics already rely on instead of hand-rolling
  per-vendor detection — any consent plugin that implements it (now or
  later) is covered for free, and one that doesn't still gets the manual
  click-to-load fallback.
- **No change to the default (unchecked) experience.** Every existing
  site using this plugin today sees zero behavior change unless an admin
  opts in — this is additive, not a breaking change to the readme's
  "Zero configuration" claim.

## Test cases for the implementer

- Toggle unchecked (default): every placement route (shortcode, block,
  Elementor widget, classic widget, pasted link) renders the live iframe
  exactly as before — byte-identical output to the current behavior,
  confirmed by the existing PHPUnit suite staying green with no changes to
  its current assertions.
- Toggle checked, no WP Consent API present anywhere on the site (the
  common case — most sites run no consent plugin at all): every instance
  renders the placeholder; clicking "Load calculator" swaps in the live
  iframe immediately, no network request before the click.
- Toggle checked, a WP Consent API-compatible plugin active with the
  configured category **already granted** (e.g. a returning visitor):
  renders the live iframe directly, server-side — no placeholder flash.
- Toggle checked, category **not yet granted**: renders the placeholder;
  accepting that category via the site's own consent banner (firing
  `wp_listen_for_consent_change`) swaps in the live iframe with no reload,
  for every placeholder on the page, including multiple calculator
  instances on the same page each resolving independently (same
  `event.source`-style per-instance matching the existing resize listener
  already does for resize messages).
- Multiple calculator instances on one page, consent toggle on: the shared
  script attaches exactly one `wp_listen_for_consent_change` listener
  regardless of instance count (same single-script-many-iframes discipline
  `resize-listener.js` already follows), and swaps every matching
  placeholder, not just the first.
- `composer test`'s existing PHPUnit suite passes unchanged for the
  default path, plus new unit coverage for
  `TaxLane_Settings_Page::require_consent()`/the category whitelist
  sanitizer, and for `TaxLane_Shortcode::render()`'s new placeholder-vs-
  iframe branch (both with and without `wp_has_consent` defined, via a
  stub in `tests/wp-stubs.php` mirroring the existing stub-injection
  pattern `tests/elementor-stubs.php` already uses).
