<?php
/**
 * Chooses the newest copy of the beacon on the site and loads it once.
 *
 * Whichever plugin loads first brings this class, perhaps an old copy of it:
 * keep its public methods as they are in every later version.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Loader {

	/** @var array version => folder. */
	private static $copies = array();

	/** @var array slug => file, name, capability, repository: those running now. */
	private static $plugins = array();

	/** @var bool */
	private static $booted = false;

	/**
	 * @param string $version The copy's version.
	 * @param string $dir     Its folder.
	 */
	public static function add( $version, $dir ) {
		if ( ! self::$copies ) {
			add_action( 'plugins_loaded', array( __CLASS__, 'start' ), 0 );
		}
		self::$copies[ $version ] = $dir;
	}

	/**
	 * Report a plugin. Called by its main file.
	 *
	 * @param string $slug       Slug.
	 * @param string $file       Main file.
	 * @param string $name       Name.
	 * @param string $capability What a user needs to use the plugin.
	 * @param string $repository "owner/name" on GitHub; its latest release has
	 *                           the plugin as "slug.zip". '' for no updates
	 *                           from the centre.
	 */
	public static function plugin( $slug, $file, $name, $capability, $repository = '' ) {
		self::$plugins[ $slug ] = compact( 'file', 'name', 'capability', 'repository' );
		// Being activated right now: the others were loaded long ago.
		if ( did_action( 'plugins_loaded' ) ) {
			self::start();
		}
	}

	/**
	 * @return array See $plugins.
	 */
	public static function plugins() {
		return self::$plugins;
	}

	/**
	 * Only where plugins are managed: never on the site's own pages.
	 */
	public static function start() {
		if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || did_action( 'rest_api_init' ) ) {
			self::boot();
		} else {
			add_action( 'rest_api_init', array( __CLASS__, 'boot' ), 0 );
		}
	}

	/**
	 * Every file at once: an update replaces them while the old code is
	 * still running, so none may be loaded later.
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		uksort( self::$copies, 'version_compare' );
		$dir = end( self::$copies );
		foreach ( array( 'state', 'identity', 'address', 'access', 'signal', 'sender', 'hooks', 'setting', 'updater', 'request' ) as $part ) {
			require_once $dir . '/class-relevant-beacon-' . $part . '.php';
		}
		Relevant_Beacon_Address::configure( require $dir . '/config.php' );
		Relevant_Beacon_Sender::init();
		Relevant_Beacon_Hooks::init();
		Relevant_Beacon_Setting::init();
		Relevant_Beacon_Request::init();
	}

	/**
	 * For a plugin's uninstall.php: report that it is being deleted and, if
	 * it was the last one, remove what the beacon stored.
	 *
	 * @param string $slug Slug.
	 */
	public static function uninstall( $slug ) {
		self::boot();
		Relevant_Beacon_Hooks::uninstalled( $slug );
	}
}
