=== TaxLane Nigeria Tax Calculators ===
Contributors: taxlane
Tags: tax, calculator, nigeria, paye, shortcode
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed TaxLane's free Nigeria tax calculators (PAYE, VAT, CIT, Land Use Charge, and more) on any page with a single shortcode.

== Description ==

TaxLane Nigeria Tax Calculators drops any of TaxLane's free, always-up-to-date Nigeria tax calculators onto a WordPress page or post with one shortcode — no coding required.

`[taxlane_calculator type="paye"]`
`[taxlane_calculator type="lagos-land-use-charge" theme="dark" height="800"]`
`[taxlane_calculator type="paye" locale="ha"]`

= Features =

* One shortcode, every calculator — PAYE, VAT, CIT, and every federal and state calculator TaxLane publishes, picked by a `type` attribute.
* A native **TaxLane Calculator** block for the block editor, with the same calculator type, theme, language, and height controls as the shortcode — search for "TaxLane Calculator", "Tax Calculator", or "PAYE" in the block inserter.
* A **Settings → TaxLane Calculators** page lists every available calculator with a ready-to-copy shortcode, so you never have to hand-type a `type` value.
* The Settings page's calculator list has a live search box, so finding one shortcode among a growing catalog — now 25+ calculators across federal and state Land Use Charge types — takes a few keystrokes instead of scrolling.
* The embedded calculator auto-resizes to fit its content after loading — no fixed iframe height guessing.
* Optional `theme="light"` or `theme="dark"`; omitted, the calculator follows the visitor's own OS/browser preference.
* Optional `locale="pcm"` (Nigerian Pidgin), `locale="ha"` (Hausa), `locale="yo"` (Yorùbá), or `locale="ig"` (Igbo) to embed a calculator in that language instead of English — every calculator in the catalog supports all four.
* Site-wide default theme and language, set once on the Settings → TaxLane Calculators page — every shortcode or block instance that doesn't specify its own `theme`/`locale` follows that default instead of English/the visitor's device, with no change needed to any already-published shortcode or block.
* On a site running Polylang or WPML, an embed with no explicit `locale` attribute automatically follows the current page's own language — a Hausa, Yorùbá, Igbo, or Pidgin translation gets a matching calculator with no shortcode changes needed. An explicit `locale` attribute still takes priority over this, ahead of the site-wide default.
* Paste a taxlane.ng calculator link — e.g. `https://taxlane.ng/calculator/paye` — on its own line in the block editor and it embeds automatically, the same way a YouTube or Twitter link does; no shortcode or block needed.
* Two ready-to-use block patterns ("PAYE Calculator Section", "VAT Calculator Section") under a TaxLane Calculators category in the block inserter's Patterns tab, each a heading + intro sentence + calculator, insertable in one click and fully editable afterward.
* A native **TaxLane Calculator** widget for Elementor, with the same Calculator type, Theme, Language, and Height controls as the block editor's own block — search for "TaxLane", "Tax Calculator", or "calculator" in Elementor's widget panel.
* A `taxlane_calculator()` PHP function for theme and child-theme developers to call directly from a template file, e.g. `taxlane_calculator( array( 'type' => 'paye' ) );` — the same `type`, `theme`, `height`, and `locale` options as the shortcode, with a second `false` argument to get the markup back as a string instead of printing it.
* Also works with Divi, Beaver Builder, and any other builder that renders shortcodes, via the `[taxlane_calculator]` shortcode, plus the classic editor and the block editor's generic Shortcode block.
* Zero configuration, zero paid dependencies, zero ongoing cost — the plugin just renders an iframe pointed at TaxLane's own calculators.

A non-removable "Calculator by TaxLane" attribution link is included with every embedded calculator.

== Installation ==

1. Upload the plugin to the `/wp-content/plugins/` directory, or install it directly through the **Plugins → Add New** screen in WordPress.
2. Activate the plugin through the **Plugins** screen.
3. Visit **Settings → TaxLane Calculators** to see the full list of available calculators and their shortcodes.
4. Paste a shortcode such as `[taxlane_calculator type="paye"]` into any page or post.

== Frequently Asked Questions ==

= Does this cost anything? =

No. The plugin and every calculator it embeds are free, with no account or API key required.

= What happens if I use an invalid calculator type? =

Logged-in users who can edit the page see a clear admin-only notice naming the invalid type; a logged-out visitor sees nothing rendered.

= Where does the calculator list come from? =

See "External Services" below for what's fetched, when, and why.

= Can I use more than one calculator on the same page? =

Yes — add as many `[taxlane_calculator]` shortcodes as you like; each resizes independently, and the shared resize script is only loaded once per page.

= Can I embed a calculator in a language other than English? =

Yes — add `locale="pcm"` (Nigerian Pidgin), `locale="ha"` (Hausa), `locale="yo"` (Yorùbá), or `locale="ig"` (Igbo) to the shortcode, e.g. `[taxlane_calculator type="paye" locale="ha"]`. Omit it for English. Every calculator in the catalog currently supports all four languages.

= Does this plugin work with Polylang or WPML? =

Yes. If a shortcode or block instance leaves its `locale` attribute blank, and the page it's on is tagged with a Polylang or WPML language that matches one of TaxLane's supported locales (`pcm`, `ha`, `yo`, or `ig`), the embedded calculator follows that page's language automatically. An explicit `locale` attribute on an instance always overrides this.

= Can I just paste a TaxLane calculator link instead of using the shortcode? =

Yes — paste a calculator's own taxlane.ng link, e.g. `https://taxlane.ng/calculator/paye` or `https://taxlane.ng/ha/calculator/paye`, on its own line in the block or classic editor and it embeds automatically, no shortcode or block needed. This only matches a genuine taxlane.ng calculator link; any other taxlane.ng URL, or the link pasted inline mid-sentence, is left as a plain link. A theme or height override still requires the shortcode or block, since a bare link carries no attribute syntax.

= Does this plugin have a native Elementor widget? =

Yes. Search Elementor's widget panel for "TaxLane Calculator" (or "Tax Calculator"/"calculator") and drag it onto the page; it has the same Calculator type, Theme, Language, and Height controls as the block editor's own TaxLane Calculator block, and renders identically to the `[taxlane_calculator]` shortcode. Elementor isn't required to use this plugin — Divi, Beaver Builder, and other page builders still work via the shortcode.

= Can I call this from a theme template file directly, without the shortcode? =

Yes — use the `taxlane_calculator()` PHP function instead of `do_shortcode()`, e.g. `taxlane_calculator( array( 'type' => 'paye' ) );` inside any template file. It accepts the same `type`, `theme`, `height`, and `locale` attributes as the shortcode and renders identically, including the same admin-only notices. Pass `false` as its second argument — `taxlane_calculator( $atts, false )` — to get the markup back as a string instead of printing it immediately.

== External Services ==

This plugin contacts the TaxLane (taxlane.ng) service in two ways. TaxLane is the same organization that publishes this plugin, not an unrelated third party.

**The embedded calculator**

Every `[taxlane_calculator]` shortcode or TaxLane Calculator block loads the chosen calculator directly from `taxlane.ng` in the visitor's own browser via an iframe — this is the plugin's core function, not an incidental side effect. No data is sent to this plugin's author beyond what the visitor's browser sends TaxLane directly by loading that page, the same as visiting taxlane.ng itself.

Terms of use: https://taxlane.ng/terms
Privacy policy: https://taxlane.ng/privacy

**The calculator list fetch**

The plugin's server-side code makes an unauthenticated `GET` request to the public endpoint `https://taxlane.ng/embeddable-calculators.json` to keep the shortcode's and block's valid `type` list in sync with TaxLane's own published calculators, without requiring a plugin update. No user-specific or site-specific data is sent with this request. It runs on plugin activation, once daily via a scheduled `wp_cron` event, and whenever an administrator clicks "Refresh calculator list" on the Settings → TaxLane Calculators page.

Terms of use: https://taxlane.ng/terms
Privacy policy: https://taxlane.ng/privacy

== Screenshots ==

1. The Settings → TaxLane Calculators page, listing each calculator with its ready-to-copy shortcode.
2. A `[taxlane_calculator type="paye"]` shortcode rendered on a live page.
3. The native TaxLane Calculator block in the block editor, with its calculator type, theme, language, and height controls.
4. The native TaxLane Calculator widget's settings panel in the Elementor editor, with its calculator type, theme, language, and height controls.
5. The block inserter's Patterns tab, with the TaxLane Calculators category open showing the PAYE and VAT Calculator Section patterns.

== Changelog ==

= 1.2.0 =
* A new `taxlane_calculator()` PHP function lets theme and child-theme developers embed a calculator directly from a template file, without needing `do_shortcode()` — same `type`, `theme`, `height`, and `locale` attributes as the shortcode, with an optional second argument to return the markup as a string instead of printing it.

= 1.1.0 =
* A native **TaxLane Calculator** widget for Elementor, with the same Calculator type, Theme, Language, and Height controls as the block editor's own block — search for "TaxLane", "Tax Calculator", or "calculator" in Elementor's widget panel.
* Pasting a bare taxlane.ng calculator link on its own line in the block or classic editor now auto-embeds it, the same way a YouTube or Twitter link does — a new, zero-syntax placement route alongside the shortcode and block, with no network request.
* Two ready-to-use block patterns ("PAYE Calculator Section", "VAT Calculator Section") now ship under a new TaxLane Calculators category in the block inserter's Patterns tab — each a heading, an intro sentence, and the existing TaxLane Calculator block, insertable in one click and editable afterward like any other content.
* The Settings → TaxLane Calculators page's calculator list now has a live search box above the table — type a few letters to filter it by name, case-insensitively and anywhere in the name, with no page reload.

= 1.0.0 =
* Initial release: `[taxlane_calculator]` shortcode, Settings page, and auto-resize support.
* Native **TaxLane Calculator** block for the block editor, alongside the shortcode (same calculator type, theme, language, and height controls; one shared rendering path, so both surfaces always stay in sync).
* Site-wide default theme/language on the Settings page, consulted only when a shortcode or block instance leaves its own `theme`/`locale` blank — an explicit attribute on any instance still overrides it.
* On a site running Polylang or WPML, a shortcode or block instance with no `locale` attribute now follows the current page's own language when it matches one of TaxLane's supported locales, ahead of the site-wide default — an explicit `locale` attribute still overrides both.

== Upgrade Notice ==

= 1.2.0 =
Adds a `taxlane_calculator()` PHP template tag for direct use in theme files — additive, no breaking changes to existing shortcodes, blocks, or the Elementor widget.

= 1.1.0 =
Adds a native Elementor widget, paste-link auto-embed, two block patterns, and a Settings-page search box — all additive, no breaking changes to existing shortcodes or blocks.

= 1.0.0 =
Initial release.
