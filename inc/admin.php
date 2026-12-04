<?php

/* ADMIN OPTIONS */

/**
 * Add the theme settings page to the Appearance menu
 */
function buddy_classic_admin_menu() {
	global $wp_admin_bar;

	add_theme_page( 'Buddy Classic Settings', 'Buddy Classic', 'manage_options', 'buddy_classic_settings_menu', 'buddy_classic_general_settings' );
}
add_action( 'admin_menu', 'buddy_classic_admin_menu' );

/**
 * General Settings Page
 */
function buddy_classic_general_settings() {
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

		<h2>Buddy Classic Theme Settings</h2>

		<div class="welcome-panel">
			<div class="welcome-panel-content">

				<h3><?php esc_html_e( 'Welcome to Buddy Classic', 'buddy-classic' ); ?></h3>
				<p class="about-description"><?php esc_html_e( 'A community-maintained fork of the BuddyBoss 3.x theme for BuddyPress and bbPress. Not affiliated with or endorsed by BuddyBoss.', 'buddy-classic' ); ?></p>

				<div class="welcome-panel-column-container">

					<div class="welcome-panel-column">
						<h4><?php esc_html_e( 'Get Started', 'buddy-classic' ); ?></h4>
						<a class="button button-primary button-hero" href="https://github.com/aronprins/buddy-classic#readme" target="_blank"><?php esc_html_e( 'Read the documentation', 'buddy-classic' ); ?></a>
					</div>


					<div class="welcome-panel-column welcome-panel-last">
						<h4><?php esc_html_e( 'Need some help?', 'buddy-classic' ); ?></h4>
							<ul>
								<li><a href="https://github.com/aronprins/buddy-classic/issues" target="_blank"><?php esc_html_e( 'Report a problem', 'buddy-classic' ); ?></a></li>
								<li><a href="https://github.com/aronprins/buddy-classic/releases" target="_blank"><?php esc_html_e( 'Releases and release notes', 'buddy-classic' ); ?></a></li>
								<li><a href="https://github.com/aronprins/buddy-classic#child-themes" target="_blank"><?php esc_html_e( 'Child themes', 'buddy-classic' ); ?></a></li>
							</ul>
					</div>

				</div>

			</div>
		</div>

		<div class="buddy-classic-divider"></div>

		<h3>Theme Customizations</h3>

		<p>
			To change the <strong>logo</strong>, <strong>colors</strong>, and <strong>fonts</strong> head over to <em><a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Appearance &rarr; Customize</a></em>.
		</p>

		<div class="buddy-classic-divider"></div>

		<h3><?php esc_html_e( 'Wall, Photos and Slideshow', 'buddy-classic' ); ?></h3>

		<?php if ( function_exists( 'bc_extras_is_module_active' ) ) : ?>

			<p>
				<?php esc_html_e( 'Member Walls with likes, photo uploads and the homepage slideshow come from the Buddy Classic Extras plugin.', 'buddy-classic' ); ?>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=buddy-classic-extras' ) ); ?>"><?php esc_html_e( 'Turn them on or off in its settings.', 'buddy-classic' ); ?></a>
			</p>

		<?php else : ?>

			<p><?php esc_html_e( 'Member Walls with likes, photo uploads and the homepage slideshow are in the companion plugin Buddy Classic Extras. The theme works without it.', 'buddy-classic' ); ?></p>
			<p><?php buddy_classic_extras_print_action_link(); ?></p>

		<?php endif; ?>

		<div class="buddy-classic-divider"></div>

	</div><!-- end .wrap -->
	<div class="clear"></div>
	<?php
}
