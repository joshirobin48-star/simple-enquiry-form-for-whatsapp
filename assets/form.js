( function () {
	'use strict';

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		if ( ! form.matches( '.sefw-form' ) ) {
			return;
		}
		event.preventDefault();

		var lines = [ form.dataset.intro || '' ];
		form.querySelectorAll( '[data-sefw]' ).forEach( function ( field ) {
			var value = field.value.trim();
			if ( value ) {
				var label = field.closest( 'label' ).querySelector( 'span' ).textContent;
				lines.push( label.replace( /\s*\(.*\)$/, '' ) + ': ' + value );
			}
		} );

		var url = form.action + '?text=' + encodeURIComponent( lines.filter( Boolean ).join( '\n' ) );
		window.open( url, '_blank', 'noopener' );
	} );
}() );
