/* 1,5% codes: search by unit name or code while typing. Without JS the whole table remains. */
( () => {
	const norm = ( s ) => s.toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	document.querySelectorAll( '.zo-codes' ).forEach( ( block ) => {
		const q = block.querySelector( 'input' );
		const clear = block.querySelector( '.zo-units__clear' );
		const result = block.querySelector( '.zo-codes__result' );
		const rows = [ ...block.querySelectorAll( 'tbody tr' ) ].map( ( tr ) => [ tr, norm( tr.textContent ) ] );
		let timer;
		const filter = () => {
			const words = norm( q.value.trim() ).split( /\s+/ ).filter( Boolean );
			let visible = 0;
			for ( const [ tr, text ] of rows ) {
				tr.hidden = ! words.every( ( s ) => text.includes( s ) );
				visible += ! tr.hidden;
			}
			block.querySelector( 'table' ).hidden = 0 === visible;
			clear.hidden = '' === q.value;
			clearTimeout( timer );
			timer = setTimeout( () => {
				result.textContent = 0 === visible ? 'Nie ma takiej jednostki ani kodu. Sprawdź pisownię.' : words.length ? `Pasuje: ${ visible } z ${ rows.length }.` : '';
			}, 400 );
		};
		q.addEventListener( 'input', filter );
		q.addEventListener( 'keydown', ( e ) => {
			if ( 'Escape' === e.key && '' !== q.value ) {
				q.value = '';
				filter();
			}
		} );
		clear.addEventListener( 'click', () => {
			q.value = '';
			filter();
			q.focus();
		} );
		block.querySelector( '.zo-codes__bar' ).hidden = false;
	} );
} )();
