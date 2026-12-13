/**
 * Customizer live preview for the colour, font and corner settings.
 *
 * The theme prints one stylesheet from these settings (inc/customizer/css.php).
 * PHP passes the same rule table here (buddyClassicCustomizer), so while a
 * setting changes this script rebuilds that stylesheet exactly as PHP would,
 * for the selected style. The logo, footer text and social links preview
 * through selective refresh (PHP partials); the other settings reload.
 *
 * @since 1.0.0
 */

( function ( $, api, data ) {
	'use strict';

	if ( ! data ) {
		return;
	}

	var hex = /^#([0-9a-f]{3}){1,2}$/i;

	/**
	 * The CSS value of a setting, or '' when it has none.
	 *
	 * @param {string} id Setting id.
	 * @return {string}
	 */
	function cssValue( id ) {
		var setting = api( id ),
			value = setting ? String( setting.get() || '' ) : '';

		if ( 'font' === data.settings[ id ].type ) {
			return data.fonts[ value ] || data.defaultFont || '';
		}

		// The navigation bar's corners: whole pixels, as buddy_classic_sanitize_nav_radius().
		if ( 'radius' === data.settings[ id ].type ) {
			value = value.toLowerCase().replace( /px$/, '' );
			if ( 'square' === value ) {
				return '0px';
			}
			return /^\d+$/.test( value ) ? Math.min( 30, parseInt( value, 10 ) ) + 'px' : '';
		}

		return hex.test( value ) ? value : '';
	}

	/**
	 * Builds the stylesheet like buddy_classic_customizer_css().
	 *
	 * @return {string}
	 */
	function buildCss() {
		var values = {},
			vars = [],
			groups = {},
			order = [],
			css;

		$.each( data.settings, function ( id, setting ) {
			var value = cssValue( id );

			if ( value ) {
				values[ id ] = value;
				vars.push( '\t' + setting.var + ': ' + value + ';' );
			}
		} );

		if ( ! vars.length ) {
			return '';
		}

		$.each( data.rules, function ( i, rule ) {
			if ( ! values[ rule.setting ] ) {
				return;
			}
			if ( ! groups.hasOwnProperty( rule.media ) ) {
				groups[ rule.media ] = [];
				order.push( rule.media );
			}
			groups[ rule.media ].push( rule.css );
		} );

		css = ':root {\n' + vars.join( '\n' ) + '\n}\n';
		$.each( order, function ( i, media ) {
			if ( '' === media ) {
				css += groups[ media ].join( '\n' ) + '\n';
			} else {
				css += '@media ' + media + ' {\n\t' + groups[ media ].join( '\n\t' ) + '\n}\n';
			}
		} );

		return css;
	}

	function update() {
		var style = document.getElementById( data.styleId );

		if ( ! style ) {
			style = document.createElement( 'style' );
			style.id = data.styleId;
			document.head.appendChild( style );
		}

		style.textContent = buildCss();
	}

	$.each( data.settings, function ( id ) {
		api( id, function ( setting ) {
			setting.bind( update );
		} );
	} );

	// Navigation bar width: a body class, see buddy_classic_style_body_class().
	api( 'buddy_classic_nav_width', function ( setting ) {
		setting.bind( function ( value ) {
			$( 'body' ).toggleClass( 'buddy-classic-nav-boxed', 'boxed' === value );
		} );
	} );

	/*
	 * The preview has no Toolbar. A sample one is added so the Toolbar colour
	 * can be previewed (body class wp-customizer, see buddy_classic_body_class()).
	 */
	$( function () {
		if ( $( 'body' ).hasClass( 'wp-customizer' ) && ! $( '#wpadminbar' ).length ) {
			$( 'body' ).prepend(
				'<div id="wpadminbar" class="buddy-classic-sample-toolbar" role="presentation"><div class="quicklinks" id="wp-toolbar">' +
				'<ul id="wp-admin-bar-root-default" class="ab-top-menu"><li id="wp-admin-bar-site-name" class="menupop"><a class="ab-item" href="#" style="cursor:default">Toolbar</a></li></ul>' +
				'<ul id="wp-admin-bar-top-secondary" class="ab-top-secondary ab-top-menu"><li id="wp-admin-bar-my-account" class="menupop"><a class="ab-item" href="#" style="cursor:default">My Account</a></li></ul>' +
				'</div></div>'
			);
		}
	} );
}( jQuery, wp.customize, window.buddyClassicCustomizer ) );
