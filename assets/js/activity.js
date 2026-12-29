/* global jQuery */

/*
 * The Activity Log tab: the result filter, the pages and "Clear log".
 *
 * The server prints every list, the first and the later ones alike, so this
 * file only asks for one and puts it in place.
 */

( function ( $ ) {
	'use strict';

	const settings = window.aiAgentOs || {};
	const api = window.aiAgentOsAdmin;

	$( function () {
		const $screen = $( '[data-aaos-activity]' );

		if ( ! $screen.length || ! api ) {
			return;
		}

		const $feed = $screen.find( '[data-aaos-activity-feed]' );
		let result = 'all';
		let page = 1;
		let more = ! $screen
			.find( '[data-aaos-activity-pages]' )
			.prop( 'hidden' );

		// Only the newest request may paint: a slow earlier answer is dropped.
		let latest = 0;

		function pages() {
			$screen
				.find( '[data-aaos-activity-pages]' )
				.prop( 'hidden', page < 2 && ! more );
			$screen
				.find( '[data-aaos-activity-page="-1"]' )
				.prop( 'disabled', page < 2 );
			$screen
				.find( '[data-aaos-activity-page="1"]' )
				.prop( 'disabled', ! more );
		}

		function paint( data ) {
			page = data.page;
			more = data.more;

			$feed.html( data.html );
			$screen
				.find( '[data-aaos-activity-clear]' )
				.prop( 'hidden', ! data.any );
			$screen
				.find( '[data-aaos-activity-off]' )
				.prop( 'hidden', data.on );
			pages();
		}

		function mark() {
			$screen.find( '[data-aaos-activity-result]' ).each( function () {
				const on =
					$( this ).attr( 'data-aaos-activity-result' ) === result;

				$( this )
					.toggleClass( 'is-active', on )
					.attr( 'aria-pressed', on ? 'true' : 'false' );
			} );
		}

		function load( nextResult, nextPage ) {
			const mine = ++latest;

			$feed.attr( 'aria-busy', 'true' );
			$screen
				.find( '[data-aaos-activity-page]' )
				.prop( 'disabled', true );

			return api
				.get(
					'/activity' +
						( String( settings.root ).indexOf( '?' ) < 0
							? '?'
							: '&' ) +
						$.param( { result: nextResult, page: nextPage } )
				)
				.then( function ( data ) {
					if ( mine !== latest ) {
						return;
					}

					result = nextResult;
					mark();
					paint( data );
				} )
				.fail( function ( error ) {
					if ( mine !== latest ) {
						return;
					}

					pages();
					api.say( error.message, 'error' );
				} )
				.always( function () {
					if ( mine === latest ) {
						$feed.removeAttr( 'aria-busy' );
					}
				} );
		}

		$screen.on( 'click', '[data-aaos-activity-result]', function () {
			load( $( this ).attr( 'data-aaos-activity-result' ), 1 );
		} );

		$screen.on( 'click', '[data-aaos-activity-page]', function () {
			const step = Number( $( this ).attr( 'data-aaos-activity-page' ) );

			load( result, page + step ).then( function () {
				const top = $screen.find( '.aaos-alog__card' )[ 0 ];

				if ( top && top.getBoundingClientRect().top < 0 ) {
					top.scrollIntoView( { block: 'start' } );
				}
			} );
		} );

		// Same page, so its own tab opens instead of a new page load.
		$screen.on(
			'click',
			'[data-aaos-activity-settings]',
			function ( event ) {
				const $tab = $( '.zui-tabs [data-zui-tab="settings"]' );

				if ( $tab.length ) {
					event.preventDefault();
					$tab[ 0 ].click();
				}
			}
		);

		// The tab was printed with the page; the agent may have worked since.
		$( document ).on( 'zui:tab', function ( event ) {
			const detail = event.originalEvent && event.originalEvent.detail;

			if ( detail && 'activity' === detail.tab ) {
				load( result, page );
			}
		} );

		$( document ).on( 'aaos:settings-saved', function ( event, saved ) {
			if ( saved && undefined !== saved.activity_log_enabled ) {
				$screen
					.find( '[data-aaos-activity-off]' )
					.prop( 'hidden', !! saved.activity_log_enabled );
			}
		} );

		$( document ).on(
			'click',
			'[data-aaos-confirm="clear-activity"]',
			function () {
				const $button = $( this ).prop( 'disabled', true );

				// A list asked for before the clearing must not come back over it.
				latest++;

				api.del( '/activity' )
					.then( function ( data ) {
						latest++;
						result = 'all';
						mark();
						paint( data );
						$feed.removeAttr( 'aria-busy' );

						if ( window.ZUI && window.ZUI.modal ) {
							window.ZUI.modal.close( 'aaos-clear-activity' );
						}

						api.say( settings.i18n.logCleared, 'success' );
					} )
					.fail( function ( error ) {
						pages();
						api.say( error.message, 'error' );
					} )
					.always( function () {
						$button.prop( 'disabled', false );
					} );
			}
		);
	} );
} )( jQuery );
