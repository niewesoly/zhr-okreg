/* Editor: district settings values in bound blocks (without this, core shows only the source label). */
( function ( blocks, data ) {
	if ( ! blocks || ! blocks.registerBlockBindingsSource || ! data ) {
		return;
	}
	blocks.registerBlockBindingsSource( {
		name: 'zhr-okreg/ustawienia',
		label: 'Ustawienia okręgu',
		getValues( { bindings } ) {
			const out = {};
			for ( const [ attr, b ] of Object.entries( bindings ) ) {
				const a = b.args || {};
				const key = a.rola ? a.key.replace( /_(url|link)$/, '' ) + ':' + a.rola : a.key;
				const v = data.wartosci[ key ];
				out[ attr ] = v ? v : '[' + ( data.klucze[ a.key ] || a.key ) + ' — uzupełnij w Ustawieniach okręgu]';
			}
			return out;
		},
		canUserEditValue: () => false,
		getFieldsList() {
			return Object.fromEntries( Object.entries( data.klucze ).map( ( [ k, label ] ) => [ k, { label, type: 'string', args: { key: k } } ] ) );
		},
	} );
} )( window.wp && window.wp.blocks, window.zhrOkreg );
