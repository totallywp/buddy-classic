<?php
/**
 * Appearance > Buddy Classic: an overview page.
 *
 * All theme settings are in the Customizer (Appearance > Customize > Buddy
 * Classic). This page links to them, to the documentation and to the Buddy
 * Classic Extras plugin, which has its own settings page. It stores nothing.
 *
 * The page uses css/admin.css (prefix buddy-classic-admin-). Buddy Classic
 * Extras' settings page uses the same layout and components, so keep the two
 * in step.
 *
 * @package Buddy_Classic
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hook suffix of the page, as add_theme_page() returns it.
 */
const BUDDY_CLASSIC_ADMIN_PAGE_HOOK = 'appearance_page_buddy_classic_settings_menu';

/**
 * The user guide on totallywp.com, where every "Documentation" link in
 * wp-admin points. Problems and releases stay on GitHub.
 */
const BUDDY_CLASSIC_DOCS_URL = 'https://totallywp.com/docs/product/buddy-classic/';

/**
 * Adds the page to the Appearance menu.
 */
function buddy_classic_admin_menu() {
	add_theme_page(
		__( 'Buddy Classic', 'buddy-classic' ),
		__( 'Buddy Classic', 'buddy-classic' ),
		'edit_theme_options',
		'buddy_classic_settings_menu',
		'buddy_classic_general_settings'
	);
}
add_action( 'admin_menu', 'buddy_classic_admin_menu' );

/**
 * Loads the page's stylesheet, on that page only.
 *
 * @since 1.0.0
 *
 * @param string $hook_suffix Current admin page.
 */
function buddy_classic_admin_enqueue( $hook_suffix ) {
	if ( BUDDY_CLASSIC_ADMIN_PAGE_HOOK !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style( 'buddy-classic-admin', get_template_directory_uri() . '/css/admin.css', array(), BUDDY_CLASSIC_VERSION );
}
add_action( 'admin_enqueue_scripts', 'buddy_classic_admin_enqueue' );

/**
 * Link to a Customizer panel or section.
 *
 * @since 1.0.0
 *
 * @param string $type 'panel' or 'section'.
 * @param string $id   Panel or section id.
 * @return string URL.
 */
function buddy_classic_customizer_link( $type, $id ) {
	return add_query_arg( array( 'autofocus[' . $type . ']' => $id ), admin_url( 'customize.php' ) );
}

/**
 * Prints a link that opens in a new tab, with an optional dashicon.
 *
 * @since 1.0.0
 *
 * @param string $url   Link target.
 * @param string $label Link text.
 * @param string $icon  Dashicon name without the "dashicons-" prefix, or ''.
 */
function buddy_classic_admin_external_link( $url, $label, $icon = '' ) {
	printf(
		'<a href="%1$s" target="_blank" rel="noopener">%2$s%3$s<span class="screen-reader-text"> %4$s</span></a>',
		esc_url( $url ),
		'' !== $icon ? '<span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>' : '',
		esc_html( $label ),
		esc_html__( '(opens in a new tab)', 'buddy-classic' )
	);
}

/**
 * The Customizer sections the page links to, as tiles.
 *
 * @since 1.0.0
 *
 * @return array<string, array{title: string, text: string, icon: string}> Keyed by section id.
 */
function buddy_classic_admin_tiles() {
	return array(
		'buddy_classic_style_section'         => array(
			'title' => __( 'Style', 'buddy-classic' ),
			'text'  => __( 'Default, or the look of BuddyBoss 3.0.', 'buddy-classic' ),
			'icon'  => 'admin-appearance',
		),
		'buddy_classic_logo_section'          => array(
			'title' => __( 'Logo', 'buddy-classic' ),
			'text'  => __( 'Your logo in the header and on small screens.', 'buddy-classic' ),
			'icon'  => 'format-image',
		),
		'buddy_classic_header_section'        => array(
			'title' => __( 'Header', 'buddy-classic' ),
			'text'  => __( 'An optional banner and sign-up button.', 'buddy-classic' ),
			'icon'  => 'megaphone',
		),
		'buddy_classic_colors_layout_section' => array(
			'title' => __( 'Colors', 'buddy-classic' ),
			'text'  => __( 'Colors of the layout, text and links.', 'buddy-classic' ),
			'icon'  => 'art',
		),
		'buddy_classic_body_font_section'     => array(
			'title' => __( 'Typography', 'buddy-classic' ),
			'text'  => __( 'Fonts for text and headings.', 'buddy-classic' ),
			'icon'  => 'editor-textcolor',
		),
		'buddy_classic_avatars_section'       => array(
			'title' => __( 'Default avatars', 'buddy-classic' ),
			'text'  => __( 'For members and groups without a picture.', 'buddy-classic' ),
			'icon'  => 'admin-users',
		),
		'buddy_classic_footer_section'        => array(
			'title' => __( 'Footer', 'buddy-classic' ),
			'text'  => __( 'Footer text and the credit line.', 'buddy-classic' ),
			'icon'  => 'editor-insertmore',
		),
		'buddy_classic_social_section'        => array(
			'title' => __( 'Social links', 'buddy-classic' ),
			'text'  => __( 'Icons that link to your social profiles.', 'buddy-classic' ),
			'icon'  => 'share',
		),
		'buddy_classic_adminbar_section'      => array(
			'title' => __( 'Toolbar', 'buddy-classic' ),
			'text'  => __( 'The WordPress Toolbar on the front end.', 'buddy-classic' ),
			'icon'  => 'admin-generic',
		),
		'title_tagline'                       => array(
			'title' => __( 'Site icon', 'buddy-classic' ),
			'text'  => __( 'The favicon, under Site Identity.', 'buddy-classic' ),
			'icon'  => 'admin-site-alt3',
		),
		'custom_css'                          => array(
			'title' => __( 'Additional CSS', 'buddy-classic' ),
			'text'  => __( 'Your own CSS on top of the theme.', 'buddy-classic' ),
			'icon'  => 'editor-code',
		),
	);
}

/**
 * Prints the Buddy Extras and Slideshow card, which depends on whether
 * Buddy Extras is active, installed or missing, which features it has, and
 * who runs Slides.
 *
 * @since 1.0.0
 */
function buddy_classic_admin_extras_card() {
	?>
	<section class="buddy-classic-admin-card" aria-labelledby="buddy-classic-admin-extras-title">
		<h2 id="buddy-classic-admin-extras-title"><?php esc_html_e( 'Buddy Extras and Slideshow', 'buddy-classic' ); ?></h2>

		<?php if ( function_exists( 'buddy_extras_is_module_active' ) ) : ?>

			<?php $has = function_exists( 'buddy_extras_modules' ) ? (array) buddy_extras_modules() : array(); ?>
			<p class="buddy-classic-admin-muted">
				<?php if ( isset( $has['photos'], $has['slides'] ) ) : ?>
					<?php esc_html_e( 'Member Walls with likes, photo uploads and the homepage slideshow come from the Buddy Extras plugin, which is active.', 'buddy-classic' ); ?>
				<?php elseif ( isset( $has['slides'] ) ) : ?>
					<?php esc_html_e( 'Member Walls with likes and the homepage slideshow come from the Buddy Extras plugin, which is active.', 'buddy-classic' ); ?>
				<?php else : ?>
					<?php esc_html_e( 'The Buddy Extras plugin is active. It adds these social features to your community:', 'buddy-classic' ); ?>
				<?php endif; ?>
			</p>

			<?php if ( $has ) : ?>
				<ul class="buddy-classic-admin-features">
					<?php foreach ( $has as $module => $label ) : ?>
						<?php $on = buddy_extras_is_module_active( $module ); ?>
						<li>
							<span><?php echo esc_html( $label ); ?></span>
							<span class="buddy-classic-admin-state<?php echo $on ? ' is-on' : ''; ?>"><?php echo $on ? esc_html__( 'On', 'buddy-classic' ) : esc_html__( 'Off', 'buddy-classic' ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<p class="buddy-classic-admin-actions">
					<a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=buddy-extras' ) ); ?>"><?php esc_html_e( 'Open Buddy Extras settings', 'buddy-classic' ); ?></a>
				</p>
			<?php endif; ?>

		<?php elseif ( '' !== buddy_classic_extras_plugin_file() ) : ?>

			<p><?php esc_html_e( 'Buddy Extras is installed but not active. Activate it to add social features to your community, such as member Walls with likes.', 'buddy-classic' ); ?></p>
			<p class="buddy-classic-admin-actions">
				<?php buddy_classic_extras_print_action_link( 'button button-primary' ); ?>
				<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Go to Plugins', 'buddy-classic' ); ?></a>
				<?php endif; ?>
			</p>

		<?php else : ?>

			<p><?php esc_html_e( 'The plugin Buddy Extras adds social features to your community, such as member Walls with likes. Buddy Classic works without it.', 'buddy-classic' ); ?></p>
			<p class="buddy-classic-admin-actions">
				<?php buddy_classic_extras_print_action_link( 'button' ); ?>
			</p>

		<?php endif; ?>

		<?php if ( 'theme' === buddy_classic_slides_owner() ) : ?>
			<?php $on = buddy_classic_slides_active(); ?>
			<p class="buddy-classic-admin-slides">
				<?php
				if ( $on ) {
					esc_html_e( 'The homepage slideshow is part of the theme. It shows the published slides at the top of the front page.', 'buddy-classic' );
				} else {
					esc_html_e( 'The homepage slideshow is part of the theme. It is switched off; your slides are kept.', 'buddy-classic' );
				}
				?>
			</p>
			<p class="buddy-classic-admin-actions">
				<?php if ( $on && current_user_can( 'edit_posts' ) ) : ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . BUDDY_CLASSIC_SLIDES_POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage the slides', 'buddy-classic' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( buddy_classic_customizer_link( 'section', 'buddy_classic_slides_section' ) ); ?>"><?php esc_html_e( 'Slideshow settings', 'buddy-classic' ); ?></a>
			</p>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Prints the page.
 */
function buddy_classic_general_settings() {
	$repo   = Buddy_Classic_Updater::repo_url();
	$styles = buddy_classic_styles();
	$style  = buddy_classic_get_style();
	?>
	<div class="wrap buddy-classic-admin">

		<div class="buddy-classic-admin-header">
			<div class="buddy-classic-admin-heading">
				<h1><?php esc_html_e( 'Buddy Classic', 'buddy-classic' ); ?></h1>
				<span class="buddy-classic-admin-badge"><span class="screen-reader-text"><?php esc_html_e( 'Version', 'buddy-classic' ); ?> </span><?php echo esc_html( BUDDY_CLASSIC_VERSION ); ?></span>
			</div>
			<ul class="buddy-classic-admin-header-links">
				<li><?php buddy_classic_admin_external_link( BUDDY_CLASSIC_DOCS_URL, __( 'Documentation', 'buddy-classic' ) ); ?></li>
				<li><?php buddy_classic_admin_external_link( $repo . '/issues', __( 'Report a problem', 'buddy-classic' ) ); ?></li>
				<li><?php buddy_classic_admin_external_link( $repo . '/releases', __( 'Releases', 'buddy-classic' ) ); ?></li>
			</ul>
			<p class="buddy-classic-admin-description"><?php esc_html_e( 'A community-maintained fork of the BuddyBoss 4.x theme for BuddyPress and bbPress. Not affiliated with or endorsed by BuddyBoss.', 'buddy-classic' ); ?></p>
		</div>
		<hr class="wp-header-end">

		<div class="buddy-classic-admin-grid">
			<div class="buddy-classic-admin-main">

				<section class="buddy-classic-admin-card" aria-labelledby="buddy-classic-admin-customize-title">
					<h2 id="buddy-classic-admin-customize-title"><?php esc_html_e( 'Customize', 'buddy-classic' ); ?></h2>
					<p class="buddy-classic-admin-muted"><?php esc_html_e( 'All theme settings are in the Customizer, where you can preview changes before you publish them.', 'buddy-classic' ); ?></p>
					<p class="buddy-classic-admin-actions">
						<a class="button button-primary" href="<?php echo esc_url( buddy_classic_customizer_link( 'panel', 'buddy_classic' ) ); ?>"><?php esc_html_e( 'Open the Customizer', 'buddy-classic' ); ?></a>
					</p>

					<ul class="buddy-classic-admin-tiles">
						<?php foreach ( buddy_classic_admin_tiles() as $section => $tile ) : ?>
							<li>
								<a class="buddy-classic-admin-tile" href="<?php echo esc_url( buddy_classic_customizer_link( 'section', $section ) ); ?>">
									<span class="dashicons dashicons-<?php echo esc_attr( $tile['icon'] ); ?>" aria-hidden="true"></span>
									<span class="buddy-classic-admin-tile-title"><?php echo esc_html( $tile['title'] ); ?></span>
									<span class="buddy-classic-admin-tile-text">
										<?php if ( 'buddy_classic_style_section' === $section && isset( $styles[ $style ] ) ) : ?>
											<?php
											/* translators: %s: name of the selected style, e.g. Classic (3.0). */
											printf( esc_html__( 'Current: %s', 'buddy-classic' ), '<span class="buddy-classic-admin-tile-current">' . esc_html( $styles[ $style ] ) . '</span>' );
											?>
										<?php else : ?>
											<?php echo esc_html( $tile['text'] ); ?>
										<?php endif; ?>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>

				<?php buddy_classic_admin_extras_card(); ?>

			</div>

			<div class="buddy-classic-admin-side">

				<?php Buddy_Classic_Updater::render_admin_section(); ?>

				<section class="buddy-classic-admin-card" aria-labelledby="buddy-classic-admin-help-title">
					<h2 id="buddy-classic-admin-help-title"><?php esc_html_e( 'Help', 'buddy-classic' ); ?></h2>
					<ul class="buddy-classic-admin-links">
						<li><?php buddy_classic_admin_external_link( BUDDY_CLASSIC_DOCS_URL, __( 'Documentation', 'buddy-classic' ), 'book' ); ?></li>
						<li><?php buddy_classic_admin_external_link( $repo . '/issues', __( 'Report a problem', 'buddy-classic' ), 'flag' ); ?></li>
						<li><?php buddy_classic_admin_external_link( $repo . '/releases', __( 'Releases and release notes', 'buddy-classic' ), 'megaphone' ); ?></li>
						<li><?php buddy_classic_admin_external_link( $repo . '#child-themes', __( 'Child themes', 'buddy-classic' ), 'admin-page' ); ?></li>
					</ul>
				</section>

			</div>
		</div>

	</div><!-- end .wrap -->
	<?php
}

/**
 * Warns on the Dashboard, Themes and Appearance > Buddy Classic screens while
 * BuddyPress uses a template pack other than BP Legacy, to users who can
 * change it.
 *
 * Buddy Classic's BuddyPress templates and styles are written for BP Legacy;
 * with BP Nouveau the community pages look broken. The notice cannot be
 * dismissed: it goes away when the pack is changed. The theme does not force
 * the pack itself: the buddypress-use-legacy theme support switches the
 * templates but leaves bp_get_theme_package_id(), which BuddyPress's settings
 * screen, BuddyPress itself and Buddy Extras read, saying the other pack.
 *
 * @since 1.3.1
 */
function buddy_classic_template_pack_notice() {
	if ( ! function_exists( 'bp_get_theme_package_id' ) || 'legacy' === bp_get_theme_package_id() ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', BUDDY_CLASSIC_ADMIN_PAGE_HOOK ), true ) ) {
		return;
	}

	// The capability of BuddyPress's own settings screens.
	$capability = function_exists( 'bp_core_do_network_admin' ) && bp_core_do_network_admin() ? 'manage_network_options' : 'manage_options';
	if ( ! current_user_can( $capability ) ) {
		return;
	}

	$url = bp_get_admin_url( add_query_arg( 'page', 'bp-settings', 'admin.php' ) );
	?>
	<div class="notice notice-warning buddy-classic-template-pack-notice">
		<p>
			<?php esc_html_e( 'Buddy Classic needs the BP Legacy template pack. While BuddyPress uses another pack, its pages do not look right with this theme.', 'buddy-classic' ); ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Choose BP Legacy in the BuddyPress options', 'buddy-classic' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'buddy_classic_template_pack_notice' );
