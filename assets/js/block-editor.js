/**
 * Editor UI for the `taxlane/calculator` block (taxlane-wp#60, spec
 * docs/product/wordpress-plugin-gutenberg-block.md). Plain ES5 against the
 * wp-* globals the block editor already loads -- no bundler/build step,
 * same no-build approach as resize-listener.js. The block's `save()`
 * returns null: rendering is entirely server-side via
 * TaxLane_Block::render() (class-taxlane-block.php), so this file only
 * needs to cover the editor's own controls + static canvas placeholder.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	// Localized by TaxLane_Block::register() via wp_localize_script() from
	// the same cached catalog option the shortcode and Settings page read --
	// no second fetch, no second hardcoded list.
	var catalog = ( window.taxlaneBlockCatalog && window.taxlaneBlockCatalog.calculators ) || [];
	var siteUrl = ( window.taxlaneBlockCatalog && window.taxlaneBlockCatalog.siteUrl ) || '';

	// TaxLane "Bracket Bars" mark (platform:brand/BRAND.md), bottom-aligned
	// in a 32x32 viewBox: rect x=6/13.5/21, width=5, rx=1.5, heights
	// 9/14/20, tallest (rightmost) bar full-strength, the other two at
	// reduced opacity -- byte-identical to taxlane-wp's
	// docs/design/gutenberg-block-placeholder/candidate-c-native-pattern.html
	// Candidate C. White-on-green here since it sits inside the
	// placeholder card's accent-green icon circle below.
	var placeholderIcon = el(
		'svg',
		{ width: 24, height: 24, viewBox: '0 0 32 32', xmlns: 'http://www.w3.org/2000/svg' },
		el( 'rect', { x: 6, y: 23, width: 5, height: 9, rx: 1.5, fill: '#ffffff', fillOpacity: 0.72 } ),
		el( 'rect', { x: 13.5, y: 18, width: 5, height: 14, rx: 1.5, fill: '#ffffff', fillOpacity: 0.72 } ),
		el( 'rect', { x: 21, y: 12, width: 5, height: 20, rx: 1.5, fill: '#ffffff' } )
	);

	// Block-inserter icon -- Candidate B "colored tile" (taxlane-wp#61/#62):
	// the same mark on a small accent-green rounded-square tile, matching
	// the branded-icon-tile convention Jetpack/WooCommerce blocks use.
	// Passed straight to `registerBlockType`'s `icon` setting below: a raw
	// SVG string set from PHP (e.g. via a `block_type_metadata_settings`
	// filter) would only ever be treated as a dashicon *name*, not real
	// markup -- WordPress core's `Icon`/`BlockIcon` components pass a
	// string `icon` straight to `<Dashicon icon={icon} />`. An actual
	// rendered SVG element, which only JS can hand over, is the only input
	// that paints real artwork in the inserter.
	var inserterIcon = el(
		'svg',
		{ width: 24, height: 24, viewBox: '0 0 24 24', xmlns: 'http://www.w3.org/2000/svg' },
		el( 'rect', { width: 24, height: 24, rx: 5, fill: '#0B8457' } ),
		el( 'rect', { x: 5.5, y: 14.5, width: 3, height: 5.5, rx: 1, fill: '#ffffff', fillOpacity: 0.72 } ),
		el( 'rect', { x: 10.2, y: 11.8, width: 3, height: 8.2, rx: 1, fill: '#ffffff', fillOpacity: 0.72 } ),
		el( 'rect', { x: 14.9, y: 8.5, width: 3, height: 11.5, rx: 1, fill: '#ffffff' } )
	);

	var LOCALE_LABELS = {
		en: 'English',
		pcm: 'Pidgin',
		ha: 'Hausa',
		yo: 'Yorùbá',
		ig: 'Igbo',
	};

	function findCalculator( type ) {
		for ( var i = 0; i < catalog.length; i++ ) {
			if ( catalog[ i ].id === type ) {
				return catalog[ i ];
			}
		}
		return null;
	}

	// Mirrors TaxLane_Shortcode::resolve_locale_path()'s own fallback: a
	// catalog entry with no `locales` key at all (a cache fetched before
	// locale support shipped) is treated as English-only, not as
	// "supports everything".
	function localesFor( calculator ) {
		if ( calculator && Array.isArray( calculator.locales ) && calculator.locales.length ) {
			return calculator.locales;
		}
		return [ 'en' ];
	}

	function localeOptionsFor( calculator ) {
		var locales = localesFor( calculator );
		return locales.map( function ( code ) {
			return { label: LOCALE_LABELS[ code ] || code, value: 'en' === code ? '' : code };
		} );
	}

	blocks.registerBlockType( 'taxlane/calculator', {
		icon: inserterIcon,
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			// Catalog fetch failure / nothing cached yet -- a clear message
			// instead of an empty/broken <SelectControl> (spec test case).
			// An already-published page with a block instance is unaffected:
			// render_callback() runs server-side off the saved attributes
			// regardless of what the editor's catalog cache looks like.
			if ( ! catalog.length ) {
				return el(
					components.Placeholder,
					{
						icon: 'calculator',
						label: __( 'TaxLane Calculator', 'taxlane-calculators' ),
					},
					__(
						'Couldn’t load the calculator list. Refresh it from Settings → TaxLane Calculators, then reload this editor.',
						'taxlane-calculators'
					)
				);
			}

			var calculator = findCalculator( attributes.type ) || catalog[ 0 ];
			// "Site default" (taxlane-wp#69) rather than "English" -- the
			// blank value now defers to the site's Settings → TaxLane
			// Calculators default locale, not unconditionally English.
			var localeOptions = [ { label: __( 'Site default', 'taxlane-calculators' ), value: '' } ].concat(
				localeOptionsFor( calculator ).filter( function ( option ) {
					return '' !== option.value;
				} )
			);

			function onChangeType( type ) {
				var patch = { type: type };
				var nextLocales = localesFor( findCalculator( type ) );

				// A locale the newly selected calculator doesn't support
				// resets to the default (English) rather than silently
				// carrying over an id the backend would have to fall back
				// from anyway.
				if ( attributes.locale && -1 === nextLocales.indexOf( attributes.locale ) ) {
					patch.locale = '';
				}

				setAttributes( patch );
			}

			return el(
				Fragment,
				{},
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Calculator settings', 'taxlane-calculators' ) },
						el( components.SelectControl, {
							label: __( 'Calculator type', 'taxlane-calculators' ),
							value: calculator.id,
							options: catalog.map( function ( entry ) {
								return { label: entry.title, value: entry.id };
							} ),
							onChange: onChangeType,
						} ),
						el( components.SelectControl, {
							label: __( 'Theme', 'taxlane-calculators' ),
							value: attributes.theme,
							options: [
								{ label: __( 'Site default', 'taxlane-calculators' ), value: '' },
								{ label: __( 'Light', 'taxlane-calculators' ), value: 'light' },
								{ label: __( 'Dark', 'taxlane-calculators' ), value: 'dark' },
							],
							onChange: function ( theme ) {
								setAttributes( { theme: theme } );
							},
						} ),
						el( components.SelectControl, {
							label: __( 'Language', 'taxlane-calculators' ),
							value: attributes.locale,
							options: localeOptions,
							onChange: function ( locale ) {
								setAttributes( { locale: locale } );
							},
						} ),
						el( components.TextControl, {
							type: 'number',
							label: __( 'Height (px)', 'taxlane-calculators' ),
							value: attributes.height,
							onChange: function ( height ) {
								setAttributes( { height: parseInt( height, 10 ) || 700 } );
							},
						} )
					)
				),
				// Static placeholder card -- deliberately not a live iframe
				// of taxlane.ng rendered inside wp-admin (spec Non-goals):
				// a third-party origin loading inside the editor canvas on
				// every keystroke is a real cross-origin/performance cost
				// for no MVP benefit. Candidate C "native pattern"
				// (taxlane-wp#61/#62): icon-in-a-circle + bold title +
				// description, plus a "Preview ... on taxlane.ng" link
				// since there's deliberately no live canvas preview.
				el(
					'div',
					{ className: 'taxlane-calculator-block-placeholder' },
					el(
						'div',
						{ className: 'taxlane-calculator-block-placeholder__icon' },
						placeholderIcon
					),
					el(
						'p',
						{ className: 'taxlane-calculator-block-placeholder__title' },
						// Catalog titles are already full SEO page titles that
						// end in "— TaxLane" (e.g. "Nigeria PAYE Calculator
						// 2026 — TaxLane") -- prefixing another "TaxLane
						// Calculator: " here, as the design mock's shorthand
						// "<Type>" suggests, would double up the brand name,
						// so the card heading is just the title on its own.
						calculator.title
					),
					el(
						'p',
						{ className: 'taxlane-calculator-block-placeholder__note' },
						__( 'This card is a placeholder — the live calculator renders once the page is published.', 'taxlane-calculators' )
					),
					el(
						'a',
						{
							className: 'taxlane-calculator-block-placeholder__link',
							href: siteUrl + calculator.path,
							target: '_blank',
							rel: 'noopener',
						},
						__( 'Preview on taxlane.ng ↗', 'taxlane-calculators' )
					)
				)
			);
		},

		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
