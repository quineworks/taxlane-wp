/**
 * Settings → TaxLane Calculators (class-taxlane-settings-page.php):
 * switches a row's shortcode input to the shortcode for whichever locale
 * its language dropdown is set to. Moved out of an inline <script> tag
 * into this enqueued file so Plugin Check's Performance category stops
 * flagging un-enqueued inline script -- same no-bundler enqueued-asset
 * pattern assets/js/resize-listener.js already uses. Plain DOM, no
 * behavior change from the inline version.
 */
( function () {
	document.querySelectorAll( '.taxlane-locale-select' ).forEach( function ( select ) {
		select.addEventListener( 'change', function () {
			var input = select.closest( 'tr' ).querySelector( '.taxlane-shortcode-input' );
			input.value = select.options[ select.selectedIndex ].dataset.shortcode;
		} );
	} );
} )();
