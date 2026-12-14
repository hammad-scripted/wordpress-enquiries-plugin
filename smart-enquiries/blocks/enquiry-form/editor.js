/* Editor UI for the Enquiry form block. Plain JS (no build step): text settings in the sidebar,
   live server-side preview in the canvas. */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const { __ } = wp.i18n;

	registerBlockType( 'smart-enquiries/form', {
		edit( { attributes, setAttributes } ) {
			const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Form text', 'smart-enquiries' ) },
						el( TextControl, { label: __( 'Heading', 'smart-enquiries' ), value: attributes.heading, onChange: set( 'heading' ) } ),
						el( TextareaControl, { label: __( 'Intro', 'smart-enquiries' ), value: attributes.intro, onChange: set( 'intro' ) } ),
						el( TextControl, { label: __( 'Button label', 'smart-enquiries' ), value: attributes.buttonLabel, onChange: set( 'buttonLabel' ) } )
					)
				),
				el( 'div', useBlockProps(), el( Disabled, null, el( ServerSideRender, { block: 'smart-enquiries/form', attributes } ) ) )
			);
		},
		save: () => null, // rendered on the server
	} );
} )( window.wp );
