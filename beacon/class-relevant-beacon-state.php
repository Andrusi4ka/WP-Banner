<?php
/**
 * What the beacon remembers on the site: its plugins, the events waiting to
 * be sent, and whether it is switched on.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_State {

	const PLUGINS    = 'relevant_beacon_plugins';
	const QUEUE      = 'relevant_beacon_queue';
	const MAX_EVENTS = 100;

	/**
	 * @return array slug => basename, name, version, status.
	 */
	public static function plugins() {
		$plugins = get_option( self::PLUGINS );
		return is_array( $plugins ) ? $plugins : array();
	}

	/**
	 * @param string $slug   Slug.
	 * @param array  $change Fields to change.
	 */
	public static function set_plugin( $slug, $change ) {
		$plugins          = self::plugins();
		$before           = isset( $plugins[ $slug ] ) ? $plugins[ $slug ] : array();
		$plugins[ $slug ] = $change + $before;
		update_option( self::PLUGINS, $plugins, false );
	}

	/**
	 * Forget the plugins that are gone, once the centre knows.
	 */
	public static function drop_deleted() {
		$left = array();
		foreach ( self::plugins() as $slug => $plugin ) {
			if ( 'deleted' !== $plugin['status'] ) {
				$left[ $slug ] = $plugin;
			}
		}
		update_option( self::PLUGINS, $left, false );
	}

	/**
	 * @return array[] Events waiting, oldest first.
	 */
	public static function queue() {
		$queue = get_option( self::QUEUE );
		return is_array( $queue ) ? $queue : array();
	}

	/**
	 * @param array $event The event as it is sent.
	 */
	public static function add_event( $event ) {
		$queue   = self::queue();
		$queue[] = $event;
		update_option( self::QUEUE, array_slice( $queue, -self::MAX_EVENTS ), false );
	}

	/**
	 * Take the events sent out of the queue; any added meanwhile stay.
	 *
	 * @param string[] $ids Event ids.
	 */
	public static function forget_events( $ids ) {
		$left = array();
		foreach ( self::queue() as $event ) {
			if ( ! in_array( $event['id'], $ids, true ) ) {
				$left[] = $event;
			}
		}
		update_option( self::QUEUE, $left, false );
	}

	/**
	 * Remove everything the beacon stored on the site.
	 */
	public static function erase() {
		$options = array( self::PLUGINS, self::QUEUE, Relevant_Beacon_Setting::OPTION, Relevant_Beacon_Identity::OPTION, Relevant_Beacon_Address::OPTION, Relevant_Beacon_Sender::FAILED, Relevant_Beacon_Request::LAST );
		array_map( 'delete_option', $options );
	}
}
