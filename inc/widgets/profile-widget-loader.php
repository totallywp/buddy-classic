<?php
/**
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since 3.0
 */

/**
 * Sets up a BuddyPress profile login widget to add to your sidebars.
 * BuddyPress must be activated for the widget to appear.
 */

class Buddy_Classic_Login_Widget extends WP_Widget {

	function __construct() {
		$widget_ops = array(
			'classname'   => 'buddyboss-login-widget',
			'description' => 'Displays BuddyPress login and profile info.',
		);
		parent::__construct( 'buddy_classic_login_widget', '(Buddy Classic) Profile Login Widget', $widget_ops );
	}

	function form( $instance ) {
		$instance = wp_parse_args( (array) $instance, array( 'title' => '' ) );
		$title    = $instance['title'];
		?>
	<p><label for="<?php echo $this->get_field_id( 'title' ); ?>">Title: <input class="widefat" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name( 'title' ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" /></label></p>
		<?php
	}

	function update( $new_instance, $old_instance ) {
		$instance          = $old_instance;
		$instance['title'] = $new_instance['title'];
		return $instance;
	}

	function widget( $args, $instance ) {
		extract( $args, EXTR_SKIP );

		echo $before_widget;

		// set widget title when logged out

		if ( ! is_user_logged_in() ) :
			$title = empty( $instance['title'] ) ? '' : apply_filters( 'widget_title', $instance['title'] );

			if ( ! empty( $title ) ) {
				echo $before_title . $title . $after_title;
			}
			endif;

		// start widget display code

		if ( function_exists( 'bp_is_active' ) ) :
			// check is user is logged in
			if ( is_user_logged_in() ) :

				echo "<div id='sidebarme'>";
					echo "<a href='" . bp_loggedin_user_domain() . "'>";
					echo bp_loggedin_user_avatar( 'type=thumb' );
					echo '</a>';
					echo "<ul class='sidebarme-quicklinks'>";
					echo "<li class='sidebarme-username'>" . bp_core_get_userlink( bp_loggedin_user_id() ) . '</li>';
					echo "<li class='sidebarme-profile'>";
						echo "<a href='" . bp_loggedin_user_domain() . "profile/edit'>" . __( 'Edit Profile', 'buddy-classic' ) . '</a>';
						echo ' &middot; ';
						echo wp_loginout( $redirect );
					echo '</li>';
					echo '</ul>';
				echo '</div>';

				// check if user is logged out
			else :

				echo "<form name='login-form' id='sidebar-login-form' class='standard-form' action='" . site_url( 'wp-login.php', 'login_post' ) . "' method='post'>";
				echo '<label>' . __( 'Username', 'buddy-classic' ) . '</label>';
				$return .= "<input type='text' name='log' id='sidebar-user-login' class='input' value='";
				if ( isset( $user_login ) ) {
					$return .= esc_attr( stripslashes( $user_login ) );
				}
				$return .= "'tabindex='97' />";
				echo $return;

				echo '<label>' . __( 'Password', 'buddy-classic' ) . '</label>';
				echo "<input type='password' name='pwd' id='sidebar-user-pass' class='input' value='' tabindex='98' />";

				echo "<p class='forgetmenot'><input name='rememberme' type='checkbox' id='sidebar-rememberme' value='forever' tabindex='99' /> " . __( 'Remember Me', 'buddy-classic' ) . '</p>';

				echo do_action( 'bp_sidebar_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- BuddyPress login-form hook.
				echo "<input type='submit' name='wp-submit' id='sidebar-wp-submit' value='" . __( 'Log In', 'buddy-classic' ) . "' tabindex='100' />";

				if ( bp_get_signup_allowed() ) {
					echo " <a class='sidebar-wp-register' href='" . bp_get_signup_page() . "'>" . __( 'Register', 'buddy-classic' ) . '</a>';
				}

				echo "<input type='hidden' name='testcookie' value='1' />";
				echo '</form>';

			endif;
			endif;

		// end widget display code

		echo $after_widget;
	}
}
function buddy_classic_register_login_widget() {
	register_widget( 'buddy_classic_login_widget' );
}
add_action( 'widgets_init', 'buddy_classic_register_login_widget' );

?>