=== TaxLane Nigeria Tax Calculators ===
Contributors: taxlane
Tags: tax, calculator, nigeria, paye, vat, cit, withholding-tax, land-use-charge, pension, nhf, shortcode, embed
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 1.0.0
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
* The embedded calculator auto-resizes to fit its content after loading — no fixed iframe height guessing.
* Optional `theme="light"` or `theme="dark"`; omitted, the calculator follows the visitor's own OS/browser preference.
* Optional `locale="pcm"` (Nigerian Pidgin), `locale="ha"` (Hausa), `locale="yo"` (Yorùbá), or `locale="ig"` (Igbo) to embed a calculator in that language instead of English — every calculator in the catalog supports all four.
* Site-wide default theme and language, set once on the Settings → TaxLane Calculators page — every shortcode or block instance that doesn't specify its own `theme`/`locale` follows that default instead of English/the visitor's device, with no change needed to any already-published shortcode or block.
* Works everywhere: the native block editor block, the classic editor, the block editor's generic Shortcode block, and any page builder that renders shortcodes (Elementor, Divi, and others).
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

The plugin fetches its calculator list from `taxlane.ng/embeddable-calculators.json` and caches it for 24 hours, so new calculators TaxLane publishes show up automatically without a plugin update.

= Can I use more than one calculator on the same page? =

Yes — add as many `[taxlane_calculator]` shortcodes as you like; each resizes independently, and the shared resize script is only loaded once per page.

= Can I embed a calculator in a language other than English? =

Yes — add `locale="pcm"` (Nigerian Pidgin), `locale="ha"` (Hausa), `locale="yo"` (Yorùbá), or `locale="ig"` (Igbo) to the shortcode, e.g. `[taxlane_calculator type="paye" locale="ha"]`. Omit it for English. Every calculator in the catalog currently supports all four languages.

== Screenshots ==

1. The Settings → TaxLane Calculators page, listing each calculator with its ready-to-copy shortcode.
2. A `[taxlane_calculator type="paye"]` shortcode rendered on a live page.
3. The native TaxLane Calculator block in the block editor, with its calculator type, theme, language, and height controls.

== Changelog ==

= 1.0.0 =
* Initial release: `[taxlane_calculator]` shortcode, Settings page, and auto-resize support.
* Native **TaxLane Calculator** block for the block editor, alongside the shortcode (same calculator type, theme, language, and height controls; one shared rendering path, so both surfaces always stay in sync).
* Site-wide default theme/language on the Settings page, consulted only when a shortcode or block instance leaves its own `theme`/`locale` blank — an explicit attribute on any instance still overrides it.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
