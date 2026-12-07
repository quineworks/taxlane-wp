# WordPress plugin: live search on the Settings → TaxLane Calculators table

Status: **shipped** (tax-lane#3684, merged 2026-12-07; the search box is
live in `quineworks/tax-lane:wp-plugin/includes/class-taxlane-settings-
page.php`). Stale "proposed" status corrected 2026-12-07 (scheduled
product loop, `platform#314`/`#317`) — see `taxlane-wp#107` for the
separate finding that this and three sibling features aren't yet in a
tagged release, so this repo's own mirror/zip still lack them.
Owner: `product`
Not tied to an `agent-product` finding — this repo doesn't define an
`agent-product` label at all (confirmed via `gh label list --repo
quineworks/taxlane-wp`, 2026-12-07) and `gh issue list --repo
quineworks/taxlane-wp --state open` returns `[]`. Self-initiated,
scheduled product loop (`platform#314`/`#317`/`#318`), grounded in a
direct read of `includes/class-taxlane-settings-page.php` plus the live
`embeddable-calculators.json` catalog and competitive research below. No
new tax/domain fact introduced — this is plugin-admin-UX scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as every prior spec in this repo (`taxlane-wp#1`/`#59`/`#63`/
`#65`/`#68`/`#71`/`#75`/`#77`/`#83`/`#93`/`#100`): this run is scoped to
`quineworks/taxlane-wp` only. This feature is entirely self-contained
inside the plugin's own Settings page — it needs no change to
`quineworks/tax-lane`'s web app and no catalog JSON shape change (see
Non-goals for the one adjacent idea that *would* need one). It still gets
implemented in `quineworks/tax-lane:wp-plugin/` (the editable source this
repo mirrors via the `wp-plugin-v*` tag resync, `taxlane-wp#82`) rather
than as a direct commit here — the exact mistake `taxlane-wp#94`/PR #95
already made and had to redo — and must not be repeated by whoever
implements this.

## The gap (verified 2026-12-07)

- `includes/class-taxlane-settings-page.php::render_page()` renders every
  cached calculator as one row in a single `<table class="widefat
  striped">`, top to bottom, in whatever order the catalog JSON returns
  them — no search box, no filter, no grouping. I fetched the live
  catalog directly (`https://taxlane.ng/embeddable-calculators.json`,
  2026-12-07) and counted **25 calculators**: 12 federal (PAYE, VAT,
  Presumptive Tax, CIT, WHT, Employer Cost, CGT, Stamp Duty, Direct
  Assessment, Import Duty, Pension Contribution, NHF Contribution) and
  13 state Land Use Charge/Ground Rent calculators (Lagos, Ogun, Oyo,
  Kano, Ondo, Enugu, Edo, Anambra, Imo, Kogi, Kwara, Kaduna, Borno) —
  and `memory/reference/live-products.md` records the live product's own
  state-calculator count as still growing (16+ LUC states as of
  2026-10-24, more since). A site owner who wants, say, the Kano
  calculator's shortcode has to visually scan a 25-row, unindexed table to
  find it, and that row count only grows with every future state launch —
  this plugin has no way to cap it.
- This table is the plugin's single most-used page per its own
  `readme.txt` (`== Installation ==` step 3 sends every new user here
  first), and it already carries a "Refresh calculator list" action and a
  "Defaults" card above the table — but nothing to help a user *find* a
  row once the table itself is long.
- **WPForms — already this repo's own established comparator** (cited for
  its "premade templates"/"visual builder" praise in
  `docs/product/wordpress-plugin-elementor-widget.md` and
  `docs/product/wordpress-plugin-block-patterns.md`, both citing
  WPBeginner's 2026 "Best Tax Calculator Plugins for WordPress" roundup) —
  puts exactly this pattern on its own admin screen for the same underlying
  problem (choosing one item out of a large, growing set): its **Form
  Templates** screen (WPForms → Form Templates) pairs a search bar with
  the long template list, letting a user type a few letters — e.g. "File
  Upload" — to narrow hundreds of templates down instantly, confirmed on
  WPForms' own documentation (`wpforms.com/docs/a-complete-guide-to-form-
  management/`, checked 2026-12-07). The underlying UX problem — too many
  items to scan visually, each identified mainly by name — is the same
  one this Settings table now has.
- This is a well-established, non-speculative WordPress admin pattern
  beyond WPForms too: a live, type-to-filter search box above a long
  admin list is the standard fix wherever a WordPress list of named items
  grows past a comfortable scan length (the same problem class covered by
  WordPress.org's own "Post Category Filter"/"Admin Category Search"
  utility plugins, checked 2026-12-07) — not a novel interaction a site
  owner would need to learn.

## What ships

Lands in `quineworks/tax-lane:wp-plugin/`, touching only
`class-taxlane-settings-page.php`'s own markup plus its existing enqueued
`assets/js/settings-page.js`/`assets/css/settings-page.css` — no change to
`TaxLane_Catalog`, `TaxLane_Shortcode`, the block, the Elementor widget, or
the embed handler, and no new network request (the search runs entirely
over the already-cached, already-rendered table; see the "no network
request" discipline `TaxLane_Catalog`'s own class docblock already
establishes for this page).

- **A search input** rendered immediately above the `<table
  class="widefat striped taxlane-settings-page__table">`, visible only
  when `$catalog['calculators']` is non-empty (no search box over the
  existing "No calculators loaded yet" empty state) — a standard WordPress
  `<input type="search">` using the same `widefat`-adjacent admin styling
  this page's other controls already use, with a placeholder of "Search
  calculators…" (`__()`, translatable) and an `aria-label` of "Search
  calculators by name" for the input itself, since the visible placeholder
  text disappears once a user starts typing.
- **Live, client-side filtering** in `assets/js/settings-page.js`: on each
  `input` event, lower-cases the query and the current value of each
  row's `<td>` calculator-name cell (the exact text `render_page()` already
  outputs via `$calculator['title']` — no new data attribute needed), and
  toggles that row's `hidden` attribute based on a case-insensitive
  substring match. An empty query un-hides every row. This is the same
  "plain DOM, no bundler, enqueued file" discipline the existing
  locale-select/copy-button logic in this same file already follows — no
  new dependency, no AJAX, no debounce library (25-100 DOM rows is well
  within what a plain `input` listener handles on every keystroke without
  perceptible lag).
- **A "No calculators match 'x'" message**, shown/hidden alongside the
  filtered rows (a `<tr>`-free `<p>` beneath the table, toggled the same
  way as the rows themselves) so a search with zero matches doesn't just
  render an ambiguous blank table — the same honest empty-state discipline
  `render_page()`'s existing "No calculators loaded yet" message already
  sets for the zero-catalog case.
- **readme.txt**: one new Features bullet ("The Settings page's calculator
  list has a live search box, so finding one shortcode among a growing
  catalog — now 25+ calculators across federal and state Land Use Charge
  types — takes a few keystrokes instead of scrolling.") and one new
  `== Changelog ==` entry under the next version bump.

## Non-goals (explicit cut)

- **No category/type filter (e.g. "Federal" vs. "State Land Use Charge")
  in this pass.** The catalog JSON (`embeddable-calculators.json`) carries
  no `category` field today — only `id`/`path`/`title`/`locales` (verified
  directly against the live response, 2026-12-07). Guessing a category
  client-side from substring matches on `id` or `title` (e.g. "contains
  'land-use-charge'") is exactly the kind of fragile, undocumented
  heuristic that breaks silently the next time a state calculator ships
  under slightly different wording (e.g. the existing `borno-land-use-
  charge` id vs. its own "Ground Rent" title, or `kwara-land-charge`'s id
  not even matching the `-land-use-charge` suffix the other twelve share)
  — this repo's own specs have consistently avoided introducing exactly
  this kind of guessed domain classification. A real category filter is a
  reasonable fast-follow once `tax-lane`'s catalog endpoint itself adds a
  `category` (or similar) field server-side — a `tax-lane`-side change,
  out of scope for this `taxlane-wp`-only run — at which point this same
  search box could grow a sibling dropdown filter, same WPForms-style
  pairing its own Form Templates screen already uses (search bar +
  category panel together). Flagging this explicitly rather than silently
  dropping it.
- **No change to the main front-end plugin surfaces.** This is the
  Settings page's own admin table only — the shortcode, Gutenberg block,
  Elementor widget, paste-link handler, and block patterns are all
  unaffected; none of them list calculators in a long scrollable form the
  way this one admin table does.
- **No server-side search/AJAX.** The full catalog is already present in
  the rendered HTML (same table `render_page()` always outputs); filtering
  what's already on the page client-side is strictly simpler and faster
  than a round-trip, and avoids adding any new `admin-ajax.php` action to
  maintain.
- **No persisted/remembered search query across page loads.** Each visit
  to the Settings page starts with every row visible; this is a one-time,
  in-session filter aid, not a saved preference — consistent with this
  page's existing "Defaults" card being the only thing on this screen that
  persists site-wide state via `update_option()`.

## Test cases for the implementer

- With the catalog populated (the common case), the search input renders
  above the table; typing "lagos" hides every row except "Lagos Land Use
  Charge Calculator" within one keystroke's debounce-free `input` event;
  clearing the field back to empty un-hides every row.
- The match is case-insensitive and substring-based: "VAT", "vat", and
  "a tax" (mid-word) all match their expected rows; a query matching zero
  rows (e.g. "zzz") hides every row and shows the "No calculators match"
  message; the message itself is hidden whenever at least one row is
  visible.
- The search input's own markup is screen-reader-labeled (`aria-label`)
  independent of its placeholder, and is keyboard-operable with no custom
  tab-order changes — standard `<input type="search">` behavior, nothing
  bespoke to test beyond confirming no `tabindex` override was added.
- With an empty catalog (fresh install, before the first catalog fetch),
  the search input does not render at all — the existing "No calculators
  loaded yet — click 'Refresh calculator list' above" message is shown
  exactly as it is today, unchanged.
- Changing a row's per-row language dropdown (the existing
  `.taxlane-locale-select` behavior) while a search filter is active
  continues to update that row's shortcode input in place, unaffected by
  whether the row is currently shown or hidden by the search filter.
- `composer test`'s existing PHPUnit suite still passes unchanged (no PHP
  behavior change — `render_page()` gains one new static markup block, no
  new data or control flow for PHPUnit to cover); the filtering logic
  itself is plain client-side JS with no PHP counterpart to unit-test,
  consistent with how the existing copy-to-clipboard/locale-select JS in
  the same file has no PHPUnit coverage of its own either.

Sources for the competitive grounding above:
- [A Complete Guide to Form Management](https://wpforms.com/docs/a-complete-guide-to-form-management/) — WPForms' Form Templates screen search bar
- [Using Form Templates](https://wpforms.com/docs/how-to-use-form-templates-in-wpforms) — WPForms' search + category browsing pairing
