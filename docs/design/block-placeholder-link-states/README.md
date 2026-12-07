# Gutenberg block placeholder: "Preview on taxlane.ng ↗" link has no hover/focus state

Found during the component-level pass of the 2026-12-07 `taxlane-wp`-scoped
design-loop run (mandatory per `designer-scheduled-dispatches.md`'s
"Component-level pass" section).

## The gap

`assets/css/block-editor.css`'s `.taxlane-calculator-block-placeholder__link`
(the `<a>` the block's editor-canvas placeholder renders, per
`assets/js/block-editor.js` — "Preview on taxlane.ng ↗", a real external link,
`target="_blank"`) defines a resting state only:

```css
.taxlane-calculator-block-placeholder__link {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	font-size: 13px;
	font-weight: 600;
	color: #0b8457;
	text-decoration: none;
}
```

No `:hover`, `:focus`, or `:focus-visible` rule exists for it anywhere in the
file. Every other interactive control in this plugin defines an explicit
hover/focus treatment —
`.taxlane-settings-page__defaults-select:hover`/`:focus-visible`,
`.taxlane-shortcode-copy-button:hover`/`:focus-visible`, the
`__save-defaults-button:hover`/`:focus`/`:focus-visible` trio (all in
`assets/css/settings-page.css`) — so this link is the one clickable element in
the plugin that gives a mouse user no feedback on hover and relies entirely on
the browser/editor's own unstyled default outline for keyboard focus, rather
than the brand-consistent `2px solid #0b8457` outline used everywhere else.

Related, smaller observation (not blocking the fix below): the resting color
`#0b8457` on this card's `#f6f7f7` background computes to a **4.39:1** contrast
ratio — just under the WCAG AA 4.5:1 threshold for normal-weight text at this
size (13px/600 doesn't clear the "large text" exception, which needs ≥14pt
bold). Not a new regression from this finding, and not blocking either
candidate below, but worth product/cto knowing about if a future pass touches
this component's color again.

## Candidates (candidates, not a verdict — product decides, per #257)

Both close the actual gap (a visible hover + a visible, brand-consistent focus
ring); they differ only in whether hover changes color, matching the hover
pattern already set by two other controls in this plugin.

**Candidate A — underline-only hover** (minimal, standard text-link
convention):

```css
.taxlane-calculator-block-placeholder__link:hover,
.taxlane-calculator-block-placeholder__link:focus {
	text-decoration: underline;
}

.taxlane-calculator-block-placeholder__link:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 2px;
	border-radius: 2px;
}
```

**Candidate B — darken + underline on hover** (matches the darkening pattern
`__save-defaults-button:hover`/`:focus` already uses, `#0b8457` →
`#09713f`; also raises this element's own hover-state contrast to **5.68:1**,
clearing AA even though the resting color doesn't change):

```css
.taxlane-calculator-block-placeholder__link:hover,
.taxlane-calculator-block-placeholder__link:focus {
	color: #09713f;
	text-decoration: underline;
}

.taxlane-calculator-block-placeholder__link:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 2px;
	border-radius: 2px;
}
```

Both reuse colors already in the plugin's palette (`#0b8457` brand green,
`#09713f` its existing hover-darkened variant from
`settings-page.css:89-91`) — no new color introduced either way.

## Why this lands here, not as a direct code change

Same cross-repo routing this repo's prior design-loop findings already used
(`taxlane-wp#61`/`#62`, `taxlane-wp#82`): `block-editor.css`/`block-editor.js`
are generated, force-pushed mirror content from `quineworks/tax-lane:wp-plugin/`
— a change committed directly to them in this repo would be silently
discarded by the next `wp-plugin-v*` tag's subtree-split sync. The actual CSS
change needs to land in `quineworks/tax-lane:wp-plugin/assets/css/
block-editor.css`; this issue/PR hands that off to `cto` → `tax-lane` the same
way `taxlane-wp#61`/`#62` did for the same component's original design.

## Rendering note

This run's sandbox had no system graphics libraries (missing `libglib`,
`libnss3`, `libx11`, and ~15 others) and no root access to install them, so a
browser-based render of either candidate's hover/focus state wasn't possible
this run (`agent/bin/render` unavailable). Reasoned from the CSS/contrast math
above instead, per the role's documented rendering fallback — both candidates
reuse colors and patterns already shipped and screenshotted elsewhere in this
plugin (`assets/screenshot-1.png`), not unproven new ones.
