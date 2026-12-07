/**
 * Settings → TaxLane Calculators (class-taxlane-settings-page.php):
 * switches a row's shortcode input to the shortcode for whichever locale
 * its language dropdown is set to, and wires up the copy-to-clipboard
 * button next to each shortcode input (tax-lane#3528). Moved out of an
 * inline <script> tag into this enqueued file so Plugin Check's
 * Performance category stops flagging un-enqueued inline script -- same
 * no-bundler enqueued-asset pattern assets/js/resize-listener.js already
 * uses. Plain DOM, no behavior change from the inline version for the
 * locale-select part.
 */
( function () {
	document.querySelectorAll( '.taxlane-locale-select' ).forEach( function ( select ) {
		select.addEventListener( 'change', function () {
			var input = select.closest( 'tr' ).querySelector( '.taxlane-shortcode-input' );
			input.value = select.options[ select.selectedIndex ].dataset.shortcode;
		} );
	} );

	// Localized by enqueue_assets() via wp_localize_script() -- same
	// pattern class-taxlane-block.php uses for block-editor.js -- so the
	// "copied" success state's aria-label swap stays translatable.
	var l10n = window.taxlaneSettingsPageL10n || {};

	document.querySelectorAll( '.taxlane-shortcode-copy-button' ).forEach( function ( button ) {
		var resetTimer;

		button.addEventListener( 'click', function () {
			var input = button.closest( '.taxlane-shortcode-row' ).querySelector( '.taxlane-shortcode-input' );

			navigator.clipboard.writeText( input.value ).then( function () {
				clearTimeout( resetTimer );

				button.classList.add( 'is-copied' );
				if ( l10n.copied ) {
					button.setAttribute( 'aria-label', l10n.copied );
				}

				resetTimer = setTimeout( function () {
					button.classList.remove( 'is-copied' );
					if ( l10n.copyShortcode ) {
						button.setAttribute( 'aria-label', l10n.copyShortcode );
					}
				}, 1800 );
			} );
		} );
	} );

	// Live search box above the table (taxlane-wp#103): filters already-
	// rendered rows by substring match on the calculator-title cell, no
	// network request -- same plain-DOM, no-bundler discipline as the
	// locale-select/copy-button logic above.
	var searchInput = document.querySelector( '.taxlane-settings-page__search-input' );

	if ( searchInput ) {
		var rows = Array.prototype.slice.call(
			document.querySelectorAll( '.taxlane-settings-page__row' )
		);
		var noMatches = document.querySelector( '.taxlane-settings-page__no-matches' );

		searchInput.addEventListener( 'input', function () {
			var query = searchInput.value.toLowerCase();
			var visibleCount = 0;

			rows.forEach( function ( row ) {
				var title = row.querySelector( 'td' ).textContent.toLowerCase();
				var isMatch = -1 !== title.indexOf( query );

				row.hidden = ! isMatch;

				if ( isMatch ) {
					visibleCount++;
				}
			} );

			if ( noMatches ) {
				noMatches.hidden = 0 !== visibleCount;
			}
		} );
	}
} )();
