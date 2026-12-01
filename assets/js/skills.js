/* global jQuery */
/**
 * Skills: write, edit and delete them on the Skills tab, and choose an
 * agent's skills on its Skills section.
 *
 * Every write is one REST call followed by a reload, so the table, the
 * "Agents" column and the "Not sent" notes are always the server's answer
 * rather than a guess made here.
 */
( function ( $ ) {
	'use strict';

	const settings = window.aiAgentOs || {};
	const api = window.aiAgentOsAdmin;
	const i18n = settings.i18n || {};

	if ( ! api ) {
		return;
	}

	/* ---- Shared. ---- */

	/**
	 * Say what happened, then reload so the screen shows the server's state.
	 *
	 * @param {string} message What happened.
	 */
	function reloadWith( message ) {
		api.say( message, 'success' );

		window.setTimeout( function () {
			window.location.reload();
		}, 900 );
	}

	/**
	 * The skills the Skills tab printed, by id.
	 *
	 * @return {Object} Skills keyed by id.
	 */
	function skillsById() {
		const el = document.querySelector( '[data-aaos-skills-data]' );
		const byId = {};

		if ( ! el ) {
			return byId;
		}

		try {
			JSON.parse(
				el.getAttribute( 'data-aaos-skills-data' ) || '[]'
			).forEach( function ( skill ) {
				byId[ String( skill.id ) ] = skill;
			} );
		} catch ( e ) {
			// A broken payload leaves the editor empty rather than stopping the page.
		}

		return byId;
	}

	/* ---- The editor. ---- */

	/**
	 * Fill the editor with a skill, or empty it for a new one, and open it.
	 *
	 * @param {Object|null} skill The skill, or null for a new one.
	 */
	function openEditor( skill ) {
		const $modal = $( '#aaos-skill-editor' );
		const $form = $modal.find( '[data-aaos-skill-form]' );
		const $title = $modal.find( '#aaos-skill-editor-title' );
		const abilities = skill && skill.abilities ? skill.abilities : [];

		$form.find( '[name="id"]' ).val( skill ? skill.id : '' );
		$form.find( '[name="title"]' ).val( skill ? skill.title : '' );
		$form
			.find( '[name="description"]' )
			.val( skill ? skill.description : '' );
		$form.find( '[name="content"]' ).val( skill ? skill.content : '' );
		$form.find( 'input[name="abilities[]"]' ).each( function () {
			this.checked = abilities.indexOf( this.value ) !== -1;
		} );

		// Open the tools list when the skill uses it, so a filter is never hidden.
		$form
			.find( '.aaos-skill-editor__tools' )
			.prop( 'open', abilities.length > 0 );

		$title.text(
			skill
				? $title.attr( 'data-aaos-title-edit' )
				: $title.attr( 'data-aaos-title-new' )
		);

		if ( window.ZUI && window.ZUI.modal ) {
			window.ZUI.modal.open( 'aaos-skill-editor' );
		}

		window.setTimeout( function () {
			$form.find( '[name="title"]' ).trigger( 'focus' );
		}, 50 );
	}

	$( document ).on( 'click', '[data-aaos-skill-new]', function () {
		openEditor( null );
	} );

	$( document ).on( 'click', '[data-aaos-skill-open]', function () {
		const skill =
			skillsById()[ String( $( this ).attr( 'data-aaos-skill-open' ) ) ];

		if ( skill ) {
			openEditor( skill );
		}
	} );

	$( document ).on( 'submit', '[data-aaos-skill-form]', function ( event ) {
		event.preventDefault();

		const $form = $( this );
		const $button = $form.find( 'button[type="submit"]' );
		const id = String( $form.find( '[name="id"]' ).val() || '' );
		const body = {
			title: String( $form.find( '[name="title"]' ).val() || '' ),
			description: String(
				$form.find( '[name="description"]' ).val() || ''
			),
			content: String( $form.find( '[name="content"]' ).val() || '' ),
			abilities: $form
				.find( 'input[name="abilities[]"]:checked' )
				.map( function () {
					return this.value;
				} )
				.get(),
		};

		if ( '' === body.title.trim() || '' === body.content.trim() ) {
			api.say(
				i18n.skillNeedsText ||
					'Give the skill a title and write its instructions.',
				'error'
			);
			return;
		}

		$button.prop( 'disabled', true );

		( id ? api.put( '/skills/' + id, body ) : api.post( '/skills', body ) )
			.then( function () {
				reloadWith( i18n.skillSaved || 'Skill saved.' );
			} )
			.fail( function ( error ) {
				$button.prop( 'disabled', false );
				api.say( error.message, 'error' );
			} );
	} );

	/* ---- Deleting. ---- */

	let deleting = 0;

	// The row's Delete opens the shared confirmation; remember which skill it was for.
	$( document ).on(
		'click',
		'[data-zui-modal-toggle="aaos-skill-delete"]',
		function () {
			deleting = Number( $( this ).attr( 'data-aaos-skill-id' ) ) || 0;
		}
	);

	$( document ).on( 'click', '[data-aaos-confirm="delete-skill"]', function () {
		const $button = $( this );

		if ( ! deleting ) {
			return;
		}

		$button.prop( 'disabled', true );

		api.del( '/skills/' + deleting )
			.then( function () {
				reloadWith( i18n.skillDeleted || 'Skill deleted.' );
			} )
			.fail( function ( error ) {
				$button.prop( 'disabled', false );
				api.say( error.message, 'error' );
			} );
	} );

	/* ---- An agent's skills. ---- */

	/**
	 * The ticked skill ids in an assignment form.
	 *
	 * @param {jQuery} $form The form.
	 * @return {Array} Skill ids.
	 */
	function chosen( $form ) {
		return $form
			.find( 'input[type="checkbox"][name^="skill_"]:checked' )
			.map( function () {
				return Number( this.name.replace( 'skill_', '' ) );
			} )
			.get();
	}

	$( '[data-aaos-skill-assign]' ).each( function () {
		const $form = $( this );
		const $save = $form.find( '[data-aaos-save]' );
		const limit = Number( $form.attr( 'data-aaos-limit' ) ) || 0;
		let baseline = JSON.stringify( chosen( $form ) );

		$form.on( 'change', 'input[type="checkbox"][name^="skill_"]', function () {
			// Where only one skill is kept, ticking one moves the tick rather than refusing it.
			if ( 1 === limit && this.checked ) {
				$form
					.find( 'input[type="checkbox"][name^="skill_"]' )
					.not( this )
					.prop( 'checked', false );
			}

			if ( limit > 1 && chosen( $form ).length > limit ) {
				this.checked = false;
				api.say(
					(
						i18n.skillLimit ||
						'An agent can have %d skills in this plugin.'
					).replace( '%d', String( limit ) ),
					'info'
				);
			}

			$save.prop(
				'disabled',
				JSON.stringify( chosen( $form ) ) === baseline
			);
		} );

		$save.on( 'click', function () {
			const ids = chosen( $form );

			$save.prop( 'disabled', true ).addClass( 'is-saving' );

			api.put( $form.attr( 'data-aaos-endpoint' ), { skill_ids: ids } )
				.then( function () {
					baseline = JSON.stringify( ids );
					reloadWith( i18n.changesSaved || 'Your changes have been saved.' );
				} )
				.fail( function ( error ) {
					$save.prop( 'disabled', false );
					api.say( error.message, 'error' );
				} )
				.always( function () {
					$save.removeClass( 'is-saving' );
				} );
		} );
	} );
} )( jQuery );
