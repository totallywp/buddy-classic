<?php
/**
 * The homepage slideshow.
 *
 * Printed by buddy_classic_slides() while the theme runs Slides. Override it
 * by copying it to template-parts/slides.php in your child theme. The markup
 * (ids and classes) is what js/slider.js and the stylesheets expect, the same
 * as Buddy Extras printed.
 *
 * Available: $buddy_classic_slides_query (WP_Query of the slides).
 *
 * @package Buddy_Classic
 * @since 1.4.0
 *
 * @var WP_Query $buddy_classic_slides_query
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="slides-container">

	<div id="fwslider">
		<div class="slider_container">

			<?php
			while ( $buddy_classic_slides_query->have_posts() ) :
				$buddy_classic_slides_query->the_post();

				$buddy_classic_subtitle = (string) get_post_meta( get_the_ID(), '_subtitle', true );
				$buddy_classic_btn_text = (string) get_post_meta( get_the_ID(), '_text', true );
				$buddy_classic_btn_url  = (string) get_post_meta( get_the_ID(), '_url', true );
				?>

				<div class="slide">

					<?php the_post_thumbnail( BUDDY_CLASSIC_SLIDES_IMAGE_SIZE ); ?>

					<div class="slide_content">
						<div class="slide_content_wrap">

							<h4 class="title"><?php the_title(); ?></h4>

							<?php if ( '' !== $buddy_classic_subtitle ) : ?>
								<p class="description"><?php echo esc_html( $buddy_classic_subtitle ); ?></p>
							<?php endif; ?>

							<?php if ( '' !== $buddy_classic_btn_url && '' !== $buddy_classic_btn_text ) : ?>
								<p class="readmore"><a href="<?php echo esc_url( $buddy_classic_btn_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $buddy_classic_btn_text ); ?></a></p>
							<?php endif; ?>

						</div>
					</div>
				</div>

			<?php endwhile; ?>

		</div><!-- .slider_container -->
		<div class="timers"></div>
		<div class="slidePrev"><span></span></div>
		<div class="slideNext"><span></span></div>
	</div><!-- #fwslider -->

</div><!-- .slides-container -->
