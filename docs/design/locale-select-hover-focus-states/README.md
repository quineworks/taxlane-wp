# Settings page: per-calculator Language `<select>` has no hover/focus state

Found during the component-level pass of the 2026-12-07 `taxlane-wp`-scoped
design-loop run (mandatory per `designer-scheduled-dispatches.md`'s
"Component-level pass" section).

## The gap (verified against both `taxlane-wp` and the `tax-lane:wp-plugin/`
source it mirrors — not a pending-sync artifact)

`includes/class-taxlane-settings-page.php::render_page()` renders two
different `<select>` elements on the same Settings → TaxLane Calculators
page:

- `#taxlane-default-theme`/`#taxlane-default-locale`, both carrying class
  `taxlane-settings-page__defaults-select` (the "Defaults" card at the top
  of the page).
- One `select.taxlane-locale-select` **per catalog row** (today 25 of
  them — one per calculator), in the "Language" column of the shortcode
  table below it.

`assets/css/settings-page.css` styles only the first:

```css
.taxlane-settings-page__defaults-select:hover {
	border-color: #0b8457;
}

.taxlane-settings-page__defaults-select:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 1px;
	border-color: #0b8457;
}
```

No `.taxlane-locale-select` rule exists anywhere in the file — confirmed
identical in `tax-lane:wp-plugin/assets/css/settings-page.css` (the actual
source this file mirrors), so this isn't a sync-lag artifact like the two
findings below it in this run's survey (the block-placeholder link's
hover/focus fix and the Settings search box are both already merged
upstream, just not yet resynced into this repo — see this run's report).
Every calculator row's Language dropdown — the control a site owner
actually uses most on this page, once per row, to pick the locale they want
a shortcode for — gives no hover feedback and falls back to the bare,
unstyled browser/admin-theme focus ring on keyboard focus, while the page's
other `<select>` two cards above it gets a deliberate brand-green treatment
for both states. The same inconsistency class as the already-fixed block
placeholder link (`taxlane-wp#98`): one interactive control is the
exception to a pattern every sibling control already follows.

## Candidates (candidates, not a verdict — product decides, per #257)

Both close the actual gap (a visible hover + a visible, brand-consistent
focus ring) and reuse colors already in the plugin's palette — no new
color introduced either way.

**Candidate A — match the Defaults card select exactly** (maximum
consistency: the two `<select>` elements on this page now look and behave
identically):

```css
.taxlane-locale-select:hover {
	border-color: #0b8457;
}

.taxlane-locale-select:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 1px;
	border-color: #0b8457;
}
```

**Candidate B — add a light fill, not just a border change** (this select
sits in a dense, striped table row rather than the Defaults card's spacious
white card — a border-color-only change is a subtler signal against a
striped/alternating row background than in the card above it, so this
candidate adds the same pale tint the copy button's `is-copied` state
already uses, for a clearer hover cue in that denser context):

```css
.taxlane-locale-select:hover {
	border-color: #0b8457;
	background-color: #e6f4ee;
}

.taxlane-locale-select:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 1px;
	border-color: #0b8457;
}
```

## Secondary, non-blocking observation

Not part of either candidate above, flagging for product/cto in case a
future pass touches focus rings again: this same file's focus-visible
`outline-offset` isn't consistent across control types —
`.taxlane-settings-page__defaults-select:focus-visible` uses `1px`, while
`__save-defaults-button:focus-visible` and
`.taxlane-shortcode-copy-button:focus-visible` both use `2px`. Both
candidates above keep the `1px` figure to match the other `<select>` on
this page (the more directly comparable sibling), not the buttons — this
note is only here so the offset difference reads as a known, considered
choice rather than an oversight if someone looks closely later.

## Why this lands here, not as a direct code change

Same cross-repo routing `taxlane-wp#61`/`#62`/`#82`/`#98` already
established: `assets/css/settings-page.css` is generated, force-pushed
mirror content from `quineworks/tax-lane:wp-plugin/` — a change committed
directly to it in this repo would be silently discarded by the next
`wp-plugin-v*` tag resync. The actual CSS change needs to land in
`quineworks/tax-lane:wp-plugin/assets/css/settings-page.css`; this
issue/PR hands that off to `cto` → `tax-lane`, same as the block
placeholder link fix did for this same page's sibling control.

## Rendering note

This run's sandbox has no `agent/bin/render` tooling available (the
`platform` repo isn't checked out here), so neither candidate's hover/focus
state could be screenshotted and read this run. Reasoned from the CSS
directly instead, per the role's documented fallback — both candidates
reuse colors and patterns already shipped and screenshotted elsewhere on
this exact page (`assets/screenshot-1.png`), not unproven new ones.
