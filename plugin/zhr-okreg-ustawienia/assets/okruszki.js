/* Panel dokumentu strony: „Rodzic w okruszkach” (meta _zhr_okreg_rodzic_okruszkow, inc/okruszki.php). Adres strony bez zmian. */
( function ( wp ) {
	if ( ! wp || ! wp.plugins || ! wp.editor || ! wp.editor.PluginDocumentSettingPanel ) {
		return;
	}
	const el = wp.element.createElement;
	const KLUCZ = '_zhr_okreg_rodzic_okruszkow';
	wp.plugins.registerPlugin( 'zhr-okreg-okruszki', {
		render() {
			const { typ, id } = wp.data.useSelect( ( s ) => ( { typ: s( 'core/editor' ).getCurrentPostType(), id: s( 'core/editor' ).getCurrentPostId() } ), [] );
			const [ meta, ustawMeta ] = wp.coreData.useEntityProp( 'postType', 'page', 'meta', 'page' === typ ? id : undefined );
			const strony = wp.data.useSelect( ( s ) => ( 'page' === typ ? s( 'core' ).getEntityRecords( 'postType', 'page', { per_page: -1, status: 'publish', orderby: 'title', order: 'asc', _fields: 'id,title' } ) : null ), [ typ ] );
			if ( 'page' !== typ || ! meta ) {
				return null;
			}
			const opcje = [ { value: '0', label: '— rodzic strony (Atrybuty strony) —' } ].concat(
				( strony || [] ).filter( ( p ) => p.id !== id ).map( ( p ) => ( { value: String( p.id ), label: wp.htmlEntities.decodeEntities( p.title.rendered ) || '(bez tytułu)' } ) )
			);
			return el(
				wp.editor.PluginDocumentSettingPanel,
				{ name: 'zhr-okreg-okruszki', title: 'Okruszki' },
				el( wp.components.SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: 'Rodzic w okruszkach',
					help: 'Strona pokazana w okruszkach przed tą stroną (także w Yoast SEO). Adres strony się nie zmienia.',
					value: String( meta[ KLUCZ ] || 0 ),
					options: opcje,
					onChange: ( v ) => ustawMeta( { ...meta, [ KLUCZ ]: parseInt( v, 10 ) || 0 } ),
				} )
			);
		},
	} );
} )( window.wp );
