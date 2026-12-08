# Settings page: the "Require cookie consent" checkbox has no brand-consistent checked/focus state

Found during the component-level pass of this `taxlane-wp`-scoped
design-loop run (mandatory per `designer-scheduled-dispatches.md`'s
"Component-level pass" section), while building the missing-screenshots
fix in this same run (`docs/design/missing-wporg-screenshots/`).

## The gap (verified against the real `tax-lane:wp-plugin/` source, not a sync-lag artifact)

The consent-gated-loading feature (`tax-lane#3706`-adjacent work, spec
`docs/product/wordpress-plugin-consent-gated-loading.md`, shipped per
`readme.txt`'s 1.4.0 Changelog entry) added a new
`<input type="checkbox" class="taxlane-settings-page__require-consent-checkbox">`
to the Settings page's Defaults card
(`class-taxlane-settings-page.php::render_page()`). Checking
`tax-lane:wp-plugin/assets/css/settings-page.css` directly (`gh api
repos/quineworks/tax-lane/contents/wp-plugin/assets/css/settings-page.css`)
confirms there is **no rule at all** for
`.taxlane-settings-page__require-consent-checkbox` — it falls back
entirely to the browser's native checkbox rendering.

This is the same inconsistency class as three already-fixed findings on
this exact card/page — `taxlane-wp#98`, `taxlane-wp#105`,
`taxlane-wp#115` — every other interactive control on this page
(`.taxlane-settings-page__defaults-select`, `.taxlane-locale-select`,
`.taxlane-settings-page__search-input`, the shortcode-copy button, the
save-defaults button) gets a deliberate brand-green `#0b8457`
focus-visible treatment instead of its browser default. The new checkbox
is now the exception: it shows the browser's native **blue** checked fill
and native blue focus ring (confirmed by rendering both states, see
`candidates-rendered.png` in this directory, "Candidate B" row) —
visually inconsistent both with the page's own established green accent
and with the green check-mark icon the shortcode-copy button already uses
for its own "confirmed/on" state.

## Candidates (candidates, not a verdict — product decides, per #257)

Both replace the default-blue `:focus-visible` ring with the page's own
brand-green treatment; they differ on whether the checkbox's own
*checked* fill color is also brought in line with the brand, which the
rendered comparison (`candidates-rendered.png`) shows is the more visible
half of this gap — the native-blue checked square is arguably more
noticeable than the focus ring itself, since every page load with the
toggle already on shows it.

**Candidate A — brand-green checked fill (`accent-color`) + button-style
focus offset (2px):**

```css
.taxlane-settings-page__require-consent-checkbox {
	accent-color: #0b8457;
}

.taxlane-settings-page__require-consent-checkbox:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 2px;
}
```

**Candidate B — focus ring only (select-style offset, 1px), no
`accent-color` change:**

```css
.taxlane-settings-page__require-consent-checkbox:focus-visible {
	outline: 2px solid #0b8457;
	outline-offset: 1px;
	border-radius: 2px;
}
```

Candidate B is the more minimal fix (focus-visible parity only, same
scope as `taxlane-wp#115`'s search-input fix), but leaves the checked
state's native blue fill untouched — rendered side by side in
`candidates-rendered.png`, this reads as only a partial fix, since the
checked-but-unfocused state (the common case: the toggle is on and the
admin has moved their cursor away) still shows the inconsistent blue.
Candidate A closes the whole gap in one rule addition; `accent-color` has
full support in every browser WP-admin itself requires (Chrome/Edge 93+,
Firefox 92+, Safari 15.4+), so there's no compatibility reason to prefer
B over A here.

## Why this lands here, not as a direct code change

`assets/css/settings-page.css` is generated, force-pushed mirror content
from `quineworks/tax-lane:wp-plugin/` (same boundary `taxlane-wp#61`/
`#62`/`#82`/`#98`/`#105`/`#115` already established) — a change committed
directly to it here would be discarded by the next `wp-plugin-v*` tag
sync. Hands off to `cto` → `tax-lane`.
