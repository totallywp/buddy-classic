<?php
/**
 * The template used for displaying page content in page.php
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.0
 */
?>

<?php
/**
 * Get page title & content
 */
global $bp;

$buddy_classic_custom_title   = false;
$buddy_classic_custom_content = false;

$buddy_classic_bp_title = get_the_title();

if ( bp_is_directory() ) {
	foreach ( (array) $bp->pages as $buddy_classic_page_key => $buddy_classic_bp_page ) {
		if ( is_page( $buddy_classic_page_key ) ) {
			$buddy_classic_page_id = $buddy_classic_bp_page->id;

			$buddy_classic_page_query = new WP_query(
				array(
					'post_type' => 'page',
					'page_id'   => $buddy_classic_page_id,
				)
			);

			while ( $buddy_classic_page_query->have_posts() ) {
					$buddy_classic_page_query->the_post();

					$buddy_classic_custom_title   = get_the_title();
					$buddy_classic_custom_content = wpautop( get_the_content() );
			}

			wp_reset_postdata();
		}
	}

	// If we have a custom title and need to grab a BP title button
	if ( false != $buddy_classic_custom_title && false != strpos( $buddy_classic_bp_title, '&nbsp;<a' ) ) {
		$buddy_classic_bp_title_parts = explode( '&nbsp;<a', $buddy_classic_bp_title, 2 );

		$buddy_classic_custom_title .= '&nbsp;<a' . $buddy_classic_bp_title_parts[1];
	}
}

// Fall back to BP generated title if we didn't grab a custom one above
if ( ! $buddy_classic_custom_title ) {
	$buddy_classic_custom_title = $buddy_classic_bp_title;
}
?>

		<header class="entry-header">
			<h1 class="entry-title">
				<?php echo wp_kses_post( $buddy_classic_custom_title ); ?>
			</h1>
		</header>

		<div class="entry-content">
			<?php
			if ( $buddy_classic_custom_content ) {
				echo wp_kses_post( $buddy_classic_custom_content );}
			?>

			<?php the_content(); ?>
		</div><!-- .entry-content -->

		<footer class="entry-meta">
			<?php edit_post_link( __( 'Edit', 'buddy-classic' ), '<span class="edit-link">', '</span>' ); ?>
		</footer><!-- .entry-meta -->

