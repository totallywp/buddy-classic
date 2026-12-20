<?php
/**
 * BuddyPress - Activity Post Form
 *
 * Based on bp-legacy activity/post-form.php (BuddyPress 12.0.0), plus the
 * Wall rules (who may post on a profile, from the Buddy Extras plugin) and a
 * place for the photo uploader (from the plugin that runs Photos), each when
 * the plugin is active. Also shown on the Photos tab of that plugin.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

// Read-only prefill of a mention from the "Public message" link; nothing is saved here.
$buddy_classic_mention = isset( $_GET['r'] ) ? sanitize_user( wp_unslash( $_GET['r'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only prefill, no state change.
?>

<?php if ( bp_is_group() || bp_is_current_component( 'activity' ) || buddy_classic_extras_is_photos_screen() ) : ?>

	<?php if ( ! is_user_logged_in() ) : ?>

		<div id="message">
			<p>
				<?php
				printf( wp_kses_post( /* translators: %s: login URL */ __( 'You need to <a href="%s" title="Log in">log in</a>', 'buddy-classic' ) ), esc_url( wp_login_url() ) );
				if ( bp_get_signup_allowed() ) {
					printf( wp_kses_post( /* translators: %s: registration URL */ __( ' or <a class="create-account" href="%s" title="Create an account">create an account</a>', 'buddy-classic' ) ), esc_url( bp_get_signup_page() ) );
				}
				esc_html_e( ' to post to this user\'s Wall.', 'buddy-classic' );
				?>
			</p>
		</div>

	<?php elseif ( ! bp_is_my_profile() && ( ! is_super_admin() && ! buddy_classic_is_admin() ) && ( bp_is_user() && ( buddy_classic_extras_active( 'wall' ) && function_exists( 'buddy_extras_wall_is_friend' ) && ! buddy_extras_wall_is_friend( bp_displayed_user_id() ) ) ) ) : ?>

		<div id="message" class="info">
			<p>
				<?php
				/* translators: %s: member name */
				printf( esc_html__( 'You and %s are not friends. Request friendship to post to their Wall.', 'buddy-classic' ), esc_html( bp_get_displayed_user_fullname() ) );
				?>
			</p>
		</div>

	<?php else : ?>

		<?php if ( is_user_logged_in() ) : ?>

			<?php if ( '' !== $buddy_classic_mention ) : ?>
				<div id="message" class="info">
					<p>
						<?php
						/* translators: %s: member name */
						printf( esc_html__( 'You are mentioning %s in a new update, this user will be sent a notification of your message.', 'buddy-classic' ), esc_html( bp_get_mentioned_user_display_name( $buddy_classic_mention ) ) );
						?>
					</p>
				</div>
			<?php endif; ?>

			<form action="<?php bp_activity_post_form_action(); ?>" method="post" id="whats-new-form" name="whats-new-form">

				<?php
				/**
				 * Fires before the activity post form.
				 *
				 * @since 1.2.0
				 */
				do_action( 'bp_before_activity_post_form' );
				?>

				<p class="activity-greeting">

					<?php if ( bp_is_group() ) : ?>

						<?php
						/* translators: 1: group name. 2: member name. */
						printf( esc_html__( "What's new in %1\$s, %2\$s?", 'buddy-classic' ), esc_html( bp_get_group_name() ), esc_html( bp_get_user_firstname( bp_get_loggedin_user_fullname() ) ) );
						?>

					<?php elseif ( bp_is_activity_directory() || ( bp_is_my_profile() && bp_is_user_activity() ) ) : ?>

						<?php
						/* translators: %s: member name */
						printf( esc_html__( "What's new, %s?", 'buddy-classic' ), esc_html( bp_get_user_firstname( bp_get_loggedin_user_fullname() ) ) );
						?>

					<?php elseif ( ! bp_is_my_profile() && bp_is_user_activity() ) : ?>

						<?php
						/* translators: %s: member name */
						printf( esc_html__( 'Write something to %s?', 'buddy-classic' ), esc_html( bp_get_displayed_user_fullname() ) );
						?>

					<?php else : ?>

						<?php
						/* translators: %s: member name */
						printf( esc_html__( 'Add a photo, %s', 'buddy-classic' ), esc_html( bp_get_user_firstname( bp_get_loggedin_user_fullname() ) ) );
						?>

					<?php endif; ?>

				</p>

				<div id="whats-new-icons">
					<?php
					/**
					 * Fires in the icon area of the post form. The plugin that runs
					 * Photos prints its "Add Photos" button here, and Buddy Extras
					 * the other tools.
					 *
					 * @since 1.0.0
					 */
					do_action( 'buddy_classic_activity_post_form_icons' );
					?>
					<div id="whats-new-pic-uploader"></div>
				</div><!-- #whats-new-icons -->

				<div id="whats-new-content">
					<div id="whats-new-textarea">
						<label for="whats-new" class="bp-screen-reader-text">
							<?php
							/* translators: accessibility text */
							esc_html_e( 'Post what\'s new', 'buddy-classic' );
							?>
						</label>
						<?php
						$buddy_classic_group_attr = bp_is_group() ? ' data-suggestions-group-id="' . esc_attr( (string) bp_get_current_group_id() ) . '"' : '';
						$buddy_classic_prefill    = '' !== $buddy_classic_mention ? '@' . $buddy_classic_mention . ' ' : '';
						?>
						<textarea class="bp-suggestions" name="whats-new" id="whats-new" cols="50" rows="10"<?php echo $buddy_classic_group_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built above. ?>><?php echo esc_textarea( $buddy_classic_prefill ); ?></textarea>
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
								<label for="whats-new-post-in"><?php esc_html_e( 'Post in:', 'buddy-classic' ); ?></label>
								<select id="whats-new-post-in" name="whats-new-post-in">
									<option selected="selected" value="0"><?php esc_html_e( 'My Profile', 'buddy-classic' ); ?></option>

									<?php
									if ( bp_has_groups( 'user_id=' . bp_loggedin_user_id() . '&type=alphabetical&max=100&per_page=100&populate_extras=0&update_meta_cache=0' ) ) :
										while ( bp_groups() ) :
											bp_the_group();
											?>

											<option value="<?php bp_group_id(); ?>"><?php bp_group_name(); ?></option>

											<?php
										endwhile;
									endif;
									?>

								</select>
							</li>
						</ul>
						</div> <!-- /.whats-new-select -->
							</div> <!-- /.whats-new-post-in-box -->

							<input type="hidden" id="whats-new-post-object" name="whats-new-post-object" value="groups" />

						<?php elseif ( bp_is_group_home() || bp_is_group_activity() ) : ?>

							<input type="hidden" id="whats-new-post-object" name="whats-new-post-object" value="groups" />
							<input type="hidden" id="whats-new-post-in" name="whats-new-post-in" value="<?php bp_group_id(); ?>" />

						<?php endif; ?>

						<?php
						/**
						 * Fires at the end of the activity post form markup.
						 *
						 * @since 1.2.0
						 */
						do_action( 'bp_activity_post_form_options' );
						?>

					</div><!-- #whats-new-options -->

					<div class="clearfix" id="whats-new-pic-preview">
						<div class="clearfix" id="whats-new-pic-preview-inner"></div>
					</div><!-- #whats-new-pic-preview -->

				</div><!-- #whats-new-content -->

				<?php wp_nonce_field( 'post_update', '_wpnonce_post_update' ); ?>
				<?php
				/**
				 * Fires after the activity post form.
				 *
				 * @since 1.2.0
				 */
				do_action( 'bp_after_activity_post_form' );
				?>

			</form><!-- #whats-new-form -->

		<?php endif; ?>

	<?php endif; ?>
<?php endif; ?>
