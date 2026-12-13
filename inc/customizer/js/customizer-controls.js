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

	// Control id => [ setting it depends on, test of that setting's value ].
	var dependencies = {
		// The corners only apply to a bar as wide as the page.
		buddy_classic_nav_radius: [ 'buddy_classic_nav_width', function ( value ) {
			return 'boxed' === value;
		} ],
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
