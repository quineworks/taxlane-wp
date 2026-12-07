# WordPress plugin: embed a calculator by pasting its taxlane.ng link

Status: **shipped** (tax-lane#3668, merged 2026-12-06; `class-taxlane-
embed-handler.php` is live in `quineworks/tax-lane:wp-plugin/includes/`).
Stale "proposed" status corrected 2026-12-07 (scheduled product loop,
`platform#314`/`#317`) — see `taxlane-wp#107` for the separate finding
that this and three sibling features aren't yet in a tagged release, so
this repo's own mirror/zip still lack them.
Owner: `product`
Not tied to an `agent-product` finding — `gh issue list --repo
quineworks/taxlane-wp --state open --label agent-product` returned `[]` at
the start of this run (2026-12-06, scheduled product loop,
`platform#314`/`#317`/`#318`). Self-initiated, grounded in a direct read of
the shipped `[taxlane_calculator]` shortcode, catalog, and settings-page
code (verified 2026-12-06) plus competitive/standard-practice research
below. No new tax/domain fact introduced — this is plugin-distribution/UX
scope.

## Why this doc lives in `taxlane-wp`, not `tax-lane`

Same reason as `taxlane-wp#1`/`#59`/`#63`/`#64`/`#65`/`#68`/`#71`/`#75`/
`#77`/`#83`: this run is scoped to `quineworks/taxlane-wp` only. Unlike the
Elementor widget spec (`docs/product/wordpress-plugin-elementor-widget.md`),
**this feature is entirely self-contained inside this plugin** — it needs no
change to `quineworks/tax-lane`'s web app, no new endpoint, and no catalog
JSON shape change. It still gets implemented in
`quineworks/tax-lane:wp-plugin/` (the editable source this repo mirrors via
a `wp-plugin-v*` tag resync, `taxlane-wp#82`) rather than as a direct commit
here, same routing as every prior spec in this repo.

## The gap (verified 2026-12-06)

- The plugin has three placement methods today — a `[taxlane_calculator]`
  shortcode, a native **TaxLane Calculator** Gutenberg block, and (per
  `docs/product/wordpress-plugin-elementor-widget.md`, in flight) an
  Elementor widget — and all three require the page author to *know* one of
  those mechanisms exists and either type a shortcode from memory or search
  an inserter/widget panel for "TaxLane".
- Every calculator already has a stable, catalog-driven public URL —
  confirmed in `includes/class-taxlane-catalog.php`'s cached shape and
  `tests/TaxLaneCatalogTest.php` (e.g. `path: '/calculator/paye'`, giving a
  full URL of `https://taxlane.ng/calculator/paye`, or
  `https://taxlane.ng/ha/calculator/paye` for a locale-prefixed path per
  `TaxLane_Shortcode::localized_path()`). Nothing today does anything with
  that URL if a page author just pastes it into the editor on its own
  line — WordPress tries its normal oEmbed discovery against taxlane.ng,
  finds no oEmbed endpoint there, and the link sits as a plain clickable
  link, identical to pasting any arbitrary URL.
- **This is a real, well-established WordPress user expectation, not a
  speculative one.** Pasting a bare URL on its own line and having it
  "magically" turn into a rich embed is how YouTube, Twitter/X, Spotify,
  CodePen, and dozens of other embeds already work in every WordPress
  editor, via WordPress core's own oEmbed/embed-handler mechanism
  (`wp_embed_register_handler()`, core since WP 2.9, still the documented
  mechanism on developer.wordpress.org for a site-local embed handler that
  needs no remote discovery request — confirmed 2026-12-06). A site owner
  who has used WordPress for literally any other embeddable link has
  already learned this pattern; TaxLane is the one case among its own
  three placement routes that breaks it.
- **No comparator plugin checked for the Elementor-widget spec (`Bangladesh
  Income Tax Calculator`, `Calcopolis`) offers paste-a-link embedding
  either** (checked 2026-12-06 via their WP.org listings) — both document
  shortcode/block/Elementor-widget as their placement routes, same shape
  TaxLane already matches or is already building. A working embed handler
  would make TaxLane the *only* calculator-embed plugin in this comparison
  set offering a fourth, zero-syntax placement route, not merely catching
  up to a comparator.
- This is a pure addition with no edge case that regresses the existing
  three routes: a pasted link an author doesn't want auto-embedded can
  still be wrapped in `<!-- wp:paragraph -->`-style inline link markup or
  edited after the fact, exactly like any other WordPress embeddable link
  today.

## What ships

Lands in `quineworks/tax-lane:wp-plugin/`, following the same "one thin
caller of the existing render path" discipline the Elementor widget spec
already set (`TaxLane_Elementor_Widget` → `TaxLane_Shortcode::render()`) —
no second embed implementation to keep in sync.

- **A new `includes/class-taxlane-embed-handler.php`**, calling
  `wp_embed_register_handler( 'taxlane_calculator', $regex, array(
  __CLASS__, 'render' ) )` from the same `plugins_loaded` hook as the
  shortcode/block/widget inits in `taxlane-calculators.php`.
  - `$regex` matches a taxlane.ng calculator URL, with an optional
    two-letter-or-`pcm` locale path segment and an optional query string:
    `#^https?://(?:www\.)?taxlane\.ng/(?:(?P<locale>pcm|ha|yo|ig)/)?calculator/(?P<type>[a-z0-9-]+)/?(?:\?.*)?$#i`
    — matching exactly the `{locale}/calculator/{id}` shape
    `TaxLane_Shortcode::localized_path()` already produces, so every URL a
    site's own embedded calculator could ever generate (via its own
    "Copy link" — see Non-goals for why that affordance isn't part of this
    spec — or by a visitor copying the address bar after following a
    calculator link) matches.
  - `render( $matches, $attr, $url )` extracts `type` and `locale` from the
    named capture groups and calls `TaxLane_Shortcode::render( array(
    'type' => $matches['type'], 'locale' => $matches['locale'] ?? '' ) )`
    directly — identical output, identical unknown-type admin notice,
    identical shared resize-script enqueue, to every other placement route,
    since this is now a fourth caller of the same one method.
  - No `theme` or `height` override is extractable from a bare URL (there's
    no attribute syntax to carry one) — a pasted link always renders at the
    site-wide default theme and `TaxLane_Shortcode::DEFAULT_HEIGHT`, exactly
    like a shortcode instance that specifies neither attribute. This is a
    deliberate, honest MVP cut (see Non-goals), not a bug.
  - Per WordPress's own embed-handler contract, this runs with **no network
    request at all** — `wp_embed_register_handler()`'s whole purpose is a
    locally-resolved pattern match, unlike oEmbed discovery. A pasted link
    embeds instantly, with no dependency on taxlane.ng being reachable at
    edit time (consistent with `TaxLane_Shortcode::render()`'s own existing
    "never fetches live" discipline, documented on
    `TaxLane_Catalog`'s class docblock).
- **readme.txt**: add one new Features bullet ("Paste a taxlane.ng
  calculator link — e.g. `https://taxlane.ng/calculator/paye` — on its own
  line in the block editor and it embeds automatically, the same way a
  YouTube or Twitter link does; no shortcode or block needed.") and one new
  FAQ entry ("Can I just paste a TaxLane calculator link instead of using
  the shortcode?") mirroring the existing Polylang/WPML FAQ entry's shape.
  No `== External Services ==` change — this adds no new network call (see
  above).
- **A fifth WP.org screenshot** (`assets/screenshot-5.png` — screenshot-4 is
  already reserved for the in-flight Elementor widget per
  `docs/product/wordpress-plugin-elementor-widget.md` and
  `taxlane-wp#91`/`#92`) showing a bare `https://taxlane.ng/calculator/paye`
  link on its own paragraph line in the block editor next to the same link
  already rendered as a live calculator embed one block below — the same
  "show, don't just claim" precedent `taxlane-wp#64` set for the other
  placement routes.

## Non-goals (explicit cut)

- **No "Copy embed link" button on the Settings page or the live calculator
  itself.** The URL a page author pastes is just the calculator's own
  taxlane.ng page URL, already visible in any browser address bar after
  visiting it directly — no new UI surface is required to make one
  available to copy. A future pass can add a convenience "Copy link" action
  next to the Settings page's existing "Copy shortcode" if real usage shows
  people want it, but it isn't needed for the core feature to work.
- **No `theme`/`height` control from a pasted link.** Bare URLs have no
  attribute syntax; a page author who wants a non-default theme or height
  still uses the shortcode, block, or (once shipped) Elementor widget.
  Documented plainly in the readme/FAQ addition above, not silently
  dropped.
- **No classic-editor/TinyMCE equivalent.** WordPress's embed-handler
  mechanism works in the classic editor too (it predates Gutenberg), so
  this is free in both editors from the same one registration — explicitly
  not extra scope, just noting it needs no separate implementation or
  Non-goal of its own.
- **No oEmbed *provider* endpoint on taxlane.ng itself** (which would let
  *other* WordPress sites without this plugin installed also auto-embed a
  pasted taxlane.ng link, the way YouTube's own oEmbed endpoint works
  everywhere). That would require a `tax-lane` web-app change — out of
  scope for this `taxlane-wp`-only run — and is a materially bigger lift
  (a public, unauthenticated oEmbed JSON endpoint, a `wp-json/oembed`-style
  discovery `<link>` tag, abuse/rate-limit handling for arbitrary callers).
  This spec's local `wp_embed_register_handler()` approach gets the same
  visible behavior for every site that already has this plugin installed —
  the overwhelming majority of the audience that would ever paste a
  taxlane.ng link into a WordPress editor — at a fraction of the cost. If
  usage data ever shows sites without the plugin regularly linking to
  taxlane.ng calculators, that's a distinct future proposal, not this one.

## Test cases for the implementer

- Pasting `https://taxlane.ng/calculator/paye` on its own line in the block
  editor (as its own paragraph, pressing Enter after) renders the same
  iframe markup a bare `[taxlane_calculator type="paye"]` shortcode would,
  once the block editor's own embed-conversion step runs (parity with how
  a pasted YouTube link behaves today on the same site).
  Pasting `https://taxlane.ng/ha/calculator/paye` renders the Hausa locale
  path, matching `[taxlane_calculator type="paye" locale="ha"]`.
- Pasting a link to a `type` no longer in the cached catalog (e.g. removed
  upstream) shows the same admin-only "unknown calculator type" notice as
  an unrecognized shortcode `type` attribute, to a logged-in editor only; a
  logged-out visitor sees nothing rendered, matching
  `TaxLane_Shortcode::admin_notice_unknown_type()`'s existing behavior.
- Pasting a taxlane.ng URL that isn't a calculator page (e.g.
  `https://taxlane.ng/guides/...` or the bare homepage) does **not** match
  the regex and is left completely alone — WordPress's normal
  link/oEmbed-discovery behavior for that URL, unchanged.
- Pasting the link inline mid-sentence (not alone on its own line) is left
  as a plain link — WordPress's embed-handler mechanism, by design, only
  ever fires for a URL that is the sole content of its own line/paragraph,
  identical to how a YouTube link behaves inline vs. alone today; no new
  behavior to build or test beyond what core already does.
- `composer test`'s existing PHPUnit suite still passes unchanged (no
  behavior change to `TaxLane_Shortcode::render()` itself — the new class
  is a caller of it, not an editor of it), plus new unit coverage for the
  handler's regex (locale-prefixed and non-prefixed paths both match;
  non-calculator taxlane.ng paths don't) and its `render()` argument
  mapping.
