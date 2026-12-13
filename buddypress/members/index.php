<?php
/**
 * BuddyPress - Members
 *
 * Based on bp-legacy members/index.php (BuddyPress 12.0.0). The theme keeps
 * the tabs and the order filter in one bar, and the inline search form.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/**
 * Fires at the top of the members directory template file.
 *
 * @since 1.5.0
 */
do_action( 'bp_before_directory_members_page' ); ?>

<div id="buddypress">

	<?php
	/**
	 * Fires before the display of the members.
	 *
	 * @since 1.1.0
	 */
	do_action( 'bp_before_directory_members' );
	?>

	<?php
	/**
	 * Fires before the display of the members content.
	 *
	 * @since 1.1.0
	 */
	do_action( 'bp_before_directory_members_content' );
	?>

	<div id="members-dir-search" class="dir-search" role="search">
		<?php bp_directory_members_search_form(); ?>
	</div><!-- #members-dir-search -->

	<?php
	/**
	 * Fires before the display of the members list tabs.
	 *
	 * @since 1.8.0
	 */
	do_action( 'bp_before_directory_members_tabs' );
	?>

	<form action="" method="post" id="members-directory-form" class="dir-form">

		<div class="item-list-tabs" aria-label="<?php esc_attr_e( 'Members directory main navigation', 'buddy-classic' ); ?>" role="navigation">
			<ul>
				<li class="selected" id="members-all">
					<a href="<?php bp_members_directory_permalink(); ?>">
						<?php
						/* translators: %s: number of members */
						printf( esc_html__( 'All Members %s', 'buddy-classic' ), '<span>' . esc_html( number_format_i18n( buddy_classic_count( bp_get_total_member_count() ) ) ) . '</span>' );
						?>
					</a>
				</li>

				<?php if ( is_user_logged_in() && bp_is_active( 'friends' ) && bp_get_total_friend_count( bp_loggedin_user_id() ) ) : ?>
					<li id="members-personal">
						<a href="<?php bp_loggedin_user_link( array( bp_get_friends_slug(), 'my-friends' ) ); ?>">
							<?php
							/* translators: %s: number of friends */
							printf( esc_html__( 'My Friends %s', 'buddy-classic' ), '<span>' . esc_html( number_format_i18n( buddy_classic_count( bp_get_total_friend_count( bp_loggedin_user_id() ) ) ) ) . '</span>' );
							?>
						</a>
					</li>
				<?php endif; ?>

				<?php
				/**
				 * Fires inside the members directory member types.
				 *
				 * @since 1.2.0
				 */
				do_action( 'bp_members_directory_member_types' );
				?>

				<?php
				/**
				 * Fires inside the members directory member sub-types.
				 *
				 * @since 1.5.0
				 */
				do_action( 'bp_members_directory_member_sub_types' );
				?>

				<li id="members-order-select" class="last filter">
					<label for="members-order-by"><?php esc_html_e( 'Order By:', 'buddy-classic' ); ?></label>
					<select id="members-order-by">
						<option value="active"><?php esc_html_e( 'Last Active', 'buddy-classic' ); ?></option>
						<option value="newest"><?php esc_html_e( 'Newest Registered', 'buddy-classic' ); ?></option>

						<?php if ( bp_is_active( 'xprofile' ) ) : ?>
							<option value="alphabetical"><?php esc_html_e( 'Alphabetical', 'buddy-classic' ); ?></option>
						<?php endif; ?>

						<?php
						/**
						 * Fires inside the members directory member order options.
						 *
						 * @since 1.2.0
						 */
						do_action( 'bp_members_directory_order_options' );
						?>
					</select>
				</li>

			</ul>
		</div><!-- .item-list-tabs -->

		<h2 class="bp-screen-reader-text">
			<?php
			/* translators: accessibility text */
			esc_html_e( 'Members directory', 'buddy-classic' );
			?>
		</h2>

		<div id="members-dir-list" class="members dir-list">
			<?php bp_get_template_part( 'members/members-loop' ); ?>
		</div><!-- #members-dir-list -->

		<?php
		/**
		 * Fires and displays the members content.
		 *
		 * @since 1.1.0
		 */
		do_action( 'bp_directory_members_content' );
		?>

		<?php wp_nonce_field( 'directory_members', '_wpnonce-member-filter' ); ?>

		<?php
		/**
		 * Fires after the display of the members content.
		 *
		 * @since 1.1.0
		 */
		do_action( 'bp_after_directory_members_content' );
		?>

	</form><!-- #members-directory-form -->

	<?php
	/**
	 * Fires after the display of the members.
	 *
	 * @since 1.1.0
	 */
	do_action( 'bp_after_directory_members' );
	?>

</div><!-- #buddypress -->

<?php
/**
 * Fires at the bottom of the members directory template file.
 *
 * @since 1.5.0
 */
do_action( 'bp_after_directory_members_page' );
