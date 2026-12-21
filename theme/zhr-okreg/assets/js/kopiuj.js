/* „Kopiuj” button (KRS, NIP, REGON): copies the value from the same .zo-kopiuj group; shows „Skopiowano ✓” for 2 s,
   and also announces the result to screen readers. */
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
			// Visible confirmation for 2 s (button width unchanged — no layout shift).
			b.dataset.tekst ||= b.textContent;
			b.style.minWidth = b.offsetWidth + 'px';
			b.textContent = 'Skopiowano ✓';
			b.classList.add( 'is-skopiowano' );
			clearTimeout( b.zoCzas );
			b.zoCzas = setTimeout( () => {
				b.textContent = b.dataset.tekst;
				b.classList.remove( 'is-skopiowano' );
			}, 2000 );
		} catch {
			komunikat.textContent = 'Nie udało się skopiować. Zaznacz numer i skopiuj ręcznie.';
		}
	} );
} )();
