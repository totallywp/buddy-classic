<?php do_action( 'bp_before_directory_blogs' ); ?>

<div id="buddypress">
	<form action="" method="post" id="blogs-directory-form" class="dir-form">

		<?php do_action( 'bp_before_directory_blogs_content' ); ?>

		<div id="blog-dir-search" class="dir-search" role="search">

			<?php bp_directory_blogs_search_form(); ?>

		</div><!-- #blog-dir-search -->

		<div class="item-list-tabs" role="navigation">
			<ul>
				<li class="selected" id="blogs-all"><a href="<?php bp_root_domain(); ?>/<?php bp_blogs_root_slug(); ?>"><?php printf( wp_kses_post( __( 'All Sites <span>%s</span>', 'buddy-classic' ) ), esc_html( number_format_i18n( bp_get_total_blog_count() ) ) ); ?></a></li>

				<?php if ( is_user_logged_in() && bp_get_total_blog_count_for_user( bp_loggedin_user_id() ) ) : ?>

					<li id="blogs-personal"><a href="<?php echo esc_url( bp_loggedin_user_domain() . bp_get_blogs_slug() ); ?>"><?php printf( wp_kses_post( __( 'My Sites <span>%s</span>', 'buddy-classic' ) ), esc_html( number_format_i18n( bp_get_total_blog_count_for_user( bp_loggedin_user_id() ) ) ) ); ?></a></li>

				<?php endif; ?>

				<?php do_action( 'bp_blogs_directory_blog_types' ); ?>

				<?php do_action( 'bp_blogs_directory_blog_sub_types' ); ?>

				<li id="blogs-order-select" class="last filter">

					<label for="blogs-order-by"><?php esc_html_e( 'Order By:', 'buddy-classic' ); ?></label>
					<select id="blogs-order-by">
						<option value="active"><?php esc_html_e( 'Last Active', 'buddy-classic' ); ?></option>
						<option value="newest"><?php esc_html_e( 'Newest', 'buddy-classic' ); ?></option>
						<option value="alphabetical"><?php esc_html_e( 'Alphabetical', 'buddy-classic' ); ?></option>

						<?php do_action( 'bp_blogs_directory_order_options' ); ?>

					</select>
				</li>

			</ul>
		</div><!-- .item-list-tabs -->

		<div id="blogs-dir-list" class="blogs dir-list">

			<?php bp_get_template_part( 'blogs/blogs-loop' ); ?>

		</div><!-- #blogs-dir-list -->

		<?php do_action( 'bp_directory_blogs_content' ); ?>

		<?php wp_nonce_field( 'directory_blogs', '_wpnonce-blogs-filter' ); ?>

		<?php do_action( 'bp_after_directory_blogs_content' ); ?>

	</form><!-- #blogs-directory-form -->

	<?php do_action( 'bp_after_directory_blogs' ); ?>

</div>