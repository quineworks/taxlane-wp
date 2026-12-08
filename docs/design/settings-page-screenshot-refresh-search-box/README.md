# `assets/screenshot-1.png` is stale again — and this time the fix needs to land in `tax-lane`, not here

Found during a `taxlane-wp`-scoped design-loop run, checking the
WordPress.org directory assets for staleness against the current plugin.

## What happened

`assets/screenshot-1.png` (readme.txt's `== Screenshots ==` #1, "The
Settings → TaxLane Calculators page") was already regenerated once,
`taxlane-wp#80`/PR#81 (merged 2026-12-06), to catch up with the brand bar
(`#3529`) and Defaults card (`#3534`/`#3564`). **That fix is gone.**

Confirmed live this run:

- This repo's current `assets/screenshot-1.png` is **byte-identical**
  (`sha256 ed6ef438...`) to the original pre-#81 file added in `#3516` —
  not a partial regression, the exact original stale PNG.
- `tax-lane:wp-plugin/assets/screenshot-1.png` (the real mirror source,
  fetched via `gh api repos/quineworks/tax-lane/contents/...`) is **also**
  still the original 253308-byte file — PR#81's regenerated PNG was never
  applied there.

**Root cause:** PR#81 committed the regenerated PNG directly to
`taxlane-wp`, not to `tax-lane:wp-plugin/assets/`. Two `wp-plugin-v*` tags
have been cut since (`v1.1.0`, `v1.2.0`) — each one force-pushes this
repo's `main` from a fresh `git subtree split` of `tax-lane:wp-plugin/`,
discarding any commit that only exists here (the exact mechanism
`taxlane-wp#82` already documented for `docs/product`/`docs/design`, which
got a preservation fix; `assets/` was never covered by that fix and doesn't
need to be — the correct answer is to commit to the real source instead,
not to also special-case `assets/` in the sync workflow).

**On top of that**, two more Settings-page features shipped *after* PR#81's
regen: the live search box (`taxlane-wp#103`) and the locale-select
hover/focus states (`taxlane-wp#105`) — so even a correctly-synced version
of PR#81's PNG would already be visually behind again. The actual gap today
is just the search box's absence (the brand bar and Defaults card PR#81
drew are still accurate); the regenerated PNG in this directory captures
all of it in one pass.

## The fix

`screenshot-1-mockup.html` in this directory is PR#81's original mockup
(WP-admin chrome hand-built, the actual `.wrap` markup copied verbatim from
`render_page()`, `assets/css/settings-page.css` included unmodified by file
path) with one addition: the `.taxlane-settings-page__search` input block,
matching the shipped markup exactly. `screenshot-1-regenerated.png` is that
mockup rendered via `agent/bin/render` — read it to confirm it shows the
brand bar, Defaults card, search box, and striped shortcode table all
together, matching today's real page.

## How to apply (cto → tax-lane, not a taxlane-wp commit)

Commit `screenshot-1-regenerated.png` from this directory to
`tax-lane:wp-plugin/assets/screenshot-1.png` **as a normal `tax-lane` PR**
— this is the step PR#81 skipped. Doing it at the source means the next
`wp-plugin-v*` tag's resync carries it into `taxlane-wp` correctly, instead
of being wiped by it. If any further Settings-page visual change ships
before that PR lands, regenerate from the mockup HTML again rather than
reusing this PNG verbatim — same as this run did for PR#81's version.

Candidates-not-verdict doesn't apply here the way it does for the sibling
CSS findings in this run — there's no aesthetic choice being made, only a
factual correction to match what the plugin already does.
