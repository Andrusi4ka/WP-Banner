<?php
/**
 * How many users of each role may use a plugin. Numbers only, no names.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Access {

	/**
	 * Asks per role, not per user: a shop may have thousands of customers.
	 * A capability given to a single user is not seen.
	 *
	 * @param string $capability The plugin's.
	 * @return array role => users.
	 */
	public static function count( $capability ) {
		$users = count_users();
		$out   = array();
		foreach ( $users['avail_roles'] as $role => $number ) {
			if ( $number > 0 && self::role_can( $role, $capability ) ) {
				$out[ $role ] = (int) $number;
			}
		}
		return $out;
	}

	/**
	 * Asked through a user who has just this role, so that capabilities
	 * given at run time (user_has_cap) count as they do for a real one.
	 *
	 * @param string $role       Role.
	 * @param string $capability Capability.
	 * @return bool
	 */
	private static function role_can( $role, $capability ) {
		$object = get_role( $role );
		if ( ! $object ) {
			return false;
		}
		$user          = new WP_User();
		$user->roles   = array( $role );
		$user->caps    = array( $role => true );
		$user->allcaps = $object->capabilities + array( $role => true );
		return $user->has_cap( $capability );
	}
}
