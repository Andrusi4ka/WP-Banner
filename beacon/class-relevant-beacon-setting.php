<?php
/**
 * Beacon 1.0.0 had a switch on the plugins' settings pages. It is gone, but
 * plugins made with that version still call this class, and the beacon they
 * get may be this one, from another plugin: keep the methods.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Setting {

	const OPTION = 'relevant_beacon_enabled';

	/**
	 * The switch's old value no longer counts.
	 */
	public static function init() {
		if ( false !== get_option( self::OPTION ) ) {
			delete_option( self::OPTION );
		}
	}

	public static function register() {}

	public static function render() {}
}
