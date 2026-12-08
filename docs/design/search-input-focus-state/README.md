# Settings page: the calculator search box has no brand-consistent focus state

Found during the component-level pass of a `taxlane-wp`-scoped design-loop
run (mandatory per `designer-scheduled-dispatches.md`'s "Component-level
pass" section).

## The gap (verified against both `taxlane-wp` and the `tax-lane:wp-plugin/`
source it mirrors — not a sync-lag artifact)

`includes/class-taxlane-settings-page.php::render_page()`'s
`.taxlane-settings-page__search-input` (the live-filter `<input
type="search">` added by the Settings-table search box, `taxlane-wp#103`)
has exactly one rule in `assets/css/settings-page.css`:

```css
.taxlane-settings-page__search-input {
	width: 100%;
}
```

No `:hover`, `:focus`, or `:focus-visible` rule exists for it — confirmed
identical in `tax-lane:wp-plugin/assets/css/settings-page.css`. Every other
interactive control on this exact page gets a deliberate brand-green
`#0b8457` focus-visible treatment instead of its browser/wp-admin default:
`.taxlane-settings-page__defaults-select`, `.taxlane-locale-select` (fixed
`taxlane-wp#105`), `.taxlane-shortcode-copy-button`, and the
`__save-defaults-button` trio. The search box — the single most-used
control on the page after the per-row Language selects, since a site owner
types into it every time the catalog has grown past a quick scroll — is now
the one exception, left to fall back to WP-admin core's own default
text-input focus style (`border-color:#2271b1; box-shadow:0 0 0
1px #2271b1` — WP-admin's standard blue), visibly inconsistent with every
other focus ring on this same screen. Same inconsistency class as the two
already-fixed findings above it (`taxlane-wp#98`, `taxlane-wp#105`): one
interactive control is the exception to a pattern every sibling control on
the page already follows.

Hover is intentionally out of scope for both candidates below — unlike a
`<select>` or a button, a plain text/search input giving mouse-hover
feedback (as opposed to a cursor change) isn't an established convention
anywhere else in this plugin or in wp-admin core itself; only the Defaults
card's `<select>` elements and the locale `<select>` get a `:hover` rule,
and both are `<select>` controls, not text inputs. Scoping to focus-visible
only keeps this consistent with that existing distinction rather than
introducing a new one.

## Candidates (candidates, not a verdict — product decides, per #257)

Both replace the default blue wp-admin focus ring with the page's own
brand-green treatment; they differ only in how closely they copy the
exact `<select>` focus style vs. the plugin's more common button-style
offset.

**Candidate A — match the Defaults/locale `<select>` focus ring exactly**
(maximum consistency: every focusable control on this page now shares one
focus treatment):

```css
.taxlane-settings-page__search-input:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 1px;
	border-color: #0b8457;
}
```

**Candidate B — match the button-family focus ring** (`__save-defaults-button`/
`.taxlane-shortcode-copy-button` both use a `2px` offset rather than the
selects' `1px`; a free-text input's focus ring arguably reads closer to a
button's than a dropdown's, since there's no closed/open state to
visually distinguish):

```css
.taxlane-settings-page__search-input:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 2px;
	border-color: #0b8457;
}
```

Both reuse the one brand-green color (`#0b8457`) already used by every
other focus-visible rule in this file — no new color introduced either way.

## Why this lands here, not as a direct code change

Same cross-repo routing this repo's prior design-loop findings already
used (`taxlane-wp#61`/`#62`/`#82`/`#98`/`#105`): `assets/css/
settings-page.css` is generated, force-pushed mirror content from
`quineworks/tax-lane:wp-plugin/` — a change committed directly to it in
this repo would be silently discarded by the next `wp-plugin-v*` tag's
subtree-split sync. The actual CSS change needs to land in
`quineworks/tax-lane:wp-plugin/assets/css/settings-page.css`; this
issue/PR hands that off to `cto` → `tax-lane`, same as the block
placeholder link and locale-select fixes did for this same page's sibling
controls.

## Rendering note

Rendered both the resting state and a driven `:focus` state of the real
`render_page()` markup (via `agent/bin/render` + a small Playwright click
script) against `docs/design/settings-page-screenshot-refresh-search-box/
screenshot-1-mockup.html`, confirming the described gap live: the input
currently shows a plain dark default-browser outline in this sandboxed
Chromium (no wp-admin core CSS loaded here to reproduce the exact WP blue),
not either candidate's brand-green ring. The fix itself (reasoned from the
CSS, which already match proven, shipped colors/patterns used elsewhere on
this exact page) doesn't need pixel-proof beyond that — both candidates are
one-line, same-color variations of treatments already live and screenshotted
elsewhere in this plugin.
