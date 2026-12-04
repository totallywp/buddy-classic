<?php
/**
 * The template for displaying BuddyBoss slides.
 * Slides post type is registered at /inc/slides/slides-loader.php
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.1
 */
?>	

<?php
$buddy_classic_slides_query = new WP_Query( 'post_type=buddy_classic_slides&posts_per_page=-1' );
// Check if we have posts from buddy_classic_slides post type
if ( $buddy_classic_slides_query->have_posts() ) {
	?>

	<script type="text/javascript">
		jQuery( window ).on( 'load', function () {
			new fwslider().init( {
				duration: 1000, /* Fade speed (milliseconds) */
				pause: 6000 /* Pause between slides (milliseconds) */
			} );
		} );
	</script>

	<div class="buddyboss_slides_container">

		<div id="fwslider">
			<div class="slider_container">

			<?php
			while ( $buddy_classic_slides_query->have_posts() ) {
				$buddy_classic_slides_query->the_post();
				?>
			
				<div class="slide"> 
									   
					<?php the_post_thumbnail( 'buddy_classic_slides' ); ?>

					<div class="slide_content">
						<div class="slide_content_wrap">
							
							<!-- display Title -->
							<h4 class="title"><?php the_title(); ?></h4>

							<!-- display Subtitle, if entered -->
							<?php $buddy_classic_subtitle = get_post_meta( $post->ID, '_subtitle', true ); ?>
							<?php
							if ( ! empty( $buddy_classic_subtitle ) ) {
								echo '<p class="description">' . esc_html( $buddy_classic_subtitle ) . '</p>';
							}
							?>

							<!-- display Learn More button, if entered -->
							<?php $buddy_classic_learnmore_text = get_post_meta( $post->ID, '_text', true ); ?>
							<?php $buddy_classic_learnmore_url = get_post_meta( $post->ID, '_url', true ); ?>
							<?php
							if ( ! empty( $buddy_classic_learnmore_url ) && ! empty( $buddy_classic_learnmore_text ) ) {
								echo '<p class="readmore"><a href="' . esc_url( $buddy_classic_learnmore_url ) . '" target="_blank" rel="noopener">' . esc_html( $buddy_classic_learnmore_text ) . '</a></p>';
							}
							?>

						</div>
					</div>
				</div>
						
				<?php
			}
			?>

			</div><!-- /slider_container -->
			<div class="timers"></div>
			<div class="slidePrev"><span></span></div>
			<div class="slideNext"><span></span></div>
		</div><!-- /fwslider -->

	</div><!-- /slider_container -->

	<?php
}
?>
