/* Unit list: search while typing and a type filter. Without JS a list with links to groups remains. */
( () => {
	const norm = ( s ) => s.toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	const odmiana = ( n ) => {
		if ( 1 === n ) {
			return 'jednostkę';
		}
		return n % 10 >= 2 && n % 10 <= 4 && ( n % 100 < 12 || n % 100 > 14 ) ? 'jednostki' : 'jednostek';
	};
	document.querySelectorAll( '.zo-jednostki' ).forEach( ( blok ) => {
		const pasek = blok.querySelector( '.zo-jednostki__pasek' );
		if ( ! pasek ) {
			return;
		}
		const q = pasek.querySelector( 'input' );
		const czysc = pasek.querySelector( '.zo-jednostki__czysc' );
		const wynik = blok.querySelector( '.zo-jednostki__wynik' );
		const pusto = blok.querySelector( '.zo-jednostki__pusto' );
		const przyciski = [ ...pasek.querySelectorAll( 'button[data-typ]' ) ];
		const grupy = [ ...blok.querySelectorAll( '.zo-jednostki__grupa' ) ];
		const karty = [ ...blok.querySelectorAll( '.zo-jednostka' ) ].map( ( li ) => [ li, norm( li.dataset.szukaj || '' ), li.closest( '.zo-jednostki__grupa' ).dataset.typ ] );
		let rodzaj = '';
		let timer;

		const filtruj = ( oglos ) => {
			const slowa = norm( q.value.trim() ).split( /\s+/ ).filter( Boolean );
			const pasujace = {};
			let widoczne = 0;
			for ( const [ li, tekst, typ ] of karty ) {
				const pasuje = slowa.every( ( s ) => tekst.includes( s ) );
				pasujace[ typ ] = ( pasujace[ typ ] || 0 ) + pasuje;
				li.hidden = ! pasuje || ( '' !== rodzaj && rodzaj !== typ );
				widoczne += ! li.hidden;
			}
			for ( const g of grupy ) {
				const n = g.querySelectorAll( '.zo-jednostka:not([hidden])' ).length;
				g.hidden = 0 === n;
				g.querySelector( '.zo-jednostki__ile' ).textContent = n;
			}
			// Counts on buttons: how many units of each type match the typed text.
			for ( const b of przyciski ) {
				b.querySelector( '.zo-jednostki__ile' ).textContent = b.dataset.typ ? pasujace[ b.dataset.typ ] || 0 : Object.values( pasujace ).reduce( ( a, n ) => a + n, 0 );
			}
			czysc.hidden = '' === q.value;
			pusto.hidden = widoczne > 0;
			clearTimeout( timer );
			if ( oglos ) {
				// Screen reader message after a pause in typing, not on every letter.
				timer = setTimeout( () => {
					wynik.textContent = widoczne === karty.length ? `Wszystkie jednostki: ${ widoczne }.` : `Znaleziono ${ widoczne } ${ odmiana( widoczne ) } z ${ karty.length }.`;
				}, 400 );
			}
		};

		q.addEventListener( 'input', () => filtruj( true ) );
		q.addEventListener( 'keydown', ( e ) => {
			if ( 'Escape' === e.key && '' !== q.value ) {
				q.value = '';
				filtruj( true );
			}
		} );
		czysc.addEventListener( 'click', () => {
			q.value = '';
			filtruj( true );
			q.focus();
		} );
		for ( const b of przyciski ) {
			b.addEventListener( 'click', () => {
				rodzaj = b.dataset.typ;
				przyciski.forEach( ( x ) => x.setAttribute( 'aria-pressed', String( x === b ) ) );
				filtruj( true );
			} );
		}
		blok.querySelector( '.zo-jednostki__rodzaje' )?.setAttribute( 'hidden', '' );
		pasek.hidden = false;
		filtruj( false );
	} );
} )();
