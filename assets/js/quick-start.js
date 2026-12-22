/**
 * The quick start: show one step at a time, and copy the connection address.
 * Nothing is saved; moving between steps does not reload the page.
 */
( function () {
	'use strict';

	var root = document.getElementById( 'aaos-qs' );

	if ( ! root ) {
		return;
	}

	var steps = root.querySelectorAll( '.aaos-qs__step' );
	var panels = root.querySelectorAll( '[data-aaos-qs-panel]' );
	var text = window.aiAgentOsQuickStart || { copy: 'Copy', copied: 'Copied' };

	function show( index ) {
		panels.forEach( function ( panel ) {
			panel.hidden = String( index ) !== panel.getAttribute( 'data-aaos-qs-panel' );
		} );

		steps.forEach( function ( step, i ) {
			step.classList.toggle( 'is-current', i === index );
			step.classList.toggle( 'is-done', i < index );

			if ( i === index ) {
				step.setAttribute( 'aria-current', 'step' );
			} else {
				step.removeAttribute( 'aria-current' );
			}
		} );
	}

	function copied( button ) {
		button.textContent = text.copied;
		window.setTimeout( function () {
			button.textContent = text.copy;
		}, 2000 );
	}

	// When the browser refuses the clipboard API: copy from a selected field, as the plugin's other Copy buttons do.
	function copyBySelection( value, button ) {
		var field = document.createElement( 'textarea' );
		var done = false;

		field.value = value;
		field.setAttribute( 'readonly', '' );
		field.style.position = 'fixed';
		field.style.opacity = '0';
		document.body.appendChild( field );
		field.select();

		try {
			done = document.execCommand( 'copy' );
		} catch ( e ) {
			done = false;
		}

		document.body.removeChild( field );

		if ( done ) {
			copied( button );
		}
	}

	root.addEventListener( 'click', function ( event ) {
		var go = event.target.closest( '[data-aaos-qs-go]' );
		var copy = event.target.closest( '[data-aaos-qs-copy]' );

		if ( go ) {
			show( parseInt( go.getAttribute( 'data-aaos-qs-go' ), 10 ) );
			return;
		}

		if ( ! copy ) {
			return;
		}

		var value = copy.getAttribute( 'data-aaos-qs-copy' );

		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( value ).then(
				function () {
					copied( copy );
				},
				function () {
					copyBySelection( value, copy );
				}
			);
		} else {
			copyBySelection( value, copy );
		}
	} );

	show( 0 );
}() );
