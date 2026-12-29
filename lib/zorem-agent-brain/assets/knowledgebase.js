/**
 * The Knowledgebase screen.
 *
 * Draws the list and the editor from the data the page came with, and changes
 * everything through zorem-agent-brain/v1/knowledgebase. Every answer brings
 * the whole list again, so the screen shows what is stored. Text typed by
 * people is only ever set as text (textContent), never as HTML.
 */
( function () {
	'use strict';

	const root = document.getElementById( 'zorem-kb' );
	const config = window.zoremAgentKb;

	if ( ! root || ! config || ! config.state ) {
		return;
	}

	const i18n = config.i18n;
	const TIMEOUT = 30000;
	const NEW_CATEGORY = 'new';

	let state = config.state;
	let filter = 'all';
	let category = 0;
	let words = '';
	let found = null; // Ids that match the search, null for no search.
	let entry = null; // The entry in the editor, null on the list.
	let opened = ''; // The entry as it was opened, to know whether anything was typed.
	let mode = 'write';
	let addingCategory = false;
	let busy = false;
	let dragged = 0;
	let searchTimer = 0;
	let searchRun = 0;
	let openRun = 0; // Only the entry asked for last is opened.
	let host = {}; // What the hosting plugin adds: see zoremAgentKbScreen below.

	/* ---- Small helpers. ---- */

	/**
	 * Fill a translated sentence's placeholders.
	 *
	 * @param {string}    text   Sentence.
	 * @param {...string} values Values.
	 * @return {string} The sentence.
	 */
	function fill( text, ...values ) {
		let next = 0;

		return text.replace( /%(?:(\d)\$)?s/g, function ( match, place ) {
			return String( values[ place ? place - 1 : next++ ] );
		} );
	}

	/**
	 * Create an element.
	 *
	 * @param {string} tag      Tag name.
	 * @param {Object} props    Attributes; `on…` are listeners, `value` and `checked` properties.
	 * @param {...any} children Elements or text; null and false are left out.
	 * @return {HTMLElement} The element.
	 */
	function el( tag, props, ...children ) {
		const node = document.createElement( tag );

		Object.keys( props || {} ).forEach( function ( name ) {
			const value = props[ name ];

			if ( null === value || undefined === value || false === value ) {
				return;
			}

			if ( 0 === name.indexOf( 'on' ) ) {
				node.addEventListener( name.slice( 2 ), value );
			} else if ( 'value' === name || 'checked' === name ) {
				node[ name ] = value;
			} else {
				node.setAttribute( name, true === value ? '' : value );
			}
		} );

		children.flat().forEach( function ( child ) {
			if ( null !== child && undefined !== child && false !== child ) {
				node.append( child );
			}
		} );

		return node;
	}

	const SHAPES = {
		edit: [ 'M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z' ],
		trash: [ 'M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6' ],
		plus: [ 'M5 12h14M12 5v14' ],
		book: [ 'M12 7v14', 'M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z' ],
		more: [ 'M12 11a1 1 0 1 0 0 2 1 1 0 0 0 0-2M12 4a1 1 0 1 0 0 2 1 1 0 0 0 0-2M12 18a1 1 0 1 0 0 2 1 1 0 0 0 0-2' ],
		back: [ 'm12 19-7-7 7-7M19 12H5' ],
		close: [ 'M18 6 6 18M6 6l12 12' ],
		down: [ 'm6 9 6 6 6-6' ],
		up: [ 'm18 15-6-6-6 6' ],
		alert: [ 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20M12 8v4M12 16h.01' ],
		lock: [ 'M5 11h14a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2M7 11V7a5 5 0 0 1 10 0v4' ],
		grip: [ 'M9 4a1 1 0 1 0 0 2 1 1 0 0 0 0-2M9 11a1 1 0 1 0 0 2 1 1 0 0 0 0-2M9 18a1 1 0 1 0 0 2 1 1 0 0 0 0-2M15 4a1 1 0 1 0 0 2 1 1 0 0 0 0-2M15 11a1 1 0 1 0 0 2 1 1 0 0 0 0-2M15 18a1 1 0 1 0 0 2 1 1 0 0 0 0-2' ],
		search: [ 'M11 3a8 8 0 1 0 0 16 8 8 0 0 0 0-16M21 21l-4.3-4.3' ],
		eye: [ 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6' ],
	};

	function icon( name ) {
		const space = 'http://www.w3.org/2000/svg';
		const svg = document.createElementNS( space, 'svg' );

		Object.entries( { class: 'zui-icon', viewBox: '0 0 24 24', width: 16, height: 16, fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' } ).forEach( function ( [ key, value ] ) {
			svg.setAttribute( key, value );
		} );

		SHAPES[ name ].forEach( function ( d ) {
			const path = document.createElementNS( space, 'path' );

			path.setAttribute( 'd', d );
			svg.append( path );
		} );

		return svg;
	}

	function button( kind, label, onclick, props, symbol ) {
		return el( 'button', { type: 'button', class: kind + ' zorem-kb__btn', onclick, ...props }, symbol ? icon( symbol ) : null, el( 'span', {}, label ) );
	}

	function say( message, type ) {
		if ( window.ZUI && 'function' === typeof window.ZUI.snackbar ) {
			window.ZUI.snackbar( message, { type: type || 'success' } );
		}
	}

	/**
	 * Call the Knowledgebase's REST API.
	 *
	 * @param {string} path   Path under /knowledgebase.
	 * @param {string} method HTTP method.
	 * @param {Object} body   Payload.
	 * @return {Promise<Object>} The answer; rejects with a message to show.
	 */
	function request( path, method, body ) {
		const stop = new window.AbortController();
		const timer = window.setTimeout( () => stop.abort(), TIMEOUT );

		return window
			.fetch( config.root + path, {
				method,
				credentials: 'same-origin',
				signal: stop.signal,
				headers: { 'X-WP-Nonce': config.nonce, 'Content-Type': 'application/json' },
				body: body ? JSON.stringify( body ) : undefined,
			} )
			.then( ( response ) =>
				response
					.json()
					.catch( () => ( {} ) )
					.then( function ( data ) {
						if ( ! response.ok ) {
							throw new Error( data.message || i18n.failed );
						}

						return data;
					} )
			)
			.catch( function ( error ) {
				if ( 'AbortError' === error.name ) {
					throw new Error( i18n.slow );
				}

				throw error instanceof TypeError ? new Error( i18n.failed ) : error;
			} )
			.finally( () => window.clearTimeout( timer ) );
	}

	/**
	 * Make a change: one at a time, and the new list replaces the old one.
	 *
	 * @param {string} path   Path.
	 * @param {string} method HTTP method.
	 * @param {Object} body   Payload.
	 * @return {Promise<Object|null>} The change's result, or null when it failed (already said).
	 */
	function change( path, method, body ) {
		if ( busy ) {
			return Promise.resolve( null );
		}

		busy = true;
		root.setAttribute( 'aria-busy', 'true' );

		return request( path, method, body )
			.then( function ( data ) {
				state = data.state;

				if ( host.changed ) {
					window.setTimeout( host.changed );
				}

				return data.result;
			} )
			.catch( function ( error ) {
				say( error.message, 'error' );

				return null;
			} )
			.finally( function () {
				busy = false;
				root.removeAttribute( 'aria-busy' );
			} );
	}

	const versionOf = ( item ) => 'v1.' + item.version;
	const nameOf = ( id ) => ( state.categories.find( ( item ) => item.id === id ) || state.categories[ 0 ] || { name: '' } ).name;

	function badge( item ) {
		return 'publish' === item.status ? el( 'span', { class: 'zui-badge zui-badge--success' }, i18n.published ) : el( 'span', { class: 'zui-badge zui-badge--warning' }, i18n.draft );
	}

	function lockLine() {
		return el( 'p', { class: 'zorem-kb__lock' }, icon( 'lock' ), i18n.whoReads + ' ' + i18n.private );
	}

	/* ---- The list. ---- */

	function shown() {
		return state.entries.filter( ( item ) => ( 'all' === filter || item.status === filter ) && ( ! category || item.category === category ) && ( ! found || found.includes( item.id ) ) );
	}

	const canOrder = () => 'all' === filter && ! found && ! state.cut;

	/**
	 * Save the list with one entry put before or after another.
	 *
	 * @param {number}  id     Entry that moves.
	 * @param {number}  target Entry it goes next to.
	 * @param {boolean} after  Whether it goes after it.
	 */
	function place( id, target, after ) {
		const ids = state.entries.map( ( item ) => item.id ).filter( ( item ) => item !== id );

		ids.splice( ids.indexOf( target ) + ( after ? 1 : 0 ), 0, id );

		change( '/order', 'PUT', { ids } ).then( function ( result ) {
			if ( result ) {
				say( i18n.orderSaved );
			}

			drawList( 'menu-' + id );
		} );
	}

	function menuItem( label, symbol, onclick, danger ) {
		return el(
			'button',
			{
				type: 'button',
				role: 'menuitem',
				class: 'zui-actions-item' + ( danger ? ' zui-actions-item--danger' : '' ),
				onclick( event ) {
					event.target.closest( '.zui-actions-menu' ).hidden = true;
					onclick();
				},
			},
			icon( symbol ),
			el( 'span', {}, label )
		);
	}

	function row( item, index, list ) {
		const order = canOrder();
		const live = 'publish' === item.status;
		const before = list[ index - 1 ];
		const next = list[ index + 1 ];

		return el(
			'li',
			{
				class: 'zorem-kb__row' + ( host.row ? ' zorem-kb__row--more' : '' ),
				'data-id': item.id,
				draggable: order ? 'true' : null,
				ondragstart( event ) {
					dragged = item.id;
					event.dataTransfer.effectAllowed = 'move';
					event.dataTransfer.setData( 'text/plain', item.title );
					event.currentTarget.classList.add( 'is-drag' );
				},
				ondragover( event ) {
					if ( dragged && dragged !== item.id ) {
						const down = list.findIndex( ( other ) => other.id === dragged ) < index;

						event.preventDefault();
						event.currentTarget.classList.add( down ? 'is-below' : 'is-above' );
					}
				},
				ondragleave( event ) {
					event.currentTarget.classList.remove( 'is-above', 'is-below' );
				},
				ondrop( event ) {
					if ( dragged && dragged !== item.id ) {
						event.preventDefault();
						place( dragged, item.id, list.findIndex( ( other ) => other.id === dragged ) < index );
					}
				},
				ondragend( event ) {
					dragged = 0;
					event.currentTarget.classList.remove( 'is-drag' );
				},
			},
			el( 'span', { class: 'zorem-kb__grip' + ( order ? '' : ' is-off' ), title: i18n.drag, 'aria-hidden': 'true' }, icon( 'grip' ) ),
			el(
				'div',
				{ class: 'zorem-kb__main' },
				el( 'button', { type: 'button', class: 'zorem-kb__title', onclick: () => open( item.id ) }, item.title ),
				el( 'p', {}, el( 'b', { class: 'zorem-kb__ver' }, versionOf( item ) ), item.note )
			),
			el( 'span', { class: 'zorem-kb__cat' }, nameOf( item.category ) ),
			el( 'span', { class: 'zorem-kb__status' }, badge( item ) ),
			host.row ? el( 'span', { class: 'zorem-kb__extra' }, host.row( item ) ) : null,
			el( 'span', { class: 'zorem-kb__by' }, item.editor, el( 'small', {}, item.updated ) ),
			el(
				'div',
				{ class: 'zui-actions' },
				el( 'button', { type: 'button', class: 'zui-actions-toggle', 'aria-haspopup': 'true', 'aria-expanded': 'false', 'aria-label': fill( i18n.actions, item.title ), 'data-focus': 'menu-' + item.id }, icon( 'more' ) ),
				el(
					'div',
					{ class: 'zui-actions-menu', role: 'menu', hidden: true },
					menuItem( i18n.edit, 'edit', () => open( item.id ) ),
					menuItem( live ? i18n.toDraft : i18n.publish, 'eye', () => flip( item ) ),
					order && before ? menuItem( i18n.up, 'up', () => place( item.id, before.id, false ) ) : null,
					order && next ? menuItem( i18n.down, 'down', () => place( item.id, next.id, true ) ) : null,
					menuItem( i18n.delete, 'trash', () => confirmDelete( item ), true )
				)
			)
		);
	}

	function flip( item ) {
		const status = 'publish' === item.status ? 'draft' : 'publish';

		change( '/entries/' + item.id + '/status', 'PUT', { status } ).then( function ( result ) {
			if ( result ) {
				say( 'draft' === status ? i18n.nowDraft : i18n.publishedNow );
			}

			drawList( 'menu-' + item.id );
		} );
	}

	function rows() {
		const list = shown();
		let hint = null;

		if ( state.cut ) {
			hint = i18n.cut;
		} else if ( ! canOrder() ) {
			hint = i18n.orderHint;
		}

		return [
			hint ? el( 'p', { class: 'zorem-kb__hint' }, hint ) : null,
			list.length ? el( 'ul', { class: 'zorem-kb__rows' }, list.map( row ) ) : el( 'div', { class: 'zorem-kb__none' }, el( 'strong', {}, i18n.noMatch ), el( 'p', {}, i18n.noMatchText ) ),
		].filter( Boolean );
	}

	function drawRows() {
		const box = root.querySelector( '[data-rows]' );

		if ( box ) {
			box.replaceChildren( ...rows() );
		}
	}

	function onSearch( event ) {
		words = event.target.value;
		window.clearTimeout( searchTimer );

		const run = ++searchRun;

		if ( '' === words.trim() ) {
			found = null;
			drawRows();

			return;
		}

		searchTimer = window.setTimeout( function () {
			const params = new window.URLSearchParams( { words: words.trim() } );
			// A site without pretty permalinks already has a "?" in the REST address.
			const path = '/search' + ( config.root.includes( '?' ) ? '&' : '?' ) + params;

			request( path, 'GET' )
				.then( function ( data ) {
					if ( run === searchRun ) {
						found = data.ids;
						drawRows();
					}
				} )
				.catch( function ( error ) {
					if ( run === searchRun ) {
						say( error.message, 'error' );
					}
				} );
		}, 250 );
	}

	function emptyList() {
		return el(
			'div',
			{ class: 'zui-card zorem-kb__empty' },
			el( 'span', { class: 'zorem-kb__emptyicon' }, icon( 'book' ) ),
			el( 'h2', {}, i18n.emptyTitle ),
			el( 'p', {}, i18n.emptyText ),
			button( 'zui-btn-primary', i18n.addFirst, () => open( 0 ), {}, 'plus' ),
			lockLine()
		);
	}

	/**
	 * Show the list.
	 *
	 * @param {string} focus `data-focus` of the control to go back to.
	 */
	function drawList( focus ) {
		const active = root.contains( document.activeElement ) ? document.activeElement.dataset.focus : '';

		if ( category && ! state.categories.some( ( item ) => item.id === category ) ) {
			category = 0;
		}

		if ( ! state.entries.length ) {
			root.replaceChildren( ...hostTop(), emptyList() );

			return;
		}

		const count = ( status ) => state.entries.filter( ( item ) => 'all' === status || item.status === status ).length;
		const pick = ( id, label, total ) =>
			el(
				'button',
				{
					type: 'button',
					class: 'zorem-kb__catbtn' + ( category === id ? ' is-on' : '' ),
					'aria-pressed': category === id ? 'true' : 'false',
					'data-focus': 'cat-' + id,
					onclick() {
						category = id;
						drawList();
					},
				},
				el( 'span', {}, label ),
				el( 'span', {}, String( total ) )
			);

		root.replaceChildren(
			...hostTop(),
			el(
				'div',
				{ class: 'zorem-kb__cols' },
				el(
					'aside',
					{ class: 'zui-card zorem-kb__cats' },
					el( 'h2', {}, i18n.categories ),
					pick( 0, i18n.allEntries, state.entries.length ),
					state.categories.map( ( item ) => pick( item.id, item.name, inCategory( item.id ) ) ),
					button( 'zui-btn-secondary', i18n.manage, () => categoryModal(), { 'data-focus': 'manage' } )
				),
				el(
					'section',
					{ class: 'zui-card' },
					el(
						'div',
						{ class: 'zorem-kb__bar' },
						el(
							'div',
							{ class: 'zui-segmented', role: 'group' },
							[
								[ 'all', i18n.all ],
								[ 'publish', i18n.published ],
								[ 'draft', i18n.draft ],
							].map( ( [ key, label ] ) =>
								el(
									'button',
									{
										type: 'button',
										class: 'zui-segmented__item' + ( filter === key ? ' is-active' : '' ),
										'aria-pressed': filter === key ? 'true' : 'false',
										'data-focus': 'filter-' + key,
										onclick() {
											filter = key;
											drawList();
										},
									},
									label + ' (' + count( key ) + ')'
								)
							)
						),
						el( 'label', { class: 'zorem-kb__search' }, icon( 'search' ), el( 'input', { type: 'search', class: 'zui-input', placeholder: i18n.search, 'aria-label': i18n.search, 'data-focus': 'search', maxlength: 200, value: words, oninput: onSearch } ) ),
						button( 'zui-btn-primary', i18n.add, () => open( 0 ), { 'data-focus': 'add' }, 'plus' )
					),
					el( 'div', { 'data-rows': true }, rows() )
				)
			),
			lockLine()
		);

		focusOn( focus || active );
	}

	const hostTop = () => ( host.top ? host.top().filter( Boolean ) : [] );

	const inCategory = ( id ) => state.entries.filter( ( item ) => item.category === id ).length;

	function focusOn( key ) {
		const target = key ? Array.from( root.querySelectorAll( '[data-focus]' ) ).find( ( node ) => node.dataset.focus === key ) : null;

		if ( target ) {
			target.focus();
		}
	}

	/* ---- The editor. ---- */

	const typed = () => JSON.stringify( [ entry.title, entry.content, entry.category, entry.change ] );
	const isDirty = () => null !== entry && typed() !== opened;

	/**
	 * The screen's address, with or without an entry open.
	 *
	 * @param {number|null} id Entry id, 0 for a new one, null for the list.
	 * @return {string} Address.
	 */
	function address( id ) {
		const url = new window.URL( window.location.href );

		url.searchParams.delete( 'entry' );

		if ( null !== id ) {
			url.searchParams.set( 'entry', id ? String( id ) : 'new' );
		}

		return url.href;
	}

	function edit( data ) {
		entry = { change: '', ...data };
		opened = typed();
		mode = 'write';
		addingCategory = false;
		drawEditor();
		window.scrollTo( 0, 0 );
		root.querySelector( '#zorem-kb-title' ).focus();
	}

	/**
	 * Open an entry in the editor.
	 *
	 * @param {number}  id   Entry id, 0 for a new one.
	 * @param {boolean} stay Whether the address already says so.
	 */
	function open( id, stay ) {
		const run = ++openRun;
		const show = function ( data ) {
			if ( run !== openRun ) {
				return;
			}

			if ( ! stay ) {
				window.history.pushState( {}, '', address( id ) );
			}

			edit( data );
		};

		if ( ! id ) {
			show( { id: 0, title: '', content: '', category: category || state.categories[ 0 ].id, status: 'draft', version: 0, note: '', stamp: '' } );

			return;
		}

		root.setAttribute( 'aria-busy', 'true' );
		request( '/entries/' + id, 'GET' )
			.then( show )
			.catch( function ( error ) {
				if ( run !== openRun ) {
					return;
				}

				say( error.message, 'error' );

				if ( stay ) {
					toList();
				}
			} )
			.finally( () => root.removeAttribute( 'aria-busy' ) );
	}

	/**
	 * Close the editor.
	 */
	function toList() {
		const id = entry ? entry.id : 0;

		entry = null;

		if ( new window.URL( window.location.href ).searchParams.has( 'entry' ) ) {
			window.history.pushState( {}, '', address( null ) );
		}

		drawList( id ? 'menu-' + id : 'add' );
		window.scrollTo( 0, 0 );
	}

	/**
	 * Do something that closes the editor, asking first when text would be lost.
	 *
	 * @param {Function} next What to do.
	 */
	function leave( next ) {
		if ( ! isDirty() ) {
			next();

			return;
		}

		modal( i18n.leaveTitle, [ el( 'p', {}, i18n.leaveText ) ], ( close ) => [
			button( 'zui-btn-secondary', i18n.stay, close ),
			button( 'zui-btn-danger', i18n.leave, function () {
				close();
				next();
			} ),
		] );
	}

	// The shapes TextRedactor removes before an agent reads an entry.
	const SECRETS = [ /\bsk-[\w-]{16,}/, /\b(ghp_|github_pat_)\w{20,}/, /\bAKIA[0-9A-Z]{16}\b/, /\bAIza[\w-]{30,}/, /\bxox[baprs]-[A-Za-z0-9-]{10,}/, /\b[sr]k_(live|test)_[A-Za-z0-9]{8,}/, /\b(ck|cs)_[a-f0-9]{30,}/, /\beyJ[\w-]{5,}\.[\w-]{5,}\.[\w-]{5,}/, /\b(Bearer|Basic)\s+[\w.~+/=-]{8,}/i, /\b(password|passwd|pwd|secret|token|api[_ -]?key)\s*[:=]\s*["']?[^\s"',;&]{4,}/i ];

	function checkSecrets() {
		root.querySelector( '[data-secret]' ).hidden = ! SECRETS.some( ( shape ) => shape.test( entry.title + '\n' + entry.content ) );
	}

	/**
	 * Put Markdown marks around the selected text.
	 *
	 * @param {string} before Mark before.
	 * @param {string} after  Mark after.
	 */
	function mark( before, after ) {
		const area = root.querySelector( '#zorem-kb-text' );
		const start = area.selectionStart;
		const text = area.value.slice( start, area.selectionEnd );

		area.setRangeText( before + text + after, start, area.selectionEnd, 'end' );
		area.selectionStart = start + before.length;
		area.selectionEnd = start + before.length + text.length;
		area.focus();
		entry.content = area.value;
		checkSecrets();
	}

	/**
	 * One line of Markdown: bold and web links.
	 *
	 * @param {string} line Text.
	 * @return {Array} Text and elements.
	 */
	function inline( line ) {
		const parts = [];
		const marks = /\*\*(.+?)\*\*|\[([^\]]+)\]\(((?:https?:\/\/|mailto:)[^)\s]+)\)/g;
		let last = 0;
		let match;

		while ( ( match = marks.exec( line ) ) ) {
			parts.push( line.slice( last, match.index ) );
			parts.push( match[ 1 ] ? el( 'strong', {}, match[ 1 ] ) : el( 'a', { href: match[ 3 ], target: '_blank', rel: 'noopener noreferrer' }, match[ 2 ] ) );
			last = marks.lastIndex;
		}

		parts.push( line.slice( last ) );

		return parts;
	}

	function previewOf( text ) {
		const out = [];
		let list = null;

		text.split( '\n' ).forEach( function ( line ) {
			const item = /^\s*([-*]|\d+\.)\s+(.*)/.exec( line );
			const heading = /^(#{1,6})\s+(.*)/.exec( line );

			if ( item ) {
				const tag = /\d/.test( item[ 1 ] ) ? 'ol' : 'ul';

				if ( ! list || list.localName !== tag ) {
					list = el( tag, {} );
					out.push( list );
				}

				list.append( el( 'li', {}, inline( item[ 2 ] ) ) );

				return;
			}

			list = null;

			if ( heading ) {
				out.push( el( heading[ 1 ].length < 3 ? 'h2' : 'h3', {}, inline( heading[ 2 ] ) ) );
			} else if ( line.trim() ) {
				out.push( el( 'p', {}, inline( line ) ) );
			}
		} );

		return out.length ? out : [ el( 'p', {}, i18n.noPreview ) ];
	}

	function save( status ) {
		if ( ! entry.title.trim() || ! entry.content.trim() ) {
			say( i18n.needText, 'warning' );

			const empty = entry.title.trim() ? '#zorem-kb-text' : '#zorem-kb-title';

			if ( '#zorem-kb-text' === empty && 'write' !== mode ) {
				mode = 'write';
				drawEditor();
			}

			root.querySelector( empty ).focus();

			return;
		}

		const was = entry.status;
		const editing = entry;
		const body = { title: entry.title, content: entry.content, category: entry.category, status, note: entry.change };

		if ( entry.id ) {
			body.stamp = entry.stamp;
		}

		lock( true );
		change( '/entries' + ( entry.id ? '/' + entry.id : '' ), entry.id ? 'PUT' : 'POST', body ).then( function ( result ) {
			// Not saved: the text stays on the screen.
			if ( ! result || entry !== editing ) {
				lock( false );

				return;
			}

			entry.id = result.id;
			filter = 'all';
			category = 0;
			words = '';
			found = null;
			toList();

			if ( ! result.changed ) {
				say( i18n.unchanged, 'info' );
			} else if ( 'draft' === status ) {
				say( 'publish' === was ? i18n.nowDraft : i18n.draftSaved );
			} else {
				say( 'publish' === was ? fill( i18n.updatedTo, versionOf( result ) ) : i18n.publishedNow );
			}
		} );
	}

	/**
	 * Hold the editor still while it is saved, so nothing typed meanwhile is lost.
	 *
	 * @param {boolean} on Whether a save is running.
	 */
	function lock( on ) {
		root.querySelectorAll( 'button, select' ).forEach( function ( node ) {
			node.disabled = on;
		} );
		root.querySelectorAll( 'input, textarea' ).forEach( function ( node ) {
			node.readOnly = on;
		} );
	}

	function addCategory() {
		const input = root.querySelector( '#zorem-kb-newcat' );
		const name = input.value.trim();

		if ( ! name ) {
			input.focus();

			return;
		}

		change( '/categories', 'POST', { name } ).then( function ( result ) {
			if ( result && entry ) {
				entry.category = result.id;
				addingCategory = false;
				say( result.existed ? i18n.categoryExists : i18n.categoryAdded );
				drawEditor();
				root.querySelector( '#zorem-kb-category' ).focus();
			}
		} );
	}

	function categoryField() {
		const select = el(
			'select',
			{
				class: 'zui-select',
				id: 'zorem-kb-category',
				onchange( event ) {
					addingCategory = NEW_CATEGORY === event.target.value;

					if ( ! addingCategory ) {
						entry.category = Number( event.target.value );
					}

					drawEditor();
					root.querySelector( addingCategory ? '#zorem-kb-newcat' : '#zorem-kb-category' ).focus();
				},
			},
			state.categories.map( ( item ) => el( 'option', { value: item.id }, item.name ) ),
			el( 'option', { value: NEW_CATEGORY }, i18n.newCategory )
		);

		select.value = addingCategory ? NEW_CATEGORY : String( entry.category );

		return el(
			'div',
			{ class: 'zui-field' },
			el( 'label', { class: 'zui-field__label', for: 'zorem-kb-category' }, i18n.category ),
			el( 'div', { class: 'zui-select-wrap' }, select, el( 'span', { class: 'zui-select-chevron', 'aria-hidden': 'true' }, icon( 'down' ) ) ),
			addingCategory
				? el(
						'div',
						{ class: 'zorem-kb__addcat' },
						el( 'input', {
							class: 'zui-input',
							id: 'zorem-kb-newcat',
							placeholder: i18n.categoryName,
							'aria-label': i18n.categoryName,
							maxlength: config.max.category,
							onkeydown( event ) {
								if ( 'Enter' === event.key ) {
									event.preventDefault();
									addCategory();
								}
							},
						} ),
						button( 'zui-btn-soft', i18n.addCategory, addCategory )
				  )
				: null,
			addingCategory
				? el(
						'button',
						{
							type: 'button',
							class: 'zorem-kb__link',
							onclick() {
								addingCategory = false;
								drawEditor();
								root.querySelector( '#zorem-kb-category' ).focus();
							},
						},
						i18n.cancel
				  )
				: null
		);
	}

	function drawEditor() {
		const live = 'publish' === entry.status;
		const writing = 'write' === mode;
		const small = ( text ) => el( 'p', { class: 'zorem-kb__small' }, text );
		const reads = live ? i18n.readsNow : i18n.draftHidden;

		const tab = ( key, label ) =>
			el(
				'button',
				{
					type: 'button',
					class: 'zui-segmented__item' + ( mode === key ? ' is-active' : '' ),
					'aria-pressed': mode === key ? 'true' : 'false',
					'data-focus': 'mode-' + key,
					onclick() {
						mode = key;
						drawEditor();
						focusOn( 'mode-' + key );
					},
				},
				label
			);

		const tool = ( label, title, before, after ) => el( 'button', { type: 'button', title, 'aria-label': title, onclick: () => mark( before, after || '' ) }, label );

		root.replaceChildren(
			el(
				'div',
				{ class: 'zorem-kb__edithead' },
				button( 'zui-btn-secondary', i18n.allEntries, () => leave( toList ), {}, 'back' ),
				el( 'h2', {}, entry.id ? i18n.editEntry : i18n.newEntry ),
				entry.id ? badge( entry ) : null,
				entry.id ? el( 'span', { class: 'zorem-kb__ver' }, versionOf( entry ) ) : null
			),
			el(
				'div',
				{ class: 'zorem-kb__editcols' },
				el(
					'section',
					{ class: 'zui-card zorem-kb__editor' },
					el(
						'div',
						{ class: 'zui-field' },
						el( 'label', { class: 'zui-field__label', for: 'zorem-kb-title' }, i18n.title ),
						el( 'input', {
							class: 'zui-input',
							id: 'zorem-kb-title',
							placeholder: i18n.titleHint,
							maxlength: config.max.title,
							value: entry.title,
							oninput( event ) {
								entry.title = event.target.value;
								checkSecrets();
							},
						} )
					),
					el(
						'div',
						{ class: 'zui-field' },
						el(
							'div',
							{ class: 'zorem-kb__mdbar' },
							el( 'label', { class: 'zui-field__label', for: 'zorem-kb-text' }, i18n.text ),
							writing
								? el( 'div', { class: 'zorem-kb__tools' }, tool( 'H', i18n.heading, '## ' ), tool( el( 'b', {}, 'B' ), i18n.bold, '**', '**' ), tool( '• ' + i18n.list, i18n.list, '- ' ), tool( i18n.link, i18n.link, '[', '](https://)' ) )
								: null,
							el( 'div', { class: 'zui-segmented', role: 'group' }, tab( 'write', i18n.write ), tab( 'preview', i18n.preview ) )
						),
						writing
							? el( 'textarea', {
									class: 'zui-textarea zui-textarea--code zorem-kb__textarea',
									id: 'zorem-kb-text',
									placeholder: i18n.textHint,
									maxlength: config.max.content,
									value: entry.content,
									oninput( event ) {
										entry.content = event.target.value;
										checkSecrets();
									},
							  } )
							: el( 'div', { class: 'zorem-kb__preview' }, previewOf( entry.content ) )
					),
					el( 'div', { class: 'zui-note zui-note--warning', 'data-secret': true, role: 'status', hidden: true }, icon( 'alert' ), el( 'p', {}, i18n.secret ) )
				),
				el(
					'aside',
					{ class: 'zorem-kb__side' },
					el(
						'div',
						{ class: 'zui-card zorem-kb__sidecard' },
						categoryField(),
						entry.id
							? el(
									'div',
									{ class: 'zui-field' },
									el( 'label', { class: 'zui-field__label', for: 'zorem-kb-change' }, i18n.whatChanged ),
									el( 'input', {
										class: 'zui-input',
										id: 'zorem-kb-change',
										placeholder: i18n.whatChangedHint,
										maxlength: config.max.note,
										value: entry.change,
										oninput( event ) {
											entry.change = event.target.value;
										},
									} ),
									small( live ? fill( i18n.savedAs, 'v1.' + ( entry.version + 1 ) ) : i18n.besideVersion )
							  )
							: null,
						el(
							'div',
							{ class: 'zorem-kb__sidebtns' },
							button( 'zui-btn-primary', live ? i18n.update : i18n.publish, () => save( 'publish' ) ),
							button( 'zui-btn-secondary', live ? i18n.toDraft : i18n.saveDraft, () => save( 'draft' ) )
						),
						small( reads )
					),
					entry.id
						? el(
								'div',
								{ class: 'zui-card zorem-kb__sidecard' },
								el( 'h2', {}, i18n.lastChange ),
								el( 'p', {}, el( 'b', { class: 'zorem-kb__ver' }, versionOf( entry ) ), entry.note ),
								small( fill( i18n.updatedBy, entry.editor, entry.updated ) ),
								button( 'zui-btn-danger', i18n.deleteEntry, () => confirmDelete( entry ), {}, 'trash' )
						  )
						: null
				)
			)
		);

		checkSecrets();
	}

	/* ---- Popups. ---- */

	/**
	 * Open a popup. Focus stays inside it and goes back where it was.
	 *
	 * @param {string}   title Title.
	 * @param {Array}    body  Content.
	 * @param {Function} foot  Receives close(), returns the buttons.
	 * @param {Function} after Called once it is closed.
	 * @return {Function} Replaces the content.
	 */
	function modal( title, body, foot, after ) {
		const from = document.activeElement;
		const box = el( 'div', { class: 'zui-modal__body' }, body );
		const close = function () {
			document.removeEventListener( 'keydown', keys, true );
			wrap.remove();

			if ( after ) {
				after();
			} else if ( from && from.isConnected ) {
				from.focus();
			}
		};
		const dialog = el(
			'div',
			{ class: 'zui-modal__dialog', role: 'dialog', 'aria-modal': 'true', 'aria-label': title, tabindex: '-1' },
			el( 'div', { class: 'zui-modal__head' }, el( 'h3', { class: 'zui-modal__title' }, title ), el( 'button', { type: 'button', class: 'zui-modal__close', 'aria-label': i18n.close, onclick: close }, icon( 'close' ) ) ),
			box,
			el( 'div', { class: 'zui-modal__foot' }, el( 'div', { class: 'zui-modal__actions' }, foot( close ) ) )
		);
		const wrap = el( 'div', { class: 'zui-modal' }, el( 'div', { class: 'zui-modal__backdrop', onclick: close } ), dialog );

		function keys( event ) {
			if ( 'Escape' === event.key ) {
				event.stopPropagation();
				close();
			} else if ( 'Tab' === event.key ) {
				const stops = Array.from( dialog.querySelectorAll( 'button:not(:disabled), input' ) );
				const edge = event.shiftKey ? stops[ 0 ] : stops[ stops.length - 1 ];

				if ( document.activeElement === edge || ! dialog.contains( document.activeElement ) ) {
					event.preventDefault();
					( event.shiftKey ? stops[ stops.length - 1 ] : stops[ 0 ] ).focus();
				}
			}
		}

		document.addEventListener( 'keydown', keys, true );
		root.parentNode.append( wrap );
		dialog.focus();

		return ( content ) => box.replaceChildren( ...content );
	}

	function confirmDelete( item ) {
		modal( i18n.deleteTitle, [ el( 'p', {}, fill( i18n.deleteText, item.title ) ) ], ( close ) => [
			button( 'zui-btn-secondary', i18n.cancel, close ),
			button( 'zui-btn-danger', i18n.deleteEntry, function () {
				change( '/entries/' + item.id, 'DELETE' ).then( function ( result ) {
					close();

					if ( result ) {
						say( i18n.deleted );
						toList();
					}
				} );
			} ),
		] );
	}

	function categoryModal() {
		let replace = null;

		const send = function ( path, method, body ) {
			change( path, method, body ).then( function ( result ) {
				if ( result && result.existed ) {
					say( i18n.categoryExists, 'info' );
				}

				replace( content() );
			} );
		};

		const add = function () {
			const input = document.getElementById( 'zorem-kb-morecat' );
			const name = input.value.trim();

			if ( name ) {
				send( '/categories', 'POST', { name } );
			} else {
				input.focus();
			}
		};

		const content = () => [
			el(
				'div',
				{ class: 'zorem-kb__catrows' },
				state.categories.map( function ( item ) {
					const total = inCategory( item.id );
					let why = null;

					if ( item.fixed ) {
						why = i18n.categoryFixed;
					} else if ( total ) {
						why = i18n.categoryUsed;
					}

					return el(
						'div',
						{},
						el( 'input', {
							class: 'zui-input',
							'aria-label': i18n.categoryName,
							maxlength: config.max.category,
							value: item.name,
							onchange( event ) {
								const name = event.target.value.trim();

								if ( name && name !== item.name ) {
									send( '/categories/' + item.id, 'PUT', { name } );
								} else {
									event.target.value = item.name;
								}
							},
						} ),
						el( 'span', {}, 1 === total ? i18n.countOne : fill( i18n.countMany, total ) ),
						el( 'button', { type: 'button', class: 'zui-btn-danger zorem-kb__btn', 'aria-label': fill( i18n.deleteCategory, item.name ), title: why, disabled: null !== why, onclick: () => send( '/categories/' + item.id, 'DELETE' ) }, icon( 'trash' ) )
					);
				} )
			),
			el(
				'div',
				{ class: 'zorem-kb__addcat' },
				el( 'input', {
					class: 'zui-input',
					id: 'zorem-kb-morecat',
					placeholder: i18n.newCategoryName,
					'aria-label': i18n.newCategoryName,
					maxlength: config.max.category,
					onkeydown( event ) {
						if ( 'Enter' === event.key ) {
							event.preventDefault();
							add();
						}
					},
				} ),
				button( 'zui-btn-soft', i18n.addCategory, add )
			),
			el( 'p', { class: 'zorem-kb__small' }, i18n.categoryHelp ),
		];

		replace = modal( i18n.manage, content(), ( close ) => [ button( 'zui-btn-primary', i18n.done, close ) ], () => drawList( 'manage' ) );
	}

	/* ---- Start, and the browser's Back and Forward. ---- */

	function follow() {
		const wanted = new window.URL( window.location.href ).searchParams.get( 'entry' );

		if ( null === wanted ) {
			++openRun;
			entry = null;
			drawList();
		} else {
			open( 'new' === wanted ? 0 : Number( wanted ) || 0, true );
		}
	}

	window.addEventListener( 'popstate', function () {
		if ( ! isDirty() ) {
			follow();

			return;
		}

		// Back to where the text is, then ask.
		const wanted = window.location.href;

		window.history.pushState( {}, '', address( entry.id ) );
		leave( function () {
			entry = null;
			window.history.pushState( {}, '', wanted );
			follow();
		} );
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( isDirty() ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	/*
	 * For the plugin that hosts the screen. extend() takes functions that add
	 * to it: top() cards above the list, row( item ) an element in each
	 * row, changed() after every change. refresh() redraws the
	 * list with new data and never touches an open editor; show() puts
	 * another view in its place.
	 */
	window.zoremAgentKbScreen = {
		el,
		icon,
		button,
		say,
		modal,
		fill,
		state: () => state,
		editing: () => null !== entry,
		extend( more ) {
			host = more;

			if ( null === entry ) {
				drawList();
			}
		},
		refresh( next, focus ) {
			state = next || state;

			if ( null === entry ) {
				drawList( focus );
			}
		},
		show( ...content ) {
			root.replaceChildren( ...content );
		},
	};

	follow();
} )();
