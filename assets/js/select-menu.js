/**
 * ZUI-styled option list for every single `select.zui-select` on the screen.
 *
 * The browser's own option list cannot be styled, so a click (or Enter, Space,
 * Alt+Down) opens this list instead, drawn with ZUI's dropdown parts
 * (`.zui-ms__dropdown`, `.zui-ms__option`). The native select stays the control:
 * it keeps the form value, the focus ring and the arrow keys, and a pick fires
 * its `change` event, so every other script keeps working. Bound on `document`,
 * so selects swapped in later are covered too.
 *
 * The same file ships in AI Shopping Assistant, AI Agent OS PRO and AI Agent OS;
 * when two are on one page, the first one loaded does the work.
 */
( function () {
	if ( window.zoremSelectMenu ) {
		return;
	}
	window.zoremSelectMenu = true;

	let open = null; // { select, host, list, items, active }

	function usable( target ) {
		return (
			target instanceof window.HTMLSelectElement &&
			target.classList.contains( 'zui-select' ) &&
			! target.multiple &&
			target.size <= 1 &&
			! target.disabled
		);
	}

	function close( refocus ) {
		if ( ! open ) {
			return;
		}

		const select = open.select;

		open.host.remove();
		select.setAttribute( 'aria-expanded', 'false' );
		open = null;

		if ( refocus ) {
			select.focus();
		}
	}

	function setActive( index ) {
		if ( ! open || ! open.items.length ) {
			return;
		}

		const count = open.items.length;

		open.active = ( index + count ) % count;
		open.items.forEach( function ( item, i ) {
			item.classList.toggle( 'is-active', i === open.active );
		} );
		open.items[ open.active ].scrollIntoView( { block: 'nearest' } );
	}

	function choose( item ) {
		const select = open.select;
		const value = item.dataset.value;

		close( true );

		if ( select.value !== value ) {
			select.value = value;
			select.dispatchEvent(
				new window.Event( 'input', { bubbles: true } )
			);
			select.dispatchEvent(
				new window.Event( 'change', { bubbles: true } )
			);
		}
	}

	function place() {
		if ( ! open ) {
			return;
		}

		const rect = open.select.getBoundingClientRect();
		const list = open.list;
		const below = window.innerHeight - rect.bottom;

		list.style.left = rect.left + 'px';
		list.style.width = rect.width + 'px';

		// Open upwards when there is not room below and more room above.
		if ( below < list.offsetHeight + 8 && rect.top > below ) {
			list.style.top =
				Math.max( 8, rect.top - list.offsetHeight - 4 ) + 'px';
		} else {
			list.style.top = rect.bottom + 4 + 'px';
		}
	}

	function addOption( option, list, items ) {
		const item = document.createElement( 'div' );
		const label = document.createElement( 'span' );

		item.className = 'zui-ms__option zorem-select-menu__option';
		item.setAttribute( 'role', 'option' );
		item.dataset.value = option.value;
		label.textContent = option.textContent;
		item.appendChild( label );

		if ( option.selected ) {
			const check = document.createElement( 'span' );

			item.classList.add( 'is-selected' );
			item.setAttribute( 'aria-selected', 'true' );
			check.className = 'zui-ms__check';
			check.setAttribute( 'aria-hidden', 'true' );
			check.textContent = '✓';
			item.appendChild( check );
		}

		if ( option.disabled ) {
			item.classList.add( 'is-disabled' );
			item.setAttribute( 'aria-disabled', 'true' );
		} else {
			items.push( item );
		}

		list.appendChild( item );
	}

	function show( select ) {
		close( false );

		const host = document.createElement( 'div' );
		const list = document.createElement( 'div' );
		const items = [];

		host.className = 'zui-scope zorem-select-menu';
		list.className = 'zui-ms__dropdown zorem-select-menu__list';
		list.setAttribute( 'role', 'listbox' );

		if ( select.id ) {
			list.id = select.id + '-menu';
			select.setAttribute( 'aria-controls', list.id );
		}

		Array.prototype.forEach.call( select.children, function ( child ) {
			if ( 'OPTGROUP' === child.tagName ) {
				const group = document.createElement( 'div' );

				group.className = 'zorem-select-menu__group';
				group.setAttribute( 'role', 'presentation' );
				group.textContent = child.label;
				list.appendChild( group );
				Array.prototype.forEach.call(
					child.children,
					function ( option ) {
						addOption( option, list, items );
					}
				);
			} else if ( 'OPTION' === child.tagName && ! child.hidden ) {
				addOption( child, list, items );
			}
		} );

		host.appendChild( list );
		document.body.appendChild( host );
		select.setAttribute( 'aria-expanded', 'true' );

		open = { select, host, list, items, active: 0 };

		const current = items.findIndex( function ( item ) {
			return item.classList.contains( 'is-selected' );
		} );

		place();
		setActive( current < 0 ? 0 : current );

		list.addEventListener( 'mousedown', function ( event ) {
			// Keep the focus on the select while picking.
			event.preventDefault();
		} );
		list.addEventListener( 'click', function ( event ) {
			const item = event.target.closest( '.zorem-select-menu__option' );

			if ( item && ! item.classList.contains( 'is-disabled' ) ) {
				choose( item );
			}
		} );
		list.addEventListener( 'mousemove', function ( event ) {
			const item = event.target.closest( '.zorem-select-menu__option' );
			const index = items.indexOf( item );

			if ( index >= 0 && index !== open.active ) {
				setActive( index );
			}
		} );
	}

	document.addEventListener( 'mousedown', function ( event ) {
		const target = event.target;

		if ( usable( target ) ) {
			// The browser's own list would open on this press: show ours instead.
			event.preventDefault();

			if ( open && open.select === target ) {
				close( true );
				return;
			}

			target.focus();
			show( target );
			return;
		}

		if ( open && ! open.host.contains( target ) ) {
			close( false );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		const target = event.target;

		if ( open && target === open.select ) {
			switch ( event.key ) {
				case 'ArrowDown':
					setActive( open.active + 1 );
					break;
				case 'ArrowUp':
					setActive( open.active - 1 );
					break;
				case 'Home':
					setActive( 0 );
					break;
				case 'End':
					setActive( open.items.length - 1 );
					break;
				case 'Enter':
				case ' ':
					if ( open.items[ open.active ] ) {
						choose( open.items[ open.active ] );
					}
					break;
				case 'Escape':
					close( true );
					break;
				case 'Tab':
					close( false );
					return;
				default:
					return;
			}

			event.preventDefault();
			return;
		}

		if (
			usable( target ) &&
			( ' ' === event.key ||
				'Enter' === event.key ||
				'F4' === event.key ||
				( event.altKey &&
					( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) ) )
		) {
			event.preventDefault();
			show( target );
		}
	} );

	// The list is placed on the page, not in the card: close it when the page moves.
	window.addEventListener(
		'scroll',
		function ( event ) {
			if ( open && ! open.list.contains( event.target ) ) {
				close( false );
			}
		},
		true
	);
	window.addEventListener( 'resize', function () {
		close( false );
	} );
	document.addEventListener( 'focusout', function ( event ) {
		if ( open && event.target === open.select ) {
			close( false );
		}
	} );
} )();
