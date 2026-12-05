<?php
/**
 * Statistics Content Part
 *
 * Based on the bbPress 2.6 default content-statistics.php. The only change:
 * no role="main" on the list. That role took away the list's own meaning, so
 * its terms and values were no longer in a description list for assistive
 * technology, and the page got a second "main" landmark.
 *
 * @package bbPress
 * @subpackage Theme
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// Get the statistics.
$buddy_classic_stats = bbp_get_statistics(); ?>

<dl class="bbp-stats">

	<?php do_action( 'bbp_before_statistics' ); ?>

	<dt><?php esc_html_e( 'Registered Users', 'buddy-classic' ); ?></dt>
	<dd>
		<strong><?php echo esc_html( $buddy_classic_stats['user_count'] ); ?></strong>
	</dd>

	<dt><?php esc_html_e( 'Forums', 'buddy-classic' ); ?></dt>
	<dd>
		<strong><?php echo esc_html( $buddy_classic_stats['forum_count'] ); ?></strong>
	</dd>

	<dt><?php esc_html_e( 'Topics', 'buddy-classic' ); ?></dt>
	<dd>
		<strong><?php echo esc_html( $buddy_classic_stats['topic_count'] ); ?></strong>
	</dd>

	<dt><?php esc_html_e( 'Replies', 'buddy-classic' ); ?></dt>
	<dd>
		<strong><?php echo esc_html( $buddy_classic_stats['reply_count'] ); ?></strong>
	</dd>

	<dt><?php esc_html_e( 'Topic Tags', 'buddy-classic' ); ?></dt>
	<dd>
		<strong><?php echo esc_html( $buddy_classic_stats['topic_tag_count'] ); ?></strong>
	</dd>

	<?php if ( ! empty( $buddy_classic_stats['empty_topic_tag_count'] ) ) : ?>

		<dt><?php esc_html_e( 'Empty Topic Tags', 'buddy-classic' ); ?></dt>
		<dd>
			<strong><?php echo esc_html( $buddy_classic_stats['empty_topic_tag_count'] ); ?></strong>
		</dd>

	<?php endif; ?>

	<?php if ( ! empty( $buddy_classic_stats['topic_count_hidden'] ) ) : ?>

		<dt><?php esc_html_e( 'Hidden Topics', 'buddy-classic' ); ?></dt>
		<dd>
			<strong>
				<abbr title="<?php echo esc_attr( $buddy_classic_stats['hidden_topic_title'] ); ?>"><?php echo esc_html( $buddy_classic_stats['topic_count_hidden'] ); ?></abbr>
			</strong>
		</dd>

	<?php endif; ?>

	<?php if ( ! empty( $buddy_classic_stats['reply_count_hidden'] ) ) : ?>

		<dt><?php esc_html_e( 'Hidden Replies', 'buddy-classic' ); ?></dt>
		<dd>
			<strong>
				<abbr title="<?php echo esc_attr( $buddy_classic_stats['hidden_reply_title'] ); ?>"><?php echo esc_html( $buddy_classic_stats['reply_count_hidden'] ); ?></abbr>
			</strong>
		</dd>

	<?php endif; ?>

	<?php do_action( 'bbp_after_statistics' ); ?>

</dl>

<?php
unset( $buddy_classic_stats );
