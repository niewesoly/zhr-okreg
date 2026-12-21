/* Unit list: search while typing and a type filter. Without JS a list with links to groups remains. */
( () => {
	const norm = ( s ) => s.toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	const plural = ( n ) => {
		if ( 1 === n ) {
			return 'jednostkę';
		}
		return n % 10 >= 2 && n % 10 <= 4 && ( n % 100 < 12 || n % 100 > 14 ) ? 'jednostki' : 'jednostek';
	};
	document.querySelectorAll( '.zo-jednostki' ).forEach( ( block ) => {
		const bar = block.querySelector( '.zo-jednostki__pasek' );
		if ( ! bar ) {
			return;
		}
		const q = bar.querySelector( 'input' );
		const clear = bar.querySelector( '.zo-jednostki__czysc' );
		const result = block.querySelector( '.zo-jednostki__wynik' );
		const emptyNote = block.querySelector( '.zo-jednostki__pusto' );
		const buttons = [ ...bar.querySelectorAll( 'button[data-typ]' ) ];
		const groups = [ ...block.querySelectorAll( '.zo-jednostki__grupa' ) ];
		const cards = [ ...block.querySelectorAll( '.zo-jednostka' ) ].map( ( li ) => [ li, norm( li.dataset.szukaj || '' ), li.closest( '.zo-jednostki__grupa' ).dataset.typ ] );
		let kind = '';
		let timer;

		const filter = ( announce ) => {
			const words = norm( q.value.trim() ).split( /\s+/ ).filter( Boolean );
			const matching = {};
			let visible = 0;
			for ( const [ li, text, unitType ] of cards ) {
				const matches = words.every( ( s ) => text.includes( s ) );
				matching[ unitType ] = ( matching[ unitType ] || 0 ) + matches;
				li.hidden = ! matches || ( '' !== kind && kind !== unitType );
				visible += ! li.hidden;
			}
			for ( const g of groups ) {
				const n = g.querySelectorAll( '.zo-jednostka:not([hidden])' ).length;
				g.hidden = 0 === n;
				g.querySelector( '.zo-jednostki__ile' ).textContent = n;
			}
			// Counts on buttons: how many units of each type match the typed text.
			for ( const b of buttons ) {
				b.querySelector( '.zo-jednostki__ile' ).textContent = b.dataset.typ ? matching[ b.dataset.typ ] || 0 : Object.values( matching ).reduce( ( a, n ) => a + n, 0 );
			}
			clear.hidden = '' === q.value;
			emptyNote.hidden = visible > 0;
			clearTimeout( timer );
			if ( announce ) {
				// Screen reader message after a pause in typing, not on every letter.
				timer = setTimeout( () => {
					result.textContent = visible === cards.length ? `Wszystkie jednostki: ${ visible }.` : `Znaleziono ${ visible } ${ plural( visible ) } z ${ cards.length }.`;
				}, 400 );
			}
		};

		q.addEventListener( 'input', () => filter( true ) );
		q.addEventListener( 'keydown', ( e ) => {
			if ( 'Escape' === e.key && '' !== q.value ) {
				q.value = '';
				filter( true );
			}
		} );
		clear.addEventListener( 'click', () => {
			q.value = '';
			filter( true );
			q.focus();
		} );
		for ( const b of buttons ) {
			b.addEventListener( 'click', () => {
				kind = b.dataset.typ;
				buttons.forEach( ( x ) => x.setAttribute( 'aria-pressed', String( x === b ) ) );
				filter( true );
			} );
		}
		block.querySelector( '.zo-jednostki__rodzaje' )?.setAttribute( 'hidden', '' );
		bar.hidden = false;
		filter( false );
	} );
} )();
