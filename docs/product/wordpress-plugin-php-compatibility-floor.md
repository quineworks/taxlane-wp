# WordPress plugin: lower the `Requires PHP` floor from 8.3 to 7.4

Status: **proposed**
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-06, scheduled product loop,
`platform#314`/`#317`/`#318`). Self-initiated, grounded in fresh
competitive/market research plus a direct read of the shipped code and
CI config in `quineworks/tax-lane:wp-plugin/` (verified 2026-12-06). No
new tax/domain fact introduced — this is plugin-distribution scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#59`/`#63`/`#64`/`#65`/`#68`/`#71`/`#75`:
this run is scoped to `quineworks/taxlane-wp` only. The fix has to land
in `quineworks/tax-lane:wp-plugin/taxlane-calculators.php`, `readme.txt`,
`composer.json`, and `.github/workflows/wp-plugin-ci.yml` (this repo is a
generated, force-pushed mirror with no `wp-plugin/` content of its own
until a release tag is cut, per this repo's own `README.md`). This spec
and its paired issue stay here; the paired issue hands the
implementation to `cto` → `tax-lane`, the same cross-repo routing the
prior specs listed above already used.

## The gap (verified 2026-12-06)

- The plugin header, `readme.txt`, and `composer.json` all declare
  `Requires PHP: 8.3` (`taxlane-calculators.php` line 8, `readme.txt`
  line 6, `composer.json`'s `require.php`). WordPress enforces this
  header as a hard activation gate, not a warning: a site running a lower
  PHP version cannot activate the plugin at all and sees a fatal
  "This plugin does not work with your version of PHP" admin notice.
- **This floor was never a code requirement — it was a CI-convenience
  artifact.** `tax-lane` PR #3501 (closing `tax-lane#3499`, part of the
  WP.org submission-readiness pass) bumped the header from `7.4` to
  `8.3` with the stated reason *"the only version `wp-plugin-ci.yml`'s
  `test` job actually runs against (`php:8.3-cli`)"* — i.e. the header
  was raised to match the single PHP version CI happens to test against,
  not because the code uses any PHP 8.x-only language feature. A direct
  grep of every file in `wp-plugin/includes/` and the plugin's main file
  (2026-12-06) confirms this: no `match` expressions, no nullsafe `?->`
  operator, no `enum`, no `readonly` properties, no named arguments —
  nothing that requires PHP 8.0 or newer, let alone 8.3. The code is
  plain procedural/OOP PHP that would run unchanged on PHP 7.4.
- **WordPress core's own minimum supported PHP version is 7.4** (official
  `make.wordpress.org/core`, "PHP support clarification, spring 2026
  edition," confirms this has been the floor since WordPress core 7.0;
  8.3 is only the *recommended*, not required, version). Setting a free
  directory plugin's `Requires PHP` above WordPress core's own minimum,
  with no code-level justification, is non-standard — a plugin only does
  that when it genuinely needs newer syntax.
- **The closest real comparator ships far broader compatibility.**
  `wordpress.org/plugins/bangladesh-income-tax-calculator` — the plugin
  this repo's own prior specs (`taxlane-wp#59`, `#63`) already used as
  the closest real single-country tax-calculator comparator — declares
  `Requires PHP: 7.4` and `Requires at least: 5.0` per its own
  WordPress.org REST API record (checked 2026-12-06), a visibly broader
  compatibility claim than TaxLane's.
- **Real install-base cost.** Current WordPress.org PHP-version-usage
  reporting (make.wordpress.org core-team post, January 2026 snapshot)
  shows PHP 8.3 at only ~16.7% of monitored WordPress installs, with
  8.2 (~27.3%), 8.1 (~15.4%), and 7.4-and-below making up the bulk of the
  rest — a later November 2026 third-party figure citing the same
  WordPress.org source puts 8.3 at ~28%, 8.2 at ~22%, with ~19% still on
  7.4 or older. Whichever figure is more current, the plugin's `Requires
  PHP: 8.3` excludes a majority of the real install base outright, for a
  version floor the code doesn't actually need. This directly works
  against the plugin's own stated purpose — being the first Nigeria-
  specific tax-calculator plugin on `wordpress.org` (`taxlane-wp#59`
  already confirmed no Nigeria-specific competitor exists) — by turning
  away most visitors who'd otherwise be able to install it on the first
  try.

## What ships

All of it lands in `quineworks/tax-lane:wp-plugin/` and
`.github/workflows/wp-plugin-ci.yml`, no dependency on `taxlane-wp`
having any content yet.

- **Lower `Requires PHP` to `7.4`** in three places that must stay in
  sync (same three `#3501` changed together):
  - `wp-plugin/taxlane-calculators.php` plugin header.
  - `wp-plugin/readme.txt`'s `Requires PHP:` line.
  - `wp-plugin/composer.json`'s `require.php` (`>=8.3` → `>=7.4`) — this
    is the *runtime* requirement users' sites must meet; it's separate
    from `require-dev` (see CI below, which can stay newer since dev
    tooling never ships to a user's site).
- **Revert `taxlane.ng/developers`' plugin card** (the string
  `web/src/lib/content/developersContent.tsx` line ~1044,
  `taxlane-wp#65`'s own fix target) from `PHP 8.3+` back to `PHP 7.4+`,
  so the landing page stays accurate to the lowered floor instead of
  overstating it the opposite direction `#65` originally fixed.
- **Add real multi-version PHP compatibility coverage to CI**, so the
  floor is actually verified going forward instead of asserted once and
  left to drift (the exact failure mode that produced this gap in the
  first place — `#3501` raised the header to match CI's one container
  rather than the other way around):
  - Add a `php -l` syntax-lint pass (the existing `Lint` step in
    `wp-plugin-ci.yml`'s `test` job already does this, just needs to run
    across a matrix) against at least `php:7.4-cli` and `php:8.3-cli` —
    the two ends of the claimed support range — using a GitHub Actions
    matrix on the `container` key, mirroring the existing single-version
    job shape.
  - The full PHPUnit suite only needs to keep running on `php:8.3-cli` —
    `composer.json`'s `require-dev` pin (`phpunit/phpunit: ^10.0`)
    requires PHP 8.1+ for the *dev/test* toolchain itself, which is fine
    and unrelated to the runtime floor above; don't attempt to run
    PHPUnit under 7.4's container, since the dev dependency genuinely
    doesn't support it. Lint-only on the older leg is sufficient to catch
    the actual risk (someone later adding 8.x-only syntax without
    noticing the header says 7.4) without forcing a PHPUnit downgrade.

## Non-goals (explicit cut)

- **No change to any PHP syntax or language feature used in the code.**
  Nothing in this spec asks for new 7.4-compatible rewrites — the audit
  above already confirms the existing code needs no change; this is a
  metadata + CI-coverage fix, not a refactor.
- **No bump of `Requires at least` (WordPress core version).** Unrelated
  axis, unchanged at `5.8`, not touched by this proposal.
- **No PHPUnit downgrade to restore full-suite testing on PHP 7.4.** See
  "What ships" above — lint-only coverage on the lower leg is the right
  tradeoff; downgrading the whole dev toolchain's PHPUnit major version
  to chase test coverage on a PHP floor no code change actually risks is
  disproportionate effort for this gap.
- **No general "support the oldest possible PHP version" push.** 7.4 is
  the specific, defensible floor here because it's WordPress core's own
  documented minimum *and* the comparator's own declared floor — not an
  invitation to chase EOL versions below what WordPress core itself
  supports.

## Test cases for the implementer

- `php -l` passes against every file in `taxlane-calculators.php`,
  `includes/`, and `tests/` under both `php:7.4-cli` and `php:8.3-cli`
  (the new CI matrix legs) — confirms the "no 8.x-only syntax" audit
  above holds in CI, not just in a manual grep.
- `composer validate --strict` still passes with `require.php` at
  `>=7.4` (no conflicting dependency version constraint elsewhere in
  `composer.json` — `require-dev`'s PHPUnit pin is a dev-only constraint
  and doesn't affect `composer validate`'s check of `require`).
- The existing PHPUnit suite (51+ tests as of `#3501`) still passes
  unchanged on `php:8.3-cli` — this change touches no application logic.
- `wp-plugin/readme.txt`, the plugin header, and `composer.json` all
  read `7.4` with no leftover `8.3` reference in any of the three.
- `taxlane.ng/developers`' WordPress plugin card reads `PHP 7.4+`, matching
  the lowered floor, with `Developers.test.tsx`'s existing assertions
  updated to match (same suite `#3501`'s `PR#3527`/`taxlane-wp#65` touched
  for the opposite-direction string).
- Plugin Check (PCP) still passes — no application code changed, so no
  new PCP finding is expected; re-run it per `taxlane-wp#63`'s own CI gate
  rather than assuming.
