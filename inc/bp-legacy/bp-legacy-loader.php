<?php
/**
 * @package Buddy_Classic
 */

/**
 * Wizardry.
 */
class Buddy_Classic_BP_Legacy {

	/**
	 * @var int
	 */
	private $stage;

	/**
	 * @var boolean
	 */
	private $is_bp;

	/**
	 * @var boolean
	 */
	private $check_legacy;

	/**
	 * @var boolean
	 */
	private $is_legacy;

	/**
	 * Whether the buffered header markup has been printed.
	 *
	 * @var boolean
	 */
	private $ran = false;

	/**
	 * Buffered page title markup.
	 *
	 * @var string
	 */
	public $page_title = '';

	/**
	 * Buffered member header markup.
	 *
	 * @var string
	 */
	public $item_header = '';

	/**
	 * If we're on a third party component this will store the name
	 *
	 * @var string
	 */
	private $bp_plugin_name = '';

	/**
	 * Init
	 */
	public function __construct() {
		// add_action( 'bp_init', array( $this, 'bp_init' ) );
		// add_action( 'template_redirect', array( $this, 'bp_init' ) );
		add_filter( 'template_redirect', array( $this, 'check_legacy' ), 0, 2 );
	}

	/**
	 * Checks for BuddyPress
	 */
	public function bp_init() {
		++$this->stage;

		if ( $this->stage === 2 ) {
			return;
		}

		$this->is_bp = true;
	}

	public function check_legacy( $tpl ) {
		$status = function_exists( 'buddypress' );

		if ( ! $status ) {
			return $tpl;
		}

		$this->bp_plugin_name = bp_get_name_from_root_slug();

		// This check fails for some plugins
		// $status = $this->bp_plugin_name != false;

		if ( $status ) {
			$bp_defaults = array( 'members', 'xprofile', 'activity', 'blogs', 'messages', 'friends', 'groups', 'forums', 'settings' );

			foreach ( $bp_defaults as $bp_default ) {
				if ( bp_is_current_component( $bp_default ) ) {
					break;
				}
			}
		}

		if ( $status && bp_is_directory() ) {
			$this->is_legacy = $status = false;
		}

		if ( $status && false === (bool) locate_template( array( 'members/single/item-header.php' ), false ) ) {

			add_action( 'wp_footer', array( $this, 'item_header' ) );
		}

		if ( $status ) {
			add_action( 'wp_footer', array( $this, 'page_title' ) );

			add_action( 'wp_footer', array( $this, 'echo_legacy_tpl' ) );
		}

		return $tpl;
	}

	public function page_title() {
		// $tpl = locate_template( array( 'inc/bp-legacy/templates/page-title.php' ), false );

		// $exists = file_exists( $tpl );

		// var_dump( $tpl, $exists );

		ob_start();

		echo '<div class="buddyboss-bp-legacy page-title">';
		require_once locate_template( array( 'inc/bp-legacy/templates/page-title.php' ) );
		echo '</div>';

		$this->page_title = ob_get_contents();

		ob_end_clean();
	}

	public function item_header() {
		ob_start();

		echo '<div class="buddyboss-bp-legacy item-header">';
		require_once locate_template( array( 'inc/bp-legacy/templates/item-header.php' ) );
		echo '</div>';

		$this->item_header = ob_get_contents();

		ob_end_clean();
	}

	public function echo_legacy_tpl() {
		if ( $this->ran ) {
			return;
		}

		if ( ! empty( $this->page_title ) ) {
			echo wp_kses_post( $this->page_title );
		}

		if ( ! empty( $this->item_header ) ) {
			echo $this->item_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered output of BuddyPress's own member/group header template, escaped there.
		}

		$this->ran = true;
	}

	public function get_legacy_title() {
		$user_id = bp_displayed_user_id();

		if ( $user_id > 0 ) {
			$user_link = bp_members_get_user_url( $user_id );

			$title = esc_html( bp_get_displayed_user_fullname() );

			$markup = '<a href="' . esc_url( $user_link ) . '">' . $title . '</a>';
		} else {
			$markup = esc_html( (string) $this->bp_plugin_name );
		}

		return $markup;
	}
}

function buddy_classic_bp_legacy_init() {
	global $buddy_classic;
	$buddy_classic->bp_legacy = new Buddy_Classic_BP_Legacy();
}
add_action( 'init', 'buddy_classic_bp_legacy_init' );

function buddy_classic_bp_legacy_title() {
	echo wp_kses_post( buddy_classic_get_bp_legacy_title() );
}
function buddy_classic_get_bp_legacy_title() {
	return buddy_classic()->bp_legacy->get_legacy_title();
}
