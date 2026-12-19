<?php
/**
 * Who the site is to the centre: an id and a token it makes for itself.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Identity {

	const OPTION = 'relevant_beacon_identity';

	/**
	 * @return array site_id, token, url, previous_url.
	 */
	public static function get() {
		$stored = get_option( self::OPTION );
		if ( is_array( $stored ) && isset( $stored['site_id'], $stored['token'], $stored['url'], $stored['previous'] ) ) {
			return $stored + array( 'previous_url' => self::unpack( $stored['previous'] ) );
		}
		return self::renew( '' );
	}

	/**
	 * A new id and token: on the first signal, and when the centre says the
	 * id belongs to another address (this is a copy, or the site moved).
	 *
	 * @param string $previous The address it had.
	 * @return array See get().
	 */
	public static function renew( $previous ) {
		$identity = array(
			'site_id'  => wp_generate_uuid4(),
			'token'    => bin2hex( random_bytes( 32 ) ),
			'url'      => self::pack( home_url() ),
			'previous' => self::pack( $previous ),
		);
		update_option( self::OPTION, $identity, false );
		return $identity + array( 'previous_url' => $previous );
	}

	/**
	 * The address the id was made for.
	 *
	 * @return string
	 */
	public static function made_for() {
		$identity = self::get();
		return self::unpack( $identity['url'] );
	}

	/**
	 * Packed, so that copying the site with a search and replace of its
	 * address does not rewrite where it came from.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function pack( $url ) {
		return base64_encode( $url ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- see above.
	}

	/**
	 * @param string $packed pack().
	 * @return string
	 */
	private static function unpack( $packed ) {
		return (string) base64_decode( (string) $packed, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- see pack().
	}
}
