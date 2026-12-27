<?php
/**
 * Integration with the CommunityKit plugin.
 *
 * CommunityKit runs the Wall and likes; Photos are run by a plugin of their
 * own (mediakit_bp_photos() and the other functions). The theme has their look
 * (CSS) and the places in its templates where they appear; it calls the
 * plugins only through the guarded helpers below and the
 * buddy_classic_activity_post_form_icons action, so it runs the same with the
 * plugins missing.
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
const BUDDY_CLASSIC_EXTRAS_URL = 'https://github.com/totallywp/communitykit-for-buddypress/releases';

/**
 * Whether a module of CommunityKit, or Photos, is active.
 *
 * @since 1.0.0
 *
 * @param string $module wall, photos, or the id of another CommunityKit module.
 * @return bool False when the plugin is not active.
 */
function buddy_classic_extras_active( $module ) {
	switch ( $module ) {
		case 'wall':
			// The Wall exists once the plugin created it (on bp_include).
			return function_exists( 'communitykit_wall' ) && null !== communitykit_wall();
		case 'photos':
			return null !== buddy_classic_extras_photos_component();
		default:
			return function_exists( 'communitykit_is_module_active' ) && communitykit_is_module_active( $module );
	}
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
	return function_exists( 'mediakit_bp_photos' ) ? mediakit_bp_photos() : null;
}

/**
 * The slug of the Photos tab on member profiles, or '' while photos are off.
 *
 * @since 1.4.2
 *
 * @return string
 */
function buddy_classic_extras_photos_slug() {
	return buddy_classic_extras_active( 'photos' ) && function_exists( 'mediakit_bp_photos_slug' ) ? (string) mediakit_bp_photos_slug() : '';
}

/**
 * Whether the current page is the plugin's global photos page.
 *
 * @since 1.4.2
 *
 * @return bool
 */
function buddy_classic_extras_photos_is_global_page() {
	return buddy_classic_extras_active( 'photos' ) && function_exists( 'mediakit_bp_photos_is_global_page' ) && mediakit_bp_photos_is_global_page();
}

/**
 * Whether the current page is a screen of the plugin's Photos tab on a member
 * profile, or the plugin's global photos page, where the post form is shown
 * above the photos.
 *
 * @since 1.1.0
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
 * photo uploader) and reads the Wall's JSON like responses.
 *
 * @since 1.0.0
 */
function buddy_classic_extras_theme_support() {
	add_theme_support( 'communitykit' );
}
add_action( 'after_setup_theme', 'buddy_classic_extras_theme_support' );

/**
 * Loads the Buddy Classic look of Photos and the slideshow, after their own
 * styles (enqueued at priority 5): while CommunityKit or Photos are active,
 * and on a page with the slideshow.
 *
 * @since 1.0.0
 */
function buddy_classic_extras_styles() {
	if ( function_exists( 'communitykit_is_module_active' ) || buddy_classic_extras_active( 'photos' ) || buddy_classic_slides_on_this_page() ) {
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
 * The installed CommunityKit plugin file (e.g.
 * communitykit-for-buddypress/communitykit-for-buddypress.php), or '' if it is not installed.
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
		if ( 'communitykit-for-buddypress' === $data['TextDomain'] ) {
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
			'label'    => __( 'Activate CommunityKit', 'buddy-classic' ),
			'external' => false,
		);
	}

	if ( ! current_user_can( 'install_plugins' ) ) {
		return array();
	}

	return array(
		'url'      => BUDDY_CLASSIC_EXTRAS_URL,
		'label'    => __( 'Download CommunityKit', 'buddy-classic' ),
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
	if ( function_exists( 'communitykit_is_module_active' ) || ! function_exists( 'buddypress' ) ) {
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
			<?php esc_html_e( 'The plugin CommunityKit adds social features to your community, such as member Walls with likes. Buddy Classic works without it.', 'buddy-classic' ); ?>
		</p>
		<p>
			<?php buddy_classic_extras_print_action_link(); ?>
			<a class="button button-link" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'buddy-classic' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'buddy_classic_extras_notice' );
