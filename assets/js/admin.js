/**
 * Settings page: live preview from the server, as the settings change.
 */
( function () {
	'use strict';

	var form = document.getElementById( 'hcal-settings-form' );
	if ( ! form || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}
	var dateEl = document.getElementById( 'hcal-preview-date' );
	var calendarEl = document.getElementById( 'hcal-preview-calendar' );
	var customFormat = document.getElementById( 'hcal-format-custom' );
	var customChoice = document.getElementById( 'hcal-format-custom-choice' );
	var timer = null;
	var request = 0;

	/** Turn the form's hijri_calendar[...] fields into an object. */
	function collect() {
		var options = {};
		new FormData( form ).forEach( function ( value, name ) {
			var match = /^hijri_calendar\[([a-z_]+)\](?:\[(\d+)\])?$/.exec( name );
			if ( ! match ) {
				return;
			}
			if ( match[ 2 ] !== undefined ) {
				options[ match[ 1 ] ] = options[ match[ 1 ] ] || [];
				options[ match[ 1 ] ][ parseInt( match[ 2 ], 10 ) ] = value;
			} else {
				options[ match[ 1 ] ] = value; // Later fields win (checkbox after its hidden 0).
			}
		} );
		return options;
	}

	function update() {
		var id = ++request;
		calendarEl.classList.add( 'is-loading' );
		window.wp.apiFetch( {
			path: '/hijri-calendar/v1/preview',
			method: 'POST',
			data: { options: collect() },
		} ).then( function ( res ) {
			if ( id !== request ) {
				return; // A newer preview is on its way.
			}
			dateEl.textContent = res.date;
			dateEl.dir = res.rtl ? 'rtl' : 'ltr';
			calendarEl.innerHTML = res.calendar;
			form.querySelectorAll( '.hcal-example[data-format]' ).forEach( function ( el ) {
				var text = res.examples[ el.getAttribute( 'data-format' ) ];
				if ( text !== undefined ) {
					el.textContent = text;
				}
			} );
			// Placeholders show the chosen language's own spelling.
			form.querySelectorAll( '.hcal-custom[data-default]' ).forEach( function ( input ) {
				var path = input.getAttribute( 'data-default' ).split( '.' );
				var value = res.defaults[ path[ 0 ] ];
				if ( path.length > 1 && value ) {
					value = value[ parseInt( path[ 1 ], 10 ) ];
				}
				input.placeholder = value || '';
				if ( input.id !== 'hcal-digits' ) {
					input.dir = res.rtl ? 'rtl' : 'ltr';
				}
			} );
		} ).catch( function () {
			// Keep the last preview.
		} ).finally( function () {
			if ( id === request ) {
				calendarEl.classList.remove( 'is-loading' );
			}
		} );
	}

	function schedule() {
		window.clearTimeout( timer );
		timer = window.setTimeout( update, 250 );
	}

	form.addEventListener( 'input', schedule );
	form.addEventListener( 'change', schedule );

	// Typing a custom format selects the "Custom" choice.
	if ( customFormat && customChoice ) {
		customFormat.addEventListener( 'input', function () {
			customChoice.checked = true;
		} );
	}
}() );
