/**
 * Free Shipping Bar: re-reads the cart from the WooCommerce Store API whenever
 * the cart changes (classic AJAX add to cart, cart page updates, mini cart,
 * and the block cart and checkout) and updates every bar on the page.
 */
( function ( window, document ) {
	'use strict';

	if ( ! window.StoreKit ) {
		return;
	}

	var bars = [];
	var timer = null;
	var pending = null;

	function messageNode( template, remaining, threshold ) {
		var fragment = document.createDocumentFragment();
		var parts = String( template ).split( /(\{remaining\}|\{threshold\})/ );
		parts.forEach( function ( part ) {
			if ( part === '{remaining}' || part === '{threshold}' ) {
				var strong = document.createElement( 'strong' );
				strong.textContent = window.StoreKit.formatPrice( part === '{remaining}' ? remaining : threshold );
				fragment.appendChild( strong );
			} else if ( part ) {
				fragment.appendChild( document.createTextNode( part ) );
			}
		} );
		return fragment;
	}

	function paint( bar, cart ) {
		var config = bar.config;
		var threshold = parseFloat( config.threshold ) || 0;
		// Same sum as WooCommerce's Free Shipping method.
		var amount = cart.subtotal - cart.discountTax - ( config.ignoreDiscounts ? 0 : cart.discount );
		amount = Math.max( 0, Math.round( amount * 100 ) / 100 );

		var remaining = Math.max( 0, threshold - amount );
		var state = 'done';
		if ( threshold > 0 ) {
			if ( cart.items === 0 ) {
				state = 'empty';
			} else if ( remaining > 0.0001 ) {
				state = 'progress';
			}
		}
		var percent = threshold > 0 ? Math.max( 0, Math.min( 100, Math.floor( ( amount / threshold ) * 100 ) ) ) : 100;

		bar.el.classList.remove( 'sk-ship--empty', 'sk-ship--progress', 'sk-ship--done' );
		bar.el.classList.add( 'sk-ship--' + state );
		bar.el.hidden = state === 'empty' && config.hideEmpty;

		var message = bar.el.querySelector( '.sk-ship__message' );
		var next = messageNode( config.messages[ state ], remaining, threshold );
		if ( message.textContent !== next.textContent ) {
			message.textContent = '';
			message.appendChild( next );
		}

		var track = bar.el.querySelector( '.sk-ship__track' );
		if ( track ) {
			track.setAttribute( 'aria-valuenow', String( percent ) );
			track.querySelector( '.sk-ship__fill' ).style.width = percent + '%';
		}
	}

	/**
	 * Cart totals from the Store API, in the store currency (not minor units).
	 */
	function readCart() {
		var url = window.StoreKit.config.storeApi;
		if ( ! url ) {
			return Promise.reject( new Error( 'no-store-api' ) );
		}
		return window
			.fetch( url + 'cart', { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( 'cart-' + response.status );
				}
				return response.json();
			} )
			.then( function ( data ) {
				var totals = data.totals || {};
				var unit = Math.pow( 10, totals.currency_minor_unit || 0 );
				var withTax = window.StoreKit.config.currency && window.StoreKit.config.currency.taxInCart;
				var subtotal = parseInt( totals.total_items || 0, 10 ) + ( withTax ? parseInt( totals.total_items_tax || 0, 10 ) : 0 );
				return {
					subtotal: subtotal / unit,
					discount: parseInt( totals.total_discount || 0, 10 ) / unit,
					discountTax: withTax ? parseInt( totals.total_discount_tax || 0, 10 ) / unit : 0,
					items: parseInt( data.items_count || 0, 10 ),
				};
			} );
	}

	function refresh() {
		window.clearTimeout( timer );
		timer = window.setTimeout( function () {
			pending = readCart()
				.then( function ( cart ) {
					bars.forEach( function ( bar ) {
						paint( bar, cart );
					} );
				} )
				.catch( function () {
					// Keep what the server rendered.
				} );
		}, 250 );
	}

	var listening = false;

	function listen() {
		if ( listening ) {
			return;
		}
		listening = true;

		if ( window.jQuery ) {
			window.jQuery( document.body ).on(
				'added_to_cart removed_from_cart updated_cart_totals updated_wc_div wc_fragments_refreshed wc_cart_emptied',
				refresh
			);
		}

		// Block cart and checkout keep the cart in a wp.data store.
		if ( window.wp && window.wp.data && window.wp.data.subscribe && window.wp.data.select ) {
			var lastHash = null;
			window.wp.data.subscribe( function () {
				var store = window.wp.data.select( 'wc/store/cart' );
				if ( ! store || ! store.getCartTotals ) {
					return;
				}
				var totals = store.getCartTotals();
				var hash = totals ? totals.total_items + '|' + totals.total_discount : null;
				if ( hash && hash !== lastHash ) {
					if ( lastHash !== null ) {
						refresh();
					}
					lastHash = hash;
				}
			} );
		}
	}

	window.StoreKit.ready( 'shipping-bar', function ( el ) {
		var config = {};
		try {
			config = JSON.parse( el.getAttribute( 'data-config' ) || '{}' );
		} catch ( e ) {
			return;
		}
		bars = bars.filter( function ( bar ) {
			return document.body.contains( bar.el );
		} );
		bars.push( { el: el, config: config } );
		listen();

		// Pages can be cached with an old cart, so check once if there is one.
		if ( document.cookie.indexOf( 'woocommerce_items_in_cart' ) !== -1 && ! pending ) {
			refresh();
		}
	} );

	window.StoreKit.shippingBar = { refresh: refresh };
} )( window, document );
