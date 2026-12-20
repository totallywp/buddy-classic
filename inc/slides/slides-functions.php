<?php
/**
 * Slides: a homepage slideshow made of "Slide" posts.
 *
 * Each slide has a title, a featured image (1040x400), secondary text and an
 * optional button. content-slides.php shows the slideshow on the front page,
 * and the [buddy_classic_slides] shortcode on any other page.
 *
 * From BuddyBoss 3.x. Slides were in the Buddy Extras plugin from 1.0.0 until
 * 1.4.0. A copy of the plugin that still has them keeps running them, and then
 * nothing here does anything but pass the front page's call on
 * (buddy_classic_slides_owner() in inc/extras.php).
 *
 * The stored names (the post type, the meta keys, the image size) are the
 * same in both, so the slides of a site are the same slides whoever runs them.
 * The theme never deletes a slide.
 *
 * @package Buddy_Classic
 * @since 1.4.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post type of the slides. A stored name: never change it. BuddyBoss 3.x used
 * buddyboss_slides; the migration renames those.
 */
const BUDDY_CLASSIC_SLIDES_POST_TYPE = 'buddy_classic_slides';

/**
 * Image size of a slide. Stored by name in attachment metadata: never change it.
 */
const BUDDY_CLASSIC_SLIDES_IMAGE_SIZE = 'buddy_classic_slides';

/**
 * What the theme's own switch says: the setting, or, while it was never set,
 * what Buddy Extras' switch said on this site, or on.
 *
 * An option, not a theme mod: the slides are the site's, and theme mods belong
 * to one stylesheet. A site that switched the slideshow off would get it back
 * with a child theme, or with the parent theme after one.
 *
 * @since 1.4.0
 *
 * @return bool
 */
function buddy_classic_slides_enabled() {
	return buddy_classic_sanitize_checkbox( get_option( 'buddy_classic_slides', buddy_classic_slides_default() ) );
}

/**
 * The switch while the theme's setting was never set: what the site chose in
 * Buddy Extras, or on. Read only; the migration copies it to the setting.
 *
 * @since 1.4.0
 *
 * @return bool
 */
function buddy_classic_slides_default() {
	$plugin = get_option( 'bc_extras_settings' );

	return is_array( $plugin ) && isset( $plugin['slides'] ) ? (bool) $plugin['slides'] : true;
}

/**
 * The switch as it is stored: '1' or ''. Not a boolean: WordPress does not
 * store false in an option that does not exist yet.
 *
 * @since 1.4.0
 *
 * @param mixed $input Value.
 * @return string
 */
function buddy_classic_slides_sanitize_switch( $input ) {
	return buddy_classic_sanitize_checkbox( $input ) ? '1' : '';
}

/**
 * Whether the slideshow is on, whoever runs it.
 *
 * @since 1.4.0
 *
 * @return bool
 */
function buddy_classic_slides_active() {
	switch ( buddy_classic_slides_owner() ) {
		case 'plugin':
			return buddy_classic_extras_active( 'slides' );
		case 'theme':
			return buddy_classic_slides_enabled();
		default:
			return false;
	}
}

/**
 * Registers the post type, image size, meta boxes, shortcodes and assets while
 * the theme runs Slides and they are on.
 *
 * In the Customizer's preview also while they are off: the setting being
 * previewed is only known later, and buddy_classic_slides() asks it.
 *
 * @since 1.4.0
 */
function buddy_classic_slides_init() {
	if ( 'theme' !== buddy_classic_slides_owner() || ( ! buddy_classic_slides_enabled() && ! is_customize_preview() ) ) {
		return;
	}

	register_post_type(
		BUDDY_CLASSIC_SLIDES_POST_TYPE,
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
			'rewrite'              => array( 'slug' => 'bb-slides' ),
			'menu_position'        => 7,
			'menu_icon'            => 'dashicons-format-gallery',
			'register_meta_box_cb' => 'buddy_classic_slides_add_meta_boxes',
			'has_archive'          => false,
		)
	);

	add_image_size( BUDDY_CLASSIC_SLIDES_IMAGE_SIZE, 1040, 400, true );

	add_action( 'save_post_' . BUDDY_CLASSIC_SLIDES_POST_TYPE, 'buddy_classic_slides_save_meta', 10, 2 );
	add_filter( 'post_updated_messages', 'buddy_classic_slides_updated_messages' );
	add_action( 'wp_enqueue_scripts', 'buddy_classic_slides_register_assets', 5 );

	foreach ( buddy_classic_slides_shortcodes() as $shortcode ) {
		add_shortcode( $shortcode, 'buddy_classic_slides_shortcode' );
	}
}
add_action( 'init', 'buddy_classic_slides_init' );

/**
 * The shortcodes of the slideshow: the one to use, and those of Buddy Extras
 * and Buddy Classic Extras, which pages made with them still hold.
 *
 * @since 1.4.0
 *
 * @return string[]
 */
function buddy_classic_slides_shortcodes() {
	return array( 'buddy_classic_slides', 'buddy_extras_slides', 'bc_extras_slides' );
}

/**
 * Adds the slide meta boxes.
 *
 * @since 1.4.0
 */
function buddy_classic_slides_add_meta_boxes() {
	add_meta_box( 'buddy_classic_slides_subtitle', __( 'Secondary Text', 'buddy-classic' ), 'buddy_classic_slides_subtitle_box', BUDDY_CLASSIC_SLIDES_POST_TYPE, 'normal', 'high' );
	add_meta_box( 'buddy_classic_slides_learnmore', __( '"Learn More" button', 'buddy-classic' ), 'buddy_classic_slides_learnmore_box', BUDDY_CLASSIC_SLIDES_POST_TYPE, 'normal', 'high' );
	add_meta_box( 'buddy_classic_slides_image', __( 'Slide Dimensions', 'buddy-classic' ), 'buddy_classic_slides_image_box', BUDDY_CLASSIC_SLIDES_POST_TYPE, 'side', 'default' );
}

/**
 * The secondary text meta box (also prints the nonce for both boxes).
 *
 * @since 1.4.0
 *
 * @param WP_Post $post Slide.
 */
function buddy_classic_slides_subtitle_box( $post ) {
	wp_nonce_field( 'buddy_classic_save_slide', 'buddy_classic_slide_nonce' );
	?>
	<p><label for="buddy-classic-slide-subtitle"><?php esc_html_e( 'What should the text below the title say?', 'buddy-classic' ); ?></label></p>
	<input type="text" id="buddy-classic-slide-subtitle" name="_subtitle" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_subtitle', true ) ); ?>" class="widefat" />
	<?php
}

/**
 * The "Learn More" button meta box.
 *
 * @since 1.4.0
 *
 * @param WP_Post $post Slide.
 */
function buddy_classic_slides_learnmore_box( $post ) {
	?>
	<p><label for="buddy-classic-slide-text"><?php esc_html_e( 'What should the button say?', 'buddy-classic' ); ?></label></p>
	<input type="text" id="buddy-classic-slide-text" name="_text" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_text', true ) ); ?>" class="widefat" />
	<p><label for="buddy-classic-slide-url"><?php esc_html_e( 'Enter the URL for the button.', 'buddy-classic' ); ?></label></p>
	<input type="url" id="buddy-classic-slide-url" name="_url" value="<?php echo esc_url( (string) get_post_meta( $post->ID, '_url', true ) ); ?>" class="widefat" />
	<?php
}

/**
 * The image size help meta box.
 *
 * @since 1.4.0
 */
function buddy_classic_slides_image_box() {
	?>
	<p><?php esc_html_e( 'Upload the image as the Featured Image, at least this size:', 'buddy-classic' ); ?></p>
	<ul>
		<li>
			<?php
			/* translators: %d: width in pixels. */
			echo esc_html( sprintf( __( 'Width: %d px', 'buddy-classic' ), 1040 ) );
			?>
		</li>
		<li>
			<?php
			/* translators: %d: height in pixels. */
			echo esc_html( sprintf( __( 'Height: %d px', 'buddy-classic' ), 400 ) );
			?>
		</li>
	</ul>
	<p><?php esc_html_e( 'Larger images are cropped to fit; smaller ones are stretched.', 'buddy-classic' ); ?></p>
	<?php
}

/**
 * Saves the slide meta boxes.
 *
 * @since 1.4.0
 *
 * @param int     $post_id Post id.
 * @param WP_Post $post    Post.
 */
function buddy_classic_slides_save_meta( $post_id, $post ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! isset( $_POST['buddy_classic_slide_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['buddy_classic_slide_nonce'] ) ), 'buddy_classic_save_slide' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}

	$meta = array(
		'_subtitle' => isset( $_POST['_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['_subtitle'] ) ) : '',
		'_text'     => isset( $_POST['_text'] ) ? sanitize_text_field( wp_unslash( $_POST['_text'] ) ) : '',
		'_url'      => isset( $_POST['_url'] ) ? esc_url_raw( wp_unslash( $_POST['_url'] ) ) : '',
	);

	foreach ( $meta as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post->ID, $key );
		} else {
			update_post_meta( $post->ID, $key, $value );
		}
	}
}

/**
 * Update messages without a "View" link: slides have no page of their own.
 *
 * @since 1.4.0
 *
 * @param array<string, array<int, string|false>> $messages Messages per post type.
 * @return array<string, array<int, string|false>>
 */
function buddy_classic_slides_updated_messages( $messages ) {
	$messages[ BUDDY_CLASSIC_SLIDES_POST_TYPE ] = array(
		0  => '',
		1  => __( 'Slide updated.', 'buddy-classic' ),
		4  => __( 'Slide updated.', 'buddy-classic' ),
		6  => __( 'Slide published.', 'buddy-classic' ),
		7  => __( 'Slide saved.', 'buddy-classic' ),
		8  => __( 'Slide submitted.', 'buddy-classic' ),
		10 => __( 'Slide draft updated.', 'buddy-classic' ),
	);

	return $messages;
}

/**
 * Registers the slideshow's style and script, and enqueues them where the
 * page shows it.
 *
 * @since 1.4.0
 */
function buddy_classic_slides_register_assets() {
	wp_register_style( 'buddy_classic_slides', get_template_directory_uri() . '/css/slides.css', array(), BUDDY_CLASSIC_VERSION );
	wp_register_script( 'buddy_classic_slider', get_template_directory_uri() . '/js/slider.js', array( 'jquery' ), BUDDY_CLASSIC_VERSION, true );
	wp_add_inline_script(
		'buddy_classic_slider',
		'jQuery( window ).on( "load", function () { new fwslider().init( ' . wp_json_encode( buddy_classic_slides_options() ) . ' ); } );'
	);

	if ( buddy_classic_slides_on_this_page() ) {
		wp_enqueue_style( 'buddy_classic_slides' );
		wp_enqueue_script( 'buddy_classic_slider' );
	}
}

/**
 * Whether the page being loaded will show the theme's own slideshow, as far as
 * it can be told before it is printed: the front page, a page with the Front
 * Page Template, or one with the shortcode in its content. There its styles
 * go in the head. A slideshow printed anywhere else brings them itself
 * (buddy_classic_slides()), and any other page loads none of them.
 *
 * @since 1.4.0
 *
 * @return bool
 */
function buddy_classic_slides_on_this_page() {
	if ( 'theme' !== buddy_classic_slides_owner() || ! buddy_classic_slides_enabled() || ! post_type_exists( BUDDY_CLASSIC_SLIDES_POST_TYPE ) ) {
		return false;
	}

	// A BuddyPress or bbPress page as the front page has its own template.
	$plugin_page = ( function_exists( 'is_buddypress' ) && is_buddypress() ) || ( function_exists( 'is_bbpress' ) && is_bbpress() );
	$shown       = ! $plugin_page && ( is_front_page() || is_page_template( 'front-page.php' ) );

	if ( ! $shown && is_singular() ) {
		$content = (string) get_post_field( 'post_content', get_queried_object_id() );
		foreach ( buddy_classic_slides_shortcodes() as $shortcode ) {
			$shown = $shown || has_shortcode( $content, $shortcode );
		}
	}

	return $shown && buddy_classic_slides_query()->have_posts();
}

/**
 * Timing of the slideshow.
 *
 * @since 1.4.0
 *
 * @return array{duration: int, pause: int} Fade time and pause between slides, in milliseconds.
 */
function buddy_classic_slides_options() {
	/**
	 * Filters the slideshow timing.
	 *
	 * @since 1.4.0
	 *
	 * @param array<string, int> $options Fade time ('duration') and pause between slides ('pause'), in milliseconds.
	 */
	$options = (array) apply_filters(
		'buddy_classic_slides_options',
		array(
			'duration' => 1000,
			'pause'    => 6000,
		)
	);

	// The filter's name in Buddy Extras.
	$options = (array) apply_filters_deprecated( 'buddy_extras_slides_options', array( $options ), '1.4.0', 'buddy_classic_slides_options' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept for child themes.

	return array(
		'duration' => isset( $options['duration'] ) ? absint( $options['duration'] ) : 1000,
		'pause'    => isset( $options['pause'] ) ? absint( $options['pause'] ) : 6000,
	);
}

/**
 * The published slides, newest first (at most 50).
 *
 * @since 1.4.0
 *
 * @return WP_Query
 */
function buddy_classic_slides_query() {
	return new WP_Query(
		array(
			'post_type'      => BUDDY_CLASSIC_SLIDES_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'no_found_rows'  => true,
		)
	);
}

/**
 * Prints the slideshow, if Slides is on and there are slides.
 *
 * While Buddy Extras runs Slides it prints its own. The theme's markup comes
 * from template-parts/slides.php, which a child theme can override; one made
 * for the plugin (buddy-extras/slides.php) keeps working.
 *
 * A page shows one slideshow: its markup has the fixed id #fwslider, which
 * the script and the styles use, so a second copy (a second shortcode, or the
 * shortcode on the front page) would never start. The first one on a page is
 * printed; a repeat prints only an HTML comment.
 *
 * @since 1.4.0
 */
function buddy_classic_slides() {
	static $printed = false;

	$owner = buddy_classic_slides_owner();

	if ( 'plugin' === $owner && function_exists( 'buddy_extras_slides' ) ) {
		buddy_extras_slides();
		return;
	}

	if ( 'theme' !== $owner || ! buddy_classic_slides_enabled() || ! post_type_exists( BUDDY_CLASSIC_SLIDES_POST_TYPE ) ) {
		return;
	}

	if ( $printed ) {
		echo "\n<!-- " . esc_html__( 'Buddy Classic: the slideshow is already on this page, and a page can show it only once.', 'buddy-classic' ) . " -->\n";
		return;
	}

	$buddy_classic_slides_query = buddy_classic_slides_query();

	if ( ! $buddy_classic_slides_query->have_posts() ) {
		return;
	}

	$printed = true;

	wp_enqueue_style( 'buddy_classic_slides' );
	buddy_classic_extras_enqueue_style();
	wp_enqueue_script( 'buddy_classic_slider' );

	// The name a child theme's copy of the plugin's template uses.
	$buddy_extras_slides_query = $buddy_classic_slides_query;

	include locate_template( array( 'buddy-extras/slides.php', 'template-parts/slides.php' ) );

	wp_reset_postdata();
}

/**
 * The [buddy_classic_slides] shortcode.
 *
 * @since 1.4.0
 *
 * @return string
 */
function buddy_classic_slides_shortcode() {
	ob_start();
	buddy_classic_slides();

	return (string) ob_get_clean();
}
