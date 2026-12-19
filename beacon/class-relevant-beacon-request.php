<?php
/**
 * What the centre may ask of the site: report now, or update one of our
 * plugins to its latest release. Nothing else, and only with the centre's
 * signature. POST /wp-json/relevant-beacon/v1/ask
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Request {

	const ROUTE_NAMESPACE = 'relevant-beacon/v1';
	const LAST            = 'relevant_beacon_last_request';
	const PURPOSES        = array( 'report', 'update' );

	/** Clocks may differ by this much, in milliseconds. */
	const MAX_AGE = 600000;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/ask',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'answer' ),
				// The centre is no user of the site: its signature counts.
				'permission_callback' => array( __CLASS__, 'is_allowed' ),
			)
		);
	}

	/**
	 * One answer for everything that is wrong: a stranger learns nothing.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function is_allowed( $request ) {
		if ( Relevant_Beacon_Sender::is_on() && self::is_valid( $request->get_json_params() ) ) {
			return true;
		}
		return new WP_Error( 'relevant_beacon_refused', 'Refused.', array( 'status' => 403 ) );
	}

	/**
	 * @param WP_REST_Request $request Request, allowed.
	 * @return array|WP_Error
	 */
	public static function answer( $request ) {
		$data = $request->get_json_params();
		// Each request once: a later one must have a later time.
		update_option( self::LAST, $data['time'], false );
		Relevant_Beacon_Hooks::look();
		if ( 'update' === $data['purpose'] ) {
			$done = Relevant_Beacon_Updater::update( $data['plugin'] );
			if ( is_wp_error( $done ) ) {
				return $done;
			}
		}
		return array( 'ok' => Relevant_Beacon_Sender::send() );
	}

	/**
	 * What the centre signs, besides the purpose. "by" is empty nowadays.
	 *
	 * @param array $data The request.
	 * @return string
	 */
	public static function message( $data ) {
		return implode( "\n", array( 1, $data['site_id'], $data['plugin'], $data['by'], $data['time'] ) );
	}

	/**
	 * @param mixed $data The request.
	 * @return bool
	 */
	private static function is_valid( $data ) {
		$data = ( is_array( $data ) ? $data : array() ) + array( 'purpose' => '', 'site_id' => '', 'plugin' => '', 'by' => '', 'time' => 0, 'signature' => '' );
		foreach ( array( 'purpose', 'site_id', 'plugin', 'by', 'signature' ) as $key ) {
			if ( ! is_string( $data[ $key ] ) ) {
				return false;
			}
		}
		if ( ! is_int( $data['time'] ) || ! in_array( $data['purpose'], self::PURPOSES, true ) ) {
			return false;
		}
		if ( ! Relevant_Beacon_Address::is_signed( $data['purpose'], self::message( $data ), $data['signature'] ) ) {
			return false;
		}
		$identity = Relevant_Beacon_Identity::get();
		$now      = (int) round( microtime( true ) * 1000 );
		return hash_equals( $identity['site_id'], $data['site_id'] )
			&& abs( $now - $data['time'] ) <= self::MAX_AGE
			&& $data['time'] > (int) get_option( self::LAST, 0 );
	}
}
