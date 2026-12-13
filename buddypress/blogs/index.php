<?php
/**
 * BuddyPress - Blogs
 *
 * Based on bp-legacy blogs/index.php (BuddyPress 12.0.0). The theme keeps
 * the tabs and the order filter in one bar, and the inline search form.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/**
 * Fires at the top of the blogs directory template file.
 *
 * @since 2.3.0
 */
do_action( 'bp_before_directory_blogs_page' );

/**
 * Fires before the display of the blogs.
 *
 * @since 1.5.0
 */
do_action( 'bp_before_directory_blogs' ); ?>

<div id="buddypress">
	<form action="" method="post" id="blogs-directory-form" class="dir-form">

		<?php
		/**
		 * Fires before the display of the blogs listing content.
		 *
		 * @since 1.1.0
		 */
		do_action( 'bp_before_directory_blogs_content' );
		?>

		<div id="blog-dir-search" class="dir-search" role="search">

			<?php bp_directory_blogs_search_form(); ?>

		</div><!-- #blog-dir-search -->

		<div id="template-notices" role="alert" aria-atomic="true">
			<?php
			/** This action is documented in bp-templates/bp-legacy/buddypress/activity/index.php */
			do_action( 'template_notices' );
			?>
		</div>

		<div class="item-list-tabs" aria-label="<?php esc_attr_e( 'Sites directory main navigation', 'buddy-classic' ); ?>" role="navigation">
			<ul>
				<li class="selected" id="blogs-all">
					<a href="<?php bp_blogs_directory_url(); ?>">
						<?php
						/* translators: %s: all blogs count */
						printf( esc_html__( 'All Sites %s', 'buddy-classic' ), '<span>' . esc_html( number_format_i18n( buddy_classic_count( bp_get_total_blog_count() ) ) ) . '</span>' );
						?>
					</a>
				</li>

				<?php if ( is_user_logged_in() && bp_get_total_blog_count_for_user( bp_loggedin_user_id() ) ) : ?>

					<li id="blogs-personal">
						<a href="<?php bp_loggedin_user_link( array( bp_get_blogs_slug() ) ); ?>">
							<?php
							/* translators: %s: current user blogs count */
							printf( esc_html__( 'My Sites %s', 'buddy-classic' ), '<span>' . esc_html( number_format_i18n( buddy_classic_count( bp_get_total_blog_count_for_user( bp_loggedin_user_id() ) ) ) ) . '</span>' );
							?>
						</a>
					</li>

				<?php endif; ?>

				<?php
				/**
				 * Fires inside the unordered list displaying blog types.
				 *
				 * @since 1.5.0
				 */
				do_action( 'bp_blogs_directory_blog_types' );
				?>

				<?php
				/**
				 * Fires inside the unordered list displaying blog sub-types.
				 *
				 * @since 1.5.0
				 */
				do_action( 'bp_blogs_directory_blog_sub_types' );
				?>

				<li id="blogs-order-select" class="last filter">

					<label for="blogs-order-by"><?php esc_html_e( 'Order By:', 'buddy-classic' ); ?></label>
					<select id="blogs-order-by">
						<option value="active"><?php esc_html_e( 'Last Active', 'buddy-classic' ); ?></option>
						<option value="newest"><?php esc_html_e( 'Newest', 'buddy-classic' ); ?></option>
						<option value="alphabetical"><?php esc_html_e( 'Alphabetical', 'buddy-classic' ); ?></option>

						<?php
						/**
						 * Fires inside the select input listing blogs orderby options.
						 *
						 * @since 1.2.0
						 */
						do_action( 'bp_blogs_directory_order_options' );
						?>

					</select>
				</li>

			</ul>
		</div><!-- .item-list-tabs -->

		<h2 class="bp-screen-reader-text">
			<?php
			/* translators: accessibility text */
			esc_html_e( 'Sites directory', 'buddy-classic' );
			?>
		</h2>

		<div id="blogs-dir-list" class="blogs dir-list">

			<?php bp_get_template_part( 'blogs/blogs-loop' ); ?>

		</div><!-- #blogs-dir-list -->

		<?php
		/**
		 * Fires inside and displays the blogs content.
		 *
		 * @since 1.1.0
		 */
		do_action( 'bp_directory_blogs_content' );
		?>

		<?php wp_nonce_field( 'directory_blogs', '_wpnonce-blogs-filter' ); ?>

		<?php
		/**
		 * Fires after the display of the blogs listing content.
		 *
		 * @since 1.1.0
		 */
		do_action( 'bp_after_directory_blogs_content' );
		?>

	</form><!-- #blogs-directory-form -->

	<?php
	/**
	 * Fires at the bottom of the blogs directory template file.
	 *
	 * @since 1.5.0
	 */
	do_action( 'bp_after_directory_blogs' );
	?>

</div>

<?php
/**
 * Fires at the bottom of the blogs directory template file.
 *
 * @since 2.3.0
 */
do_action( 'bp_after_directory_blogs_page' );
