<?php
/**
 * The default template for displaying content. Used for both single and index/archive/search.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.0
 */
?>

	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		
		<!-- Title -->
		<header class="entry-header">
			
			<!-- Single blog post -->
			<?php if ( is_single() ) : ?>
			
				<h1 class="entry-title"><?php the_title(); ?></h1>

				<?php if ( ! buddy_classic_is_style( 'classic-306' ) ) : // The Classic (3.0) style shows the meta under the post. ?>
				<div class="entry-meta">
					
					<?php buddy_classic_entry_meta(); ?>
					
					<!-- reply link -->
					<?php if ( comments_open() ) : ?>
						<span class="comments-link">
							<?php comments_popup_link( '<span class="leave-reply">' . __( 'Leave a reply', 'buddy-classic' ) . '</span>', __( '1 Reply', 'buddy-classic' ), __( '% Replies', 'buddy-classic' ) ); ?>
						</span><!-- .comments-link -->
					<?php endif; // comments_open() ?>

				</div><!-- .entry-meta -->
				<?php endif; ?>

			<!-- all other templates -->
			<?php else : ?>
			
				<h1 class="entry-title">
					<a href="<?php the_permalink(); ?>" title="<?php echo esc_attr( sprintf( /* translators: %s: post title */ __( 'Permalink to %s', 'buddy-classic' ), the_title_attribute( 'echo=0' ) ) ); ?>" rel="bookmark"><?php the_title(); ?></a>
				</h1>

			<?php endif; // is_single() ?>

		</header><!-- .entry-header -->

		<!-- Search, Blog index, archives -->
		<?php if ( is_search() || is_archive() || is_home() ) : // Only display Excerpts for Search, Blog index, and archives ?>
		
			<?php if ( has_post_thumbnail() ) : ?>
				<a class="entry-post-thumbnail" href="<?php the_permalink(); ?>">
					<?php the_post_thumbnail( 'thumbnail' ); ?>
				</a>
			<?php endif; ?>

			<div class="<?php echo esc_attr( has_post_thumbnail() ? 'entry-content entry-summary entry-summary-thumbnail' : 'entry-content entry-summary' ); ?>">
				
				<?php the_excerpt(); ?>

				<footer class="entry-meta">

					<?php if ( buddy_classic_is_style( 'classic-306' ) ) : ?>
						<?php get_template_part( 'template-parts/classic-306/entry-meta' ); ?>
					<?php else : ?>

						<?php buddy_classic_entry_meta(); ?>
					
						<!-- reply link -->
						<?php if ( comments_open() ) : ?>
							<span class="comments-link">
								<?php comments_popup_link( '<span class="leave-reply">' . __( 'Leave a reply', 'buddy-classic' ) . '</span>', __( '1 Reply', 'buddy-classic' ), __( '% Replies', 'buddy-classic' ) ); ?>
							</span><!-- .comments-link -->
						<?php endif; // comments_open() ?>

					<?php endif; ?>

				</footer><!-- .entry-meta -->

			</div><!-- .entry-content -->
		
		<!-- all other templates -->
		<?php else : ?>
			
			<div class="entry-content">
				<?php the_content( __( 'Continue reading <span class="meta-nav">&rarr;</span>', 'buddy-classic' ) ); ?>
				<?php
				wp_link_pages(
					array(
						'before' => '<div class="page-links">' . __( 'Pages:', 'buddy-classic' ),
						'after'  => '</div>',
					)
				);
				?>
			</div><!-- .entry-content -->

			<footer class="entry-meta">

				<?php if ( buddy_classic_is_style( 'classic-306' ) && is_single() ) : ?>
					<?php get_template_part( 'template-parts/classic-306/entry-meta' ); ?>
				<?php else : ?>
					<?php edit_post_link( __( 'Edit', 'buddy-classic' ), '<span class="edit-link">', '</span>' ); ?>
				<?php endif; ?>

			</footer><!-- .entry-meta -->
		
		<?php endif; ?>


	</article><!-- #post -->
