/**
 * Share buttons (T09): "Copy link" and the device share sheet. Loaded with `defer` on single posts.
 * The Facebook button is a plain link and needs no script.
 */
( function () {
	'use strict';

	var box = document.querySelector( '[data-xdj-share]' );
	if ( ! box ) {
		return;
	}

	// Absolute URL of the story, also on the static copy where links may be relative.
	var url = new URL( box.getAttribute( 'data-url' ) || window.location.href, window.location.href ).href;
	var facebook = box.querySelector( '[data-xdj-facebook]' );
	var status = box.querySelector( '.xdj-share__status' );
	var field = box.querySelector( '.xdj-share__url' );
	var copyBtn = box.querySelector( '[data-xdj-copy]' );
	var nativeBtn = box.querySelector( '[data-xdj-native]' );
	var timer;

	function announce( text ) {
		window.clearTimeout( timer );
		// Clear first so the same message is read again on a second click.
		status.textContent = '';
		window.setTimeout( function () {
			status.textContent = text;
		}, 50 );
		timer = window.setTimeout( function () {
			status.textContent = '';
		}, 6000 );
	}

	// Older browsers / insecure origins: copy from a hidden field with execCommand.
	function legacyCopy() {
		var tmp = document.createElement( 'textarea' );
		var ok = false;
		tmp.value = url;
		tmp.setAttribute( 'readonly', '' );
		tmp.style.position = 'fixed';
		tmp.style.opacity = '0';
		document.body.appendChild( tmp );
		tmp.select();
		try {
			ok = document.execCommand( 'copy' );
		} catch ( e ) {
			ok = false;
		}
		document.body.removeChild( tmp );
		copyBtn.focus();
		return ok;
	}

	function copied() {
		announce( box.getAttribute( 'data-copied' ) );
	}

	function failed() {
		// Last resort: show the link, selected, so it can be copied by hand.
		field.value = url;
		field.hidden = false;
		field.focus();
		field.select();
		announce( box.getAttribute( 'data-copy-failed' ) );
	}

	if ( facebook ) {
		facebook.href = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent( url );
	}

	if ( copyBtn ) {
		copyBtn.hidden = false;
		copyBtn.addEventListener( 'click', function () {
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( url ).then( copied, function () {
					if ( legacyCopy() ) {
						copied();
					} else {
						failed();
					}
				} );
			} else if ( legacyCopy() ) {
				copied();
			} else {
				failed();
			}
		} );
	}

	if ( nativeBtn && typeof navigator.share === 'function' ) {
		nativeBtn.hidden = false;
		nativeBtn.addEventListener( 'click', function () {
			navigator.share( { title: box.getAttribute( 'data-title' ) || document.title, url: url } ).catch( function () {} );
		} );
	}
}() );
