/**
 * Live quote estimate (CR-01.6): cost per day × days × (adults + 0.5 × children).
 * Progressive enhancement only – the server recalculates and the form works without JS.
 */
( function () {
	'use strict';

	var form = document.getElementById( 'xdj-quote-form' );
	var out = document.getElementById( 'xdj-quote-estimate' );
	if ( ! form || ! out || ! window.xdjQuote ) {
		return;
	}

	var perDay = parseInt( form.getAttribute( 'data-cost-per-day' ), 10 ) || 0;
	var fmt = window.Intl ? new Intl.NumberFormat( 'en-US' ) : null;
	var last = '';

	function num( name, min, max, fallback ) {
		var field = form.elements[ name ];
		var n = field ? parseInt( field.value, 10 ) : NaN;
		if ( isNaN( n ) ) {
			return fallback;
		}
		return Math.min( max, Math.max( min, n ) );
	}

	function update() {
		var total = Math.round( perDay * num( 'days', 1, 30, 1 ) * ( num( 'adults', 1, 12, 1 ) + 0.5 * num( 'children', 0, 8, 0 ) ) );
		var text = window.xdjQuote.template.replace( '%s', fmt ? fmt.format( total ) : String( total ) );
		if ( text !== last ) {
			last = text;
			out.textContent = text;
		}
	}

	form.addEventListener( 'input', update );
	form.addEventListener( 'change', update );
}() );
