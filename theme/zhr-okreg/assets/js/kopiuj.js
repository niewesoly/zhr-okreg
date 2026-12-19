/* Przycisk „Kopiuj” (KRS, NIP, REGON): kopiuje wartość z tej samej grupy .zo-kopiuj; wynik ogłasza czytnikom ekranu. */
( () => {
	const przyciski = document.querySelectorAll( '.zo-kopiuj button' );
	if ( ! przyciski.length ) {
		return;
	}
	const komunikat = document.createElement( 'p' );
	komunikat.className = 'screen-reader-text';
	komunikat.setAttribute( 'role', 'status' );
	document.body.append( komunikat );
	const wartosc = ( b ) => ( b.closest( '.zo-kopiuj' ).querySelector( '.zo-kopiuj__wartosc' )?.textContent || '' ).replace( /\s/g, '' );
	przyciski.forEach( ( b ) => b.setAttribute( 'aria-label', b.textContent.trim() + ' ' + wartosc( b ) ) );
	document.addEventListener( 'click', async ( e ) => {
		const b = e.target.closest( '.zo-kopiuj button' );
		if ( ! b ) {
			return;
		}
		try {
			await navigator.clipboard.writeText( wartosc( b ) );
			komunikat.textContent = 'Skopiowano: ' + wartosc( b );
		} catch {
			komunikat.textContent = 'Nie udało się skopiować. Zaznacz numer i skopiuj ręcznie.';
		}
	} );
} )();
