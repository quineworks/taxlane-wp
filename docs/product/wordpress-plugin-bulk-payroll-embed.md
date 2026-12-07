# WordPress plugin: make the Bulk PAYE (Payroll) calculator embeddable

Status: **shipped** (`taxlane-wp#109`, closed 2026-12-07; part 1 —
`routeMeta.ts`/embeddable-widget support for `/calculator/payroll` —
landed via `tax-lane#3706`, part 2 — this plugin's own readme.txt
bullet/FAQ/screenshot-6 update, zero plugin code change needed per "What
ships" below — landed via `taxlane-wp#110`). Stale "proposed" status
corrected 2026-12-07 (scheduled product loop, `platform#314`/`#317`).
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]`
at the start of this run (2026-12-07, scheduled product loop,
`platform#314`/`#317`/`#318`; this repo doesn't define an `agent-product`
label at all). Self-initiated, grounded in a direct read of this plugin's
catalog code, `taxlane.ng/embeddable-calculators.json`, and
`quineworks/tax-lane`'s `routeMeta.ts`/embeddable-widget spec (verified
2026-12-07), plus competitive research below. No new tax/domain fact
introduced — this is plugin-distribution/UX scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#59`/`#63`/`#64`/`#65`/`#68`/`#71`/`#75`/
`#77`/`#83`/`#93`/`#100`/`#102`: this run is scoped to `quineworks/
taxlane-wp` only. The actual change lands in `quineworks/tax-lane:web/
src/lib/content/routeMeta.ts` (adding one path to
`EMBEDDABLE_CALCULATOR_PATHS`) plus whatever `Payroll.tsx` work its own
`?embed=1` rendering needs — outside this repo — but this plugin's own
catalog/shortcode/block/widget/paste-link code picks up a new catalog
entry automatically with **zero plugin-side code change** (see "What
ships" below), so the finding and its paired issue stay here, same
cross-repo routing every prior spec in this repo has used.

## The gap (verified 2026-12-07)

- `taxlane.ng/embeddable-calculators.json` lists all **25** embeddable
  calculators today, and every one of them is reachable through all four
  of this plugin's placement routes (shortcode, Gutenberg block,
  Elementor widget, paste-link). The one TaxLane calculator conspicuously
  **not** in that list is `/calculator/payroll` — "Bulk PAYE Calculator
  for Payroll & HR" (confirmed live, `curl -sI` returns `200`, page
  `<title>` is "Bulk PAYE Calculator for Payroll & HR — TaxLane"),
  shipped back in July (`tax-lane#321`) and still actively maintained
  since (mobile-accessibility fix `tax-lane#2850`, housing-loan-relief
  extension `tax-lane#2861`, a Google Sheets companion template
  `tax-lane#3554` shipped as recently as 2026-12-05).
- The exclusion is a deliberate, written MVP cut from the *original*
  embed-widget spec (`tax-lane:docs/product/embeddable-calculator-
  widget.md`, 2026-07-19, "Explicit non-goals"): *"No Payroll (bulk CSV)
  or Records/RecordsCompare embeds. Payroll's multi-row table and
  file-upload flow isn't a lightweight-embed shape... Not addressed
  here."* That doc predates this WordPress plugin even existing (the
  plugin's own spec, `wordpress-calculator-plugin.md`, is from
  2026-10-06) and predates the auto-resize mechanism's own battle-testing
  across 25 very differently-shaped calculators since — it's a deferred
  MVP cut, not a permanent "never," and the two stated reasons no longer
  hold up on their own terms:
  - **"Multi-row table" is exactly what the plugin's auto-resize already
    solves.** `assets/js/resize-listener.js`'s `postMessage`-driven resize
    (`TaxLane_Shortcode`'s shared script, same mechanism the *Records*
    comparison pages and every land-use-charge calculator with a results
    table already use inside an iframe on taxlane.ng itself) was built to
    make *any* content height work, not just short single-field forms —
    a table growing to N rows is a height change like any other, not a
    structurally different shape.
  - **The file-upload concern doesn't apply inside an iframe the way it
    would across a real cross-site boundary.** The CSV upload happens
    entirely client-side, in JS running on `taxlane.ng`'s own origin
    inside the iframe — identical to visiting `/calculator/payroll`
    directly. Nothing about the *host* WordPress page's origin is
    involved in the file read at all.
- **This is the single highest-value calculator to leave out of this
  plugin's own named audience.** The plugin's entire readme pitch is "no
  coding required" embedding for site owners; its WP.org category/tags
  (`payroll`, `hr`) and WPBeginner's own tax-plugin roundup criteria
  (ease of configuration for non-technical owners) point at exactly the
  kind of site that installs this plugin: HR consultancies, payroll
  bureaus, and accounting-firm WordPress sites. For that specific
  audience, a bulk/multi-employee payroll tool is a materially stronger
  lead-generation and credibility tool on their own site than any single
  one of the 25 individual calculators already embeddable — and it's the
  one tool that audience is least likely to find acceptable to leave off
  their own site once they learn it exists.
- **No comparator checked for the Elementor-widget/paste-link specs**
  (`Bangladesh Income Tax Calculator`, `Calcopolis`, `FastTax Calculator`
  — all re-checked 2026-12-07) **offers a bulk/multi-row payroll
  calculator at all**, embeddable or otherwise — every one of them is a
  single-employee/single-entry calculator. Shipping this would make
  TaxLane's plugin the only one in this comparison set offering a bulk
  payroll tool on a WordPress site, not merely catching up to a
  comparator's existing feature (the same "first, not catching up"
  framing the Elementor-widget spec's own Non-goals used to explicitly
  **decline** doing the same for Divi, absent real demand evidence — this
  case is different because the underlying calculator and its audience
  fit already exist and are proven, not speculative).

## What ships

Two independent pieces, split by repo — this run only specs and files the
combined finding; `cto` routes each half appropriately.

**In `quineworks/tax-lane` (not this run's repo, implementation only):**

- Add `ROUTE_META.payrollCalculator.path` to `EMBEDDABLE_CALCULATOR_PATHS`
  in `web/src/lib/content/routeMeta.ts` — the single source of truth
  `isEmbeddableCalculatorPath()` and `embeddableCalculatorsCatalog.ts`
  both already consume, so this one array edit is sufficient for
  `/calculator/payroll?embed=1` to start rendering a chrome-free embed and
  for `embeddable-calculators.json` to list it, with no second list to
  update (the exact drift class `tax-lane#2690` already fixed).
- Verify `Payroll.tsx`'s `?embed=1` rendering at common embed widths
  (390px phone-width floor, matching every other embeddable calculator's
  existing verification bar) and at a realistic multi-row roster size
  (e.g. 10-20 employees) to confirm the resize message fires correctly as
  rows are added/removed — this is the one piece of real engineering
  verification work this spec asks for, not a given.
- The CSV-upload and payslip-PDF-export flows need no special-casing for
  the embed context — both already run entirely client-side against
  `taxlane.ng`'s own origin inside the iframe, unchanged from a direct
  visit.

**In this plugin (`quineworks/tax-lane:wp-plugin/`), once the catalog
entry above exists:**

- **Zero code change.** `TaxLane_Catalog::get_cached()` fetches
  `embeddable-calculators.json` and already drives the shortcode's
  `type` validation, the Gutenberg block's dropdown, the Elementor
  widget's dropdown, and the paste-link handler's regex-independent
  `TaxLane_Catalog::find( $type )` lookup — every one of those four
  surfaces picks up a new `payroll` entry automatically on its next daily
  cron refresh (or an admin's manual "Refresh calculator list" click),
  exactly as designed, with no plugin release needed to surface it.
- **readme.txt**: add one new Features bullet naming the Bulk PAYE/
  Payroll calculator by name (parity with how the existing readme already
  names "PAYE, VAT, CIT, and more" rather than leaving every calculator
  implicit) and one new FAQ-adjacent sentence noting the recommended
  minimum `height` for a payroll embed (e.g. `height="900"` as a sensible
  starting point for a roster-sized table before auto-resize settles) —
  the one piece of plugin-side documentation this unlocks, not a feature
  change.
- **A sixth WP.org screenshot** showing `[taxlane_calculator
  type="payroll"]` rendering a populated roster table on a live page —
  same "show, don't just claim" precedent `taxlane-wp#64` set, and
  particularly worth showing here since this is the one calculator shape
  that looks meaningfully different from every single-field calculator
  the other five screenshots already show.

## Non-goals (explicit cut)

- **No Records/RecordsCompare embeds.** The original spec's other
  exclusion stands unchanged and for an unrelated reason — those pages
  show a visitor's own on-device saved data, which has nothing meaningful
  to show a different visitor on someone else's WordPress site. This
  spec only revisits the Payroll half of that original non-goal.
- **No new plugin-side attribute for CSV template/sample-data
  prefilling.** A pasted/embedded Payroll calculator starts empty, same
  as visiting `/calculator/payroll` directly — no plugin-specific
  pre-seeding behavior is proposed here.
- **No change to the plugin's four placement mechanisms themselves.**
  This is purely a new catalog entry flowing through machinery that
  already exists; it is not a reason to add a fifth placement route or
  change any of the existing four.

## Test cases for the implementer

- Once `payrollCalculator` is in `EMBEDDABLE_CALCULATOR_PATHS`:
  `taxlane.ng/embeddable-calculators.json` lists a `payroll` entry with
  `path: '/calculator/payroll'` and the same five-locale coverage every
  other calculator already has (English confirmed live today; Hausa/
  Yoruba/Igbo/Pidgin coverage depends on `routeMeta.ts`'s existing
  per-locale `payrollCalculator{Pcm,Ha,Yo,Ig}` entries actually having
  translated copy — verify before claiming full coverage, don't assume
  parity with the other 25 just because the English route exists).
- `[taxlane_calculator type="payroll"]` on a live WordPress page renders
  the same roster-upload UI `/calculator/payroll` shows directly, resizes
  correctly as rows are added via CSV upload, and the existing
  unknown-type admin notice still fires correctly for a typo'd `type`
  (unchanged plugin-side behavior — this is the regression check, not new
  behavior).
- The Gutenberg block's and Elementor widget's **Calculator type**
  dropdown lists "Bulk PAYE Calculator for Payroll & HR" (or equivalent
  catalog `title`) alongside the existing 25 options, with no plugin code
  change required to see it appear — confirms the "zero plugin-side code
  change" claim above rather than assuming it.
- Pasting `https://taxlane.ng/calculator/payroll` on its own line in the
  block editor auto-embeds it via the existing paste-link handler, same
  as any other catalog entry.
- At 390px width, the embedded roster table doesn't force horizontal
  page-level scroll on the host WordPress page (it may scroll internally
  within its own iframe, matching `/calculator/payroll`'s own direct-visit
  mobile behavior per `tax-lane#2850`'s existing fix) — verified visually,
  not assumed from the other calculators' narrow-width behavior.
