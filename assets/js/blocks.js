( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor ? wp.blockEditor.useBlockProps : function () { return {}; };
	var Button = wp.components.Button;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;

	registerBlockType( 'ars/faq', {
		edit: function ( props ) {
			var items = props.attributes.items || [];
			var blockProps = useBlockProps( { className: 'ars-faq-editor' } );

			function update( index, key, value ) {
				var next = items.map( function ( it, i ) {
					if ( i !== index ) { return it; }
					var copy = { q: it.q, a: it.a };
					copy[ key ] = value;
					return copy;
				} );
				props.setAttributes( { items: next } );
			}
			function add() {
				props.setAttributes( { items: items.concat( [ { q: '', a: '' } ] ) } );
			}
			function remove( index ) {
				props.setAttributes( { items: items.filter( function ( it, i ) { return i !== index; } ) } );
			}

			var rows = items.map( function ( it, i ) {
				return el( 'div', { key: i, style: { border: '1px solid #ddd', padding: '12px', marginBottom: '12px', background: '#fff' } },
					el( TextControl, { label: __( 'Question', 'lz-seo-neo' ), value: it.q, onChange: function ( v ) { update( i, 'q', v ); } } ),
					el( TextareaControl, { label: __( 'Answer', 'lz-seo-neo' ), value: it.a, rows: 3, onChange: function ( v ) { update( i, 'a', v ); } } ),
					el( Button, { isDestructive: true, variant: 'link', onClick: function () { remove( i ); } }, __( 'Remove', 'lz-seo-neo' ) )
				);
			} );

			return el( 'div', blockProps,
				el( 'p', { style: { fontWeight: 600 } }, __( 'FAQ', 'lz-seo-neo' ) ),
				rows,
				el( Button, { variant: 'secondary', onClick: add }, __( 'Add question', 'lz-seo-neo' ) )
			);
		},
		save: function () { return null; }
	} );

	registerBlockType( 'ars/breadcrumbs', {
		edit: function () {
			var blockProps = useBlockProps( { className: 'ars-breadcrumbs-editor' } );
			return el( 'div', blockProps, el( 'em', null, __( 'Breadcrumbs are shown here on the front end.', 'lz-seo-neo' ) ) );
		},
		save: function () { return null; }
	} );
} )( window.wp );
