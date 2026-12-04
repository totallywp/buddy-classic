<?php

/* ADMIN OPTIONS */

/**
 * Add BuddyBoss to the Appearance menu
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
	$error          = false;
	$error_messages = array();

	$updated          = false;
	$updated_messages = array();

	// Only a submitted form with a valid nonce from a user who may manage
	// options changes anything.
	$submitted = isset( $_POST['buddy_classic_admin_update'] ) || isset( $_POST['wall'] ) || isset( $_POST['pics'] );

	if ( $submitted ) {
		check_admin_referer( 'buddy_classic_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these options.', 'buddy-classic' ), 403 );
		}
	}

	// Let's check the state we should enable
	if ( $submitted && isset( $_POST['wall'] ) ) {
		// 0 = false = not enabled
		// 1 = false - enabled
		$state = ( 1 === absint( $_POST['wall'] ) );

		// Based on the state posted and the current state, return error
		// or success messages and perform required actions

		if ( $state === true && ! function_exists( 'bp_head' ) ) {
			update_option( 'buddy_classic_wall_on', 0 );
			$error_messages[] = 'Wall cannot be turned on without BuddyPress activated.';
			$error            = true;
		} elseif ( $state === true && ( ! bp_is_active( 'friends' ) || ! bp_is_active( 'activity' ) ) ) {
			update_option( 'buddy_classic_wall_on', 0 );
			$error_messages[] = "Wall cannot be turned on without activity and the friend's component activated.";
			$error            = true;
		} else {
			update_option( 'buddy_classic_wall_on', $state );
			$state_lbl          = ( $state === true ) ? 'enabled' : 'disabled';
			$updated_messages[] = "User Wall Posting is <strong>$state_lbl</strong>.";
			$updated            = true;

			if ( $state && function_exists( 'buddy_classic_wall_on_activate' ) ) {
				buddy_classic_wall_on_activate();
			} elseif ( ! $state && function_exists( 'buddy_classic_wall_on_deactivate' ) ) {
				buddy_classic_wall_on_deactivate();
			}
		}
	}

	// Let's check the state we should enable
	if ( $submitted && isset( $_POST['pics'] ) ) {
		// 0 = false = not enabled
		// 1 = false - enabled
		$state = ( 1 === absint( $_POST['pics'] ) );

		// Based on the state posted and the current state, return error
		// or success messages and perform required actions

		if ( $state === true && ! function_exists( 'bp_head' ) ) {
			update_option( 'buddy_classic_pics_on', 0 );
			$error_messages[] = 'Photo Uploading cannot be turned on without BuddyPress activated.';
			$error            = true;
		} elseif ( $state === true && ( ! bp_is_active( 'activity' ) ) ) {
			update_option( 'buddy_classic_pics_on', 0 );
			$error_messages[] = 'Photo Uploading cannot be turned on without the activity component activated.';
			$error            = true;
		} else {
			update_option( 'buddy_classic_pics_on', $state );
			$state_lbl          = ( $state === true ) ? 'enabled' : 'disabled';
			$updated_messages[] = "User Photo Uploading is <strong>$state_lbl</strong>.";
			$updated            = true;

			if ( $state && function_exists( 'buddy_classic_pics_on_activate' ) ) {
				buddy_classic_pics_on_activate();
			} elseif ( ! $state && function_exists( 'buddy_classic_pics_on_deactivate' ) ) {
				buddy_classic_pics_on_deactivate();
			}
		}
	}

	// Hide BuddyPress dependant settings (Profile Walls and Photo Uploading) if BuddyPress is disabled
	$bp_is_enabled = function_exists( 'bp_is_active' );

	// Prepare radio button states
	$wall_on  = ( get_option( 'buddy_classic_wall_on', 0 ) == 1 && function_exists( 'friends_get_alphabetically' ) == true );
	$wall_off = ( get_option( 'buddy_classic_wall_on', 0 ) == 0 );
	$pics_on  = ( get_option( 'buddy_classic_pics_on', 0 ) == 1 );
	$pics_off = ( get_option( 'buddy_classic_pics_on', 0 ) == 0 );
	?>

	<div class="wrap">

		<style type="text/css">
			.buddyboss_divider {
				width: 100%;
				height: 1px;
				line-height: 0;
				overflow: hidden;
				background: #ddd;
				margin: 20px 0 25px;
			}
		</style>

		<h2>Buddy Classic Theme Settings</h2>

		<?php if ( $updated || $error ) : ?>
		<div id="message">
			<?php if ( $error && ! empty( $error_messages ) ) : ?>
				<div class="error"><p><?php echo wp_kses_post( implode( '</p><p>', $error_messages ) ); ?></p></div><!-- /.error -->
			<?php endif; ?>
			<?php if ( $updated && ! empty( $updated_messages ) ) : ?>
				<div class="updated"><p><?php echo wp_kses_post( implode( '</p><p>', $updated_messages ) ); ?></p></div><!-- /.updated -->
			<?php endif; ?>
		</div> <!-- /#message -->
		<?php endif; ?>

		<div class="welcome-panel">
			<div class="welcome-panel-content">

				<h3>Welcome to BuddyBoss</h3>
				<p class="about-description">Thanks for purchasing BuddyBoss! Here are some links to get you started:</p>

				<div class="welcome-panel-column-container">

					<div class="welcome-panel-column">
						<h4>Get Started</h4>
						<a class="button button-primary button-hero" href="http://www.buddyboss.com/tutorials/buddyboss-setup/" target="_blank">Setup Instructions</a>
						<p><a href="http://www.buddyboss.com/affiliates/affiliate-program/" target="_blank">Earn money with our affiliate program!</a></p>
					</div>


					<div class="welcome-panel-column welcome-panel-last">
						<h4>Need some help?</h4>
							<ul>
								<li><a href="http://www.buddyboss.com/faq/" target="_blank">Frequently Asked Questions</a></li>
								<li><a href="http://www.buddyboss.com/support-forums/" target="_blank">Support Forums</a></li>
								<li><a href="http://www.buddyboss.com/release-notes/" target="_blank">Current Version &amp; Release Notes</a></li>
								<li><a href="http://www.buddyboss.com/updating/" target="_blank">How to Update</a></li>
								<li><a href="http://www.buddyboss.com/child-themes/" target="_blank">Guide to Child Themes</a></li>
							</ul>
					</div>

				</div>

			</div>
		</div>

		<div class="buddyboss_divider"></div>

		<h3>Theme Customizations</h3>

		<p>
			To change the <strong>logo</strong>, <strong>colors</strong>, and <strong>fonts</strong> head over to <em><a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Appearance &rarr; Customize</a></em>.
		</p>

		<div class="buddyboss_divider"></div>

		<h3>Homepage Slider</h3>

		<p>
			To add <strong>slides</strong> to your homepage, head over to the <em><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=buddy_classic_slides' ) ); ?>">Slides</a> menu</em>.
		</p>

		<div class="buddyboss_divider"></div>

	<?php if ( $bp_is_enabled ) : ?>

	<form action="" method="post">
		<?php wp_nonce_field( 'buddy_classic_settings' ); ?>
		<div>

			<h3>User Wall Posting</h3>
			<p>
				Make sure BuddyPress <strong>Friend Connections</strong> and <strong>Activity Streams</strong> are enabled for the Wall to function. Go to <em><a href="<?php echo esc_url( admin_url( 'options-general.php?page=bp-components' ) ); ?>">Settings &rarr; BuddyPress &rarr; Components</a></em>.
			</p>

			<table class="form-table">
				<tbody>
					<tr>
						<th>
							<label>
								<input type="radio" name="wall" value="1" <?php checked( $wall_on ); ?> /> &nbsp;Allow users to have Profile Walls, News Feeds, and Likes.
							</label>
							<br />
							<label>
								<input type="radio" name="wall" value="0" <?php checked( $wall_off ); ?> /> &nbsp;Disable
							</label>
						</th>
					</tr>
				</tbody>
			</table>
			<br/>

			<h3>User Photo Uploading</h3>

			<table class="form-table">
				<tbody>
					<tr>
						<th>
							<label>
								<input type="radio" name="pics" value="1" <?php checked( $pics_on ); ?> /> &nbsp;Allow users to upload photos.
							</label>
							<br />
							<label>
								<input type="radio" name="pics" value="0" <?php checked( $pics_off ); ?> /> &nbsp;Disable
							</label>
						</th>
					</tr>
				</tbody>
			</table>

		</div>

		<p class="submit">
			<input type="submit" class="button button-primary" name="buddy_classic_admin_update" value="Save configuration" />
		</p>

		</form>

		<div class="buddyboss_divider"></div>

	<?php else : ?>

		<div id="message" class="updated"><p>Install and activate the <a href="<?php echo esc_url( admin_url( 'plugin-install.php?tab=search&type=term&s=buddypress' ) ); ?>">BuddyPress plugin</a> to enable Profile Walls and Photo Uploading.</p></div>

	<?php endif; ?>

	</div><!-- end .wrap -->
	<div class="clear"></div>
	<?php
}
