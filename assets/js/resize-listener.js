/**
 * Shared resize listener for every [taxlane_calculator] shortcode on the
 * page. WordPress's wp_enqueue_script dedupes by handle, so this file is
 * included exactly once no matter how many shortcode instances render
 * (class-taxlane-shortcode.php).
 *
 * Each embedded calculator posts { type: 'taxlane-embed-resize', height }
 * on resize -- see web/src/lib/embed/resizeMessage.ts in the
 * quineworks/tax-lane repo (tax-lane#2706: that TS module and this file
 * are kept in sync by hand, since PHP can't import a TypeScript module
 * across the repo/language boundary). Because one script here serves N
 * iframes instead of that module's own one-script-per-iframe snippet,
 * messages are matched by event.source (the sending iframe's own
 * contentWindow) rather than `document.currentScript.previousElementSibling`,
 * which only works for exactly one iframe+script pair.
 */
( function () {
	window.addEventListener( 'message', function ( event ) {
		if ( ! event.data || event.data.type !== 'taxlane-embed-resize' || typeof event.data.height !== 'number' ) {
			return;
		}

		var iframes = document.querySelectorAll( '.taxlane-calculator-embed' );
		for ( var i = 0; i < iframes.length; i++ ) {
			if ( iframes[ i ].contentWindow === event.source ) {
				iframes[ i ].style.height = event.data.height + 'px';
				break;
			}
		}
	} );
} )();
