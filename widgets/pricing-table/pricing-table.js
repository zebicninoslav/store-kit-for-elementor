/**
 * Pricing Table: monthly / yearly switch.
 */
( function ( window ) {
	'use strict';

	if ( ! window.StoreKit ) {
		return;
	}

	window.StoreKit.ready( 'pricing-table', function ( root ) {
		var toggle = root.querySelector( '.sk-pricing__toggle' );
		if ( ! toggle ) {
			return;
		}

		function set( billing ) {
			root.setAttribute( 'data-billing', billing );
			toggle.setAttribute( 'aria-checked', billing === 'yearly' ? 'true' : 'false' );
		}

		toggle.addEventListener( 'click', function () {
			set( root.getAttribute( 'data-billing' ) === 'yearly' ? 'monthly' : 'yearly' );
		} );

		// The words next to the switch work as shortcuts too.
		Array.prototype.forEach.call( root.querySelectorAll( '.sk-pricing__option' ), function ( option ) {
			option.addEventListener( 'click', function () {
				set( option.getAttribute( 'data-for' ) );
			} );
		} );
	} );
} )( window );
