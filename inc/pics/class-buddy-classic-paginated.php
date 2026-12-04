<?php
/**
 * Splits the photo grid into pages and prints the page links.
 *
 * @package Buddy_Classic
 */

/**
 * Paginates an array of photos.
 */
class Buddy_Classic_Paginated {

	private $rs;                                    // result set
	private $page_size;                      // number of records to display
	private $page_number;                    // the page to be displayed
	private $row_number;                     // the current row of data which must be less than the page_size in keeping with the specified size
	private $offset;

	public function __construct( $obj, $display_rows = 10, $page_num = 1 ) {
		$this->set_rs( $obj );
		$this->set_page_size( $display_rows );
		$this->assign_page_number( $page_num );
		$this->set_row_number( 0 );
		$this->set_offset( ( $this->get_page_number() - 1 ) * ( $this->get_page_size() ) );
	}

	// implement getters and setters
	public function set_offset( $offset ) {
		$this->offset = $offset;
	}

	public function get_offset() {
		return $this->offset;
	}


	public function get_rs() {
		return $this->rs;
	}

	public function set_rs( $obj ) {
		$this->rs = $obj;
	}

	public function get_page_size() {
		return $this->page_size;
	}

	public function set_page_size( $pages ) {
		$this->page_size = $pages;
	}

	// accessor and mutator for page numbers
	public function get_page_number() {
		return $this->page_number;
	}

	public function set_page_number( $number ) {
		$this->page_number = $number;
	}

	// fetches the row number
	public function get_row_number() {
		return $this->row_number;
	}

	public function set_row_number( $number ) {
		$this->row_number = $number;
	}

	public function fetch_number_pages() {
		if ( ! $this->get_rs() ) {
			return false;
		}

		$pages = ceil( count( $this->get_rs() ) / (float) $this->get_page_size() );
		return $pages;
	}

	// sets the current page being viewed to the value of the parameter
	public function assign_page_number( $page ) {
		if ( ( $page <= 0 ) || ( $page > $this->fetch_number_pages() ) || ( '' == $page ) ) {
			$this->set_page_number( 1 );
		} else {
			$this->set_page_number( $page );
		}
		// upon assigning the current page, move the cursor in the result set to (page number minus one) multiply by the page size
		// example  (2 - 1) * 10
	}

	public function fetch_paged_row() {
		if ( ( ! $this->get_rs() ) || ( $this->get_row_number() >= $this->get_page_size() ) ) {
			return false;
		}

		$this->set_row_number( $this->get_row_number() + 1 );
		$index = $this->get_offset();
		$this->set_offset( $this->get_offset() + 1 );
		return $index;
	}

	public function is_first_page() {
		return ( $this->get_page_number() <= 1 );
	}

	public function is_last_page() {
		return ( $this->get_page_number() >= $this->fetch_number_pages() );
	}

	public function fetch_paged_links( $parent, $query_vars ) {
		$current_page = $parent->get_page_number();
		$str          = "<div class='pagination'>";

		if ( ! $parent->is_first_page() ) {
			if ( 1 != $current_page && 2 != $current_page && 3 != $current_page ) {
				$str .= "<a href='?page=1$query_vars' title='Start' class='pag-first'>" . __( 'First', 'buddy-classic' ) . ' (1)</a>';
			}
		}

		for ( $i = $current_page - 2; $i <= $current_page + 2; $i++ ) {
			// if i is less than one then continue to next iteration
			if ( $i < 1 ) {
				continue;
			}

			if ( $i > $parent->fetch_number_pages() ) {
				break;
			}

			if ( $i == $current_page ) {
				$str .= "<span class='current'>$i</span>";
			} else {
				$str .= "<a class='pag-page' href=\"?page=$i$query_vars\">$i</a>";
			}

			if ( $current_page != $parent->fetch_number_pages() || $i != $parent->fetch_number_pages() ) {
				$str .= '';
			}
		}//end for

		if ( ! $parent->is_last_page() ) {
			if ( $current_page != $parent->fetch_number_pages() && $current_page != $parent->fetch_number_pages() - 1 && $current_page != $parent->fetch_number_pages() - 2 ) {
				$str .= "<a class='pag-last' href=\"?page=" . $parent->fetch_number_pages() . "$query_vars\" title=\"Last\">" . __( 'Last', 'buddy-classic' ) . ' (' . $parent->fetch_number_pages() . ')</a>';
			}
		}

		$str .= '</div>';

		return $str;
	}

	public function fetch_paged_navigation( $query_vars = '' ) {
		if ( count( $this->get_rs() ) > $this->get_page_size() ) {
			return $this->fetch_paged_links( $this, $query_vars );
		}
	}
}
