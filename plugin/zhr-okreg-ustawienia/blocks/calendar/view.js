/* Google Calendar: the iframe is created only after a click (no requests to Google before that). */
document.addEventListener( 'click', ( e ) => {
	const b = e.target.closest( ':is(.zo-calendar__show, .zo-kalendarz__pokaz)' );
	if ( ! b ) {
		return;
	}
	const frame = b.parentElement.querySelector( ':is(.zo-calendar__frame, .zo-kalendarz__ramka)' );
	const f = document.createElement( 'iframe' );
	f.src = b.dataset.src;
	f.title = b.dataset.title;
	frame.append( f );
	frame.hidden = false;
	b.hidden = true;
	f.focus();
} );
