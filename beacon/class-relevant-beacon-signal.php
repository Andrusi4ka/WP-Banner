<?php
/**
 * Puts a signal together (plugin-monitor/docs/protocol.md).
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Signal {

	/** Latest versions of a changelog sent, and notes of each: a signal stays small. */
	const CHANGES = 3;
	const NOTES   = 8;

	/** Pictures of the README sent, at most. */
	const SCREENSHOTS = 6;

	/**
	 * @param array $identity Relevant_Beacon_Identity::get().
	 * @return array
	 */
	public static function build( $identity ) {
		$signal = array(
			'protocol' => 1,
			'site_id'  => $identity['site_id'],
			'sent_at'  => (int) round( microtime( true ) * 1000 ),
			'site'     => array(
				'url'         => home_url(),
				'wp_version'  => get_bloginfo( 'version' ),
				'php_version' => PHP_VERSION,
				'environment' => self::environment(),
			),
			'plugins'  => self::plugins(),
			'events'   => self::events(),
		);
		if ( '' !== $identity['previous_url'] ) {
			$signal['previous_url'] = $identity['previous_url'];
		}
		return $signal;
	}

	/**
	 * @return array[] Without the user names that beacon 1.0.0 wrote down.
	 */
	private static function events() {
		$out = array();
		foreach ( Relevant_Beacon_State::queue() as $event ) {
			unset( $event['user'] );
			$out[] = $event;
		}
		return $out;
	}

	/**
	 * @return array[]
	 */
	private static function plugins() {
		$running = Relevant_Beacon_Loader::plugins();
		$out     = array();
		foreach ( Relevant_Beacon_State::plugins() as $slug => $plugin ) {
			$is_active = 'active' === $plugin['status'] && isset( $running[ $slug ] );
			$out[]     = array(
				'slug'        => (string) $slug,
				'name'        => $plugin['name'],
				'version'     => $plugin['version'],
				'status'      => $plugin['status'],
				'access'      => (object) ( $is_active ? Relevant_Beacon_Access::count( $running[ $slug ]['capability'] ) : array() ),
				// Kept from beacon 1.2.0 on.
				'available'   => isset( $plugin['available'] ) ? $plugin['available'] : '',
				'description' => isset( $plugin['description'] ) ? $plugin['description'] : '',
				'author'      => isset( $plugin['author'] ) ? $plugin['author'] : '',
				'repository'  => isset( $running[ $slug ] ) ? (string) $running[ $slug ]['repository'] : '',
			) + self::readme( 'deleted' === $plugin['status'] ? '' : $plugin['basename'] );
		}
		return $out;
	}

	/**
	 * What the plugin's readme.txt tells (what it needs, its latest changes)
	 * and the pictures of its README.md.
	 * Read when sending: it changes only with the plugin's version.
	 *
	 * @param string $basename Plugin, as WordPress names it; '' for none.
	 * @return array requires, requires_php, tested, changelog; screenshots from its README.md.
	 */
	private static function readme( $basename ) {
		$fields = array( 'requires' => 'Requires at least', 'requires_php' => 'Requires PHP', 'tested' => 'Tested up to' );
		$dir    = WP_PLUGIN_DIR . '/' . dirname( $basename );
		$out    = array_fill_keys( array_keys( $fields ), '' ) + array( 'changelog' => array(), 'screenshots' => array() );
		if ( '' === $basename || '.' === dirname( $basename ) ) {
			return $out;
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own files.
		if ( is_readable( $dir . '/readme.txt' ) ) {
			$out = get_file_data( $dir . '/readme.txt', $fields ) + array( 'changelog' => self::changelog( (string) file_get_contents( $dir . '/readme.txt' ) ) ) + $out;
		}
		if ( is_readable( $dir . '/README.md' ) ) {
			$out['screenshots'] = self::screenshots( (string) file_get_contents( $dir . '/README.md' ) );
		}
		// phpcs:enable
		return $out;
	}

	/**
	 * The pictures of a README.md, as GitHub shows them: ![caption](path).
	 * Only paths within the plugin: the centre finds them in its repository.
	 *
	 * @param string $markdown README.md.
	 * @return array[] path, caption.
	 */
	private static function screenshots( $markdown ) {
		$out = array();
		preg_match_all( '/!\[([^\]]*)\]\(\s*([^)\s]+)(?:\s+"[^"]*")?\s*\)/', $markdown, $matches, PREG_SET_ORDER );
		foreach ( $matches as $match ) {
			$path = preg_replace( '#\A\./#', '', $match[2] );
			if ( count( $out ) < self::SCREENSHOTS && ! preg_match( '#\A[a-z]+:|\A/|\.\.#i', $path ) ) {
				$out[] = array( 'path' => $path, 'caption' => mb_substr( trim( $match[1] ), 0, 200 ) );
			}
		}
		return $out;
	}

	/**
	 * @param string $readme A readme's text.
	 * @return array[] version, notes; newest first, as written.
	 */
	private static function changelog( $readme ) {
		$out = array();
		if ( ! preg_match( '/^==\s*Changelog\s*==\s*$(.*?)(?=^==[^=]|\z)/ims', str_replace( "\r\n", "\n", $readme ), $section ) ) {
			return $out;
		}
		foreach ( explode( "\n", $section[1] ) as $line ) {
			$last = count( $out ) - 1;
			if ( preg_match( '/^=\s*v?([0-9][0-9A-Za-z.+_-]*)\s*=$/', trim( $line ), $match ) ) {
				if ( self::CHANGES === count( $out ) ) {
					break;
				}
				$out[] = array( 'version' => $match[1], 'notes' => array() );
			} elseif ( $last >= 0 && count( $out[ $last ]['notes'] ) < self::NOTES && preg_match( '/^\s*[*-]\s+(.+)$/', $line, $match ) ) {
				$out[ $last ]['notes'][] = mb_substr( trim( $match[1] ), 0, 300 );
			}
		}
		return $out;
	}

	/**
	 * WordPress says "production" unless told otherwise, also on a computer.
	 *
	 * @return string
	 */
	private static function environment() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return preg_match( '/(^|\.)(localhost|local|test)$|^127\./', $host ) ? 'local' : wp_get_environment_type();
	}
}
