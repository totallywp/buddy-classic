/**
 * Customizer controls: shows a control as soon as the setting it depends on
 * allows it.
 *
 * The PHP active callbacks decide which controls show when the preview
 * loads. A setting that previews live (postMessage) doesn't reload the
 * preview, so a control that depends on it is shown or hidden here.
 *
 * @since 1.2.0
 */

( function ( api ) {
	'use strict';

	// A ticked checkbox, as buddy_classic_sanitize_checkbox() reads it.
	var ticked = function ( value ) {
		return !! value && 'false' !== value;
	};

	// Control id => [ setting it depends on, test of that setting's value ].
	// Keep in step with the active callbacks in customizer-loader.php.
	var dependencies = {
		// The corners only apply to a bar as wide as the page.
		buddy_classic_nav_radius: [ 'buddy_classic_nav_width', function ( value ) {
			return 'boxed' === value;
		} ],
		// Logo section.
		buddy_classic_logo_phone_image: [ 'buddy_classic_logo_phone', ticked ],
		// Header section: the banner's and the sign-up button's own fields.
		buddy_classic_header_banner_image: [ 'buddy_classic_header_banner', ticked ],
		buddy_classic_header_banner_link: [ 'buddy_classic_header_banner', ticked ],
		buddy_classic_header_banner_alt: [ 'buddy_classic_header_banner', ticked ],
		buddy_classic_header_cta_text: [ 'buddy_classic_header_cta', ticked ],
		buddy_classic_header_cta_link: [ 'buddy_classic_header_cta', ticked ],
	};

	api.bind( 'ready', function () {
		Object.keys( dependencies ).forEach( function ( id ) {
			var parent = dependencies[ id ][ 0 ],
				test = dependencies[ id ][ 1 ];

			api( parent, function ( setting ) {
				api.control( id, function ( control ) {
					setting.bind( function ( value ) {
						control.active.set( test( value ) );
					} );
				} );
			} );
		} );
	} );
}( wp.customize ) );
