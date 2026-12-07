# TaxLane Nigeria Tax Calculators (WordPress plugin)

A free WordPress plugin that embeds any of TaxLane's Nigeria tax
calculators (PAYE, VAT, CIT, Land Use Charge, and more) on a page or post
with one shortcode — no coding required.

```
[taxlane_calculator type="paye"]
[taxlane_calculator type="lagos-land-use-charge" theme="dark" height="800"]
[taxlane_calculator type="paye" locale="ha"]
```

- `type` (required) — one of the ids listed on **Settings → TaxLane
  Calculators**, or at
  [`taxlane.ng/embeddable-calculators.json`](https://taxlane.ng/embeddable-calculators.json).
  An unknown id shows a notice to logged-in editors only; a logged-out
  visitor sees nothing.
- `theme` (optional) — `light` or `dark`; omitted lets the calculator
  follow the visitor's own OS/browser preference.
- `height` (optional, default `700`) — the iframe's pre-resize fallback
  height; the embedded calculator auto-resizes it after load.
- `locale` (optional) — one of `pcm` (Nigerian Pidgin), `ha` (Hausa), `yo`
  (Yorùbá), or `ig` (Igbo); omitted (or `en`) embeds the English version.
  Every calculator currently in the catalog supports all four. An
  unsupported locale for a given calculator falls back to the English
  embed, with a notice shown to logged-in editors only.

See `docs/product/wordpress-calculator-plugin.md` in TaxLane's main
repository for the full spec this plugin implements (tax-lane#2692, built
across #2705/#2706/#2707) — that path is outside this `wp-plugin/`
directory, so it does not exist in the public `taxlane-wp` mirror this file
is also published as.

## Development

```sh
cd wp-plugin
composer install
composer test
```
(On the public `taxlane-wp` mirror this file is also published as, the
plugin already lives at this repo's own root — skip the `cd wp-plugin`
step there.)

`includes/` holds the plugin's logic (catalog cache, shortcode, settings
page); `assets/js/resize-listener.js` is the one script shared by every
`[taxlane_calculator]` instance on a page. `tests/wp-stubs.php` stands in
for the WordPress functions this plugin calls, so `composer test` runs
without a full WordPress install — manually verifying the built plugin on
a real WordPress instance is tax-lane#2707's job (CI packaging + install
verification), not this directory's automated tests.
