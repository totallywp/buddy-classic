<?php
/**
 * BuddyPress profile login widget.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since 3.0
 */

/**
 * Sets up a BuddyPress profile login widget to add to your sidebars.
 * BuddyPress must be activated for the widget to appear.
 */

class Buddy_Classic_Login_Widget extends WP_Widget {

	public function __construct() {
		$widget_ops = array(
			'classname'   => 'buddy-classic-login-widget',
			'description' => 'Displays BuddyPress login and profile info.',
		);
		parent::__construct( 'buddy_classic_login_widget', '(Buddy Classic) Profile Login Widget', $widget_ops );
	}

	public function form( $instance ) {
		$instance = wp_parse_args( (array) $instance, array( 'title' => '' ) );
		$title    = $instance['title'];
		?>
	<p><label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">Title: <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" /></label></p>
		<?php
		return '';
	}

	public function update( $new_instance, $old_instance ) {
		$instance          = $old_instance;
		$instance['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		return $instance;
	}

	public function widget( $args, $instance ) {
		// The sidebar wrappers come from register_sidebar() and are trusted markup.
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sidebar markup from register_sidebar().

		// set widget title when logged out

		if ( ! is_user_logged_in() ) :
			$title = empty( $instance['title'] ) ? '' : apply_filters( 'widget_title', $instance['title'] );

			if ( ! empty( $title ) ) {
				echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sidebar markup from register_sidebar(); the title is escaped.
			}
			endif;

		// start widget display code

		if ( function_exists( 'bp_is_active' ) ) :
			// check is user is logged in
			if ( is_user_logged_in() ) :

				echo "<div id='sidebarme'>";
					echo "<a href='" . esc_url( bp_loggedin_user_url() ) . "'>";
					bp_loggedin_user_avatar( 'type=thumb' );
					echo '</a>';
					echo "<ul class='sidebarme-quicklinks'>";
					echo "<li class='sidebarme-username'>" . wp_kses_post( bp_core_get_userlink( bp_loggedin_user_id() ) ) . '</li>';
					echo "<li class='sidebarme-profile'>";
						echo "<a href='" . esc_url( trailingslashit( bp_loggedin_user_url() ) . 'profile/edit' ) . "'>" . esc_html__( 'Edit Profile', 'buddy-classic' ) . '</a>';
						echo ' &middot; ';
						wp_loginout();
					echo '</li>';
					echo '</ul>';
				echo '</div>';

				// check if user is logged out
			else :

				echo "<form name='login-form' id='sidebar-login-form' class='standard-form' action='" . esc_url( site_url( 'wp-login.php', 'login_post' ) ) . "' method='post'>";
				echo "<label for='sidebar-user-login'>" . esc_html__( 'Username', 'buddy-classic' ) . '</label>';
				echo "<input type='text' name='log' id='sidebar-user-login' class='input' value='' tabindex='97' />";

				echo "<label for='sidebar-user-pass'>" . esc_html__( 'Password', 'buddy-classic' ) . '</label>';
				echo "<input type='password' name='pwd' id='sidebar-user-pass' class='input' value='' tabindex='98' />";

				// The text is named by aria-labelledby, not a <label>, so the widget
				// label styles (display: block) don't move it under the box.
				echo "<p class='forgetmenot'><input name='rememberme' type='checkbox' id='sidebar-rememberme' value='forever' tabindex='99' aria-labelledby='sidebar-rememberme-label' /> <span id='sidebar-rememberme-label'>" . esc_html__( 'Remember Me', 'buddy-classic' ) . '</span></p>';

				do_action( 'bp_sidebar_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- BuddyPress login-form hook.
				echo "<input type='submit' name='wp-submit' id='sidebar-wp-submit' value='" . esc_attr__( 'Log In', 'buddy-classic' ) . "' tabindex='100' />";

				if ( bp_get_signup_allowed() ) {
					echo " <a class='sidebar-wp-register' href='" . esc_url( bp_get_signup_page() ) . "'>" . esc_html__( 'Register', 'buddy-classic' ) . '</a>';
				}

				echo "<input type='hidden' name='testcookie' value='1' />";
				echo '</form>';

			endif;
			endif;

		// end widget display code

		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sidebar markup from register_sidebar().
	}
}
