/**
 * AJAX Product Grid: category tabs, price range, sort and Load more,
 * all without reloading the page.
 */
( function ( window ) {
	'use strict';

	if ( ! window.StoreKit ) {
		return;
	}

	function debounce( fn, wait ) {
		var timer;
		return function () {
			var args = arguments;
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				fn.apply( null, args );
			}, wait );
		};
	}

	window.StoreKit.ready( 'product-grid', function ( root ) {
		var base = {};
		try {
			base = JSON.parse( root.getAttribute( 'data-query' ) || '{}' );
		} catch ( e ) {
			base = {};
		}

		var grid = root.querySelector( '.sk-grid' );
		var more = root.querySelector( '.sk-more' );
		var summary = root.querySelector( '.sk-summary' );
		var errorBox = root.querySelector( '.sk-error' );
		var tabs = root.querySelectorAll( '.sk-tab' );
		var sort = root.querySelector( 'select[name="orderby"]' );
		var minInput = root.querySelector( 'input[name="min_price"]' );
		var maxInput = root.querySelector( 'input[name="max_price"]' );

		var state = {
			page: 1,
			maxPages: more ? parseInt( more.getAttribute( 'data-max-pages' ), 10 ) || 1 : 1,
			category: 0,
			orderby: base.orderby || 'menu_order',
			min_price: '',
			max_price: '',
		};
		var controller = null;

		function params( page ) {
			return {
				page: page,
				per_page: base.per_page,
				orderby: state.orderby,
				source: base.source,
				categories: base.categories || [],
				category: state.category,
				min_price: state.min_price,
				max_price: state.max_price,
				hide_out: base.hide_out ? 1 : 0,
				rating: base.rating ? 1 : 0,
				button: base.button ? 1 : 0,
				badge: base.badge ? 1 : 0,
				image_size: base.image_size,
			};
		}

		function setBusy( busy, append ) {
			grid.setAttribute( 'aria-busy', busy ? 'true' : 'false' );
			root.classList.toggle( 'is-loading', busy && ! append );
			if ( more ) {
				more.disabled = busy;
				more.classList.toggle( 'is-loading', busy && append );
			}
		}

		function updateMore() {
			if ( ! more ) {
				return;
			}
			more.hidden = state.page >= state.maxPages;
		}

		function showError( message ) {
			if ( ! errorBox ) {
				return;
			}
			errorBox.textContent = message || '';
			errorBox.hidden = ! message;
		}

		function load( append ) {
			var page = append ? state.page + 1 : 1;

			if ( controller ) {
				controller.abort();
			}
			controller = window.AbortController ? new window.AbortController() : null;

			showError( '' );
			setBusy( true, append );

			window.StoreKit.request( 'products', params( page ), { signal: controller ? controller.signal : undefined } )
				.then( function ( data ) {
					var firstNew = grid.children.length;
					if ( append ) {
						grid.insertAdjacentHTML( 'beforeend', data.html );
					} else {
						grid.innerHTML = data.html;
						firstNew = 0;
					}
					state.page = data.page;
					state.maxPages = data.maxPages;
					if ( summary ) {
						summary.textContent = data.summary;
					}
					updateMore();
					setBusy( false, append );

					// Keyboard users continue from the first new product.
					if ( append && grid.children[ firstNew ] ) {
						var link = grid.children[ firstNew ].querySelector( '.sk-card__title a' );
						if ( link ) {
							link.focus( { preventScroll: false } );
						}
					}
				} )
				.catch( function ( error ) {
					if ( error && error.name === 'AbortError' ) {
						return;
					}
					setBusy( false, append );
					showError( ( error && error.message ) || window.StoreKit.config.i18n.error );
				} );
		}

		Array.prototype.forEach.call( tabs, function ( tab ) {
			tab.addEventListener( 'click', function () {
				var category = parseInt( tab.getAttribute( 'data-category' ), 10 ) || 0;
				if ( category === state.category ) {
					return;
				}
				state.category = category;
				Array.prototype.forEach.call( tabs, function ( other ) {
					other.setAttribute( 'aria-pressed', other === tab ? 'true' : 'false' );
				} );
				load( false );
			} );
		} );

		if ( sort ) {
			sort.addEventListener( 'change', function () {
				state.orderby = sort.value;
				load( false );
			} );
		}

		var priceChanged = debounce( function () {
			var min = minInput ? minInput.value.trim() : '';
			var max = maxInput ? maxInput.value.trim() : '';
			if ( min === state.min_price && max === state.max_price ) {
				return;
			}
			state.min_price = min;
			state.max_price = max;
			load( false );
		}, 500 );

		[ minInput, maxInput ].forEach( function ( input ) {
			if ( ! input ) {
				return;
			}
			input.addEventListener( 'input', priceChanged );
			input.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'Enter' ) {
					event.preventDefault();
					priceChanged();
				}
			} );
		} );

		if ( more ) {
			more.addEventListener( 'click', function () {
				load( true );
			} );
		}

		updateMore();
	} );
} )( window );
