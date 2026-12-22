/* „Kopiuj” button (KRS, NIP, REGON): copies the value from the same .zo-kopiuj group; shows „Skopiowano ✓” for 2 s,
   and also announces the result to screen readers. */
( () => {
	const buttons = document.querySelectorAll( '.zo-kopiuj button' );
	if ( ! buttons.length ) {
		return;
	}
	const message = document.createElement( 'p' );
	message.className = 'screen-reader-text';
	message.setAttribute( 'role', 'status' );
	document.body.append( message );
	const value = ( b ) => ( b.closest( '.zo-kopiuj' ).querySelector( '.zo-kopiuj__wartosc' )?.textContent || '' ).replace( /\s/g, '' );
	buttons.forEach( ( b ) => b.setAttribute( 'aria-label', b.textContent.trim() + ' ' + value( b ) ) );
	document.addEventListener( 'click', async ( e ) => {
		const b = e.target.closest( '.zo-kopiuj button' );
		if ( ! b ) {
			return;
		}
		try {
			await navigator.clipboard.writeText( value( b ) );
			message.textContent = 'Skopiowano: ' + value( b );
			// Visible confirmation for 2 s (button width unchanged — no layout shift).
			b.dataset.tekst ||= b.textContent;
			b.style.minWidth = b.offsetWidth + 'px';
			b.textContent = 'Skopiowano ✓';
			b.classList.add( 'is-skopiowano', 'is-copied' );
			clearTimeout( b.zoCzas );
			b.zoCzas = setTimeout( () => {
				b.textContent = b.dataset.tekst;
				b.classList.remove( 'is-skopiowano', 'is-copied' );
			}, 2000 );
		} catch {
			message.textContent = 'Nie udało się skopiować. Zaznacz numer i skopiuj ręcznie.';
		}
	} );
} )();
