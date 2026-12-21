/* Editor: registration of the plugin dynamic blocks (server-side preview, no build step). */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const el = wp.element.createElement;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl } = wp.components;
	const SSR = wp.serverSideRender;

	const preview = ( name ) => ( props ) =>
		el( 'div', useBlockProps(), el( SSR, { block: name, attributes: props.attributes, urlQueryArgs: { post_id: props.context?.postId } } ) );

	registerBlockType( 'zhr-okreg/arkusz', {
		edit( props ) {
			const { attributes: a, setAttributes: set } = props;
			return el( wp.element.Fragment, null,
				el( InspectorControls, null, el( PanelBody, { title: 'Arkusz' },
					el( SelectControl, { label: 'Który arkusz', value: a.zrodlo, options: [
						{ label: 'Gromady i drużyny', value: 'arkusz_jednostki' },
						{ label: 'Kody jednostek do 1,5%', value: 'arkusz_kody' },
					], onChange: ( v ) => set( { zrodlo: v } ), __nextHasNoMarginBottom: true } ),
					el( TextControl, { label: 'Podpis tabeli (puste = domyślny)', value: a.podpis, onChange: ( v ) => set( { podpis: v } ), __nextHasNoMarginBottom: true } )
				) ),
				preview( 'zhr-okreg/arkusz' )( props )
			);
		},
	} );
	registerBlockType( 'zhr-okreg/jednostki', { edit: preview( 'zhr-okreg/jednostki' ) } );
	registerBlockType( 'zhr-okreg/kalendarz', { edit: preview( 'zhr-okreg/kalendarz' ) } );
	registerBlockType( 'zhr-okreg/kontakty', { edit: preview( 'zhr-okreg/kontakty' ) } );
	registerBlockType( 'zhr-okreg/na-tej-stronie', { edit: preview( 'zhr-okreg/na-tej-stronie' ) } );
	registerBlockType( 'zhr-okreg/w-tej-sekcji', { edit: preview( 'zhr-okreg/w-tej-sekcji' ) } );
	registerBlockType( 'zhr-okreg/podstrony', {
		edit( props ) {
			return el( wp.element.Fragment, null,
				el( InspectorControls, null, el( PanelBody, { title: 'Karty podstron' },
					el( TextControl, { label: 'Nagłówek nad kartami', value: props.attributes.naglowek, onChange: ( v ) => props.setAttributes( { naglowek: v } ), __nextHasNoMarginBottom: true } )
				) ),
				preview( 'zhr-okreg/podstrony' )( props )
			);
		},
	} );
} )( window.wp );
