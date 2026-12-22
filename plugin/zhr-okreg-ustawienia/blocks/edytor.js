/* Editor: registration of the plugin dynamic blocks (server-side preview, no build step). */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const el = wp.element.createElement;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;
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
	registerBlockType( 'zhr-okreg/unit-map', {
		edit( props ) {
			const { attributes: a, setAttributes: set } = props;
			const toggle = ( key, label ) => el( ToggleControl, { label, checked: a[ key ], onChange: ( v ) => set( { [ key ]: v } ), __nextHasNoMarginBottom: true } );
			return el( wp.element.Fragment, null,
				el( InspectorControls, null, el( PanelBody, { title: 'Mapa gromad i drużyn' },
					toggle( 'map', 'Pokaż mapę' ),
					toggle( 'field', 'Pokaż pole „Twoja miejscowość”' ),
					toggle( 'dark', 'Na ciemnym tle' )
				) ),
				preview( 'zhr-okreg/unit-map' )( props )
			);
		},
	} );
	registerBlockType( 'zhr-okreg/kalendarz', {
		edit( props ) {
			const { attributes: a, setAttributes: set } = props;
			return el( wp.element.Fragment, null,
				el( InspectorControls, null, el( PanelBody, { title: 'Kalendarz' },
					el( TextControl, { label: 'Ile najbliższych wydarzeń (1–20)', type: 'number', min: 1, max: 20, value: a.ile, onChange: ( v ) => set( { ile: parseInt( v, 10 ) || 5 } ), __nextHasNoMarginBottom: true } ),
					el( SelectControl, { label: 'Co pokazać', value: a.tylkoLista ? 'lista' : 'calosc', options: [
						{ label: 'Wydarzenia i kalendarz Google po kliknięciu', value: 'calosc' },
						{ label: 'Tylko listę wydarzeń', value: 'lista' },
					], onChange: ( v ) => set( { tylkoLista: 'lista' === v } ), __nextHasNoMarginBottom: true } )
				) ),
				preview( 'zhr-okreg/kalendarz' )( props )
			);
		},
	} );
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
