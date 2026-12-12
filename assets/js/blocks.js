/**
 * Hijri Date and Hijri Calendar blocks (no build step).
 * Both are rendered by PHP; the editor shows the same output.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;
	var data = window.hijriCalendarBlocks || { languages: {} };

	var languageOptions = [ { value: '', label: __( 'As in settings', 'hijri-calendar' ) } ].concat(
		Object.keys( data.languages ).map( function ( code ) {
			return { value: code, label: data.languages[ code ] };
		} )
	);

	function preview( name, attributes ) {
		// The wrapper comes from useBlockProps, so skip the block's own wrapper styles here.
		return el( ServerSideRender, {
			block: name,
			attributes: attributes,
			skipBlockSupportAttributes: true,
		} );
	}

	wp.blocks.registerBlockType( 'hijri-calendar/date', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Date settings', 'hijri-calendar' ) },
						el( TextControl, {
							label: __( 'Format', 'hijri-calendar' ),
							help: __( 'Leave empty to use the format from Settings > Hijri Calendar. Example: l, j F Y E', 'hijri-calendar' ),
							value: a.format,
							onChange: function ( v ) { set( { format: v } ); },
						} ),
						el( SelectControl, {
							label: __( 'Language', 'hijri-calendar' ),
							value: a.lang,
							options: languageOptions,
							onChange: function ( v ) { set( { lang: v } ); },
						} ),
						el( SelectControl, {
							label: __( 'Day adjustment', 'hijri-calendar' ),
							value: a.adjust,
							options: [
								{ value: '', label: __( 'As in settings', 'hijri-calendar' ) },
								{ value: '-2', label: '-2' },
								{ value: '-1', label: '-1' },
								{ value: '0', label: '0' },
								{ value: '1', label: '+1' },
								{ value: '2', label: '+2' },
							],
							onChange: function ( v ) { set( { adjust: v } ); },
						} ),
						el( TextControl, {
							label: __( 'Gregorian date', 'hijri-calendar' ),
							help: __( 'Show the Hijri date of this day (YYYY-MM-DD). Leave empty for today.', 'hijri-calendar' ),
							type: 'date',
							value: a.date,
							onChange: function ( v ) { set( { date: v } ); },
						} )
					)
				),
				preview( 'hijri-calendar/date', a )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'hijri-calendar/calendar', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Calendar settings', 'hijri-calendar' ) },
						el( SelectControl, {
							label: __( 'Months', 'hijri-calendar' ),
							value: a.view,
							options: [
								{ value: '', label: __( 'As in settings', 'hijri-calendar' ) },
								{ value: 'hijri', label: __( 'Hijri months', 'hijri-calendar' ) },
								{ value: 'gregorian', label: __( 'Gregorian months', 'hijri-calendar' ) },
							],
							onChange: function ( v ) { set( { view: v } ); },
						} ),
						el( SelectControl, {
							label: __( 'Language', 'hijri-calendar' ),
							value: a.lang,
							options: languageOptions,
							onChange: function ( v ) { set( { lang: v } ); },
						} ),
						el( ToggleControl, {
							label: __( 'Previous and next month buttons', 'hijri-calendar' ),
							checked: a.nav,
							onChange: function ( v ) { set( { nav: v } ); },
						} )
					)
				),
				preview( 'hijri-calendar/calendar', a )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
