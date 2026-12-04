<?php
/**
 * buddy_classic_slides is a custom post type for a responsive slideshow
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since 3.1
 * @credits  Full Width Slider 2.0 by Eighty Clouds
 */

// Registers the new "buddy_classic_slides" custom post type

function buddy_classic_slides_posttype() {
	register_post_type(
		'buddy_classic_slides',
		array(
			'labels'               => array(
				'name'               => __( 'Slides', 'buddy-classic' ),
				'singular_name'      => __( 'Slide', 'buddy-classic' ),
				'add_new'            => __( 'Add New', 'buddy-classic' ),
				'add_new_item'       => __( 'Add New Slide', 'buddy-classic' ),
				'edit_item'          => __( 'Edit Slide', 'buddy-classic' ),
				'new_item'           => __( 'Add New Slide', 'buddy-classic' ),
				'view_item'          => __( 'View Slide', 'buddy-classic' ),
				'search_items'       => __( 'Search Slides', 'buddy-classic' ),
				'not_found'          => __( 'No Slides found', 'buddy-classic' ),
				'not_found_in_trash' => __( 'No Slides found in trash', 'buddy-classic' ),
			),
			'public'               => false,
			'publicly_queryable'   => false,
			'show_ui'              => true,
			'supports'             => array( 'title', 'thumbnail', 'revisions' ),
			'capability_type'      => 'post',
			'rewrite'              => array( 'slug' => 'bb-slides' ), // Permalinks format
			'menu_position'        => 7,
			'register_meta_box_cb' => 'buddy_classic_add_slides_metaboxes',
			'has_archive'          => false,
		)
	);
}
add_action( 'init', 'buddy_classic_slides_posttype' );


// Add the Slides Meta Boxes
function buddy_classic_add_slides_metaboxes() {
	add_meta_box( 'buddy_classic_slides_subtitle', 'Secondary Text', 'buddy_classic_slides_subtitle', 'buddy_classic_slides', 'normal', 'high' );
	add_meta_box( 'buddy_classic_slides_learnmore', '"Learn More" button', 'buddy_classic_slides_learnmore', 'buddy_classic_slides', 'normal', 'high' );
	add_meta_box( 'buddy_classic_slides_image', 'Slide Dimensions', 'buddy_classic_slides_image', 'buddy_classic_slides', 'side', 'default' );
}


// The Secondary Text Metabox
function buddy_classic_slides_subtitle() {
	global $post;
	// Noncename needed to verify where the data originated
	wp_nonce_field( plugin_basename( __FILE__ ), 'eventmeta_noncename' );
	// Get the subtitle data if its already been entered
	$subtitle = get_post_meta( $post->ID, '_subtitle', true );
	// Echo out the field
		echo '<p>What should the text below the title say?</p>';
		echo '<input type="text" name="_subtitle" value="' . esc_attr( $subtitle ) . '" class="widefat" />';
}


// The Learn More Metabox
function buddy_classic_slides_learnmore() {
	global $post;
	// Get the learn more data (the nonce field is printed by the subtitle box). if its already been entered
	$text = get_post_meta( $post->ID, '_text', true );
	$url  = get_post_meta( $post->ID, '_url', true );

	// Echo out the field
		echo '<p>What should the button say?</p>';
		echo '<input type="text" name="_text" value="' . esc_attr( $text ) . '" class="widefat" />';
		echo '<p>Enter the URL for the button.</p>';
		echo '<input type="text" name="_url" value="' . esc_url( $url ) . '" class="widefat" />';
}


// The Image Upload Instructions Metabox
function buddy_classic_slides_image() {
	// Echo out the content
		echo '<p>Make sure to upload your image into the "<strong>Featured Image</strong>" box at the correct minimum dimensions.</p>
                <ul>
                    <li class="bb-slides-width">Width: <strong>1040 px</strong></li>
                    <li class="bb-slides-height">Height: <strong>400 px</strong></li>
                </ul>';
		echo '<style type="text/css">
                    .bb-slides-width,
                    .bb-slides-height {
                        padding: 5px 0;
                        display: block;
                    }
                    .bb-slides-width:before,
                    .bb-slides-height:before {
                        font: 400 20px/1 dashicons;
                        speak: none;
                        display: inline-block;
                        padding: 0 10px 0 3px;
                        color: #888;
                        vertical-align: top;
                        -webkit-font-smoothing: antialiased;
                        -moz-osx-font-smoothing: grayscale;
                        text-decoration: none!important;
                    }
                    .bb-slides-width:before {
                        content: "\f128";
                    }
                    .bb-slides-height:before {
                        content: "\f161";
                    }
            </style>';
		echo '<p>Larger images will crop down just fine, but smaller images will distort the slideshow.</p>';
}


// Save the Metabox Data
function buddy_classic_save_events_meta( $post_id, $post ) {
	// verify this came from the our screen and with proper authorization,
	// because save_post can be triggered at other times
	// Only slides (not their revisions), and not on autosave.
	if ( 'buddy_classic_slides' !== $post->post_type || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return $post->ID;
	}
	if ( ! isset( $_POST['eventmeta_noncename'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eventmeta_noncename'] ) ), plugin_basename( __FILE__ ) ) ) {
		return $post->ID;
	}
	// Is the user allowed to edit the post or page?
	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return $post->ID;
	}
	// OK, we're authenticated: we need to find and save the data
	// We'll put it into an array to make it easier to loop though.
	$slides_meta['_subtitle'] = isset( $_POST['_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['_subtitle'] ) ) : '';
	$slides_meta['_text']     = isset( $_POST['_text'] ) ? sanitize_text_field( wp_unslash( $_POST['_text'] ) ) : '';
	$slides_meta['_url']      = isset( $_POST['_url'] ) ? esc_url_raw( wp_unslash( $_POST['_url'] ) ) : '';
	// Add values of $slides_meta as custom fields
	foreach ( $slides_meta as $key => $value ) { // Cycle through the $slides_meta array!
		$value = implode( ',', (array) $value ); // If $value is an array, make it a CSV (unlikely)
		if ( get_post_meta( $post->ID, $key, false ) ) { // If the custom field already has a value
			update_post_meta( $post->ID, $key, $value );
		} else { // If the custom field doesn't have a value
			add_post_meta( $post->ID, $key, $value );
		}
		if ( ! $value ) {
			delete_post_meta( $post->ID, $key ); // Delete if blank
		}
	}
}
add_action( 'save_post', 'buddy_classic_save_events_meta', 1, 2 ); // save the custom fields


// Add thumbnail size just for this custom post type
add_image_size( 'buddy_classic_slides', 1040, 400, true );


// Hides the 'view' button in the post update message
// CSS hack to fix this bug: http://core.trac.wordpress.org/ticket/17609
function buddy_classic_hide_view_button() {

	$current_screen = get_current_screen();
	if ( 'buddy_classic_slides' === $current_screen->post_type ) {
		echo '<style type="text/css">div.updated a{display:none;}</style>';
	}
	return;
}
add_action( 'admin_head', 'buddy_classic_hide_view_button' );


// Sets "photos" dashicon for this custom post type
function buddy_classic_slides_dashicon() {
	echo '<style type="text/css">
                #adminmenu #menu-posts-buddy_classic_slides div.wp-menu-image:before {
                    content: "\f161";
                }
            </style>';
}
add_action( 'admin_head', 'buddy_classic_slides_dashicon' );


/**
 * Enqueues the styles and script of the image slider on the front end.
 */
function buddy_classic_slides_assets() {
	wp_enqueue_style( 'buddy_classic_slides_main', get_template_directory_uri() . '/inc/slides/css/slides.css', array(), BUDDY_CLASSIC_VERSION, 'all' );
	wp_enqueue_script( 'buddy_classic_slides_fwslider', get_template_directory_uri() . '/inc/slides/js/slider.js', array( 'jquery' ), BUDDY_CLASSIC_VERSION, true );
}
// Before the theme's own styles (priority 10), so the stylesheet order stays the same.
add_action( 'wp_enqueue_scripts', 'buddy_classic_slides_assets', 5 );
