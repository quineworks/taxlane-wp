# Settings → TaxLane Calculators: branding + copy-shortcode UX

Three candidates for the plugin's actual control-panel screen (Settings →
TaxLane Calculators) — see the paired issue for the gap this addresses.
Open each `.html` file directly or view the matching PNG under
`screenshots/`.

## Why this exists

Every other TaxLane WordPress-plugin surface has had a branding pass by
now: the Gutenberg block's editor-canvas placeholder + inserter icon
(`docs/design/gutenberg-block-placeholder/`), the repo's social preview
card, the icon/banner listing assets (`taxlane-wp#1`, shipped). The
**Settings page** — the one screen every single site owner who installs
the plugin actually lands on and uses, per `wp-plugin/includes/
class-taxlane-settings-page.php` (confirmed by reading the shipped PHP/CSS
directly, not assumed from a spec) — never got one. Its current shipped
markup (`render_page()` + `assets/css/settings-page.css`) is 100% default
`wp-admin` chrome: a bare `<h1>`, a `widefat striped` table, no TaxLane
mark, no accent color anywhere. Confirmed visually against the plugin's
own `wp-plugin/assets/screenshot-1.png` (the real capture of this exact
screen, shipped `tax-lane#3512`/`#3515`).

Two concrete, previously-unaddressed component-level flaws, not just "it
looks generic":

1. **No brand identity at all** on the page a site owner spends the most
   time on (copying shortcodes for however many of the 31 calculators they
   want to embed) — a missed opportunity next to how deliberately branded
   every other touchpoint now is.
2. **The shortcode "copy" interaction has no real affordance.** The
   shipped `<input readonly onclick="this.select()">` only selects the
   text on click — there's no visual cue that this is how you get the
   value, and the user still has to know to hit Ctrl+C/Cmd+C themselves
   afterward. With `max-width: 800px` on the table and a fixed-width
   shortcode column, several of the catalog's longer shortcodes (any
   calculator name with a `locale` attribute, e.g. `[taxlane_calculator
   type="lagos-land-use-charge" locale="ha"]`) visibly truncate in the
   input with no ellipsis/overflow affordance — confirmed in
   `screenshot-1.png`, where multiple rows show a cut-off value with no
   indication more text follows.

## Candidates

- **A — branded header, minimal table change** (`candidate-a-branded-
  header.html`): adds a slim branded header strip (mark + "TaxLane ›
  Settings" breadcrumb, accent underline) above the page, keeps the
  existing native `widefat`-style table as-is, and replaces the
  click-to-select input with a real copy-to-clipboard icon button (with a
  "copied" success state). Smallest, lowest-risk change from what's
  shipped — the actual row/table markup barely moves.
- **B — full accent redesign, card list** (`candidate-b-accent-cards.html`):
  replaces the table with a card per calculator (accent-green left border,
  same rhythm as the already-shipped Gutenberg-placeholder "config chip"
  candidate), a count pill ("31 calculators · 5 languages"), and a
  labeled "Copy"/"Copied" button instead of an icon-only one (more
  discoverable at the cost of a wider row). Most thorough brand pass, but
  the largest visual departure from native `wp-admin` table conventions.
- **C — native WP pattern + sticky header** (`candidate-c-native-sticky.html`):
  puts the mark inline in the `<h1>` (same convention several established
  plugins — Jetpack, WooCommerce — already use) and turns "Refresh
  calculator list" into a `page-title-action` button next to the title
  (WordPress's own idiomatic pattern, e.g. Pages → "Add New") instead of a
  floating form below the description. Also fixes a second, separate
  usability problem this screen has now that the catalog has grown to 31
  rows: the column headers scroll out of view with the rest of the page.
  This candidate scopes the table to a fixed-height scrolling container
  with a `position: sticky` header row (visible mid-scroll in the
  screenshot) so the Calculator/Language/Shortcode labels stay in view —
  closest to shipped behavior change, not just a visual reskin.

Mark geometry and colors match `quineworks/platform`'s `brand/BRAND.md`
"Bracket Bars" spec, same source already used by this repo's
`docs/design/social-preview/` and `docs/design/gutenberg-block-placeholder/`
candidates: `rect x=6/13.5/21`, `width=5`, `rx=1.5`, heights `9/14/20`,
bottom-aligned in a `32×32` viewBox, tallest (rightmost) bar filled with
the TaxLane product accent (`#0B8457`), the other two dark text /
`currentColor`.

**Glyph note:** the first render pass used Unicode icon glyphs (↻ refresh
arrow, copy/check marks) inline in button labels; headless Chromium's
system font stack in this environment doesn't cover them (same class of
bug as the known ₦-glyph issue documented in `docs/design/social-preview/
README.md`), so they rendered as empty boxes. All three candidates use
small inline SVG icons instead — verified by rendering and reading back
each PNG before finalizing.

## Component states covered

Per the mandatory component-level pass: each candidate includes a small
state-strip below the main mockup showing the copy button/row in
**default**, **hover**, **keyboard-visible focus**, and **copied-success**
states, plus the **empty state** (`render_page()`'s "No calculators loaded
yet" branch, before the first catalog fetch succeeds). Candidate C also
shows the "Refresh calculator list" action's default/hover/focus states
explicitly, since it changes from a form-submit button to a
`page-title-action`.

**Scope cut, explicit:** this is a `wp-admin` backend screen, not a themed
front-end page — WordPress's admin area has no site-visitor dark mode to
check against (distinct from a personal per-user admin color scheme
preference, which is a separate, pre-existing WP core feature none of
these candidates touch or need to). Likewise not covered: a dedicated
mobile-viewport pass — `wp-admin` is overwhelmingly a desktop-width
surface for this kind of settings screen, same assumption the shipped
page itself already makes (no responsive breakpoints in
`settings-page.css` today).

## Out of scope here

- Actually wiring any candidate into `wp-plugin/includes/
  class-taxlane-settings-page.php`, `assets/css/settings-page.css`, and
  `assets/js/settings-page.js` — needs `tax-lane` write access, out of
  this run's scope (this repo is a generated, force-pushed mirror with no
  `wp-plugin/` content of its own until a release tag is cut, per this
  repo's own `README.md`).
- Re-opening the page's existing functional scope (per-row locale select,
  refresh-button server round-trip, admin notice on refresh) — this is
  purely the visual/branding and copy-interaction layer on top of what's
  already shipped.

Candidates, not a verdict — `product` decides, per #257.
