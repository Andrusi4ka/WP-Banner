<?php
/**
 * Updates one of our plugins to the latest release of its own repository.
 * The centre says only which plugin: where it comes from is written in the
 * plugin itself (Relevant_Beacon_Loader::plugin()).
 *
 * WordPress's own upgrader does the work. If the site no longer answers
 * afterwards, the version from before is put back.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Updater {

	const LOCK = 'relevant_beacon_update';

	/** @var string The plugin being updated, as WordPress names it. */
	private static $basename = '';

	/** @var string Its package. */
	private static $package = '';

	/**
	 * @param string $slug Plugin.
	 * @return true|WP_Error
	 */
	public static function update( $slug ) {
		$plugins = Relevant_Beacon_Loader::plugins();
		if ( ! isset( $plugins[ $slug ] ) || '' === $plugins[ $slug ]['repository'] ) {
			return self::error( 'unknown_plugin' );
		}
		self::load();
		$obstacle = self::obstacle( $plugins[ $slug ]['file'] );
		if ( '' !== $obstacle ) {
			return self::error( $obstacle );
		}
		if ( ! WP_Upgrader::create_lock( self::LOCK, 5 * MINUTE_IN_SECONDS ) ) {
			return self::error( 'busy' );
		}
		self::$basename = plugin_basename( $plugins[ $slug ]['file'] );
		self::$package  = 'https://github.com/' . $plugins[ $slug ]['repository'] . '/releases/latest/download/' . $slug . '.zip';
		$result         = self::run();
		WP_Upgrader::release_lock( self::LOCK );
		if ( true === $result ) {
			Relevant_Beacon_Hooks::updated_by_centre();
		}
		return $result;
	}

	private static function load() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/update.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	}

	/**
	 * @param string $file The plugin's main file.
	 * @return string Why it cannot be updated from here, '' when it can.
	 */
	private static function obstacle( $file ) {
		if ( file_exists( dirname( $file ) . '/.git' ) ) {
			return 'working_copy'; // An update would wipe the work in progress.
		}
		if ( ! wp_is_file_mod_allowed( 'relevant_beacon_update' ) ) {
			return 'not_allowed';
		}
		return 'direct' === get_filesystem_method( array(), WP_PLUGIN_DIR ) ? '' : 'filesystem';
	}

	/**
	 * @return true|WP_Error
	 */
	private static function run() {
		$was_healthy = self::is_healthy();
		$listener    = array( 'Relevant_Beacon_Hooks', 'upgraded' );
		// Reported once it is certain, not on the way.
		remove_action( 'upgrader_process_complete', $listener );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'offer' ), 99 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'inspect' ), 99, 2 );
		add_filter( 'http_headers_useragent', array( 'Relevant_Beacon_Sender', 'user_agent' ) );

		// Whatever it prints, also into buffers it leaves open, must not get
		// into the answer to the centre.
		$level = ob_get_level();
		ob_start();
		$upgrader = new Plugin_Upgrader( new WP_Ajax_Upgrader_Skin() );
		$results  = $upgrader->bulk_upgrade( array( self::$basename ) );
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}

		remove_filter( 'http_headers_useragent', array( 'Relevant_Beacon_Sender', 'user_agent' ) );
		remove_filter( 'upgrader_source_selection', array( __CLASS__, 'inspect' ), 99 );
		remove_filter( 'site_transient_update_plugins', array( __CLASS__, 'offer' ), 99 );
		add_action( 'upgrader_process_complete', $listener, 10, 2 );

		$result = isset( $results[ self::$basename ] ) ? $results[ self::$basename ] : null;
		if ( ! is_array( $result ) ) {
			return self::failure( $result, $upgrader->skin->get_errors() );
		}
		if ( $was_healthy && ! self::is_healthy() ) {
			return self::error( self::restore() ? 'restored' : 'broken' );
		}
		return true;
	}

	/**
	 * site_transient_update_plugins: our package as the update on offer, for
	 * this plugin only.
	 *
	 * @param mixed $updates What WordPress knows.
	 * @return object
	 */
	public static function offer( $updates ) {
		$updates = is_object( $updates ) ? clone $updates : new stdClass();
		$offer   = array( 'slug' => dirname( self::$basename ), 'plugin' => self::$basename, 'new_version' => '', 'url' => '', 'package' => self::$package );

		$updates->response = array( self::$basename => (object) $offer );
		return $updates;
	}

	/**
	 * upgrader_source_selection: before anything on the site is touched, see
	 * that the package is this plugin and newer.
	 *
	 * @param string|WP_Error $source        The unpacked folder.
	 * @param string          $remote_source The folder it is in.
	 * @return string|WP_Error
	 */
	public static function inspect( $source, $remote_source ) {
		global $wp_filesystem;
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		$new = Relevant_Beacon_Hooks::version( trailingslashit( $source ) . basename( self::$basename ) );
		$old = Relevant_Beacon_Hooks::version( WP_PLUGIN_DIR . '/' . self::$basename );
		if ( '' === $new ) {
			return self::error( 'package' );
		}
		if ( version_compare( $new, $old, '<=' ) ) {
			return self::error( 'up_to_date' );
		}
		// The folder may have another name on this site.
		$wanted = trailingslashit( $remote_source ) . dirname( self::$basename );
		if ( untrailingslashit( $source ) === $wanted ) {
			return $source;
		}
		return $wp_filesystem->move( $source, $wanted ) ? trailingslashit( $wanted ) : self::error( 'package' );
	}

	/**
	 * Whether the site's pages and its admin still run.
	 *
	 * @return bool False on a server error; no answer at all says nothing.
	 */
	private static function is_healthy() {
		foreach ( array( home_url( '/' ), admin_url( 'admin-ajax.php' ) ) as $url ) {
			$url      = add_query_arg( 'relevant-beacon-check', wp_rand(), $url );
			$response = wp_remote_get( $url, array( 'timeout' => 15, 'sslverify' => false, 'limit_response_size' => 1024 ) );
			if ( (int) wp_remote_retrieve_response_code( $response ) >= 500 ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Put the version from before back, from the copy WordPress keeps until
	 * the request is over.
	 *
	 * @return bool
	 */
	private static function restore() {
		global $wp_filesystem;
		$folder = dirname( self::$basename );
		$copy   = $wp_filesystem->wp_content_dir() . 'upgrade-temp-backup/plugins/' . $folder;
		$place  = $wp_filesystem->wp_plugins_dir() . $folder;
		if ( ! $wp_filesystem->is_dir( $copy ) ) {
			return false;
		}
		return true === move_dir( $copy, $place, true );
	}

	/**
	 * @param mixed    $result What the upgrader gave for the plugin.
	 * @param WP_Error $errors What it said on the way.
	 * @return WP_Error
	 */
	private static function failure( $result, $errors ) {
		$codes = array_merge( is_wp_error( $result ) ? $result->get_error_codes() : array(), $errors->get_error_codes() );
		foreach ( $codes as $code ) {
			if ( 0 === strpos( (string) $code, 'relevant_beacon_' ) ) {
				return self::error( substr( $code, strlen( 'relevant_beacon_' ) ) );
			}
		}
		if ( array_intersect( array( 'incompatible_php_required_version', 'incompatible_wp_required_version' ), $codes ) ) {
			return self::error( 'incompatible' );
		}
		return self::error( in_array( 'download_failed', $codes, true ) ? 'download' : 'failed' );
	}

	/**
	 * @param string $code What went wrong; the centre has the words for it.
	 * @return WP_Error
	 */
	private static function error( $code ) {
		return new WP_Error( 'relevant_beacon_' . $code, 'Not updated: ' . $code . '.', array( 'status' => 409 ) );
	}
}
