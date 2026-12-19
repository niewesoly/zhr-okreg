/* Edytor: wartości z Ustawień okręgu w powiązanych blokach (bez tego rdzeń pokazuje tylko etykietę źródła). */
( function ( blocks, dane ) {
	if ( ! blocks || ! blocks.registerBlockBindingsSource || ! dane ) {
		return;
	}
	blocks.registerBlockBindingsSource( {
		name: 'zhr-okreg/ustawienia',
		label: 'Ustawienia okręgu',
		getValues( { bindings } ) {
			const out = {};
			for ( const [ attr, b ] of Object.entries( bindings ) ) {
				const a = b.args || {};
				const klucz = a.rola ? a.key.replace( /_(url|link)$/, '' ) + ':' + a.rola : a.key;
				const v = dane.wartosci[ klucz ];
				out[ attr ] = v ? v : '[' + ( dane.klucze[ a.key ] || a.key ) + ' — uzupełnij w Ustawieniach okręgu]';
			}
			return out;
		},
		canUserEditValue: () => false,
		getFieldsList() {
			return Object.fromEntries( Object.entries( dane.klucze ).map( ( [ k, label ] ) => [ k, { label, type: 'string', args: { key: k } } ] ) );
		},
	} );
} )( window.wp && window.wp.blocks, window.zhrOkreg );
