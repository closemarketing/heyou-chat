( function () {
	'use strict';

	document.querySelectorAll( '.heyou-copy' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var input = document.getElementById( button.dataset.target );
			if ( ! input || ! navigator.clipboard ) {
				return;
			}
			navigator.clipboard.writeText( input.value ).then( function () {
				var original = button.textContent;
				button.textContent = window.heyouAdmin ? window.heyouAdmin.copied : 'Copied!';
				setTimeout( function () {
					button.textContent = original;
				}, 1500 );
			} );
		} );
	} );
}() );
