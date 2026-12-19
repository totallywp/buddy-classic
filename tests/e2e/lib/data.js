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

/**
 * Removes everything the tests create that a stopped or failed run may have
 * left behind: members whose login starts with "e2e" (with what they posted),
 * pending sign-ups, groups with an "e2e-group-" slug and posts of any type
 * whose title starts with "E2E " (attachments: "e2e-"), activity starting with "E2E ", and the
 * nav menus named "E2E menu", the
 * BuddyBoss 3.x values migration.spec.js seeds (only while they still hold
 * its values). Global setup calls it before saving the state, and global
 * teardown after every run.
 * Returns what it removed, by kind.
 */
export function sweepTestData() {
	return php(
		`global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$done = array( 'users' => 0, 'signups' => 0, 'groups' => 0, 'posts' => 0 );
		$like = $wpdb->esc_like( 'e2e' ) . '%';
		$users = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_login LIKE %s AND ID > 2", $like ) );
		foreach ( $users as $id ) {
			$id = (int) $id;
			if ( function_exists( 'groups_get_groups' ) ) {
				$g = groups_get_groups( array( 'user_id' => $id, 'per_page' => 100, 'show_hidden' => true ) );
				foreach ( $g['groups'] as $group ) { if ( (int) $group->creator_id === $id ) { groups_delete_group( $group->id ); $done['groups']++; } }
			}
			foreach ( get_posts( array( 'author' => $id, 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $p ) { wp_delete_post( $p, true ); $done['posts']++; }
			foreach ( get_posts( array( 'author' => $id, 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $p ) { wp_delete_attachment( $p, true ); }
			if ( function_exists( 'bp_core_delete_existing_avatar' ) ) { bp_core_delete_existing_avatar( array( 'item_id' => $id, 'object' => 'user' ) ); }
			wp_delete_user( $id );
			$done['users']++;
		}
		if ( function_exists( 'buddypress' ) && ! empty( buddypress()->members->table_name_signups ) ) {
			$done['signups'] = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE user_login LIKE %s', buddypress()->members->table_name_signups, $like ) );
		}
		if ( function_exists( 'groups_delete_group' ) ) {
			$table = buddypress()->groups->table_name;
			foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE slug LIKE %s', $table, $wpdb->esc_like( 'e2e-group-' ) . '%' ) ) as $gid ) { groups_delete_group( (int) $gid ); $done['groups']++; }
		}
		$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type FROM {$wpdb->posts} WHERE ( post_title LIKE %s AND post_type <> 'revision' ) OR ( post_type = 'attachment' AND post_title LIKE %s )", $wpdb->esc_like( 'E2E ' ) . '%', $wpdb->esc_like( 'e2e-' ) . '%' ) );
		foreach ( $posts as $p ) {
			if ( 'attachment' === $p->post_type ) { wp_delete_attachment( (int) $p->ID, true ); }
			else {
				$thumb = get_post_thumbnail_id( (int) $p->ID );
				if ( $thumb && 'buddy_classic_slides' === $p->post_type ) { wp_delete_attachment( $thumb, true ); }
				wp_delete_post( (int) $p->ID, true );
			}
			$done['posts']++;
		}
		// What migration.spec.js seeds as BuddyBoss 3.x data and what the
		// migration copies from it, removed only where it still holds the
		// spec's own values.
		$markers = array( 'boss_header_bg_color' => '#123456', 'buddy_classic_header_bg_color' => '#123456', 'boss_links_color' => '#654321', 'buddy_classic_links_color' => '#654321' );
		foreach ( $markers as $k => $v ) { if ( get_option( $k ) === $v ) { delete_option( $k ); $done['options'] = ( isset( $done['options'] ) ? $done['options'] : 0 ) + 1; } }
		$old = get_option( 'theme_mods_buddyboss-3.1.3' );
		if ( is_array( $old ) && isset( $old['boss_link_facebook'] ) && 'https://example.com/e2e-facebook' === $old['boss_link_facebook'] ) { delete_option( 'theme_mods_buddyboss-3.1.3' ); $done['options'] = ( isset( $done['options'] ) ? $done['options'] : 0 ) + 1; }
		// The same for BuddyBoss 4.3.4 (its Custom CSS ends up in Additional CSS).
		$old = get_option( 'theme_mods_buddyboss-4.3.4' );
		if ( is_array( $old ) && isset( $old['boss_link_facebook'] ) && 'https://example.com/e2e-facebook-4x' === $old['boss_link_facebook'] ) { delete_option( 'theme_mods_buddyboss-4.3.4' ); $done['options'] = ( isset( $done['options'] ) ? $done['options'] : 0 ) + 1; }
		foreach ( get_posts( array( 'post_type' => 'custom_css', 'post_status' => 'any', 'numberposts' => -1, 's' => 'e2e-bb4' ) ) as $css ) {
			if ( false === strpos( $css->post_content, 'e2e-bb4' ) || ! class_exists( 'Buddy_Classic_Migration' ) ) { continue; }
			$rest = $css->post_content;
			foreach ( array( '.site-header { outline: 3px solid rgb(1, 2, 3); } /* e2e-bb4 */', '#e2e-bb4-before-header { outline: 2px solid rgb(4, 5, 6); }' ) as $seeded ) {
				$rest = str_replace( Buddy_Classic_Migration::CUSTOM_CSS_HEADER . "\n" . $seeded . "\n", '', $rest );
			}
			$rest = trim( $rest );
			if ( '' === $rest ) { wp_delete_post( $css->ID, true ); } else { wp_update_post( array( 'ID' => $css->ID, 'post_content' => $rest ) ); }
			$done['options'] = ( isset( $done['options'] ) ? $done['options'] : 0 ) + 1;
		}
		// The temporary BuddyBoss 4.x child theme of migration.spec.js.
		foreach ( (array) glob( get_theme_root() . '/e2e-bb4-child-*', GLOB_ONLYDIR ) as $dir ) {
			$slug = basename( $dir );
			if ( get_stylesheet() !== $slug ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
				$GLOBALS['wp_filesystem']->delete( $dir, true );
				delete_option( 'theme_mods_' . $slug );
				$p = wp_get_custom_css_post( $slug );
				if ( $p ) { wp_delete_post( $p->ID, true ); }
				$done['themes'] = ( isset( $done['themes'] ) ? $done['themes'] : 0 ) + 1;
			}
		}
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( 'theme_mods_e2e-bb4-child-' ) . '%' ) ) as $o ) {
			if ( ! wp_get_theme( substr( $o, strlen( 'theme_mods_' ) ) )->exists() ) { delete_option( $o ); }
		}
		$mods = get_option( 'theme_mods_buddy-classic' );
		if ( is_array( $mods ) && isset( $mods['buddy_classic_link_facebook'] ) && 'https://example.com/e2e-facebook' === $mods['buddy_classic_link_facebook'] ) {
			unset( $mods['buddy_classic_link_facebook'] );
			if ( isset( $mods['buddy_classic_logo'] ) && false !== strpos( $mods['buddy_classic_logo'], '/images/avatar-group.png' ) ) { unset( $mods['buddy_classic_logo'] ); }
			update_option( 'theme_mods_buddy-classic', $mods );
			$done['options'] = ( isset( $done['options'] ) ? $done['options'] : 0 ) + 1;
		}
		if ( function_exists( 'bp_activity_delete' ) ) {
			$acts = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE content LIKE %s', buddypress()->activity->table_name, $wpdb->esc_like( 'E2E ' ) . '%' ) );
			foreach ( $acts as $aid ) { bp_activity_delete( array( 'id' => (int) $aid ) ); }
			$done['activity'] = count( $acts );
		}
		foreach ( wp_get_nav_menus() as $m ) { if ( 0 === strpos( $m->name, 'E2E menu' ) ) { wp_delete_nav_menu( $m->term_id ); $done['menus'] = ( isset( $done['menus'] ) ? $done['menus'] : 0 ) + 1; } }
		wp_cache_flush();
		return $done;`
	);
}

/**
 * Puts the site into the state the tests expect, whatever the owner last
 * switched (global setup calls it after saving the state, so teardown undoes
 * it): members may create groups, no bbPress flood delay, and of the modules of
 * the installed Buddy Extras those on that these tests look at, every other
 * one off (Reactions, for one, takes the place of the Like button). Then creates the shared layout fixtures that
 * layout.spec.js uses in every project, so the layout pass needs no WP-CLI
 * call of its own:
 *
 * - member: a member with a profile ({ id, url });
 * - page: a page with the default template whose right sidebar starts with
 *   a block Search widget ({ id, url });
 * - blog: the posts page (or the home page when it shows the posts);
 * - menu: a top-level primary menu item with children ({ item, child }):
 *   the site's own when it has one, else an "E2E menu" assigned for the run;
 * - slide: a homepage slide (`createSlide`).
 *
 * @param {string} image Path of an image file for the slide.
 */
export function prepareSite(image) {
	const tag = Date.now().toString(36);
	return php(
		`require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$tag = $args[0];
		update_option( 'bp_restrict_group_creation', 0 );
		update_option( '_bbp_throttle_time', 0 );
		$s = get_option( 'bc_extras_settings', array() );
		$on = array( 'wall', 'photos', 'slides', 'edit_activity', 'tabs' );
		$switches = array();
		foreach ( array_keys( buddy_extras_modules() ) as $m ) { $switches[ $m ] = in_array( $m, $on, true ); }
		update_option( 'bc_extras_settings', array_merge( is_array( $s ) ? $s : array(), $switches ) );
		// Member.
		$login = 'e2el' . $tag;
		$id = wp_insert_user( array( 'user_login' => $login, 'user_pass' => wp_generate_password(), 'user_email' => $login . '@example.invalid', 'display_name' => 'E2E ' . $login, 'role' => 'subscriber' ) );
		if ( is_wp_error( $id ) ) { throw new Exception( $id->get_error_message() ); }
		xprofile_set_field_data( 1, $id, 'E2E ' . $login );
		bp_update_user_last_activity( $id );
		$out = array( 'member' => array( 'id' => $id, 'login' => $login, 'url' => wp_make_link_relative( untrailingslashit( bp_members_get_user_url( $id ) ) ) ) );
		// Page with a block Search widget at the top of its sidebar.
		$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'E2E layout page ' . $tag, 'post_content' => '<p>Layout page.</p>' ) );
		$blocks = get_option( 'widget_block', array() );
		$blocks = is_array( $blocks ) ? $blocks : array();
		$n = max( array_merge( array( 1 ), array_filter( array_keys( $blocks ), 'is_int' ) ) ) + 1;
		$blocks[ $n ] = array( 'content' => '<!-- wp:search {"label":"Search","buttonText":"Search"} /-->' );
		update_option( 'widget_block', $blocks );
		$sw = wp_get_sidebars_widgets();
		$sw['sidebar'] = array_merge( array( 'block-' . $n ), (array) ( $sw['sidebar'] ?? array() ) );
		wp_set_sidebars_widgets( $sw );
		$out['page'] = array( 'id' => $page, 'url' => wp_make_link_relative( get_permalink( $page ) ) );
		$out['blog'] = ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_for_posts' ) ) ? wp_make_link_relative( get_permalink( (int) get_option( 'page_for_posts' ) ) ) : '/';
		// Primary menu item with children.
		$menu = null;
		$locations = get_nav_menu_locations();
		if ( ! empty( $locations['primary-menu'] ) ) {
			$items = (array) wp_get_nav_menu_items( $locations['primary-menu'] );
			foreach ( $items as $parent ) {
				if ( (int) $parent->menu_item_parent ) { continue; }
				foreach ( $items as $child ) {
					if ( (int) $child->menu_item_parent === (int) $parent->ID ) { $menu = array( 'item' => (int) $parent->ID, 'child' => $child->title ); break 2; }
				}
			}
		}
		if ( ! $menu ) {
			$mid = wp_create_nav_menu( 'E2E menu ' . $tag );
			$p = wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => 'E2E parent', 'menu-item-url' => home_url( '/members/' ), 'menu-item-status' => 'publish' ) );
			foreach ( array( 'E2E child one', 'E2E child two' ) as $t ) {
				wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $t, 'menu-item-url' => home_url( '/groups/' ), 'menu-item-status' => 'publish', 'menu-item-parent-id' => $p ) );
			}
			$locations['primary-menu'] = $mid;
			set_theme_mod( 'nav_menu_locations', $locations );
			$menu = array( 'item' => (int) $p, 'child' => 'E2E child one', 'menu' => $mid );
		}
		$out['menu'] = $menu;
		// Slide.
		$slide = wp_insert_post( array( 'post_type' => 'buddy_classic_slides', 'post_status' => 'publish', 'post_title' => 'E2E layout slide ' . $tag ) );
		$tmp = wp_tempnam( 'e2e-slide.jpg' );
		copy( $args[1], $tmp );
		$att = media_handle_sideload( array( 'name' => 'e2e-layout-slide-' . $tag . '.jpg', 'tmp_name' => $tmp ), $slide );
		if ( ! is_wp_error( $att ) ) { set_post_thumbnail( $slide, $att ); }
		$out['slide'] = array( 'id' => $slide, 'attachment' => is_wp_error( $att ) ? 0 : $att );
		return $out;`,
		[tag, image]
	);
}
