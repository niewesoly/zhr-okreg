/* Page document panel: „Rodzic w okruszkach” (meta _zhr_okreg_rodzic_okruszkow, inc/breadcrumbs.php). Page URL unchanged. */
( function ( wp ) {
	if ( ! wp || ! wp.plugins || ! wp.editor || ! wp.editor.PluginDocumentSettingPanel ) {
		return;
	}
	const el = wp.element.createElement;
	const META_KEY = '_zhr_okreg_rodzic_okruszkow';
	wp.plugins.registerPlugin( 'zhr-okreg-okruszki', {
		render() {
			const { postType, id } = wp.data.useSelect( ( s ) => ( { postType: s( 'core/editor' ).getCurrentPostType(), id: s( 'core/editor' ).getCurrentPostId() } ), [] );
			const [ meta, setMeta ] = wp.coreData.useEntityProp( 'postType', 'page', 'meta', 'page' === postType ? id : undefined );
			const pages = wp.data.useSelect( ( s ) => ( 'page' === postType ? s( 'core' ).getEntityRecords( 'postType', 'page', { per_page: -1, status: 'publish', orderby: 'title', order: 'asc', _fields: 'id,title' } ) : null ), [ postType ] );
			if ( 'page' !== postType || ! meta ) {
				return null;
			}
			const options = [ { value: '0', label: '— rodzic strony (Atrybuty strony) —' } ].concat(
				( pages || [] ).filter( ( p ) => p.id !== id ).map( ( p ) => ( { value: String( p.id ), label: wp.htmlEntities.decodeEntities( p.title.rendered ) || '(bez tytułu)' } ) )
			);
			return el(
				wp.editor.PluginDocumentSettingPanel,
				{ name: 'zhr-okreg-okruszki', title: 'Okruszki' },
				el( wp.components.SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: 'Rodzic w okruszkach',
					help: 'Strona pokazana w okruszkach przed tą stroną (także w Yoast SEO). Adres strony się nie zmienia.',
					value: String( meta[ META_KEY ] || 0 ),
					options: options,
					onChange: ( v ) => setMeta( { ...meta, [ META_KEY ]: parseInt( v, 10 ) || 0 } ),
				} )
			);
		},
	} );
} )( window.wp );
