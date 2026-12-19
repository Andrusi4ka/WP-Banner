<?php
/**
 * Notices what happens to the plugins: activation, update, deactivation,
 * deletion, and who did it.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Hooks {

	/** @var bool Whether the update being reported was asked for by the centre. */
	private static $by_centre = false;

	public static function init() {
		add_action( 'activated_plugin', array( __CLASS__, 'activated' ) );
		add_action( 'deactivated_plugin', array( __CLASS__, 'deactivated' ) );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'upgraded' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'look' ) );
		if ( wp_doing_cron() ) {
			add_action( 'init', array( __CLASS__, 'look' ) );
		}
	}

	/**
	 * Compare the plugins running with what was last known, and report any
	 * change nobody told of (files replaced over FTP), or a new update that
	 * WordPress offers. The centre works out the event.
	 */
	public static function look() {
		if ( ! Relevant_Beacon_Sender::is_on() ) {
			return;
		}
		Relevant_Beacon_Sender::catch_up();
		Relevant_Beacon_Sender::schedule();
		$known = Relevant_Beacon_State::plugins();
		foreach ( Relevant_Beacon_Loader::plugins() as $slug => $plugin ) {
			$now = self::describe( $plugin, 'active' );
			// No version: its files are being replaced this very moment.
			if ( '' !== $now['version'] && ( ! isset( $known[ $slug ] ) || $now !== $known[ $slug ] ) ) {
				Relevant_Beacon_State::set_plugin( $slug, $now );
				Relevant_Beacon_Sender::request();
			}
		}
		self::look_for_missing( $known );
	}

	/**
	 * @param string $basename Plugin, as WordPress names it.
	 */
	public static function activated( $basename ) {
		$plugins = Relevant_Beacon_Loader::plugins();
		$slug    = self::slug( $basename );
		if ( '' === $slug || ! isset( $plugins[ $slug ] ) || ! Relevant_Beacon_Sender::is_on() ) {
			return;
		}
		$known = Relevant_Beacon_State::plugins();
		$now   = self::describe( $plugins[ $slug ], 'active' );
		Relevant_Beacon_State::set_plugin( $slug, $now );
		$is_new = ! isset( $known[ $slug ] ) || 'deleted' === $known[ $slug ]['status'];
		self::event( $is_new ? 'installed' : 'activated', $slug, '', $now['version'] );
	}

	/**
	 * @param string $basename Plugin.
	 */
	public static function deactivated( $basename ) {
		$slug  = self::slug( $basename );
		$known = Relevant_Beacon_State::plugins();
		if ( ! isset( $known[ $slug ] ) || ! Relevant_Beacon_Sender::is_on() ) {
			return;
		}
		Relevant_Beacon_State::set_plugin( $slug, array( 'status' => 'inactive' ) );
		self::event( 'deactivated', $slug, '', $known[ $slug ]['version'] );
		if ( ! in_array( 'active', wp_list_pluck( Relevant_Beacon_State::plugins(), 'status' ), true ) ) {
			// Nobody is left to answer the schedule.
			Relevant_Beacon_Sender::unschedule();
		}
	}

	/**
	 * Something was installed or updated: see whose version on the disk is
	 * another one now. (The code running is still the old one.)
	 *
	 * @param WP_Upgrader $upgrader Not used.
	 * @param array       $extra    What was done.
	 */
	public static function upgraded( $upgrader, $extra ) {
		if ( ! isset( $extra['type'] ) || 'plugin' !== $extra['type'] || ! Relevant_Beacon_Sender::is_on() ) {
			return;
		}
		clearstatcache();
		foreach ( Relevant_Beacon_State::plugins() as $slug => $plugin ) {
			$version = self::version( WP_PLUGIN_DIR . '/' . $plugin['basename'] );
			if ( '' !== $version && $version !== $plugin['version'] ) {
				Relevant_Beacon_State::set_plugin( $slug, array( 'version' => $version ) );
				self::event( 'updated', $slug, $plugin['version'], $version );
			}
		}
	}

	/**
	 * An update asked for by the centre is done: report it.
	 */
	public static function updated_by_centre() {
		self::$by_centre = true;
		self::upgraded( null, array( 'type' => 'plugin' ) );
		self::$by_centre = false;
	}

	/**
	 * Called while the plugin is being deleted. Sent at once: there may be
	 * nothing left to send it later.
	 *
	 * @param string $slug Slug.
	 */
	public static function uninstalled( $slug ) {
		$known = Relevant_Beacon_State::plugins();
		if ( isset( $known[ $slug ] ) && Relevant_Beacon_Sender::is_on() ) {
			Relevant_Beacon_State::set_plugin( $slug, array( 'status' => 'deleted' ) );
			self::event( 'deleted', $slug, $known[ $slug ]['version'], '' );
			Relevant_Beacon_Sender::send();
		}
		// Others of ours: known from before, or running now.
		$others = $known + Relevant_Beacon_Loader::plugins();
		unset( $others[ $slug ] );
		if ( ! $others ) {
			Relevant_Beacon_State::erase();
			Relevant_Beacon_Sender::unschedule();
		}
	}

	/**
	 * Plugins once known whose folder is gone without a word.
	 *
	 * @param array $known Relevant_Beacon_State::plugins().
	 */
	private static function look_for_missing( $known ) {
		$running = Relevant_Beacon_Loader::plugins();
		foreach ( $known as $slug => $plugin ) {
			if ( isset( $running[ $slug ] ) || 'deleted' === $plugin['status'] ) {
				continue;
			}
			$status = file_exists( WP_PLUGIN_DIR . '/' . $plugin['basename'] ) ? 'inactive' : 'deleted';
			if ( $status !== $plugin['status'] ) {
				Relevant_Beacon_State::set_plugin( $slug, array( 'status' => $status ) );
				Relevant_Beacon_Sender::request();
			}
		}
	}

	/**
	 * @param string $type Type.
	 * @param string $slug Plugin.
	 * @param string $from Version before.
	 * @param string $to   Version now.
	 */
	private static function event( $type, $slug, $from, $to ) {
		list( $source, $role ) = self::who();
		Relevant_Beacon_State::add_event(
			array(
				'id'     => wp_generate_uuid4(),
				'type'   => $type,
				'plugin' => $slug,
				'from'   => $from,
				'to'     => $to,
				'role'   => $role,
				'source' => $source,
				'at'     => time(),
			)
		);
		Relevant_Beacon_Sender::request();
	}

	/**
	 * What did it. Of a person only the role is told, never who it was.
	 *
	 * @return string[] Source and role.
	 */
	private static function who() {
		if ( self::$by_centre ) {
			return array( 'center', '' );
		}
		if ( wp_doing_cron() ) {
			return array( 'auto', '' );
		}
		$roles = wp_get_current_user()->roles;
		return $roles ? array( 'user', (string) reset( $roles ) ) : array( 'unknown', '' );
	}

	/**
	 * @param array  $plugin From the loader.
	 * @param string $status Status.
	 * @return array As Relevant_Beacon_State keeps it.
	 */
	private static function describe( $plugin, $status ) {
		$basename = plugin_basename( $plugin['file'] );
		$header   = self::header( $plugin['file'] );
		return array(
			'basename'    => $basename,
			'name'        => $plugin['name'],
			'version'     => $header['version'],
			'status'      => $status,
			'available'   => self::available( $basename ),
			'description' => $header['description'],
			'author'      => $header['author'],
		);
	}

	/**
	 * The newer version WordPress offers to update to (on Plugins and on
	 * Updates). The plugin's own update checker puts it there.
	 *
	 * @param string $basename Plugin, as WordPress names it.
	 * @return string '' when there is none.
	 */
	private static function available( $basename ) {
		$updates = get_site_transient( 'update_plugins' );
		return isset( $updates->response[ $basename ]->new_version ) ? (string) $updates->response[ $basename ]->new_version : '';
	}

	/**
	 * @param string $file Main file.
	 * @return string Its version, '' when there is none.
	 */
	public static function version( $file ) {
		return self::header( $file )['version'];
	}

	/**
	 * What the plugin says of itself in its main file, as on Plugins.
	 *
	 * @param string $file Main file.
	 * @return string[] version, description, author; '' each when missing.
	 */
	private static function header( $file ) {
		$fields = array( 'version' => 'Version', 'description' => 'Description', 'author' => 'Author' );
		return is_readable( $file ) ? get_file_data( $file, $fields ) : array_fill_keys( array_keys( $fields ), '' );
	}

	/**
	 * @param string $basename Plugin.
	 * @return string '' when it is none of ours.
	 */
	private static function slug( $basename ) {
		foreach ( Relevant_Beacon_Loader::plugins() as $slug => $plugin ) {
			if ( plugin_basename( $plugin['file'] ) === $basename ) {
				return $slug;
			}
		}
		return '';
	}
}
