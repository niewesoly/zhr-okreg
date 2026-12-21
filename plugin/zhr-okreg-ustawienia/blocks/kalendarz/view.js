/* Google Calendar: the iframe is created only after a click (no requests to Google before that). */
document.addEventListener( 'click', ( e ) => {
	const b = e.target.closest( '.zo-kalendarz__pokaz' );
	if ( ! b ) {
		return;
	}
	const ramka = b.parentElement.querySelector( '.zo-kalendarz__ramka' );
	const f = document.createElement( 'iframe' );
	f.src = b.dataset.src;
	f.title = b.dataset.title;
	ramka.append( f );
	ramka.hidden = false;
	b.hidden = true;
	f.focus();
} );
