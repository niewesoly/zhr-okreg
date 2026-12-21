/* Header search (<details>): on open, focus goes to the field; Esc and a click outside the bar close it. Without JS plain
   <details> works. */
( () => {
	const szukaj = document.querySelector( '.zo-szukaj' );
	if ( ! szukaj ) {
		return;
	}
	const zamknij = ( fokus ) => {
		szukaj.open = false;
		if ( fokus ) {
			szukaj.querySelector( 'summary' ).focus();
		}
	};
	szukaj.addEventListener( 'toggle', () => {
		if ( szukaj.open ) {
			szukaj.querySelector( 'input' ).focus();
		}
	} );
	szukaj.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' === e.key && szukaj.open ) {
			e.preventDefault();
			zamknij( true );
		}
	} );
	document.addEventListener( 'click', ( e ) => {
		if ( szukaj.open && ! szukaj.contains( e.target ) ) {
			zamknij( false );
		}
	} );
} )();
