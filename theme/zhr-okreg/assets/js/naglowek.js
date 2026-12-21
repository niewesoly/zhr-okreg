/* Header search (<details>): on open, focus goes to the field; Esc and a click outside the bar close it. Without JS plain
   <details> works. */
( () => {
	const search = document.querySelector( '.zo-szukaj' );
	if ( ! search ) {
		return;
	}
	const close = ( focusables ) => {
		search.open = false;
		if ( focusables ) {
			search.querySelector( 'summary' ).focus();
		}
	};
	search.addEventListener( 'toggle', () => {
		if ( search.open ) {
			search.querySelector( 'input' ).focus();
		}
	} );
	search.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' === e.key && search.open ) {
			e.preventDefault();
			close( true );
		}
	} );
	document.addEventListener( 'click', ( e ) => {
		if ( search.open && ! search.contains( e.target ) ) {
			close( false );
		}
	} );
} )();
