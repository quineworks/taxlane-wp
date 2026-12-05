# WordPress.org submission readiness: disclose the external service(s) this plugin uses

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-05, scheduled product loop, #314/#318;
the label doesn't even exist in this repo's label set). Self-initiated,
grounded in `developer.wordpress.org`'s own current Detailed Plugin
Guidelines (fetched 2026-12-05) and the actual current state of
`wp-plugin/readme.txt` in `quineworks/tax-lane` (verified 2026-12-05,
same day as `tax-lane#3496`'s now-merged Plugin Check/.pot pass). No new
tax/domain fact introduced.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#6`/`#20`/`#59`/`#63`/`#64`/`#65`/`#67`/
`#69`: this run is scoped to `quineworks/taxlane-wp` only. The fix is a
`readme.txt` text change in `quineworks/tax-lane:wp-plugin/` (this repo
is a generated, force-pushed mirror with no `wp-plugin/` content of its
own until the first `wp-plugin-v*` release tag is cut, per this repo's
own `README.md`). This spec and its paired issue stay here; the paired
issue hands the implementation to `cto` → `tax-lane`, the same cross-repo
routing the prior specs in this repo already used.

## The gap (verified 2026-12-05)

- `developer.wordpress.org`'s Detailed Plugin Guidelines, Guideline 6
  ("Software as a Service"), require that any third-party/external
  service a plugin interfaces with be "clearly documented in the readme
  file submitted with the plugin, preferably with a link to the
  service's Terms of Use." The plugin review checklist expands this to:
  disclose "what is used, when, and why," with links to the service's
  terms of use and/or privacy policy. (Fetched directly from
  `developer.wordpress.org/plugins/wordpress-org/detailed-plugin-
  guidelines/`, 2026-12-05 — last-modified metadata on that page shows
  2026-03-11, so this is current policy, not a stale cached quote.)
- **This plugin contacts an external service in two distinct ways, and
  neither is disclosed in the required form today:**
  1. Every `[taxlane_calculator]` shortcode and block instance renders an
     `<iframe>` pointed at `https://taxlane.ng/...` (`class-taxlane-
     shortcode.php::render()`) — the visitor's own browser loads content
     directly from `taxlane.ng` on every page view.
  2. The plugin's own server makes outbound `wp_remote_get()` calls to
     `https://taxlane.ng/embeddable-calculators.json`
     (`class-taxlane-catalog.php::refresh()`), triggered on activation, a
     daily `wp_cron` event, and the Settings page's "Refresh calculator
     list" button.
  - `readme.txt`'s current disclosure is one sentence buried in an FAQ
    answer ("The plugin fetches its calculator list from
    `taxlane.ng/embeddable-calculators.json` and caches it for 24
    hours...") — it covers gap #2 only, names no service relationship
    (TaxLane is the plugin's own publisher, which the FAQ never states
    explicitly), and links to neither a Terms of Use nor a Privacy
    Policy, which the guideline calls for. Gap #1 (the iframe embed
    itself, the plugin's whole reason to exist) isn't disclosed as an
    external-service contact anywhere in `readme.txt` at all.
  - `grep -rn "privacy\|terms\|external" wp-plugin/readme.txt` (run this
    session against `tax-lane` main) confirms there is no dedicated
    `== External Services ==`-style section and no link to a privacy or
    terms page anywhere in the file.
  - Both pages this spec would link to already exist and are live:
    `taxlane.ng/privacy` and `taxlane.ng/terms` (confirmed via
    `grep -n "privacy\|terms" web/src/lib/content/routeMeta.ts`,
    2026-12-05) — this is a documentation-only fix, not a new page or new
    legal commitment.
- Framed as "preferably" rather than an absolute must in the guideline
  text itself, but every comparable third-party-service plugin checked
  while researching this gap (a directory-SEO plugin, a social-publishing
  plugin) ships a dedicated `== External Services ==` readme heading with
  a per-service subsection naming what's contacted, when, and a terms
  link — this is the de facto directory convention a human reviewer will
  expect to see, not a theoretical edge case. Missing it doesn't
  auto-reject the way a Plugin Check error does, but it's exactly the
  kind of thing a manual reviewer flags and asks to be added before
  approval, costing a submission round-trip that's cheap to avoid now.

## What ships

Lands in `quineworks/tax-lane:wp-plugin/readme.txt` only — no PHP/behavior
change.

- Add a new `== External Services ==` section (WordPress.org's own
  established convention for this disclosure, placed after `==
  Frequently Asked Questions ==` and before `== Screenshots ==`) with one
  subsection per contact point:
  - **The embedded calculator iframe** — states plainly that every
    `[taxlane_calculator]` shortcode/block loads the chosen calculator
    directly from `taxlane.ng` in the visitor's browser (this is the
    plugin's core function, not an incidental side effect), and links to
    `https://taxlane.ng/terms` and `https://taxlane.ng/privacy`.
  - **The calculator catalog fetch** — states what's sent (nothing
    user-specific; a plain unauthenticated `GET` to a public JSON
    endpoint), when (plugin activation, a daily cron job, and the
    Settings page's manual "Refresh calculator list" button), and why
    (keeps the shortcode's valid `type` list in sync with TaxLane's own
    published calculators, without requiring a plugin update) — same
    links as above.
  - Notes, in both subsections, that TaxLane (the plugin's publisher) and
    the external service contacted are the same organization — this
    isn't a dependency on an unrelated third party, which is worth
    stating plainly rather than leaving a reviewer to wonder.
- Update the existing FAQ answer ("Where does the calculator list come
  from?") to point to the new `== External Services ==` section instead
  of duplicating a shorter, link-free version of the same disclosure.

## Non-goals (explicit cut)

- **No code change.** `class-taxlane-catalog.php` and `class-taxlane-
  shortcode.php` already behave exactly as this spec describes; nothing
  about request timing, payload, or caching changes.
- **Not adding a cookie/consent banner or new opt-in mechanism.** The
  guideline's consent language (Guideline 7) targets tracking/analytics
  collected *about* a visitor without their knowledge; embedding the
  calculator the page's own editor chose to place is the plugin's stated,
  visible purpose, not a hidden integration — disclosure in the readme is
  the applicable requirement here, not a runtime consent prompt.
- **Not re-opening `taxlane-wp#1`'s tag-cut/submission decision** —
  stays exactly where the CEO left it, untouched by this proposal.

## Test cases for the implementer

- `wp-plugin/readme.txt` renders (via `wordpress.org`'s own readme
  validator or a local preview) with a visible `== External Services ==`
  heading containing both subsections and two working links to
  `taxlane.ng/terms` and `taxlane.ng/privacy`.
- The FAQ's "Where does the calculator list come from?" answer still
  reads coherently and now cross-references the new section instead of
  repeating it verbatim.
- No other file in `wp-plugin/` changes; `wp-plugin-ci.yml`'s existing
  PHPUnit and Plugin Check jobs (from `tax-lane#3496`) still pass
  unchanged, since nothing in `languages/taxlane-calculators.pot`-tracked
  strings or plugin code is touched.

## MVP cut line (the one line to flag upward)

This whole spec is the MVP — it's a single `readme.txt` section, no code,
no new asset, and it's cheap to do now rather than discover it as a
review round-trip delay the day the CEO actually decides to cut the first
`wp-plugin-v*` tag.
