/**
 * Buddy Classic homepage slider.
 *
 * Fades between the .slide elements inside #fwslider, with previous/next
 * arrows (shown on hover), one timer bar per slide and autoplay, and fades in
 * the visible slide's title, text and button. Written for Buddy Classic to
 * replace the bundled third-party slider script; it keeps the same markup, CSS
 * classes and the global `fwslider` constructor, so templates and child themes
 * that call `new fwslider().init( { duration, pause } )` keep working.
 *
 * @package Buddy_Classic
 * @license GPL-2.0-or-later
 */
( function ( $, window ) {
	'use strict';

	function Slider() {
		this.options = { duration: 750, pause: 6000 };
		this.current = 0;
		this.timer = null;
		this.busy = false;
	}

	Slider.prototype.init = function ( params ) {
		var self = this;
		var opts = params || {};

		if ( opts.duration ) {
			this.options.duration = parseInt( opts.duration, 10 ) || this.options.duration;
		}
		if ( opts.pause ) {
			this.options.pause = parseInt( opts.pause, 10 ) || this.options.pause;
		}

		this.$root = $( '#fwslider' );
		this.$slides = this.$root.find( '.slide' );

		if ( ! this.$slides.length ) {
			return this;
		}

		// One timer bar per slide; clicking it jumps to that slide.
		var $timers = this.$root.find( '.timers' ).empty();
		this.$slides.each( function ( index ) {
			$( '<div class="timer"><div class="progress"></div></div>' )
				.on( 'click', function () {
					self.show( index );
				} )
				.appendTo( $timers );
		} );
		this.$progress = $timers.find( '.progress' );

		this.$slides.hide().eq( 0 ).show().css( 'z-index', 1 );
		this.fitHeight();
		this.showText( 0 );

		$( window ).on( 'resize', function () {
			self.fitHeight();
		} );
		// Images may still be loading; size again once they are in.
		this.$slides.find( 'img' ).on( 'load', function () {
			self.fitHeight();
		} );

		// Arrows sit off the edge and slide in while the pointer is over the slider.
		var $prev = this.$root.find( '.slidePrev' );
		var $next = this.$root.find( '.slideNext' );
		this.$root.on( 'mouseenter', function () {
			$prev.stop().animate( { left: 0 }, 200 );
			$next.stop().animate( { right: 0 }, 200 );
		} ).on( 'mouseleave', function () {
			$prev.stop().animate( { left: -$prev.outerWidth() }, 200 );
			$next.stop().animate( { right: -$next.outerWidth() }, 200 );
		} );
		$prev.on( 'click', function () {
			self.show( self.current - 1 );
		} );
		$next.on( 'click', function () {
			self.show( self.current + 1 );
		} );

		if ( this.$slides.length < 2 ) {
			$prev.hide();
			$next.hide();
			this.$root.find( '.timers' ).hide();
			return this;
		}

		this.startTimer();
		return this;
	};

	// Sets the slider height to the visible slide and centres the arrows.
	Slider.prototype.fitHeight = function () {
		var height = this.$slides.eq( this.current ).outerHeight();
		if ( height ) {
			this.$root.css( 'height', height );
		}
		this.$root.find( '.slidePrev, .slideNext' ).each( function () {
			$( this ).css( 'top', ( height - $( this ).outerHeight() ) / 2 );
		} );
	};

	// Fills the active slide's timer bar, then moves on.
	Slider.prototype.startTimer = function () {
		var self = this;

		window.clearTimeout( this.timer );
		this.$progress.stop( true ).css( 'width', 0 );
		this.$progress.eq( this.current ).animate( { width: '100%' }, this.options.pause, 'linear' );

		this.timer = window.setTimeout( function () {
			self.show( self.current + 1 );
		}, this.options.pause );
	};

	Slider.prototype.show = function ( index ) {
		var self = this;
		var count = this.$slides.length;
		var next = ( ( index % count ) + count ) % count;

		if ( this.busy || next === this.current ) {
			return;
		}
		this.busy = true;

		var $from = this.$slides.eq( this.current );
		var $to = this.$slides.eq( next );

		$to.css( 'z-index', 2 ).hide().fadeIn( this.options.duration, function () {
			$from.hide().css( 'z-index', 0 );
			$to.css( 'z-index', 1 );
			self.busy = false;
		} );

		this.current = next;
		this.fitHeight();
		this.showText( next );
		this.startTimer();
	};

	// The title, text and button start transparent (CSS); fade in the visible slide's.
	Slider.prototype.showText = function ( index ) {
		var $text = this.$slides.find( '.title, .description, .readmore' );

		$text.stop( true ).css( 'opacity', 0 );
		this.$slides.eq( index ).find( '.title, .description, .readmore' ).animate( { opacity: 1 }, this.options.duration );
	};

	// Kept under the old global name for templates and child themes.
	window.fwslider = Slider;
}( jQuery, window ) );
