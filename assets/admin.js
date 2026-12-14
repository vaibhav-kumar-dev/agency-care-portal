/* Agency Care Portal: small helpers, no dependencies. */
( function () {
	document.querySelectorAll( '[data-acp-autosubmit]' ).forEach( function ( select ) {
		select.addEventListener( 'change', function () {
			select.form.submit();
		} );
	} );

	document.querySelectorAll( '[data-acp-print]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			window.print();
		} );
	} );

	// Drop the one-time notice code from the address bar, so a reload does not show it again.
	if ( window.history.replaceState && window.URL && /[?&]acp_notice=/.test( window.location.search ) ) {
		var url = new URL( window.location.href );
		url.searchParams.delete( 'acp_notice' );
		window.history.replaceState( null, '', url.toString() );
	}

	// Opening "Request changes" moves focus to the note field.
	document.querySelectorAll( '.acp-changes' ).forEach( function ( details ) {
		details.addEventListener( 'toggle', function () {
			if ( details.open ) {
				var field = details.querySelector( 'textarea' );
				if ( field ) {
					field.focus();
				}
			}
		} );
	} );
}() );
