/**
 * Store Kit shared helpers.
 *
 * StoreKit.ready( 'product-grid', init ) runs init( element ) once for every
 * widget of that type: on normal page load, and again in the Elementor editor
 * each time the widget is re-rendered.
 */
( function ( window, document ) {
	'use strict';

	var config = window.storeKitConfig || { restUrl: '', nonce: '', i18n: {} };

	function boot( name, init, scope ) {
		var root = scope && scope.querySelectorAll ? scope : document;
		var nodes = root.querySelectorAll( '[data-store-kit="' + name + '"]' );
		if ( root !== document && root.matches && root.matches( '[data-store-kit="' + name + '"]' ) ) {
			nodes = [ root ].concat( Array.prototype.slice.call( nodes ) );
		}
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( el.storeKitReady ) {
				return;
			}
			el.storeKitReady = true;
			try {
				init( el );
			} catch ( e ) {
				if ( window.console ) {
					window.console.error( '[Store Kit]', e );
				}
			}
		} );
	}

	function ready( name, init ) {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', function () {
				boot( name, init );
			} );
		} else {
			boot( name, init );
		}

		// Elementor editor and lazy-rendered widgets.
		function hookElementor() {
			if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
				window.elementorFrontend.hooks.addAction(
					'frontend/element_ready/store-kit-' + name + '.default',
					function ( $scope ) {
						boot( name, init, $scope && $scope[ 0 ] ? $scope[ 0 ] : null );
					}
				);
				return true;
			}
			return false;
		}
		if ( ! hookElementor() ) {
			window.addEventListener( 'elementor/frontend/init', hookElementor );
		}
	}

	/**
	 * Small fetch wrapper for the plugin's REST routes.
	 *
	 * @param {string} route  Route under store-kit/v1/, e.g. "products".
	 * @param {Object} params Query (GET) or body (POST) values.
	 * @param {Object} options { method, signal }.
	 * @return {Promise<Object>} Parsed JSON; rejects on HTTP errors.
	 */
	function request( route, params, options ) {
		options = options || {};
		var method = options.method || 'GET';
		var url = config.restUrl + route;
		var init = {
			method: method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': config.nonce },
			signal: options.signal,
		};
		if ( method === 'GET' ) {
			var query = new URLSearchParams();
			Object.keys( params || {} ).forEach( function ( key ) {
				var value = params[ key ];
				if ( Array.isArray( value ) ) {
					value.forEach( function ( v ) {
						query.append( key + '[]', v );
					} );
				} else if ( value !== '' && value !== null && value !== undefined ) {
					query.append( key, value );
				}
			} );
			url += ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + query.toString();
		} else {
			init.headers[ 'Content-Type' ] = 'application/json';
			init.body = JSON.stringify( params || {} );
		}
		return window.fetch( url, init ).then( function ( response ) {
			return response.json().then( function ( data ) {
				if ( ! response.ok ) {
					var error = new Error( ( data && data.message ) || config.i18n.error );
					error.data = data;
					throw error;
				}
				return data;
			} );
		} );
	}

	/**
	 * Formats a number the way the store formats prices.
	 *
	 * @param {number} amount Amount in the store currency.
	 * @return {string} e.g. "€24.00" or "1.200,00 RSD".
	 */
	function formatPrice( amount ) {
		var c = config.currency || { symbol: '', position: 'left', decimals: 2, decimal: '.', thousand: ',' };
		var fixed = Math.abs( amount ).toFixed( c.decimals );
		var parts = fixed.split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, c.thousand );
		var number = ( amount < 0 ? '-' : '' ) + parts.join( c.decimal );
		switch ( c.position ) {
			case 'right':
				return number + c.symbol;
			case 'left_space':
				return c.symbol + '\u00a0' + number;
			case 'right_space':
				return number + '\u00a0' + c.symbol;
			default:
				return c.symbol + number;
		}
	}

	window.StoreKit = {
		config: config,
		ready: ready,
		request: request,
		formatPrice: formatPrice,
	};
} )( window, document );
