/**
 * Hijri Calendar front end.
 *
 * - Calendar navigation: loads the previous/next month in place.
 * - Keeps dates current: if the page was cached on an earlier day (or stays
 *   open past midnight / the date change time), fetches the new date.
 *
 * The server does all date maths; this script only works out which day it is
 * in the site's timezone.
 */
( function () {
	'use strict';

	var config = window.hijriCalendarData || {};
	var restBase = config.rest || '';

	/** Julian Day Number of a Gregorian date. */
	function jdn( y, m, d ) {
		var a = Math.floor( ( 14 - m ) / 12 );
		var yy = y + 4800 - a;
		var mm = m + 12 * a - 3;
		return d + Math.floor( ( 153 * mm + 2 ) / 5 ) + 365 * yy + Math.floor( yy / 4 ) - Math.floor( yy / 100 ) + Math.floor( yy / 400 ) - 32045;
	}

	/** Date and time now in the site's timezone. */
	function siteNow() {
		var now = new Date();
		if ( config.timezone ) {
			try {
				var parts = {};
				new Intl.DateTimeFormat( 'en-US', {
					timeZone: config.timezone,
					year: 'numeric',
					month: 'numeric',
					day: 'numeric',
					hour: 'numeric',
					minute: 'numeric',
					hourCycle: 'h23',
				} ).formatToParts( now ).forEach( function ( p ) {
					parts[ p.type ] = parseInt( p.value, 10 );
				} );
				return parts;
			} catch ( e ) {
				// Unknown timezone in this browser: fall back to the offset.
			}
		}
		var shifted = new Date( now.getTime() + ( config.offset || 0 ) * 60000 );
		return {
			year: shifted.getUTCFullYear(),
			month: shifted.getUTCMonth() + 1,
			day: shifted.getUTCDate(),
			hour: shifted.getUTCHours(),
			minute: shifted.getUTCMinutes(),
		};
	}

	/** Today's day numbers: Gregorian, and Hijri after the change time. */
	function today() {
		var n = siteNow();
		var g = jdn( n.year, n.month, n.day );
		var h = g;
		var change = ( config.changeAt || '00:00' ).split( ':' );
		var changeMinutes = parseInt( change[ 0 ], 10 ) * 60 + parseInt( change[ 1 ], 10 );
		if ( changeMinutes > 0 && ( n.hour % 24 ) * 60 + n.minute >= changeMinutes ) {
			h += 1;
		}
		return { gregorian: g, hijri: h };
	}

	function readData( el ) {
		try {
			return JSON.parse( el.getAttribute( 'data-hcal' ) ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function get( route, params ) {
		var url = new URL( restBase + route, window.location.href );
		Object.keys( params ).forEach( function ( key ) {
			if ( params[ key ] !== '' && params[ key ] !== null && params[ key ] !== undefined ) {
				url.searchParams.set( key, params[ key ] );
			}
		} );
		return fetch( url.toString(), { credentials: 'same-origin' } ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( r.status );
			}
			return r.json();
		} );
	}

	/** Replace a calendar with another month (or the current month when year is 0). */
	function loadCalendar( cal, year, month, focusSelector ) {
		var data = readData( cal );
		cal.classList.add( 'is-loading' );
		cal.setAttribute( 'aria-busy', 'true' );
		return get( 'calendar', {
			view: data.view,
			lang: data.lang,
			adjust: data.adjust,
			nav: data.nav ? 1 : 0,
			year: year || '',
			month: month || '',
		} ).then( function ( res ) {
			var holder = document.createElement( 'div' );
			holder.innerHTML = res.html;
			var fresh = holder.firstElementChild;
			if ( ! fresh ) {
				throw new Error( 'empty' );
			}
			cal.replaceWith( fresh );
			if ( focusSelector ) {
				var target = fresh.querySelector( focusSelector );
				if ( target ) {
					target.focus();
				}
			}
			return fresh;
		} ).catch( function () {
			cal.classList.remove( 'is-loading' );
			cal.removeAttribute( 'aria-busy' );
		} );
	}

	// Month navigation (one listener for every calendar, including replaced ones).
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest && event.target.closest( '.hijri-cal__nav[data-hcal-go]' );
		if ( ! link || event.ctrlKey || event.metaKey || event.shiftKey || event.button > 0 ) {
			return;
		}
		var cal = link.closest( '.hijri-cal' );
		var match = /^[hg](\d{4})-(\d{2})$/.exec( link.getAttribute( 'data-hcal-go' ) );
		if ( ! cal || ! match || ! restBase ) {
			return; // Let the link load the page instead.
		}
		event.preventDefault();
		var isPrev = link.classList.contains( 'hijri-cal__prev' );
		loadCalendar( cal, parseInt( match[ 1 ], 10 ), parseInt( match[ 2 ], 10 ), isPrev ? '.hijri-cal__prev' : '.hijri-cal__next' );
	} );

	var lastChecked = null;

	/** Bring cached or long-open dates and calendars up to date. */
	function refresh() {
		if ( ! restBase ) {
			return;
		}
		var t = today();
		// Check once per day change, so a visitor with a wrong clock doesn't cause repeated requests.
		var key = t.hijri + '/' + t.gregorian;
		if ( key === lastChecked ) {
			return;
		}
		lastChecked = key;

		// Dates: one request per distinct format/language/adjustment.
		var groups = {};
		document.querySelectorAll( '.hijri-date[data-hcal-day]' ).forEach( function ( el ) {
			if ( parseInt( el.getAttribute( 'data-hcal-day' ), 10 ) === t.hijri ) {
				return;
			}
			var key = el.getAttribute( 'data-hcal' );
			( groups[ key ] = groups[ key ] || [] ).push( el );
		} );
		Object.keys( groups ).forEach( function ( key ) {
			var data = readData( groups[ key ][ 0 ] );
			get( 'date', { format: data.format, lang: data.lang, adjust: data.adjust } ).then( function ( res ) {
				groups[ key ].forEach( function ( el ) {
					el.textContent = res.text;
					el.setAttribute( 'data-hcal-day', res.day );
				} );
			} ).catch( function () {} );
		} );

		// Calendars: reload so "today" and the current month are right.
		document.querySelectorAll( '.hijri-cal[data-hcal-day]' ).forEach( function ( cal ) {
			var day = parseInt( cal.getAttribute( 'data-hcal-day' ), 10 );
			var gday = parseInt( cal.getAttribute( 'data-hcal-gday' ), 10 );
			if ( day === t.hijri && gday === t.gregorian ) {
				return;
			}
			var data = readData( cal );
			loadCalendar( cal, data.year, data.month, null );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', refresh );
	} else {
		refresh();
	}
	// Pages left open past midnight or the date change time.
	window.setInterval( refresh, 60000 );
	document.addEventListener( 'visibilitychange', function () {
		if ( document.visibilityState === 'visible' ) {
			refresh();
		}
	} );
}() );
