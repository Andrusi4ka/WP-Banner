<?php
/**
 * Where the centre is: read from a public file once a day, believed only
 * with the centre's signature.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Address {

	const OPTION   = 'relevant_beacon_address';
	const PROTOCOL = 1;

	/** @var array address_file, public_key. */
	private static $config = array( 'address_file' => '', 'public_key' => '' );

	/**
	 * @param array $config config.php.
	 */
	public static function configure( $config ) {
		/**
		 * Filters which centre the beacon belongs to (for tests).
		 *
		 * @param array $config address_file, public_key.
		 */
		self::$config = (array) apply_filters( 'relevant_beacon_config', $config ) + self::$config;
	}

	/**
	 * @return bool Whether the beacon has a centre at all.
	 */
	public static function is_configured() {
		return '' !== self::$config['public_key'] && '' !== self::$config['address_file'];
	}

	/**
	 * @return string The address of the centre's API, '' when not known.
	 */
	public static function get() {
		$known = self::stored();
		if ( $known['checked'] < time() - DAY_IN_SECONDS + HOUR_IN_SECONDS ) {
			$known = self::refresh( $known );
		}
		return $known['address'];
	}

	/**
	 * Look again at the next signal: the centre did not answer, perhaps
	 * because it has moved.
	 */
	public static function expire() {
		$known = self::stored();
		if ( '' !== $known['address'] ) {
			update_option( self::OPTION, array( 'checked' => 0 ) + $known, false );
		}
	}

	/**
	 * Read the file. The address known so far stays when it cannot be read,
	 * is not signed by the centre, or is older.
	 *
	 * @param array $known stored().
	 * @return array
	 */
	private static function refresh( $known ) {
		$response = wp_safe_remote_get( self::$config['address_file'], array( 'timeout' => 5, 'limit_response_size' => 4096, 'user-agent' => Relevant_Beacon_Sender::user_agent() ) );
		$file     = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		if ( self::is_valid( $file ) && $file['issued'] >= $known['issued'] ) {
			$known['address'] = $file['address'];
			$known['issued']  = $file['issued'];
		}
		$known['checked'] = '' === $known['address'] ? 0 : time();
		update_option( self::OPTION, $known, false );
		return $known;
	}

	/**
	 * @param mixed $file The file, decoded.
	 * @return bool
	 */
	private static function is_valid( $file ) {
		if ( ! is_array( $file ) || ! isset( $file['protocol'], $file['address'], $file['issued'], $file['signature'] ) ) {
			return false;
		}
		if ( self::PROTOCOL !== $file['protocol'] || ! is_int( $file['issued'] ) || ! is_string( $file['address'] ) || 0 !== strpos( $file['address'], 'https://' ) ) {
			return false;
		}
		return self::is_signed( 'address', self::PROTOCOL . "\n" . $file['address'] . "\n" . $file['issued'], $file['signature'] );
	}

	/**
	 * @param string $purpose   What it was signed for.
	 * @param string $message   Message.
	 * @param mixed  $signature Base64.
	 * @return bool Whether the centre signed it.
	 */
	public static function is_signed( $purpose, $message, $signature ) {
		$key       = base64_decode( self::$config['public_key'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- a binary key as text.
		$signature = is_string( $signature ) ? base64_decode( $signature, true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- a binary signature as text.
		if ( ! is_string( $key ) || 32 !== strlen( $key ) || ! is_string( $signature ) || 64 !== strlen( $signature ) ) {
			return false;
		}
		return sodium_crypto_sign_verify_detached( $signature, "plugin-monitor\n" . $purpose . "\n" . $message, $key );
	}

	/**
	 * @return array address, issued, checked.
	 */
	private static function stored() {
		$stored = get_option( self::OPTION );
		return ( is_array( $stored ) ? $stored : array() ) + array( 'address' => '', 'issued' => 0, 'checked' => 0 );
	}
}
