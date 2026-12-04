<?php

/**
 * BuddyPress - Activity Post Form
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

?>

<?php
global $buddy_classic_wall, $bp;

// Read-only prefill of a mention from the "Public message" link; nothing is saved here.
$buddy_classic_mention = isset( $_GET['r'] ) ? sanitize_user( wp_unslash( $_GET['r'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only prefill, no state change.
?>

<?php if ( bp_is_group() || bp_is_current_component( 'activity' ) ) : ?>

	<?php if ( ! is_user_logged_in() ) : ?>

		<div id="message">
			<p><?php printf( wp_kses_post( __( 'You need to <a href="%s" title="Log in">log in</a>', 'buddy-classic' ) ), esc_url( wp_login_url() ) ); ?><?php if ( bp_get_signup_allowed() ) :
				?><?php printf( wp_kses_post( __( ' or <a class="create-account" href="%s" title="Create an account">create an account</a>', 'buddy-classic' ) ), esc_url( bp_get_signup_page() ) ); ?><?php endif; ?><?php esc_html_e( ' to post to this user\'s Wall.', 'buddy-classic' ); ?></p>
		</div>

	<?php elseif ( ! bp_is_my_profile() && ( ! is_super_admin() && ! buddy_classic_is_admin() ) && ( bp_is_user() && ( BUDDY_CLASSIC_WALL_ENABLED && ! $buddy_classic_wall->is_friend( $bp->displayed_user->id ) ) ) ) :?>

		<div id="message" class="info">
			<p><?php printf( esc_html__( 'You and %s are not friends. Request friendship to post to their Wall.', 'buddy-classic' ), esc_html( bp_get_displayed_user_fullname() ) ) ?></p>
		</div>

	<?php else : ?>

		<?php if ( is_user_logged_in() ) : ?>

			<?php if ( '' !== $buddy_classic_mention ) : ?>
				<div id="message" class="info">
					<p><?php printf( esc_html__( 'You are mentioning %s in a new update, this user will be sent a notification of your message.', 'buddy-classic' ), esc_html( bp_get_mentioned_user_display_name( $buddy_classic_mention ) ) ) ?></p>
				</div>
			<?php endif; ?>

			<form action="<?php bp_activity_post_form_action(); ?>" method="post" id="whats-new-form" name="whats-new-form" role="complementary">

			<?php do_action( 'bp_before_activity_post_form' ); ?>

				<p class="activity-greeting">

					<?php if ( bp_is_group() ) : ?>

						<?php printf( esc_html__( "What's new in %1\$s, %2\$s?", 'buddy-classic' ), esc_html( bp_get_group_name() ), esc_html( bp_get_user_firstname() ) );?>

					<?php elseif ( bp_is_page( bp_get_activity_slug() ) || bp_is_my_profile() && bp_is_user_activity() ) : ?>

						<?php printf( esc_html__( "What's new, %s?", 'buddy-classic' ), esc_html( bp_get_user_firstname() ) );?>

					<?php elseif ( ! bp_is_my_profile() && bp_is_user_activity() ) : ?>

						<?php printf( esc_html__( 'Write something to %s?', 'buddy-classic' ), esc_html( bp_get_displayed_user_fullname() ) );?>

					<?php else : ?>

						<?php printf( esc_html__( 'Add a photo, %s', 'buddy-classic' ), esc_html( bp_get_user_firstname() ) );?>

					<?php endif; ?>

				</p>

				<div id="whats-new-icons">
					<?php if ( BUDDY_CLASSIC_PICS_ENABLED ) : ?>
						<div id="whats-new-pic"><?php esc_html_e( 'Add Photo', 'buddy-classic' ); ?></div>
						<div class="buddyboss-pics-progress">
							<div class="buddyboss-pics-progress-value">0%</div>
							<progress class="buddyboss-pics-progress-bar" value="0" max="100"></progress>
						</div>
					<?php endif; ?>
					<div id="whats-new-pic-uploader"></div>
				</div><!-- #whats-new-icons -->

				<div id="whats-new-content">
					<div id="whats-new-textarea">
						<textarea name="whats-new" id="whats-new" cols="50" rows="10"><?php if ( '' !== $buddy_classic_mention ) :
							?>@<?php echo esc_attr( $buddy_classic_mention ); ?> <?php endif; ?></textarea>
					</div>

					<div id="whats-new-options">
						<div id="whats-new-submit">
							<button type="submit" name="aw-whats-new-submit" id="aw-whats-new-submit"><?php esc_html_e( 'Post Update', 'buddy-classic' ); ?></button>
						</div>

						<?php if ( bp_is_active( 'groups' ) && ! bp_is_my_profile() && ! bp_is_group() && ! bp_is_user_activity() ) : ?>

							<div id="whats-new-post-in-box">

								<div class="whats-new-select no-ajax" id="filter">
						<ul>
							<li id="members-order-select" class="last filter">
								<label for="members-order-by"><?php esc_html_e( 'Post in:', 'buddy-classic' ); ?></label>
								<select id="whats-new-post-in" name="whats-new-post-in">
									<option selected="selected" value="0"><?php esc_html_e( 'My Profile', 'buddy-classic' ); ?></option>

									<?php if ( bp_has_groups( 'user_id=' . bp_loggedin_user_id() . '&type=alphabetical&max=100&per_page=100&populate_extras=0' ) ) :
										while ( bp_groups() ) :
											bp_the_group(); ?>

											<option value="<?php bp_group_id(); ?>"><?php bp_group_name(); ?></option>

										<?php endwhile;
									endif; ?>

								</select>
							</li>
						</ul>
						</div> <!-- /.whats-new-select -->
							</div> <!-- /.whats-new-post-in-box -->

							<input type="hidden" id="whats-new-post-object" name="whats-new-post-object" value="groups" />

						<?php elseif ( bp_is_group_home() ) : ?>

							<input type="hidden" id="whats-new-post-object" name="whats-new-post-object" value="groups" />
							<input type="hidden" id="whats-new-post-in" name="whats-new-post-in" value="<?php bp_group_id(); ?>" />

						<?php endif; ?>

						<?php do_action( 'bp_activity_post_form_options' ); ?>

					</div><!-- #whats-new-options -->

					<div class="clearfix" id="whats-new-pic-preview">
						<div class="clearfix" id="whats-new-pic-preview-inner"></div>
					</div><!-- #whats-new-pic-preview -->

				</div><!-- #whats-new-content -->

				<?php wp_nonce_field( 'post_update', '_wpnonce_post_update' ); ?>
				<?php do_action( 'bp_after_activity_post_form' ); ?>

			</form><!-- #whats-new-form -->

		<?php endif; ?>

	<?php endif; ?>
<?php endif; ?>
