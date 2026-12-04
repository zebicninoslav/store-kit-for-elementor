/**
 * Frequently Bought Together: live total, and one button that adds every
 * checked product through WooCommerce's own AJAX add to cart.
 */
( function ( window ) {
	'use strict';

	if ( ! window.StoreKit ) {
		return;
	}

	var i18n = window.StoreKit.config.i18n || {};

	function addOne( url, productId ) {
		var body = new URLSearchParams();
		body.append( 'product_id', productId );
		body.append( 'quantity', '1' );

		return window
			.fetch( url, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( data ) {
				if ( ! data || data.error ) {
					throw new Error( 'not-added' );
				}
				return data;
			} );
	}

	window.StoreKit.ready( 'bought-together', function ( root ) {
		var checks = Array.prototype.slice.call( root.querySelectorAll( '.sk-fbt__check' ) );
		var totalEl = root.querySelector( '.sk-fbt__total-value' );
		var button = root.querySelector( '.sk-fbt__button' );
		var status = root.querySelector( '.sk-fbt__status' );
		var busy = false;

		function selected() {
			return checks.filter( function ( check ) {
				return check.checked;
			} );
		}

		function update() {
			var total = 0;
			var chosen = selected();
			chosen.forEach( function ( check ) {
				total += parseFloat( check.getAttribute( 'data-price' ) ) || 0;
			} );
			if ( totalEl ) {
				totalEl.textContent = window.StoreKit.formatPrice( total );
			}
			checks.forEach( function ( check ) {
				var image = root.querySelector( '.sk-fbt__image[data-product="' + check.value + '"]' );
				if ( image ) {
					image.classList.toggle( 'is-off', ! check.checked );
				}
			} );
			button.disabled = busy || chosen.length === 0;
		}

		function say( message, link ) {
			status.textContent = message;
			if ( link ) {
				var a = document.createElement( 'a' );
				a.href = link;
				a.className = 'sk-fbt__cart-link';
				a.textContent = i18n.viewCart || 'View cart';
				status.appendChild( document.createTextNode( ' ' ) );
				status.appendChild( a );
			}
		}

		checks.forEach( function ( check ) {
			check.addEventListener( 'change', update );
		} );

		button.addEventListener( 'click', function () {
			var params = window.wc_add_to_cart_params;
			var chosen = selected();

			if ( ! chosen.length ) {
				say( i18n.selectOne || '' );
				return;
			}
			if ( ! params || ! params.wc_ajax_url ) {
				say( i18n.error || '' );
				return;
			}

			var url = params.wc_ajax_url.toString().replace( '%%endpoint%%', 'add_to_cart' );
			var ids = chosen.map( function ( check ) {
				return check.value;
			} );
			var last = null;
			var failed = 0;

			busy = true;
			update();
			button.classList.add( 'is-loading' );
			say( '' );

			// One at a time, so WooCommerce's session and stock checks stay in order.
			ids.reduce( function ( chain, id ) {
				return chain.then( function () {
					return addOne( url, id ).then(
						function ( data ) {
							last = data;
						},
						function () {
							failed++;
						}
					);
				} );
			}, Promise.resolve() ).then( function () {
				busy = false;
				button.classList.remove( 'is-loading' );
				update();

				if ( last && window.jQuery ) {
					// Mini carts, cart counters and our shipping bar listen for this.
					window.jQuery( document.body ).trigger( 'added_to_cart', [ last.fragments, last.cart_hash, window.jQuery( button ) ] );
				}

				if ( failed && failed === ids.length ) {
					say( i18n.error || '' );
					return;
				}
				if ( params.cart_redirect_after_add === 'yes' && params.cart_url ) {
					window.location.href = params.cart_url;
					return;
				}
				say( failed ? i18n.partly || '' : i18n.added || '', params.cart_url );
			} );
		} );

		update();
	} );
} )( window );
