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
/* Tab order = visual order: below the menu breakpoint (theme.css, 68.75em) the „Menu” button is the last one in the header, so
   search and „Dołącz” go before it in the DOM. The menu itself is never moved (the Interactivity API controls it). */
( () => {
	const nav = document.querySelector( '.zo-header__actions > .zo-nav' );
	if ( ! nav ) {
		return;
	}
	const tools = [ ...nav.parentElement.children ].filter( ( e ) => e !== nav );
	const wide = matchMedia( '(min-width: 68.75em)' );
	const arrange = () => wide.matches ? nav.after( ...tools ) : nav.before( ...tools );
	arrange();
	wide.addEventListener( 'change', arrange );
} )();
