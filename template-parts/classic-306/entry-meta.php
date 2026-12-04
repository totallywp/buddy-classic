<?php
/**
 * Post meta in the "Classic (3.0)" style: the BuddyBoss 3.0 wording
 * ("This entry was posted in ... on ... by ...") with the reply link on its
 * own line, under the post. Loaded by content.php in place of the default
 * meta, which sits under the title.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Translators: used between list items, there is a space after the comma.
$buddy_classic_categories = get_the_category_list( __( ', ', 'buddy-classic' ) );

// Translators: used between list items, there is a space after the comma.
$buddy_classic_tags = get_the_tag_list( '', __( ', ', 'buddy-classic' ) );

$buddy_classic_date = sprintf(
	'<a href="%1$s" title="%2$s" rel="bookmark"><time class="entry-date" datetime="%3$s">%4$s</time></a>',
	esc_url( get_permalink() ),
	esc_attr( get_the_time() ),
	esc_attr( get_the_date( 'c' ) ),
	esc_html( get_the_date() )
);

$buddy_classic_author = sprintf(
	'<span class="author vcard"><a class="url fn n" href="%1$s" title="%2$s" rel="author">%3$s</a></span>',
	esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ),
	/* translators: %s: author name. */
	esc_attr( sprintf( __( 'View all posts by %s', 'buddy-classic' ), get_the_author() ) ),
	esc_html( get_the_author() )
);

if ( $buddy_classic_tags ) {
	/* translators: 1: category list, 2: tag list, 3: date, 4: author name */
	$buddy_classic_meta = __( 'This entry was posted in %1$s and tagged %2$s on %3$s<span class="by-author"> by %4$s</span>.', 'buddy-classic' );
} elseif ( $buddy_classic_categories ) {
	/* translators: 1: category list, 2: tag list (unused), 3: date, 4: author name */
	$buddy_classic_meta = __( 'This entry was posted in %1$s on %3$s<span class="by-author"> by %4$s</span>.', 'buddy-classic' );
} else {
	/* translators: 1: category list (unused), 2: tag list (unused), 3: date, 4: author name */
	$buddy_classic_meta = __( 'This entry was posted on %3$s<span class="by-author"> by %4$s</span>.', 'buddy-classic' );
}

// The parts are escaped above (category and tag lists come from core).
echo wp_kses_post( sprintf( $buddy_classic_meta, $buddy_classic_categories, $buddy_classic_tags, $buddy_classic_date, $buddy_classic_author ) );

edit_post_link( __( 'Edit', 'buddy-classic' ), ' <span class="edit-link">', '</span>' );

if ( comments_open() ) : ?>
	<div class="comments-link">
		<?php comments_popup_link( '<span class="leave-reply">' . __( 'Leave a reply', 'buddy-classic' ) . '</span>', __( '1 Reply', 'buddy-classic' ), __( '% Replies', 'buddy-classic' ) ); ?>
	</div><!-- .comments-link -->
	<?php
endif;
