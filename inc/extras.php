<?php
/**
 * Integration with the Buddy Extras plugin.
 *
 * Buddy Extras runs the Wall and likes. Photos are run by a plugin of their
 * own, which answers to its own names (buddy_media_photos() and the others)
 * and, up to its 0.3.0, also to Buddy Extras' names; or by Buddy Extras up to
 * 1.6.0, under its names. The theme has
 * their look (CSS) and the places in its templates where they appear; it
 * calls the plugin only through the guarded helpers below and the
 * buddy_classic_activity_post_form_icons action, so it runs the same with the
 * plugin missing.
 *
 * The homepage slideshow went the same way and came back in 1.4.0
 * (inc/slides/). A Buddy Extras that still has Slides keeps running them:
 * buddy_classic_slides_owner() says who does.
 *
 * Also shows a dismissible notice recommending the plugin.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where to download the plugin (it is distributed through GitHub releases).
 */
const BUDDY_CLASSIC_EXTRAS_URL = 'https://github.com/totallywp/buddy-extras/releases';

/**
 * Whether a Buddy Extras module is active.
 *
 * @since 1.0.0
 *
 * @param string $module wall, photos or slides.
 * @return bool False when the plugin is not active.
 */
function buddy_classic_extras_active( $module ) {
	switch ( $module ) {
		case 'wall':
			// The Wall exists once the plugin created it (on bp_include).
			return function_exists( 'buddy_extras_wall' ) && null !== buddy_extras_wall();
		case 'photos':
			return '' !== buddy_classic_extras_photos_names();
		case 'slides':
			return 'plugin' === buddy_classic_slides_owner() && function_exists( 'buddy_extras_is_module_active' ) && buddy_extras_is_module_active( 'slides' );
		default:
			return function_exists( 'buddy_extras_is_module_active' ) && buddy_extras_is_module_active( $module );
	}
}

/**
 * Who runs Slides, the homepage slideshow, on this site.
 *
 * - 'plugin': a Buddy Extras that has Slides (and the older Buddy Classic
 *   Extras). It keeps its post type, its switch and its slideshow, and the
 *   theme does nothing of its own, also while the plugin's switch is off.
 * - 'theme': nobody else has them, so the theme runs them.
 * - 'none': it cannot be told in this request, so the theme does nothing.
 *   Buddy Extras is active on the site but was not loaded (WP-CLI's
 *   --skip-plugins, or WordPress's recovery mode): whether that copy has
 *   Slides is only known when it runs.
 *
 * This is the only place that asks. It asks what the plugin can do, never for
 * its version. The functions asked for are the plugin's own set-up functions,
 * which nothing else declares (buddy_classic_slides_declare_old_names() and
 * other plugins may declare others of its names).
 *
 * Not remembered: the request that activates the plugin loads it after the
 * theme, and from then on the answer is 'plugin'.
 *
 * @since 1.4.0
 *
 * @return string 'plugin', 'theme' or 'none'.
 */
function buddy_classic_slides_owner() {
	if ( function_exists( 'buddy_extras_slides_init' ) || function_exists( 'bc_extras_slides_init' ) ) {
		return 'plugin';
	}

	// Loaded, and without Slides.
	if ( defined( 'BUDDY_EXTRAS_VERSION' ) ) {
		return 'theme';
	}

	return buddy_classic_extras_switched_on() ? 'none' : 'theme';
}

/**
 * Whether the site has Buddy Extras (or Buddy Classic Extras) among its active
 * plugins, whether or not it was loaded in this request.
 *
 * Reads the stored list: what skips plugins for one request does so by
 * filtering the option. Told by the name of the plugin's main file, so a
 * renamed folder still counts; an entry whose file is gone does not.
 *
 * @since 1.4.0
 *
 * @return bool
 */
function buddy_classic_extras_switched_on() {
	$options = wp_load_alloptions();
	$active  = isset( $options['active_plugins'] ) ? maybe_unserialize( $options['active_plugins'] ) : array();
	$active  = is_array( $active ) ? array_values( $active ) : array();

	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}

	foreach ( $active as $file ) {
		if ( is_string( $file ) && in_array( basename( $file ), array( 'buddy-extras.php', 'buddy-classic-extras.php' ), true ) && file_exists( WP_PLUGIN_DIR . '/' . $file ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Whose names answer for Photos while they are on: the photos plugin's own
 * (buddy_media_photos() and the others, which its 0.3.0 has), or else Buddy
 * Extras' (buddy_extras_photos() and the others: Buddy Extras up to 1.6.0,
 * which ran Photos itself, and the aliases that the photos plugin up to 0.3.0
 * and Buddy Extras 1.6.0 to 3.0.0 declare for it). The photos plugin's 0.4.0
 * has only its own names.
 *
 * @since 1.4.2
 *
 * @return string 'buddy_media', 'buddy_extras', or '' while photos are off.
 */
function buddy_classic_extras_photos_names() {
	if ( function_exists( 'buddy_media_photos' ) && null !== buddy_media_photos() ) {
		return 'buddy_media';
	}

	if ( function_exists( 'buddy_extras_photos' ) && null !== buddy_extras_photos() ) {
		return 'buddy_extras';
	}

	return '';
}

/**
 * The Photos component of the plugin that runs Photos, or null while photos
 * are off.
 *
 * @since 1.4.2
 *
 * @return object|null
 */
function buddy_classic_extras_photos_component() {
	switch ( buddy_classic_extras_photos_names() ) {
		case 'buddy_media':
			return function_exists( 'buddy_media_photos' ) ? buddy_media_photos() : null;
		case 'buddy_extras':
			return function_exists( 'buddy_extras_photos' ) ? buddy_extras_photos() : null;
		default:
			return null;
	}
}

/**
 * The slug of the Photos tab on member profiles, or '' while photos are off
 * (or the plugin is older than Buddy Extras 1.1.0, which had no such
 * function).
 *
 * @since 1.4.2
 *
 * @return string
 */
function buddy_classic_extras_photos_slug() {
	switch ( buddy_classic_extras_photos_names() ) {
		case 'buddy_media':
			return function_exists( 'buddy_media_photos_slug' ) ? (string) buddy_media_photos_slug() : '';
		case 'buddy_extras':
			return function_exists( 'buddy_extras_photos_slug' ) ? (string) buddy_extras_photos_slug() : '';
		default:
			return '';
	}
}

/**
 * Whether the current page is the plugin's global photos page.
 *
 * @since 1.4.2
 *
 * @return bool
 */
function buddy_classic_extras_photos_is_global_page() {
	switch ( buddy_classic_extras_photos_names() ) {
		case 'buddy_media':
			return function_exists( 'buddy_media_photos_is_global_page' ) && buddy_media_photos_is_global_page();
		case 'buddy_extras':
			return function_exists( 'buddy_extras_photos_is_global_page' ) && buddy_extras_photos_is_global_page();
		default:
			return false;
	}
}

/**
 * Whether the current page is a screen of the plugin's Photos tab on a member
 * profile, or the plugin's global photos page, where the post form is shown
 * above the photos (Buddy Extras 1.1.0 or newer, or the plugin of their own; older
 * versions of Buddy Extras have neither page).
 *
 * @since 1.1.0
 * @since 1.4.2 Also through the photos plugin's own names.
 *
 * @return bool
 */
function buddy_classic_extras_is_photos_screen() {
	if ( ! buddy_classic_extras_active( 'photos' ) ) {
		return false;
	}

	if ( buddy_classic_extras_photos_is_global_page() ) {
		return true;
	}

	$slug = buddy_classic_extras_photos_slug();

	return '' !== $slug && bp_is_user() && bp_is_current_component( $slug );
}

/**
 * Tells the plugin that the theme places its markup itself (Like buttons,
 * photo uploader, slideshow) and reads the Wall's JSON like responses.
 *
 * @since 1.0.0
 */
function buddy_classic_extras_theme_support() {
	add_theme_support( 'buddy-extras' );
}
add_action( 'after_setup_theme', 'buddy_classic_extras_theme_support' );

/**
 * Loads the Buddy Classic look of Photos and the slideshow, after their own
 * styles (enqueued at priority 5): while the plugin is active, and on a page
 * with the theme's own slideshow.
 *
 * @since 1.0.0
 */
function buddy_classic_extras_styles() {
	if ( function_exists( 'buddy_extras_is_module_active' ) || buddy_classic_slides_on_this_page() ) {
		buddy_classic_extras_enqueue_style();
	}
}

/**
 * Enqueues css/extras.css, or the style's own copy.
 *
 * @since 1.4.0
 */
function buddy_classic_extras_enqueue_style() {
	wp_enqueue_style( 'buddy_classic_extras', buddy_classic_style_css_uri( 'extras.css' ), array(), BUDDY_CLASSIC_VERSION, 'all' );
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_extras_styles' );

/**
 * The installed Buddy Extras plugin file (e.g.
 * buddy-extras/buddy-extras.php), or '' if it is not installed.
 *
 * Found by text domain, so a folder renamed by a GitHub download still counts.
 * Admin only.
 *
 * @since 1.0.0
 *
 * @return string
 */
function buddy_classic_extras_plugin_file() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	foreach ( get_plugins() as $file => $data ) {
		if ( 'buddy-extras' === $data['TextDomain'] ) {
			return (string) $file;
		}
	}

	return '';
}

/**
 * A link to get the plugin going for the current user: activate it if it is
 * installed, else download it. Empty if the user may do neither.
 *
 * @since 1.0.0
 *
 * @return array{url: string, label: string, external: bool}|array{}
 */
function buddy_classic_extras_action_link() {
	$file = buddy_classic_extras_plugin_file();

	if ( '' !== $file ) {
		if ( ! current_user_can( 'activate_plugin', $file ) ) {
			return array();
		}

		return array(
			'url'      => wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ),
			'label'    => __( 'Activate Buddy Extras', 'buddy-classic' ),
			'external' => false,
		);
	}

	if ( ! current_user_can( 'install_plugins' ) ) {
		return array();
	}

	return array(
		'url'      => BUDDY_CLASSIC_EXTRAS_URL,
		'label'    => __( 'Download Buddy Extras', 'buddy-classic' ),
		'external' => true,
	);
}

/**
 * Prints the action link of buddy_classic_extras_action_link() as a button.
 *
 * @since 1.0.0
 *
 * @param string $classes Button classes.
 */
function buddy_classic_extras_print_action_link( $classes = 'button button-primary' ) {
	$link = buddy_classic_extras_action_link();

	if ( empty( $link ) ) {
		return;
	}

	printf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
		esc_attr( $classes ),
		esc_url( $link['url'] ),
		$link['external'] ? ' target="_blank" rel="noopener noreferrer"' : '',
		esc_html( $link['label'] )
	);
}

/**
 * Name of the user meta that records the dismissed notice.
 */
const BUDDY_CLASSIC_EXTRAS_NOTICE_META = 'buddy_classic_extras_notice_dismissed';

/**
 * Records the dismissal of the notice (a nonce'd link in the notice).
 *
 * @since 1.0.0
 */
function buddy_classic_extras_dismiss_notice() {
	if ( ! isset( $_GET['buddy-classic-dismiss-extras'], $_GET['_wpnonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'buddy_classic_dismiss_extras' ) ) {
		return;
	}

	update_user_meta( get_current_user_id(), BUDDY_CLASSIC_EXTRAS_NOTICE_META, 1 );

	wp_safe_redirect( remove_query_arg( array( 'buddy-classic-dismiss-extras', '_wpnonce' ) ) );
	exit;
}
add_action( 'admin_init', 'buddy_classic_extras_dismiss_notice' );

/**
 * Recommends the plugin on the Dashboard, Themes and Plugins screens, to users
 * who can install or activate it, while it is not active.
 *
 * @since 1.0.0
 */
function buddy_classic_extras_notice() {
	// The plugin needs BuddyPress; without it there is nothing to recommend.
	if ( function_exists( 'buddy_extras_is_module_active' ) || ! function_exists( 'buddypress' ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', 'plugins' ), true ) ) {
		return;
	}

	if ( get_user_meta( get_current_user_id(), BUDDY_CLASSIC_EXTRAS_NOTICE_META, true ) ) {
		return;
	}

	$link = buddy_classic_extras_action_link();
	if ( empty( $link ) ) {
		return;
	}

	$dismiss = wp_nonce_url( add_query_arg( 'buddy-classic-dismiss-extras', '1' ), 'buddy_classic_dismiss_extras' );
	?>
	<div class="notice notice-info buddy-classic-extras-notice">
		<p>
			<?php esc_html_e( 'The plugin Buddy Extras adds social features to your community, such as member Walls with likes. Buddy Classic works without it.', 'buddy-classic' ); ?>
		</p>
		<p>
			<?php buddy_classic_extras_print_action_link(); ?>
			<a class="button button-link" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'buddy-classic' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'buddy_classic_extras_notice' );
