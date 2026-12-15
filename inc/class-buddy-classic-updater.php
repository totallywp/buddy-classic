<?php
/**
 * Updates from GitHub releases.
 *
 * The theme's style.css has an "Update URI" header pointing at GitHub, so
 * WordPress asks this class (through the update_themes_github.com filter)
 * instead of WordPress.org. The newest published, non-draft, non-prerelease
 * GitHub release is the available version: GitHub's "latest release" never
 * points at a draft or a pre-release. WordPress's own update screens,
 * one-click updates and automatic background updates then work as for any
 * other theme.
 *
 * Each release carries two assets, written by the Release workflow
 * (.github/workflows/release.yml): "buddy-classic.zip", the package, and
 * "update.json" with the version, requirements and readme sections.
 * update.json is fetched as a plain download from github.com, which, unlike
 * api.github.com, is not rate limited for sites on shared hosting. Only the zip
 * attached to the release is ever installed, never GitHub's source zip (it
 * contains the development files). A release without update.json is not offered.
 *
 * Theme code only runs for the active theme (and the parent of an active child
 * theme), so a site checks for Buddy Classic updates while Buddy Classic, or a
 * child theme of it, is active.
 *
 * The contract with published releases (repository, asset names, zip folder,
 * update.json fields) is described in AGENTS.md. Don't break it: every
 * installed copy carries this class and reads releases this way.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Offers GitHub releases as WordPress theme updates.
 */
final class Buddy_Classic_Updater {

	/**
	 * GitHub repository (owner/name). Part of the updater contract.
	 */
	const REPO = 'totallywp/buddy-classic';

	/**
	 * Release asset WordPress installs. Part of the updater contract.
	 */
	const ASSET_NAME = 'buddy-classic.zip';

	/**
	 * Release asset with the version and readme. Part of the updater contract.
	 */
	const META_NAME = 'update.json';

	/**
	 * File that identifies the theme inside a package.
	 */
	const MARKER_FILE = 'inc/class-buddy-classic-updater.php';

	/**
	 * Site transient holding the last answer.
	 */
	const CACHE = 'buddy_classic_github_release';

	/**
	 * Option holding the last release a check found (version, date, check
	 * time and the base URL it came from). It never expires and is not
	 * autoloaded: the Updates card falls back to it once the transient is gone.
	 */
	const LAST_RELEASE_OPTION = 'buddy_classic_last_release';

	/**
	 * How long a release is cached.
	 */
	const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * How long a failed check is cached before trying again.
	 */
	const ERROR_TTL = HOUR_IN_SECONDS;

	/**
	 * Nonce action of the "Check for updates" and automatic-update links.
	 */
	const NONCE = 'buddy_classic_updates';

	/**
	 * Hooks the updater into WordPress.
	 */
	public static function init() {
		add_filter( 'update_themes_github.com', array( __CLASS__, 'update_info' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder_name' ), 10, 4 );
		add_filter( 'http_request_host_is_external', array( __CLASS__, 'allow_test_host' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'after_upgrade' ), 10, 2 );
		add_action( 'admin_post_buddy_classic_update_details', array( __CLASS__, 'render_details' ) );
		add_action( 'admin_post_buddy_classic_check_updates', array( __CLASS__, 'handle_check_now' ) );
		add_action( 'admin_post_buddy_classic_auto_update', array( __CLASS__, 'handle_auto_update' ) );
		add_action( 'admin_notices', array( __CLASS__, 'check_notice' ) );
	}

	/**
	 * The theme's folder (its stylesheet name), e.g. "buddy-classic".
	 *
	 * Read from the running copy, so an install in another folder updates
	 * itself. The updater runs from the parent theme, so it is the template.
	 *
	 * @return string
	 */
	public static function stylesheet() {
		return get_template();
	}

	/**
	 * The theme's folder path, with a trailing slash.
	 *
	 * @return string
	 */
	private static function dir() {
		return trailingslashit( get_template_directory() );
	}

	/**
	 * GitHub repository URL, for links.
	 *
	 * @return string
	 */
	public static function repo_url() {
		return 'https://github.com/' . self::REPO;
	}

	/**
	 * Where releases are read from: the repository URL.
	 *
	 * For testing only, a local or development site can point this at another
	 * server with the same layout (releases/latest/download/update.json and
	 * releases/download/<tag>/buddy-classic.zip), through the
	 * BUDDY_CLASSIC_UPDATE_URL constant or the buddy_classic_update_base_url
	 * filter. Both are ignored unless wp_get_environment_type() is "local" or
	 * "development", so a production site always reads GitHub.
	 *
	 * @return string URL without a trailing slash.
	 */
	public static function base_url() {
		$base = self::repo_url();

		if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
			return $base;
		}

		$override = defined( 'BUDDY_CLASSIC_UPDATE_URL' ) ? (string) BUDDY_CLASSIC_UPDATE_URL : '';

		/**
		 * Filters the base URL releases are read from (testing only).
		 *
		 * Only applied on local and development sites.
		 *
		 * @since 1.0.0
		 *
		 * @param string $override Base URL, or '' for GitHub.
		 */
		$override = (string) apply_filters( 'buddy_classic_update_base_url', $override );
		$override = untrailingslashit( esc_url_raw( $override, array( 'http', 'https' ) ) );

		return '' !== $override ? $override : $base;
	}

	/**
	 * Lets WordPress download the package from a test server on this computer.
	 *
	 * WordPress refuses to download updates from local addresses. Only the host
	 * of a test override (see base_url()) is allowed, so this does nothing on a
	 * site that reads GitHub.
	 *
	 * @param bool   $external Whether the host counts as external.
	 * @param string $host     Host name.
	 * @return bool
	 */
	public static function allow_test_host( $external, $host ) {
		$base = self::base_url();
		if ( self::repo_url() !== $base && strtolower( (string) wp_parse_url( $base, PHP_URL_HOST ) ) === strtolower( (string) $host ) ) {
			return true;
		}

		return $external;
	}

	/**
	 * Whether this copy is a version-control checkout (a development copy).
	 *
	 * WordPress replaces the whole folder on update, including .git, so no
	 * update is offered for a checkout.
	 *
	 * @return bool
	 */
	public static function is_checkout() {
		$checkout = file_exists( self::dir() . '.git' ) || file_exists( self::dir() . '.svn' ) || file_exists( self::dir() . '.hg' );

		/**
		 * Filters whether this copy counts as a development checkout, which is
		 * never offered updates.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $checkout Whether the theme folder holds .git, .svn or .hg.
		 */
		return (bool) apply_filters( 'buddy_classic_updater_is_checkout', $checkout );
	}

	/*
	 * Reading the latest release.
	 */

	/**
	 * Latest release, cached.
	 *
	 * @param bool $force Skip the cache.
	 * @return array<string, mixed>|null Release data, or null when none could be read.
	 */
	public static function release( $force = false ) {
		$base   = self::base_url();
		$cached = get_site_transient( self::CACHE );
		if ( ! $force && is_array( $cached ) && ( $cached['base'] ?? '' ) === $base ) {
			return $cached['release'] ?? null;
		}

		$release = self::fetch( $base );
		if ( is_string( $release ) ) {
			self::cache( null, $release, $base );
			return null;
		}
		self::cache( $release, '', $base );
		update_option(
			self::LAST_RELEASE_OPTION,
			array(
				'version'   => $release['version'],
				'published' => $release['published'],
				'checked'   => time(),
				'base'      => $base,
			),
			false
		);

		return $release;
	}

	/**
	 * Reads the latest release from its update.json asset.
	 *
	 * @param string $base Base URL (see base_url()).
	 * @return array<string, mixed>|string Release data, or why there is none.
	 */
	private static function fetch( $base ) {
		$response = wp_remote_get(
			$base . '/releases/latest/download/' . self::META_NAME,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/json',
					'User-Agent' => 'Buddy-Classic-Updater/' . BUDDY_CLASSIC_VERSION,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response->get_error_message();
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return __( 'No published release with update information found on GitHub yet.', 'buddy-classic' );
		}
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return sprintf( __( 'GitHub answered with HTTP %d.', 'buddy-classic' ), $code );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['tag'] ) || empty( $data['version'] ) || ! is_string( $data['tag'] ) || ! is_string( $data['version'] ) ) {
			return __( 'The latest release has no valid update information.', 'buddy-classic' );
		}

		$tag     = $data['tag'];
		$version = $data['version'];

		// Plain versions only. A hyphen marks a pre-release, which is never offered.
		if ( ! preg_match( '/^\d+(\.\d+){1,3}$/', $version ) || false !== strpos( $tag, '-' ) ) {
			/* translators: %s: Git tag name. */
			return sprintf( __( 'The latest release "%s" is not a stable version.', 'buddy-classic' ), $tag );
		}

		$sections = array();
		foreach ( (array) ( $data['sections'] ?? array() ) as $key => $text ) {
			if ( is_string( $text ) ) {
				$sections[ sanitize_key( (string) $key ) ] = $text;
			}
		}

		$text = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';
		};

		return array(
			'version'      => $version,
			'tag'          => $tag,
			// Only ever install the zip attached to a release of this repository.
			'package'      => $base . '/releases/download/' . rawurlencode( $tag ) . '/' . self::ASSET_NAME,
			'html_url'     => self::repo_url() . '/releases/tag/' . rawurlencode( $tag ),
			'notes'        => $text( 'notes' ),
			'published'    => $text( 'published' ),
			'requires'     => $text( 'requires' ),
			'tested'       => $text( 'tested' ),
			'requires_php' => $text( 'requires_php' ),
			'sections'     => $sections,
		);
	}

	/**
	 * Caches a release (or the reason none was found).
	 *
	 * @param array<string, mixed>|null $release Release data.
	 * @param string                    $error   Error message.
	 * @param string                    $base    Base URL it was read from.
	 */
	private static function cache( $release, $error, $base ) {
		set_site_transient(
			self::CACHE,
			array(
				'release' => $release,
				'error'   => $error,
				'checked' => time(),
				'base'    => $base,
			),
			$release ? self::CACHE_TTL : self::ERROR_TTL
		);
	}

	/**
	 * Cached release, error and time of the last check.
	 *
	 * @return array<string, mixed>
	 */
	public static function cached_state() {
		$cached = get_site_transient( self::CACHE );

		return is_array( $cached ) ? $cached : array();
	}

	/**
	 * What the Updates card shows: the cached state while the transient
	 * lasts, else the last release a check found (see LAST_RELEASE_OPTION),
	 * read from the same server. Never asks GitHub.
	 *
	 * @return array<string, mixed>
	 */
	public static function display_state() {
		$state = self::cached_state();
		if ( ! empty( $state ) ) {
			return $state;
		}

		$last = get_option( self::LAST_RELEASE_OPTION );
		if ( ! is_array( $last ) || empty( $last['version'] ) || ( $last['base'] ?? '' ) !== self::base_url() ) {
			return array();
		}

		return array(
			'release' => array(
				'version'      => (string) $last['version'],
				'published'    => (string) ( $last['published'] ?? '' ),
				'requires'     => '',
				'requires_php' => '',
			),
			'error'   => '',
			'checked' => (int) ( $last['checked'] ?? 0 ),
		);
	}

	/**
	 * Forgets the cached release.
	 */
	public static function flush() {
		delete_site_transient( self::CACHE );
	}

	/**
	 * Whether this site meets a release's "Requires at least" and "Requires PHP".
	 *
	 * @param array<string, mixed> $release Release data.
	 * @return bool
	 */
	public static function is_compatible( $release ) {
		return is_wp_version_compatible( $release['requires'] ) && is_php_version_compatible( $release['requires_php'] );
	}

	/**
	 * Minimal WordPress readme.txt parser, used for the installed readme.txt.
	 *
	 * @param string $text Readme contents.
	 * @return array<string, string> Sections keyed like .github/scripts/release-meta.php keys them.
	 */
	public static function readme_sections( $text ) {
		$text     = str_replace( "\r", '', $text );
		$sections = array();
		$parts    = preg_split( '/^==\s*(.+?)\s*==\s*$/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		$parts    = is_array( $parts ) ? $parts : array();
		$count    = count( $parts );
		for ( $i = 1; $i < $count; $i += 2 ) {
			if ( '=' === $parts[ $i ][0] ) {
				continue; // The "=== Name ===" title line.
			}
			$sections[ sanitize_key( str_replace( ' ', '_', $parts[ $i ] ) ) ] = trim( $parts[ $i + 1 ] ?? '' );
		}

		return $sections;
	}

	/**
	 * Converts readme/Markdown text to the limited HTML WordPress shows in the details popup.
	 *
	 * @param string $text Text.
	 * @return string HTML.
	 */
	public static function to_html( $text ) {
		$lines = explode( "\n", str_replace( "\r", '', trim( $text ) ) );
		$lines = array_merge( $lines, array( '' ) ); // A blank line at the end closes the last paragraph or list.
		$html  = '';
		$items = array();
		$para  = array();

		foreach ( $lines as $line ) {
			$trim    = trim( $line );
			$heading = (bool) preg_match( '/^(?:=\s*(.+?)\s*=|#{1,6}\s+(.+))$/', $trim, $head );
			$item    = ! $heading && preg_match( '/^[*\-+]\s+(.+)$/', $trim, $bullet );

			if ( $para && ( '' === $trim || $heading || $item ) ) {
				$html .= '<p>' . self::inline_html( implode( ' ', $para ) ) . "</p>\n";
				$para  = array();
			}
			if ( $items && ! $item ) {
				$html .= "<ul>\n<li>" . implode( "</li>\n<li>", $items ) . "</li>\n</ul>\n";
				$items = array();
			}

			if ( $heading ) {
				$html .= '<h4>' . self::inline_html( '' !== $head[1] ? $head[1] : $head[2] ) . "</h4>\n";
			} elseif ( $item ) {
				$items[] = self::inline_html( $bullet[1] );
			} elseif ( '' !== $trim ) {
				$para[] = $trim;
			}
		}

		return $html;
	}

	/**
	 * Escapes one line and turns `code`, **bold** and [links](https://...) into HTML.
	 *
	 * @param string $line Text.
	 * @return string HTML.
	 */
	private static function inline_html( $line ) {
		$line = esc_html( $line );
		$line = (string) preg_replace( '/`([^`]+)`/', '<code>$1</code>', $line );
		$line = (string) preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $line );

		return (string) preg_replace_callback(
			'/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/',
			static function ( $m ) {
				return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '">' . $m[1] . '</a>';
			},
			$line
		);
	}

	/**
	 * "Tested up to: 7.1" covers every 7.1.x release, the way WordPress.org reports it.
	 *
	 * WordPress itself compares full versions, so 7.1.4 would otherwise count as untested.
	 *
	 * @param string $tested Tested-up-to value from readme.txt.
	 * @return string
	 */
	public static function tested( $tested ) {
		$current = (string) get_bloginfo( 'version' );
		if ( '' !== $tested && 0 === strpos( $current, rtrim( $tested, '.' ) . '.' ) ) {
			return $current;
		}

		return $tested;
	}

	/*
	 * WordPress update integration.
	 */

	/**
	 * Tells WordPress about the latest release.
	 *
	 * WordPress compares the version itself and lists the theme under
	 * "updates" or "no updates". A release this site can't run (its
	 * "requires" or "requires_php" isn't met) is reported without a package:
	 * WordPress shows it as incompatible, and nothing (one-click, bulk,
	 * automatic or WP-CLI update) can install it.
	 *
	 * @param array<string, mixed>|false $update           Update data so far.
	 * @param array<string, string>      $theme_data       Theme headers.
	 * @param string                     $theme_stylesheet Theme folder.
	 * @return array<string, mixed>|false
	 */
	public static function update_info( $update, $theme_data, $theme_stylesheet ) {
		if ( self::stylesheet() !== $theme_stylesheet || self::is_checkout() ) {
			return $update;
		}
		$release = self::release();
		if ( ! $release ) {
			return $update;
		}

		return array(
			'theme'        => self::stylesheet(),
			'version'      => $release['version'],
			// Opened in the "View version x details" popup.
			'url'          => self::details_url(),
			'package'      => self::is_compatible( $release ) ? $release['package'] : '',
			'requires'     => $release['requires'],
			'requires_php' => $release['requires_php'],
		);
	}

	/**
	 * URL of the release details, shown in the update popup on Appearance > Themes.
	 *
	 * @return string
	 */
	public static function details_url() {
		return admin_url( 'admin-post.php?action=buddy_classic_update_details' );
	}

	/**
	 * Prints the release details in the update popup of Appearance > Themes.
	 *
	 * The page changes nothing, so it needs no nonce.
	 */
	public static function render_details() {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'buddy-classic' ), 403 );
		}

		// A plain page with core's admin styles. Not iframe_header(): on admin-post.php it fires
		// admin_enqueue_scripts without a hook suffix, which some plugins don't expect.
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<?php wp_print_styles( array( 'common', 'forms' ) ); ?>
		</head>
		<body class="wp-admin wp-core-ui">
			<div class="wrap" style="max-width: 50em; padding: 0 1.5em 2em;">
				<?php echo wp_kses_post( self::details_html() ); ?>
			</div>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Release details: version, requirements, changelog, description and FAQ.
	 *
	 * @return string HTML.
	 */
	public static function details_html() {
		$release  = self::release();
		$sections = $release ? $release['sections'] : self::local_readme_sections();
		/* translators: %s: version number. */
		$html = '<h1>' . esc_html( sprintf( __( 'Buddy Classic %s', 'buddy-classic' ), $release ? $release['version'] : BUDDY_CLASSIC_VERSION ) ) . '</h1>';

		if ( $release ) {
			$html .= '<p>' . esc_html(
				sprintf(
					/* translators: 1: WordPress version, 2: PHP version, 3: installed version. */
					__( 'Requires WordPress %1$s and PHP %2$s or newer. You have Buddy Classic %3$s.', 'buddy-classic' ),
					$release['requires'],
					$release['requires_php'],
					BUDDY_CLASSIC_VERSION
				)
			) . ' <a href="' . esc_url( $release['html_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Release on GitHub', 'buddy-classic' ) . '</a></p>';
			if ( ! self::is_compatible( $release ) ) {
				$html .= '<div class="notice notice-error inline"><p>' . esc_html__( 'This release does not work with the WordPress or PHP version of this site, so it will not be installed.', 'buddy-classic' ) . '</p></div>';
			}
		}

		$titles = array(
			'changelog'                  => __( 'Changelog', 'buddy-classic' ),
			'description'                => __( 'Description', 'buddy-classic' ),
			'frequently_asked_questions' => __( 'Frequently Asked Questions', 'buddy-classic' ),
		);
		foreach ( $titles as $key => $title ) {
			if ( ! empty( $sections[ $key ] ) ) {
				$html .= '<h2>' . esc_html( $title ) . '</h2>' . self::to_html( $sections[ $key ] );
			}
		}

		return $html;
	}

	/**
	 * Sections of the installed readme.txt, for when no release could be read.
	 *
	 * @return array<string, string>
	 */
	private static function local_readme_sections() {
		$file = self::dir() . 'readme.txt';
		if ( ! is_readable( $file ) ) {
			return array();
		}

		return self::readme_sections( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	}

	/**
	 * Makes sure the unpacked update ends up in the theme's own folder.
	 *
	 * The release zip's top folder is "buddy-classic". A copy installed in
	 * another folder keeps that folder.
	 *
	 * @param string|WP_Error      $source        Unpacked source folder.
	 * @param string               $remote_source Temporary parent folder.
	 * @param WP_Upgrader|null     $upgrader      Upgrader.
	 * @param array<string, mixed> $hook_extra    Context.
	 * @return string|WP_Error
	 */
	public static function fix_folder_name( $source, $remote_source, $upgrader = null, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( ! is_string( $source ) || ! isset( $hook_extra['theme'] ) || self::stylesheet() !== $hook_extra['theme'] || ! $wp_filesystem ) {
			return $source;
		}

		if ( ! file_exists( trailingslashit( $source ) . self::MARKER_FILE ) ) {
			return new WP_Error( 'buddy_classic_bad_package', __( 'The update package does not contain the Buddy Classic theme.', 'buddy-classic' ) );
		}

		$wanted = trailingslashit( $remote_source ) . self::stylesheet();
		if ( untrailingslashit( $source ) === $wanted ) {
			return $source;
		}
		if ( $wp_filesystem->move( $source, $wanted, true ) ) {
			return trailingslashit( $wanted );
		}

		return new WP_Error( 'buddy_classic_rename_failed', __( 'Could not prepare the Buddy Classic update folder.', 'buddy-classic' ) );
	}

	/**
	 * Clears the cache once this theme itself was updated.
	 *
	 * @param WP_Upgrader          $upgrader Upgrader.
	 * @param array<string, mixed> $options  Context.
	 */
	public static function after_upgrade( $upgrader, $options ) {
		if ( 'update' === ( $options['action'] ?? '' ) && 'theme' === ( $options['type'] ?? '' ) && in_array( self::stylesheet(), (array) ( $options['themes'] ?? array() ), true ) ) {
			self::flush();
		}
	}

	/*
	 * Admin: "Check for updates" and automatic updates.
	 */

	/**
	 * Nonce-protected "Check for updates" URL.
	 *
	 * @return string
	 */
	public static function check_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=buddy_classic_check_updates' ), self::NONCE );
	}

	/**
	 * URL of the theme's overview page, at its Updates section.
	 *
	 * @return string
	 */
	private static function page_url() {
		return admin_url( 'themes.php?page=buddy_classic_settings_menu' ) . '#buddy-classic-updates';
	}

	/**
	 * Checks GitHub for a new release right away.
	 */
	public static function handle_check_now() {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'buddy-classic' ), 403 );
		}
		check_admin_referer( self::NONCE );

		self::flush();
		self::release( true );
		delete_site_transient( 'update_themes' );
		wp_update_themes();

		set_transient( 'buddy_classic_update_check_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Result of "Check for updates", shown once.
	 */
	public static function check_notice() {
		$key = 'buddy_classic_update_check_' . get_current_user_id();
		if ( ! get_transient( $key ) ) {
			return;
		}
		delete_transient( $key );

		$state   = self::cached_state();
		$release = $state['release'] ?? null;
		if ( self::is_checkout() ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
				esc_html__( 'Buddy Classic: this copy is a version-control checkout, so updates are not offered. Update it with git.', 'buddy-classic' )
			);
		} elseif ( ! $release ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s %s</p></div>',
				esc_html__( 'Buddy Classic could not check for updates.', 'buddy-classic' ),
				esc_html( $state['error'] ?? '' )
			);
		} elseif ( version_compare( $release['version'], BUDDY_CLASSIC_VERSION, '>' ) ) {
			printf(
				'<div class="notice notice-info is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
				esc_html(
					sprintf(
						/* translators: 1: new version number, 2: installed version number. */
						__( 'Buddy Classic %1$s is available (you have %2$s).', 'buddy-classic' ),
						$release['version'],
						BUDDY_CLASSIC_VERSION
					)
				),
				esc_url( admin_url( 'update-core.php' ) ),
				esc_html__( 'Go to Updates', 'buddy-classic' )
			);
		} else {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: version number. */
						__( 'Buddy Classic is up to date (version %s).', 'buddy-classic' ),
						BUDDY_CLASSIC_VERSION
					)
				)
			);
		}
	}

	/**
	 * Whether automatic updates are on for this theme.
	 *
	 * @return bool
	 */
	public static function auto_update_enabled() {
		return in_array( self::stylesheet(), (array) get_site_option( 'auto_update_themes', array() ), true );
	}

	/**
	 * Nonce-protected URL that turns automatic updates on or off.
	 *
	 * @param bool $enable Whether the link turns them on.
	 * @return string
	 */
	private static function auto_update_url( $enable ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=buddy_classic_auto_update&enable=' . ( $enable ? '1' : '0' ) ), self::NONCE );
	}

	/**
	 * Turns automatic updates for this theme on or off.
	 */
	public static function handle_auto_update() {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'buddy-classic' ), 403 );
		}
		check_admin_referer( self::NONCE );

		$enabled = array_diff( (array) get_site_option( 'auto_update_themes', array() ), array( self::stylesheet() ) );
		if ( ! empty( $_GET['enable'] ) ) {
			$enabled[] = self::stylesheet();
		}
		update_site_option( 'auto_update_themes', array_values( array_unique( $enabled ) ) );

		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * "Updates" card on Appearance > Buddy Classic (styled by css/admin.css).
	 */
	public static function render_admin_section() {
		if ( ! current_user_can( 'update_themes' ) ) {
			return;
		}

		$state   = self::display_state();
		$release = $state['release'] ?? null;
		$newer   = $release && version_compare( $release['version'], BUDDY_CLASSIC_VERSION, '>' );
		$detail  = '';

		if ( self::is_checkout() ) {
			$tone   = 'neutral';
			$status = __( 'Version-control checkout', 'buddy-classic' );
			$detail = __( 'Updates are not offered for a git checkout. Update it with git.', 'buddy-classic' );
		} elseif ( $release && $newer && ! self::is_compatible( $release ) ) {
			$tone = 'warning';
			/* translators: %s: version number. */
			$status = sprintf( __( 'Version %s cannot be installed', 'buddy-classic' ), $release['version'] );
			/* translators: 1: WordPress version, 2: PHP version. */
			$detail = sprintf( __( 'This release needs WordPress %1$s and PHP %2$s or newer, so it will not be installed here.', 'buddy-classic' ), $release['requires'], $release['requires_php'] );
		} elseif ( $release && $newer ) {
			$tone = 'info';
			/* translators: %s: version number. */
			$status = sprintf( __( 'Update available: %s', 'buddy-classic' ), $release['version'] );
		} elseif ( $release ) {
			$tone   = 'success';
			$status = __( 'Up to date', 'buddy-classic' );
		} elseif ( ! empty( $state['error'] ) ) {
			$tone   = 'error';
			$status = __( 'Could not check for updates', 'buddy-classic' );
			$detail = (string) $state['error'];
		} else {
			$tone   = 'neutral';
			$status = __( 'Not checked yet', 'buddy-classic' );
		}
		?>
		<section class="buddy-classic-admin-card" id="buddy-classic-updates" aria-labelledby="buddy-classic-updates-title">
			<h2 id="buddy-classic-updates-title"><?php esc_html_e( 'Updates', 'buddy-classic' ); ?></h2>

			<p class="buddy-classic-admin-status">
				<span class="buddy-classic-admin-dot is-<?php echo esc_attr( $tone ); ?>" aria-hidden="true"></span>
				<span><?php echo esc_html( $status ); ?></span>
			</p>
			<?php if ( '' !== $detail ) : ?>
				<p class="buddy-classic-admin-muted"><?php echo esc_html( $detail ); ?></p>
			<?php endif; ?>

			<dl class="buddy-classic-admin-list">
				<dt><?php esc_html_e( 'Installed version', 'buddy-classic' ); ?></dt>
				<dd><?php echo esc_html( BUDDY_CLASSIC_VERSION ); ?></dd>
				<?php if ( $release ) : ?>
					<dt><?php esc_html_e( 'Latest release', 'buddy-classic' ); ?></dt>
					<dd><?php echo esc_html( $release['version'] ); ?></dd>
				<?php endif; ?>
				<?php if ( ! empty( $state['checked'] ) ) : ?>
					<dt><?php esc_html_e( 'Last checked', 'buddy-classic' ); ?></dt>
					<dd>
						<?php
						/* translators: %s: time span, e.g. "5 mins". */
						echo esc_html( sprintf( __( '%s ago', 'buddy-classic' ), human_time_diff( (int) $state['checked'] ) ) );
						?>
					</dd>
				<?php endif; ?>
			</dl>

			<p class="buddy-classic-admin-actions">
				<?php if ( $release && $newer && self::is_compatible( $release ) && ! self::is_checkout() ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Go to Updates', 'buddy-classic' ); ?></a>
				<?php endif; ?>
				<a class="button" href="<?php echo esc_url( self::check_url() ); ?>"><?php esc_html_e( 'Check for updates now', 'buddy-classic' ); ?></a>
			</p>

			<?php if ( wp_is_auto_update_enabled_for_type( 'theme' ) ) : ?>
				<div class="buddy-classic-admin-section">
					<h3><?php esc_html_e( 'Automatic updates', 'buddy-classic' ); ?></h3>
					<?php if ( self::auto_update_enabled() ) : ?>
						<p class="buddy-classic-admin-status">
							<span class="buddy-classic-admin-dot is-success" aria-hidden="true"></span>
							<span><?php esc_html_e( 'On', 'buddy-classic' ); ?></span>
						</p>
						<p class="buddy-classic-admin-muted"><?php esc_html_e( 'New releases install automatically in the background.', 'buddy-classic' ); ?></p>
						<p class="buddy-classic-admin-actions">
							<a class="button" href="<?php echo esc_url( self::auto_update_url( false ) ); ?>"><?php esc_html_e( 'Turn off', 'buddy-classic' ); ?></a>
						</p>
					<?php else : ?>
						<p class="buddy-classic-admin-status">
							<span class="buddy-classic-admin-dot" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Off', 'buddy-classic' ); ?></span>
						</p>
						<p class="buddy-classic-admin-muted"><?php esc_html_e( 'You install new releases yourself from Dashboard > Updates.', 'buddy-classic' ); ?></p>
						<p class="buddy-classic-admin-actions">
							<a class="button" href="<?php echo esc_url( self::auto_update_url( true ) ); ?>"><?php esc_html_e( 'Turn on', 'buddy-classic' ); ?></a>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<p class="buddy-classic-admin-section buddy-classic-admin-muted">
				<?php
				printf(
					/* translators: %s: link to the GitHub repository. */
					esc_html__( 'Updates come from %s. WordPress checks twice a day and lists new versions under Dashboard > Updates.', 'buddy-classic' ),
					'<a href="' . esc_url( self::repo_url() . '/releases' ) . '" target="_blank" rel="noopener">github.com/' . esc_html( self::REPO ) . '</a>'
				);
				?>
			</p>
		</section>
		<?php
	}
}
