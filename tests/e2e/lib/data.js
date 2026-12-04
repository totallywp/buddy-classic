// Test data created with WP-CLI. Every creator returns what a cleanup needs.

import { php } from './wp.js';

/**
 * Turns on registration and makes sure BuddyPress has Register and Activate
 * pages. Returns a function that undoes it.
 *
 * @returns {() => void}
 */
export function enableRegistration() {
	const saved = php(
		`$before = array( 'users_can_register' => get_option( 'users_can_register', null ), 'bp-pages' => get_option( 'bp-pages', null ), 'created' => array() );
		update_option( 'users_can_register', 1 );
		$pages = (array) get_option( 'bp-pages', array() );
		foreach ( array( 'register' => 'Register', 'activate' => 'Activate' ) as $key => $title ) {
			if ( empty( $pages[ $key ] ) || 'publish' !== get_post_status( $pages[ $key ] ) ) {
				$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $key ) );
				$pages[ $key ] = $id;
				$before['created'][] = $id;
			}
		}
		update_option( 'bp-pages', $pages );
		flush_rewrite_rules( false );
		return $before;`
	);
	return () => php(
		`foreach ( $args['created'] as $id ) { wp_delete_post( (int) $id, true ); }
		foreach ( array( 'users_can_register', 'bp-pages' ) as $k ) { if ( null === $args[ $k ] ) { delete_option( $k ); } else { update_option( $k, $args[ $k ] ); } }
		flush_rewrite_rules( false );
		return true;`,
		saved
	);
}

/**
 * A blog post with two approved comments and one page per page template.
 * Returns { post: { id, url, title }, pages: [{ id, url, template }], ids }.
 *
 * @param {string} tag Unique tag for titles.
 */
export function createContent(tag) {
	return php(
		`$author = 1;
		$post = wp_insert_post( array( 'post_title' => 'E2E post ' . $args, 'post_content' => '<p>Body of the end-to-end post ' . $args . '.</p><!--more--><p>Second paragraph.</p>', 'post_status' => 'publish', 'post_author' => $author ) );
		foreach ( array( 'First', 'Second' ) as $i => $word ) {
			wp_insert_comment( array( 'comment_post_ID' => $post, 'comment_author' => $word . ' Commenter', 'comment_author_email' => 'c' . $i . '@example.invalid', 'comment_content' => $word . ' comment ' . $args, 'comment_approved' => 1 ) );
		}
		$pages = array();
		$ids = array( $post );
		foreach ( array_merge( array( 'default' ), array_keys( wp_get_theme()->get_page_templates() ) ) as $tpl ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'E2E ' . $tpl . ' ' . $args, 'post_content' => '<p>Page content for ' . $tpl . '.</p>', 'post_status' => 'publish' ) );
			if ( 'default' !== $tpl ) { update_post_meta( $id, '_wp_page_template', $tpl ); }
			$pages[] = array( 'id' => $id, 'url' => wp_make_link_relative( get_permalink( $id ) ), 'template' => $tpl );
			$ids[] = $id;
		}
		return array( 'post' => array( 'id' => $post, 'url' => wp_make_link_relative( get_permalink( $post ) ), 'title' => get_the_title( $post ) ), 'pages' => $pages, 'ids' => $ids );`,
		tag
	);
}

/**
 * Deletes posts (any type) for good.
 *
 * @param {number[]} ids Post ids.
 */
export function deletePosts(ids) {
	php('foreach ( $args as $id ) { wp_delete_post( (int) $id, true ); } return true;', ids);
}

/**
 * A forum with one topic (by user 1) and one reply. Returns
 * { forum: { id, url }, topic: { id, url, title }, ids }.
 *
 * @param {string} tag Unique tag.
 */
export function createForum(tag) {
	return php(
		`$forum = bbp_insert_forum( array( 'post_title' => 'E2E forum ' . $args, 'post_content' => 'Forum for the end-to-end tests.' ) );
		$topic = bbp_insert_topic( array( 'post_parent' => $forum, 'post_title' => 'E2E topic ' . $args, 'post_content' => 'Topic body ' . $args, 'post_author' => 1 ), array( 'forum_id' => $forum ) );
		$reply = bbp_insert_reply( array( 'post_parent' => $topic, 'post_content' => 'Reply body ' . $args, 'post_author' => 1 ), array( 'forum_id' => $forum, 'topic_id' => $topic ) );
		return array(
			'forum' => array( 'id' => $forum, 'url' => wp_make_link_relative( get_permalink( $forum ) ) ),
			'topic' => array( 'id' => $topic, 'url' => wp_make_link_relative( get_permalink( $topic ) ), 'title' => get_the_title( $topic ) ),
			'ids' => array( $reply, $topic, $forum ),
		);`,
		tag
	);
}

/**
 * Deletes a forum and everything in it.
 *
 * @param {number} forumId Forum id.
 */
export function deleteForum(forumId) {
	php(
		`$ids = get_posts( array( 'post_type' => array( bbp_get_topic_post_type(), bbp_get_reply_post_type() ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_bbp_forum_id', 'meta_value' => (int) $args ) );
		foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
		wp_delete_post( (int) $args, true );
		return true;`,
		forumId
	);
}

/**
 * A public group created by a user. Returns { id, slug, url }.
 *
 * @param {number} creator User id.
 * @param {string} tag     Unique tag.
 */
export function createGroup(creator, tag) {
	return php(
		`$id = groups_create_group( array( 'creator_id' => (int) $args[0], 'name' => 'E2E group ' . $args[1], 'description' => 'Group for the end-to-end tests.', 'slug' => 'e2e-group-' . $args[1], 'status' => 'public', 'enable_forum' => 0 ) );
		groups_update_groupmeta( $id, 'total_member_count', 1 );
		groups_update_groupmeta( $id, 'invite_status', 'members' );
		$g = groups_get_group( $id );
		return array( 'id' => $id, 'slug' => $g->slug, 'url' => wp_make_link_relative( bp_get_group_url( $g ) ) );`,
		[creator, tag]
	);
}

/**
 * Makes two members friends.
 *
 * @param {number} a User id.
 * @param {number} b User id.
 */
export function makeFriends(a, b) {
	php('return friends_add_friend( (int) $args[0], (int) $args[1], true );', [a, b]);
}

/**
 * Posts an activity update as a user. Returns the activity id.
 *
 * @param {number} user    User id.
 * @param {string} content Text.
 */
export function postUpdate(user, content) {
	return php('return (int) bp_activity_post_update( array( "user_id" => (int) $args[0], "content" => $args[1] ) );', [user, content]);
}

/**
 * A slide with a featured image, subtitle and button. Returns { id, attachment }.
 *
 * @param {string} tag   Unique tag.
 * @param {string} image Path of an image file.
 */
export function createSlide(tag, image) {
	return php(
		`require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$id = wp_insert_post( array( 'post_type' => 'buddy_classic_slides', 'post_status' => 'publish', 'post_title' => 'E2E slide ' . $args[0] ) );
		update_post_meta( $id, '_subtitle', 'Slide subtitle ' . $args[0] );
		update_post_meta( $id, '_text', 'Learn more' );
		update_post_meta( $id, '_url', home_url( '/members/' ) );
		$tmp = wp_tempnam( 'e2e-slide.jpg' );
		copy( $args[1], $tmp );
		$att = media_handle_sideload( array( 'name' => 'e2e-slide-' . $args[0] . '.jpg', 'tmp_name' => $tmp ), $id );
		if ( is_wp_error( $att ) ) { throw new Exception( $att->get_error_message() ); }
		set_post_thumbnail( $id, $att );
		return array( 'id' => $id, 'attachment' => $att );`,
		[tag, image]
	);
}

/**
 * Deletes a slide and its image.
 *
 * @param {{id:number, attachment:number}} slide Slide.
 */
export function deleteSlide(slide) {
	php('wp_delete_attachment( (int) $args["attachment"], true ); wp_delete_post( (int) $args["id"], true ); return true;', slide);
}
