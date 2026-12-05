<?php
/**
 * Search
 *
 * Based on the bbPress 2.6 default form-search.php. The theme keeps its own
 * form id and the placeholder. The label is screen-reader text and sits next
 * to the field, not around it, so hiding the label does not hide the field.
 *
 * @package bbPress
 * @subpackage Theme
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

if ( bbp_allow_search() ) : ?>

	<form role="search" method="get" id="bbp-search-index-form" action="<?php bbp_search_url(); ?>">
		<label class="screen-reader-text" for="bbp_search"><?php esc_html_e( 'Search for:', 'buddy-classic' ); ?></label>
		<input type="text" value="<?php bbp_search_terms(); ?>" name="bbp_search" id="bbp_search" placeholder="<?php esc_attr_e( 'Search for:', 'buddy-classic' ); ?>" />
		<input type="hidden" name="action" value="bbp-search-request" />

		<input class="button" type="submit" id="bbp_search_submit" value="<?php esc_attr_e( 'Search', 'buddy-classic' ); ?>" />
	</form>

<?php endif; ?>
