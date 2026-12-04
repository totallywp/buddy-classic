<?php
/**
 * The main template file.
 *
 * This is the most generic template file in a WordPress theme
 * and one of the two required files for a theme (the other being style.css).
 * It is used to display a page when nothing more specific matches a query.
 * For example, it puts together the home page when no home.php file exists.
 *
 * Learn more: http://codex.wordpress.org/Template_Hierarchy
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.0
 */

get_header(); ?>

	<div id="primary" class="site-content">
		<div id="content" role="main">
		
		<!-- Display page title and content -->
	
		<?php
		if ( 'page' == get_option( 'show_on_front' ) && get_option( 'page_for_posts' ) && is_home() ) :
			the_post();
			$buddy_classic_page_for_posts_id = get_option( 'page_for_posts' );
			setup_postdata( get_page( $buddy_classic_page_for_posts_id ) );
			?>
			
			<article>

				<header class="entry-header">
					<h1 class="entry-title"><?php single_post_title(); ?></h1>
				</header>

				<div class="entry-content">
					<?php the_content(); ?>
				</div><!-- .entry-content -->

			</article>
		
			<?php
			rewind_posts();
endif;
		?>
					
		<!-- Display blog posts -->
		
		<?php if ( have_posts() ) : ?>

			<?php /* Start the Loop */ ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<?php get_template_part( 'content', get_post_format() ); ?>
			<?php endwhile; ?>

			<div class="pagination-below">
				<?php buddy_classic_pagination(); ?>
			</div>

		<?php else : ?>

			<article id="post-0" class="post no-results not-found">

			<?php
			if ( current_user_can( 'edit_posts' ) ) :
				// Show a different message to a logged-in user who can add posts.
				?>
				<header class="entry-header">
					<h1 class="entry-title"><?php esc_html_e( 'No posts to display', 'buddy-classic' ); ?></h1>
				</header>

				<div class="entry-content">
					<p><?php printf( wp_kses_post( /* translators: %s: URL of the new post screen */ __( 'Ready to publish your first post? <a href="%s">Get started here</a>.', 'buddy-classic' ) ), esc_url( admin_url( 'post-new.php' ) ) ); ?></p>
				</div><!-- .entry-content -->

				<?php
			else :
				// Show the default message to everyone else.
				?>
				<header class="entry-header">
					<h1 class="entry-title"><?php esc_html_e( 'Nothing Found', 'buddy-classic' ); ?></h1>
				</header>

				<div class="entry-content">
					<p><?php esc_html_e( 'Apologies, but no results were found. Perhaps searching will help find a related post.', 'buddy-classic' ); ?></p>
					<?php get_search_form(); ?>
				</div><!-- .entry-content -->
			<?php endif; // end current_user_can() check ?>

			</article><!-- #post-0 -->

		<?php endif; // end have_posts() check ?>

		</div><!-- #content -->
	</div><!-- #primary -->

<?php get_sidebar(); ?>
<?php get_footer(); ?>