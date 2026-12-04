<?php
/**
 * Appearance > Buddy Classic: an overview page.
 *
 * All theme settings are in the Customizer (Appearance > Customize > Buddy
 * Classic). This page links to them, to the documentation and to the Buddy
 * Classic Extras plugin, which has its own settings page. It stores nothing.
 *
 * @package Buddy_Classic
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
 * Link to a Customizer panel or section.
 *
 * @since 0.9.0
 *
 * @param string $type 'panel' or 'section'.
 * @param string $id   Panel or section id.
 * @return string URL.
 */
function buddy_classic_customizer_link( $type, $id ) {
	return add_query_arg( array( 'autofocus[' . $type . ']' => $id ), admin_url( 'customize.php' ) );
}

/**
 * Prints the page.
 */
function buddy_classic_general_settings() {
	$sections = array(
		'buddy_classic_style_section'         => __( 'Style: Default or Classic (3.0)', 'buddy-classic' ),
		'buddy_classic_logo_section'          => __( 'Logo', 'buddy-classic' ),
		'buddy_classic_colors_layout_section' => __( 'Colors', 'buddy-classic' ),
		'buddy_classic_body_font_section'     => __( 'Typography', 'buddy-classic' ),
		'buddy_classic_avatars_section'       => __( 'Default avatars for members and groups', 'buddy-classic' ),
		'buddy_classic_footer_section'        => __( 'Footer text and credit', 'buddy-classic' ),
		'buddy_classic_social_section'        => __( 'Social links', 'buddy-classic' ),
		'buddy_classic_adminbar_section'      => __( 'WordPress Toolbar', 'buddy-classic' ),
	);
	?>

	<div class="wrap">

		<style type="text/css">
			.buddy-classic-divider {
				width: 100%;
				height: 1px;
				line-height: 0;
				overflow: hidden;
				background: #ddd;
				margin: 20px 0 25px;
			}
		</style>

		<h1><?php esc_html_e( 'Buddy Classic', 'buddy-classic' ); ?></h1>

		<div class="welcome-panel">
			<div class="welcome-panel-content">

				<h2><?php esc_html_e( 'Welcome to Buddy Classic', 'buddy-classic' ); ?></h2>
				<p class="about-description"><?php esc_html_e( 'A community-maintained fork of the BuddyBoss 3.x theme for BuddyPress and bbPress. Not affiliated with or endorsed by BuddyBoss.', 'buddy-classic' ); ?></p>

				<div class="welcome-panel-column-container">

					<div class="welcome-panel-column">
						<h3><?php esc_html_e( 'Get Started', 'buddy-classic' ); ?></h3>
						<a class="button button-primary button-hero" href="https://github.com/aronprins/buddy-classic#readme" target="_blank" rel="noopener"><?php esc_html_e( 'Read the documentation', 'buddy-classic' ); ?></a>
					</div>

					<div class="welcome-panel-column welcome-panel-last">
						<h3><?php esc_html_e( 'Need some help?', 'buddy-classic' ); ?></h3>
						<ul>
							<li><a href="https://github.com/aronprins/buddy-classic/issues" target="_blank" rel="noopener"><?php esc_html_e( 'Report a problem', 'buddy-classic' ); ?></a></li>
							<li><a href="https://github.com/aronprins/buddy-classic/releases" target="_blank" rel="noopener"><?php esc_html_e( 'Releases and release notes', 'buddy-classic' ); ?></a></li>
							<li><a href="https://github.com/aronprins/buddy-classic#child-themes" target="_blank" rel="noopener"><?php esc_html_e( 'Child themes', 'buddy-classic' ); ?></a></li>
						</ul>
					</div>

				</div>

			</div>
		</div>

		<div class="buddy-classic-divider"></div>

		<h2><?php esc_html_e( 'Theme settings', 'buddy-classic' ); ?></h2>

		<p>
			<?php esc_html_e( 'All theme settings are in the Customizer, where you can preview them before publishing.', 'buddy-classic' ); ?>
			<a class="button" href="<?php echo esc_url( buddy_classic_customizer_link( 'panel', 'buddy_classic' ) ); ?>"><?php esc_html_e( 'Open the Buddy Classic settings', 'buddy-classic' ); ?></a>
		</p>

		<ul class="ul-disc">
			<?php foreach ( $sections as $section => $label ) : ?>
				<li><a href="<?php echo esc_url( buddy_classic_customizer_link( 'section', $section ) ); ?>"><?php echo esc_html( $label ); ?></a></li>
			<?php endforeach; ?>
			<li><a href="<?php echo esc_url( buddy_classic_customizer_link( 'section', 'title_tagline' ) ); ?>"><?php esc_html_e( 'Site icon (favicon): Site Identity', 'buddy-classic' ); ?></a></li>
			<li><a href="<?php echo esc_url( buddy_classic_customizer_link( 'section', 'custom_css' ) ); ?>"><?php esc_html_e( 'Your own CSS: Additional CSS', 'buddy-classic' ); ?></a></li>
		</ul>

		<div class="buddy-classic-divider"></div>

		<h2><?php esc_html_e( 'Wall, Photos and Slideshow', 'buddy-classic' ); ?></h2>

		<?php if ( function_exists( 'bc_extras_is_module_active' ) ) : ?>

			<p>
				<?php esc_html_e( 'Member Walls with likes, photo uploads and the homepage slideshow come from the Buddy Classic Extras plugin.', 'buddy-classic' ); ?>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'options-general.php?page=buddy-classic-extras' ) ); ?>"><?php esc_html_e( 'Turn them on or off in its settings.', 'buddy-classic' ); ?></a>
				<?php endif; ?>
			</p>

		<?php else : ?>

			<p><?php esc_html_e( 'Member Walls with likes, photo uploads and the homepage slideshow are in the companion plugin Buddy Classic Extras. The theme works without it.', 'buddy-classic' ); ?></p>
			<p><?php buddy_classic_extras_print_action_link(); ?></p>

		<?php endif; ?>

		<div class="buddy-classic-divider"></div>

		<?php Buddy_Classic_Updater::render_admin_section(); ?>

	</div><!-- end .wrap -->
	<div class="clear"></div>
	<?php
}
