/* Unit list: search while typing and a type filter. Without JS a list with links to groups remains. */
( () => {
	const norm = ( s ) => s.toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	const plural = ( n ) => {
		if ( 1 === n ) {
			return 'jednostkę';
		}
		return n % 10 >= 2 && n % 10 <= 4 && ( n % 100 < 12 || n % 100 > 14 ) ? 'jednostki' : 'jednostek';
	};
	document.querySelectorAll( ':is(.zo-units, .zo-jednostki)' ).forEach( ( block ) => {
		const bar = block.querySelector( ':is(.zo-units__bar, .zo-jednostki__pasek)' );
		if ( ! bar ) {
			return;
		}
		const q = bar.querySelector( 'input' );
		const clear = bar.querySelector( ':is(.zo-units__clear, .zo-jednostki__czysc)' );
		const result = block.querySelector( ':is(.zo-units__result, .zo-jednostki__wynik)' );
		const emptyNote = block.querySelector( ':is(.zo-units__empty, .zo-jednostki__pusto)' );
		const buttons = [ ...bar.querySelectorAll( 'button[data-typ]' ) ];
		const groups = [ ...block.querySelectorAll( ':is(.zo-units__group, .zo-jednostki__grupa)' ) ];
		const cards = [ ...block.querySelectorAll( ':is(.zo-unit, .zo-jednostka)' ) ].map( ( li ) => [ li, norm( li.dataset.szukaj || '' ), li.closest( ':is(.zo-units__group, .zo-jednostki__grupa)' ).dataset.typ ] );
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
				const n = g.querySelectorAll( ':is(.zo-unit, .zo-jednostka):not([hidden])' ).length;
				g.hidden = 0 === n;
				g.querySelector( ':is(.zo-units__count, .zo-jednostki__ile)' ).textContent = n;
			}
			// Counts on buttons: how many units of each type match the typed text.
			for ( const b of buttons ) {
				b.querySelector( ':is(.zo-units__count, .zo-jednostki__ile)' ).textContent = b.dataset.typ ? matching[ b.dataset.typ ] || 0 : Object.values( matching ).reduce( ( a, n ) => a + n, 0 );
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
		block.querySelector( ':is(.zo-units__type-nav, .zo-jednostki__rodzaje)' )?.setAttribute( 'hidden', '' );
		bar.hidden = false;
		filter( false );
	} );
} )();
