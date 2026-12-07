# WordPress plugin: premade block patterns for common calculator page sections

Status: **shipped** (tax-lane#3675, merged 2026-12-07; `class-taxlane-
block-patterns.php` is live in `quineworks/tax-lane:wp-plugin/includes/`).
Stale "proposed" status corrected 2026-12-07 (scheduled product loop,
`platform#314`/`#317`) — see `taxlane-wp#107` for the separate finding
that this and three sibling features aren't yet in a tagged release, so
this repo's own mirror/zip still lack them.
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]` at
the start of this run (2026-12-07, scheduled product loop,
`platform#314`/`#317`/`#318`). Self-initiated, grounded in a direct read of
the shipped `taxlane/calculator` Gutenberg block and its `block.json`
(verified 2026-12-07) plus competitive/standard-practice research below. No
new tax/domain fact introduced — this is plugin-distribution/UX scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#59`/`#63`/`#64`/`#65`/`#68`/`#71`/`#75`/
`#77`/`#83`/`#93`: this run is scoped to `quineworks/taxlane-wp` only. Like
the paste-link embed handler (`docs/product/wordpress-plugin-paste-link-
embed.md`), **this feature is entirely self-contained inside this plugin**
— it needs no change to `quineworks/tax-lane`'s web app, no new endpoint,
and no catalog JSON shape change; it registers patterns against the
`taxlane/calculator` block that already exists. It still gets implemented
in `quineworks/tax-lane:wp-plugin/` (the editable source this repo mirrors
via a `wp-plugin-v*` tag resync, `taxlane-wp#82`) rather than as a direct
commit here, same routing as every prior spec in this repo — and the same
routing mistake `taxlane-wp#94`/`#95` already made and corrected (a direct
commit to this repo's `includes/` gets silently wiped by the next release
sync) must not be repeated by whoever implements this.

## The gap (verified 2026-12-07)

- Today, placing a calculator on a page — by any of the three methods this
  plugin ships (shortcode, Gutenberg block, in-flight Elementor widget) —
  drops in the calculator alone. `includes/class-taxlane-block.php`'s
  `render_callback()` and the block's own `save()` (`null`, server-side
  render only) confirm there is no surrounding content: no heading, no
  intro copy, no FAQ. A site owner who wants a real page section — "Nigeria
  PAYE Calculator 2026" as an `<h2>`, a sentence of context, the embedded
  calculator, maybe an FAQ block below it — has to build every one of those
  pieces by hand, even though the calculator itself is one click away from
  the inserter.
- **WPBeginner's 2026 "Best Tax Calculator Plugins for WordPress" roundup**
  (fetched 2026-12-07, `wpbeginner.com/plugins/best-tax-calculator-plugins-
  for-wordpress/`) ranks **WPForms first** and gives "premade calculator
  templates" as a named reason, alongside a "beginner-friendly visual
  builder": *"WPForms offers a beginner-friendly visual builder, premade
  calculator templates, and conditional logic,"* and separately, *"Its
  user-friendly interface and extensive collection of pre-made templates
  make it easy for me to create [a usable calculator]."* The runner-up,
  Formidable Forms, is marked down specifically for *lacking* this ease:
  the roundup calls its feature set capable but says it "can overwhelm
  beginners" with "a steeper learning curve than WPForms" — the exact
  gap a premade starting point closes. This is the same roundup the
  Elementor-widget spec (`taxlane-wp#83`) already cited for its "visual
  builder" praise; the "premade templates" half of that same sentence
  hasn't been acted on yet.
- Nothing in this gap requires a new backend concept. WordPress core has
  shipped **block patterns** (`register_block_pattern()`) since 5.5
  specifically for this exact job — a named, pre-assembled group of blocks
  a user inserts in one click from the inserter's "Patterns" tab, then
  edits like any other content on the page. This is WordPress's own native
  answer to "premade template," available with zero new dependencies and
  zero paid tooling, fitting this plugin's existing "zero configuration,
  zero paid dependencies, zero ongoing cost" positioning (readme.txt
  Features list) exactly.
- This is a different, complementary gap from the two specs already merged
  this run cycle: the Elementor widget (`taxlane-wp#83`) and the paste-link
  handler (`taxlane-wp#93`) both make it *faster to place a bare
  calculator*. Neither helps a site owner build the kind of real page
  section — heading, context, calculator, FAQ — that an actual tax-
  calculator landing page needs, which is the specific thing WPBeginner's
  top pick is praised for.

## What ships

Lands in `quineworks/tax-lane:wp-plugin/`, registered alongside the
existing `taxlane/calculator` block — no change to that block itself, no
second rendering path, no change to `TaxLane_Shortcode::render()`.

- **A new `includes/class-taxlane-block-patterns.php`**, hooked onto
  `init` (same convention as every other `*_init()` call in
  `taxlane-calculators.php`), that:
  - Calls `register_block_pattern_category( 'taxlane', array( 'label' =>
    __( 'TaxLane Calculators', 'taxlane-calculators' ) ) )` so the
    patterns below group under their own labeled section in the inserter's
    Patterns tab, rather than mixing into WordPress's generic "Featured"/
    "Text" categories.
  - Registers **two patterns for the MVP**, each a `register_block_pattern()`
    call with a `content` string of serialized block markup (a `core/
    heading`, a `core/paragraph`, and a `taxlane/calculator` block with
    its `type` attribute pre-set — the same attribute shape
    `class-taxlane-block.php`'s `to_shortcode_atts()` already reads, no
    new attribute):
    1. **"PAYE Calculator Section"** — `core/heading` "Nigeria PAYE
       Calculator", `core/paragraph` with one sentence of generic framing
       copy ("Work out take-home pay after PAYE, pension, and NHF
       deductions."), then a `taxlane/calculator` block with `type: "paye"`
       (verified live in the catalog, `embeddable-calculators.json`'s
       `id: "paye"`) and every other attribute left blank so it follows
       site defaults, same as a freshly inserted block today.
    2. **"VAT Calculator Section"** — same shape, `core/heading` "Nigeria
       VAT Calculator", a one-sentence VAT-framing paragraph, `taxlane/
       calculator` with `type: "vat"` (verified live,
       `embeddable-calculators.json`'s `id: "vat"`).
  - Each pattern's `title` is translatable (`__()`), and its registered
    `categories` array is `array( 'taxlane' )` only — not also stuffed
    into a core category, so it only ever shows once.
  - A pattern's heading/paragraph copy is static, English-only, plain
    informational framing (no tax figures, no rates, no claims beyond "this
    calculator covers X") — no new domain fact; the `taxlane/calculator`
    block inside the pattern is the only thing that actually computes
    anything, and it's the existing, already-reviewed block.
- **readme.txt**: one new bullet under Features — "Two ready-to-use block
  patterns ('PAYE Calculator Section', 'VAT Calculator Section') under a
  TaxLane Calculators category in the block inserter's Patterns tab, each
  a heading + intro sentence + calculator, insertable in one click and
  fully editable afterward." One new `== Screenshots ==` entry showing the
  Patterns tab with the new category open (same "show, don't just claim"
  precedent `taxlane-wp#64` set for the other screenshots).
- **A `== Changelog ==` entry** under the next version bump, same
  convention as every other shipped feature in that section.

## Non-goals (explicit cut)

- **No third/fourth pattern covering every calculator type at launch.**
  PAYE and VAT are this plugin's two most universally relevant calculators
  (personal income tax and the one consumption tax every business deals
  with) and the two with the longest, most-established presence in the
  catalog (`readme.txt`'s own usage examples already use `type="paye"`).
  Patterns for CIT, Land Use Charge, or any of the state calculators are a
  natural fast-follow once there's evidence these two get used (e.g. a
  future `agent-product` finding, or simply expanding this set in a later
  scheduled run) — not blocking this MVP on building ten patterns nobody's
  asked for yet.
- **No FAQ block, accordion, or any block beyond heading/paragraph/
  calculator in the pattern content.** A richer "landing section" pattern
  with an FAQ below the calculator is a reasonable later enhancement, but
  it would need real FAQ copy per calculator (a content-writing task, not
  a one-sentence framing line), and risks drifting into asserting tax facts
  in static pattern text that the live calculator's own copy already
  covers and keeps current. Keeping the pattern to
  heading+paragraph+calculator avoids that risk entirely for this pass.
- **No change to the block editor's default insertion flow.** Patterns are
  an additional entry point in the inserter's Patterns tab; inserting the
  bare `taxlane/calculator` block directly, exactly as today, is unchanged
  and still the faster path for a user who doesn't want the extra heading/
  paragraph.
- **No synced ("reusable block") pattern.** These are one-time starting
  points a user customizes per page (standard, unsynced patterns) — a
  synced pattern that propagates edits across every page using it is the
  wrong semantics for a "section I'm about to rewrite the heading/copy of
  on this one page."
- **No submission to the separate WordPress.org Block Pattern Directory.**
  That's a distinct, opt-in public directory with its own review process;
  shipping the patterns inside this plugin (available the moment the
  plugin itself is active, same distribution as the block/shortcode
  already get) is the MVP. A standalone block-pattern-directory submission
  can be proposed separately if it proves worthwhile.

## Test cases for the implementer

- With the plugin active, opening the block inserter's **Patterns** tab
  shows a **TaxLane Calculators** category containing exactly the two
  patterns above; a search for "TaxLane", "PAYE", or "VAT" in the inserter
  surfaces the matching pattern (parity with the existing block/shortcode
  inserter-search behavior already documented for those surfaces).
  Component-level check (per `memory/reference/designer-scheduled-
  dispatches.md`'s mandatory inventory): verify this at both the ~375px
  mobile and desktop block-editor breakpoints, since the inserter's layout
  differs between them.
- Inserting "PAYE Calculator Section" adds a heading, a paragraph, and a
  `taxlane/calculator` block with `type` already set to `paye` and every
  other attribute blank — publishing the page renders the identical
  iframe markup a bare `[taxlane_calculator type="paye"]` shortcode would,
  confirming the pattern's embedded block uses the same `render_callback()`
  path and isn't a second implementation.
- Inserting "VAT Calculator Section" behaves identically for `type: "vat"`.
- After inserting either pattern, editing the heading text, the paragraph
  text, or the calculator block's own Inspector controls (type/theme/
  locale/height) behaves exactly as editing any other block on the page —
  patterns are a one-time starting point, not a locked or synced block;
  changing the embedded block's `type` away from `paye`/`vat` still updates
  its **Language** options to the newly selected calculator's own
  `locales` list, same `onChangeType()` behavior the block already has.
- If the cached catalog is empty (fresh install, catalog fetch hasn't run
  yet) the inserted `taxlane/calculator` block inside the pattern renders
  the same "Couldn't load the calculator list" `Placeholder` the bare block
  already shows in that state (`assets/js/block-editor.js`) — the pattern
  doesn't need or introduce a separate empty-state.
- Removing the plugin unregisters both patterns and the `taxlane` pattern
  category cleanly (no PHP notice, no orphaned category) — same
  deactivation hygiene as the block/shortcode's own registration.
- `composer test`'s existing PHPUnit suite still passes unchanged (no
  behavior change to `TaxLane_Block`/`TaxLane_Shortcode`; the new class
  only registers static pattern markup that references them).
