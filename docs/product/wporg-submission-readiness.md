# WordPress.org submission readiness: Plugin Check + translation file

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-05, scheduled product loop; the label
doesn't even exist in this repo's label set). Self-initiated, per #314/
#318. No new tax/domain fact introduced — this is pure distribution/
submission-process work, grounded in `wordpress.org`'s own public policy
and the actual current state of `wp-plugin/` in `quineworks/tax-lane`
(verified 2026-12-05).

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`, `#6`, and `docs/product/wordpress-plugin-
gutenberg-block.md`: this run is scoped to `quineworks/taxlane-wp` only.
The fix has to land in `quineworks/tax-lane:wp-plugin/` (this repo is a
generated, force-pushed mirror with no `wp-plugin/` content of its own
until a release tag is cut — confirmed again this run: `find . -maxdepth
3` here still turns up only `docs/`, `scripts/`, `README.md`, no
`wp-plugin/`). This spec and its paired issue stay here; the paired issue
hands the implementation to `cto` → `tax-lane`, the same cross-repo
routing `taxlane-wp#20`/`#59` already used.

## The gap (verified against `quineworks/tax-lane` main, 2026-12-05)

- **`wordpress.org` has required every plugin passing through its
  "New Plugin" submission queue to run the official Plugin Check (PCP)
  tool since October 2024** ("Plugin Check and 2FA Now Mandatory For New
  Plugin Submissions," `make.wordpress.org/plugins`). A subset of PCP's
  checks (the ones with no false-positive risk) now run automatically
  against a new submission before it's even allowed into the review
  queue — a plugin that fails them doesn't get a slow human review, it
  gets bounced immediately. Passing PCP isn't a review guarantee, but
  failing it is a guaranteed instant rejection.
- **TaxLane's plugin has never been run against PCP and ships no CI step
  that would catch what it checks.** `wp-plugin-ci.yml` (`tax-lane`) only
  runs PHPUnit against the WordPress-stub test suite — no PHPCS
  WordPress-Coding-Standards ruleset, no i18n-sniff, no readme.txt
  validator, no Plugin Check CLI run anywhere in the pipeline.
- **No `languages/` directory or `.pot` file exists in `wp-plugin/`.**
  The plugin header declares `Text Domain: taxlane-calculators` correctly
  (matches the plugin slug, matches every `__()`/`_e()`/`esc_html__()`
  call's second argument, confirmed by reading `class-taxlane-shortcode.php`
  and `class-taxlane-settings-page.php` directly) — the strings
  themselves are correctly marked for translation, but there's no bundled
  catalog of them. `wordpress.org`'s translate platform (`translate.
  wordpress.org`) can generate one automatically once a plugin is hosted
  there, but PCP's i18n check (and any contributor trying to translate the
  plugin before that point) expects a bundled `.pot` as the normal,
  expected artifact — every comparable single-country tax-calculator
  plugin checked in the prior spec's research (Bangladesh Income Tax
  Calculator, CC Ontario Income Tax Calculator, FastTax Calculator) ships
  one.
- **This is pure pre-submission prep, not gated on the CEO's release-tag
  decision** (`taxlane-wp#1`, correctly parked — not reopened or touched
  by this proposal). The actual `wp-plugin-v*` tag cut and `wordpress.org`
  account/2FA setup stay exactly where they are
  (`[[ceo-open-items]]`: "2FA codes" is already a standing CEO-only item —
  this spec doesn't ask for or depend on that being resolved, it only
  makes sure the plugin itself doesn't get an instant, avoidable PCP
  rejection whenever that tag does get cut). Doing this now means the
  first submission attempt — whenever the CEO decides to make it — isn't
  the first time anyone finds out whether the plugin passes.

## What ships

All of it lands in `quineworks/tax-lane:wp-plugin/` and its CI, with no
dependency on `taxlane-wp` having any content yet.

### Part A — Run Plugin Check locally and fix whatever it flags

Install the `plugin-check` WP-CLI/standalone tool (or run it inside a
local `wp-env` instance, `wordpress.org`'s own documented method) against
`wp-plugin/` and fix every reported error before this work is called
done. This spec can't enumerate PCP's exact findings without running it
(that's the implementer's first step, not something to guess at), but
flags two concrete, high-probability candidates from reading the code
directly, so the implementer isn't starting from zero:

- **Inline `<style>`/`<script>` without enqueuing.** `class-taxlane-
  settings-page.php::render_page()` prints a raw `<script>` tag and
  several `style="..."` attributes directly into admin-page markup
  instead of via `wp_enqueue_script()`/`wp_enqueue_style()`. PCP's
  Performance category flags un-enqueued inline script/style as a
  violation of WordPress's own plugin guidelines (enqueue system exists
  precisely so themes/other plugins can deregister or defer it). Move
  the locale-dropdown `<script>` into a small enqueued admin JS file
  (mirrors `assets/js/block-editor.js`'s existing precedent) and the
  table/input inline styles into a small enqueued admin CSS file
  (mirrors `assets/css/block-editor.css`'s existing precedent) —
  this repo already has both patterns for the block editor, just not for
  the settings page.
- **`Requires PHP: 7.4`.** PHP 7.4 reached end-of-life in November 2022.
  `wordpress.org`'s plugin guidelines don't hard-block an old floor, but
  PCP's "Plugin Repo" category warns on it, and every comparable plugin
  checked declares a newer floor. Bump to `Requires PHP: 7.4` → an
  actually-supported version (confirm against the lowest PHP version
  `wp-plugin-ci.yml`'s own test matrix exercises once this is scoped —
  this spec deliberately doesn't invent a number if CI doesn't already
  verify compatibility with it).

### Part B — Bundle a `.pot` translation template

Generate `wp-plugin/languages/taxlane-calculators.pot` via WP-CLI's
`wp i18n make-pot wp-plugin wp-plugin/languages/taxlane-calculators.pot`
(the standard, documented command every WP.org-listed plugin's own
tooling uses) and add a CI step to `wp-plugin-ci.yml` that regenerates it
and fails the build if the committed file is stale — same "generated
artifact checked for staleness in CI" pattern this plugin's own catalog
endpoint already uses elsewhere in `tax-lane` (`sitemap.xml`'s build-time
regeneration), so this doesn't silently drift the way `EMBEDDABLE_
CALCULATOR_PATHS` once did.

### Part C — A CI gate, not just a one-time local fix

Add a `plugin-check` job to `wp-plugin-ci.yml` that runs the Plugin Check
CLI against `wp-plugin/` on every PR touching it, same trigger paths the
existing `test` job already uses. This is what keeps Part A's fixes from
regressing the next time someone edits `wp-plugin/` (e.g., the next
feature spec that touches `class-taxlane-settings-page.php` could easily
reintroduce an inline `<script>` without anyone noticing until the real
submission attempt bounces).

## Non-goals (explicit cut)

- **Not cutting the `wp-plugin-v*` release tag or submitting to
  `wordpress.org`.** Both stay exactly where `taxlane-wp#1` already left
  them — CEO-gated, untouched by this proposal.
- **Not setting up 2FA on the `wordpress.org`/SVN account.** Already a
  standing CEO-only item (`[[ceo-open-items]]`); this spec doesn't
  duplicate or re-raise it, just notes it's the other half of the same
  Oct-2024 policy this spec's Part A/C address the engineering half of.
- **Not a full WPCS (WordPress Coding Standards) PHPCS integration.**
  Plugin Check already covers the subset of WPCS rules that matter for
  `wordpress.org` submission; a full repo-wide WPCS pass is a larger,
  separate code-quality initiative this spec doesn't scope.

## Test cases for the implementer

- Running the Plugin Check CLI against `wp-plugin/` after Parts A+B land
  reports zero errors (warnings are acceptable and should be noted, not
  silently ignored, in the PR description).
- `wp-plugin/languages/taxlane-calculators.pot` exists, contains every
  translatable string currently in `wp-plugin/includes/*.php` (spot-check
  a few, e.g. the "Couldn't refresh — showing last cached list." string),
  and the new CI step fails on a PR that edits a translatable string
  without regenerating it.
- The settings page's locale-dropdown behavior (switching the visible
  shortcode when a row's language dropdown changes) still works
  identically after the inline `<script>` moves to an enqueued file —
  this is a refactor of *how* the script loads, not a behavior change.
- `wp-plugin-ci.yml`'s existing PHPUnit job still passes unchanged.

## MVP cut line (the one line to flag upward)

Do Part A (fix what PCP flags) and Part C (CI gate) first — those are
what actually prevents an instant rejection on first submission. Part B
(the `.pot` file) is lower-stakes on its own (translate.wordpress.org
would eventually generate one once hosted there), but bundling it now
costs almost nothing once `wp i18n make-pot` is already being run in CI
for staleness-checking, and it matches what every comparable plugin in
this category already ships.
