/* Wyszukiwarka w nagłówku (<details>): po otwarciu fokus w polu, Esc i kliknięcie poza paskiem zamykają. Bez JS działa
   samo <details>. */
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
