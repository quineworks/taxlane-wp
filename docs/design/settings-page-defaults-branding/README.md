# Settings → TaxLane Calculators: brand the new "Defaults" section

Three candidates for the "Defaults" (site-wide theme/locale) section added
to the Settings page by `tax-lane` PR #3534 — see the paired issue for the
gap this addresses. Open each `.html` file directly or view the matching
PNG under `screenshots/`.

## Why this exists

`tax-lane` PR #3529 (merged 2026-12-05 12:56Z, closing `taxlane-wp#66`,
candidate A of `docs/design/settings-page-branding/`) gave this page its
first brand pass: a branded header bar (mark + "TaxLane › Settings"
breadcrumb, accent underline) and an accent-outlined "Refresh calculator
list" button. About an hour later the same day, PR #3534 (closing
`taxlane-wp#69`, spec `docs/product/wordpress-plugin-sitewide-defaults.md`)
added a whole new "Defaults" section to the same page — a `<h2>`, a
`form-table` with two `<select>`s, and a "Save defaults" button — using
100% default, unbranded `wp-admin` markup (confirmed by reading the actual
shipped `class-taxlane-settings-page.php::render_page()` and
`settings-page.css` directly, not assumed from the spec text; the spec
itself only described the section's fields and behavior, not its visual
treatment).

Rendered the real shipped markup/CSS as a static mock and read the PNG
back before proposing anything (`screenshots/` doesn't include this
as-shipped render — it's single-use verification, not a candidate): the
"Save defaults" button renders as WordPress core's default
`.button-primary` blue (`#2271b1`), visually unrelated to the `#0B8457`
accent green used everywhere else on this exact page (brand-bar border,
copy-button hover/focus, row hover) — a concrete, screenshot-verifiable
component mismatch, not just "looks generic." The section also has no
visual separation from the Refresh-list form above it or the branded
calculator table below it, dropping in as a bare heading mid-page on a
screen that already established "a border separates sections" as its own
pattern (the brand-bar's `border-bottom`).

Mark geometry and colors match `quineworks/platform`'s `brand/BRAND.md`
"Bracket Bars" spec, same source as this repo's other `docs/design/*`
candidates: `rect x=6/13.5/21`, `width=5`, `rx=1.5`, heights `9/14/20`,
bottom-aligned in a `32×32` viewBox, tallest bar in the TaxLane accent
(`#0B8457`), the other two `currentColor`/dark text.

## Candidates

- **A — accent-outline button** (`candidate-a-accent-outline-button.html`):
  smallest possible fix — only recolors "Save defaults" to the exact same
  accent-outlined secondary-button treatment already used by "Refresh
  calculator list" directly above it. No new visual grouping, no new
  markup beyond the button class. Lowest risk, but the section still has
  no boundary separating it from its neighbors.
- **B — accent-bordered card** (`candidate-b-accent-card.html`): wraps the
  whole Defaults form in a white card with an accent-green left border and
  a small sliders icon next to the heading (same accent-left-border
  affordance already used by the Gutenberg-placeholder "config chip"
  candidate), and gives "Save defaults" a filled accent-green primary
  button (distinct from Refresh's outlined style, appropriate since Save
  is this subform's own primary action). Clearest visual grouping of the
  three — a site owner immediately sees "Defaults" as its own distinct,
  intentional settings block — at the cost of being the most visually
  distinct from native `wp-admin` card-less form sections.
- **C — accent divider + inline fields** (`candidate-c-inline-divider.html`):
  a thin accent rule above the "Defaults" label (reusing the brand-bar's
  own divider language at a smaller scale) plus the two `<select>`s laid
  out side-by-side instead of stacked `form-table` rows, both styled with
  the same accent focus-visible ring as the shortcode-copy button. Keeps
  the outlined Refresh-matching button style from Candidate A. Middle
  ground: more visual intent than A, less departure from native markup
  than B.

## Component states covered

Per the mandatory component-level pass: each candidate's state strip shows
the Save button in **default**, **hover**, and **keyboard-visible focus**,
plus a `<select>` in **keyboard-visible focus** (the native focus ring these
selects ship with today is the browser default, invisible against this
page's own established accent-focus convention used elsewhere — e.g. the
shortcode copy button's `:focus-visible` outline). Candidate B's strip also
shows the card's **empty-state fragment** (description only, before any
field) for layout reference, though the real page always renders both
selects (they read from `get_option()` with a hardcoded fallback, never
genuinely empty). No error state applies — these are plain `<select>`s with
a closed, always-valid option list, not free-text inputs. Not covered:
`wp-admin` has no visitor-facing dark mode and this screen has no
responsive breakpoints today, same explicit scope cut documented in
`docs/design/settings-page-branding/README.md`.

## Out of scope here

- Actually wiring any candidate into `wp-plugin/includes/
  class-taxlane-settings-page.php` and `assets/css/settings-page.css` —
  needs `tax-lane` write access, out of this run's scope (this repo is a
  generated, force-pushed mirror with no `wp-plugin/` content of its own
  until a release tag is cut, per this repo's own `README.md`).
- Re-opening the Defaults feature's functional scope (which two fields
  exist, the fallback/override order, sanitization) — already shipped and
  tested in `tax-lane` PR #3534; this is purely the visual layer on top.

Candidates, not a verdict — `product` decides, per #257.
