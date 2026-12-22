/* Unit list: search while typing (also a town: units there or the three nearest ones), a type filter and a map; the address
   may name a town (?miejscowosc=…). On phones a group starts with three cards. Without JS a list with links to groups remains. */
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
		const byId = new Map( cards.map( ( card ) => [ card[ 0 ].dataset.id, card ] ) );
		const towns = Object.entries( JSON.parse( block.dataset.nearest || '{}' ) ).map( ( [ town, near ] ) => [ norm( town ), town, near ] );
		const pins = [ ...bar.querySelectorAll( '.zo-map button' ) ];
		let kind = '';
		let exact = ''; // Town chosen on the map or in the address: only its units, not every unit with the word in its name.
		let timer;

		const filter = ( announce ) => {
			const typed = norm( q.value.trim() );
			const words = typed.split( /\s+/ ).filter( Boolean );
			const matching = {};
			let visible = 0;
			for ( const [ li, text, unitType ] of cards ) {
				const matches = exact ? li.dataset.town === exact : words.every( ( s ) => text.includes( s ) );
				matching[ unitType ] = ( matching[ unitType ] || 0 ) + matches;
				li.hidden = ! matches || ( '' !== kind && kind !== unitType );
				visible += ! li.hidden;
			}
			// A town without a unit: its three nearest units, counted and filtered by type like any other match.
			const town = typed.length > 2 && ! Object.values( matching ).some( Boolean ) && ( towns.find( ( t ) => t[ 0 ] === typed ) || towns.find( ( t ) => t[ 0 ].startsWith( typed ) ) );
			const near = [];
			for ( const place of town ? town[ 2 ].filter( ( [ id ] ) => byId.has( id ) ) : [] ) {
				const [ li, , unitType ] = byId.get( place[ 0 ] );
				matching[ unitType ]++;
				if ( '' === kind || kind === unitType ) {
					li.hidden = false;
					visible++;
					near.push( place );
				}
			}
			block.classList.toggle( 'is-filtered', '' !== typed || '' !== kind );
			for ( const g of groups ) {
				const n = g.querySelectorAll( ':is(.zo-unit, .zo-jednostka):not([hidden])' ).length;
				g.hidden = 0 === n;
				g.querySelector( ':is(.zo-units__count, .zo-jednostki__ile)' ).textContent = n;
			}
			// Counts on buttons: how many units of each type match the typed text.
			for ( const b of buttons ) {
				b.querySelector( ':is(.zo-units__count, .zo-jednostki__ile)' ).textContent = b.dataset.typ ? matching[ b.dataset.typ ] || 0 : Object.values( matching ).reduce( ( a, n ) => a + n, 0 );
			}
			pins.forEach( ( pin ) => pin.setAttribute( 'aria-pressed', String( pin.dataset.town === exact ) ) );
			clear.hidden = '' === q.value;
			emptyNote.hidden = visible > 0;
			clearTimeout( timer );
			if ( announce ) {
				// Screen reader message after a pause in typing, not on every letter.
				timer = setTimeout( () => {
					result.textContent = near.length ? `${ town[ 1 ] }: nie ma tu jeszcze jednostki. Najbliższe są ok. ${ [ ...new Set( [ near[ 0 ][ 1 ], near.at( -1 )[ 1 ] ] ) ].join( '–' ) } km stąd.` : visible === cards.length ? `Wszystkie jednostki: ${ visible }.` : `Znaleziono ${ visible } ${ plural( visible ) } z ${ cards.length }.`;
				}, 400 );
			}
		};

		const search = ( text ) => {
			q.value = text;
			exact = cards.find( ( [ li ] ) => '' !== text && norm( li.dataset.town || '' ) === norm( text.trim() ) )?.[ 0 ].dataset.town || '';
			filter( true );
		};

		q.addEventListener( 'input', () => {
			exact = '';
			filter( true );
		} );
		pins.forEach( ( pin ) => pin.addEventListener( 'click', () => {
			search( pin.dataset.town );
			result.scrollIntoView( { block: 'nearest' } );
		} ) );
		q.addEventListener( 'keydown', ( e ) => {
			if ( 'Escape' === e.key && '' !== q.value ) {
				search( '' );
			}
		} );
		const setKind = ( value ) => {
			kind = value;
			buttons.forEach( ( x ) => x.setAttribute( 'aria-pressed', String( x.dataset.typ === value ) ) );
		};
		clear.addEventListener( 'click', () => {
			search( '' );
			q.focus();
		} );
		block.querySelector( '.zo-units__reset' )?.addEventListener( 'click', () => {
			setKind( '' );
			search( '' );
			q.focus();
		} );
		for ( const g of groups ) {
			const extra = g.querySelectorAll( ':is(.zo-unit, .zo-jednostka)' );
			if ( extra.length > 4 ) {
				const more = document.createElement( 'button' );
				more.type = 'button';
				more.className = 'zo-units__more';
				more.textContent = `Pokaż wszystkie: ${ g.querySelector( 'h2' ).firstChild.textContent.trim() } (${ extra.length })`;
				more.addEventListener( 'click', () => {
					g.classList.remove( 'is-short' );
					more.remove();
					extra[ 3 ].querySelector( 'a' )?.focus();
				} );
				g.classList.add( 'is-short' );
				g.append( more );
			}
		}
		for ( const b of buttons ) {
			b.addEventListener( 'click', () => {
				setKind( b.dataset.typ );
				filter( true );
			} );
		}
		block.querySelector( ':is(.zo-units__type-nav, .zo-jednostki__rodzaje)' )?.setAttribute( 'hidden', '' );
		bar.hidden = false;
		const asked = new URLSearchParams( location.search ).get( 'miejscowosc' );
		if ( asked ) {
			search( asked );
		} else {
			filter( false );
		}
	} );
} )();
