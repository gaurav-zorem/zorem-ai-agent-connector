/**
 * Dismisses the "what is new" admin notice for the current user.
 *
 * Hides it at once, then records the dismissal (user meta) so it stays hidden
 * until a later version. Settings come from `aiAgentOsWhatsNew`
 * (WhatsNewNotice::enqueue()).
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		const button = event.target.closest( '[data-aaos-whatsnew-dismiss]' );
		const settings = window.aiAgentOsWhatsNew;

		if ( ! button || ! settings ) {
			return;
		}

		const notice = button.closest( '[data-aaos-whatsnew]' );

		if ( notice ) {
			notice.hidden = true;
		}

		const body = new window.URLSearchParams();
		body.append( 'action', settings.action );
		body.append( 'nonce', settings.nonce );

		window.fetch( settings.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body,
		} );
	} );
} )();
