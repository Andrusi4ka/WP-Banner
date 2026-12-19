<?php
/**
 * Sends the signal: once a day, after something happened, and again later
 * when the centre did not answer. Never while a visitor waits.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Relevant_Beacon_Sender {

	const DAILY   = 'relevant_beacon_daily';
	const RETRY   = 'relevant_beacon_retry';
	const FAILED  = 'relevant_beacon_failed';
	const DELAYS  = array( 10 * MINUTE_IN_SECONDS, HOUR_IN_SECONDS, 6 * HOUR_IN_SECONDS );
	const TIMEOUT = 5;

	/** Seconds a task may be late before it is taken from WP-Cron. */
	const PATIENCE = 5 * MINUTE_IN_SECONDS;

	/** @var bool Whether to send at the end of this request. */
	private static $due = false;

	public static function init() {
		add_action( self::DAILY, array( __CLASS__, 'send' ) );
		add_action( self::RETRY, array( __CLASS__, 'send' ) );
		// After WordPress has flushed the page (priority 1).
		add_action( 'shutdown', array( __CLASS__, 'send_if_due' ), 100 );
	}

	/**
	 * @return bool Whether the beacon has a centre to report to.
	 */
	public static function is_on() {
		return Relevant_Beacon_Address::is_configured();
	}

	/**
	 * WordPress's own names the site's address, which is nobody's business
	 * but the centre's.
	 *
	 * @return string
	 */
	public static function user_agent() {
		return 'Relevant-Beacon';
	}

	/**
	 * Send once this request is over.
	 */
	public static function request() {
		self::$due = true;
	}

	/**
	 * Keep the daily signal scheduled, each site at a time of its own.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::DAILY ) ) {
			wp_schedule_event( time() + wp_rand( HOUR_IN_SECONDS, DAY_IN_SECONDS ), 'daily', self::DAILY );
		}
	}

	/**
	 * Where WP-Cron does not run, a signal that is overdue goes out with the
	 * next visit to the admin.
	 */
	public static function catch_up() {
		if ( wp_doing_cron() ) {
			return;
		}
		foreach ( array( self::RETRY, self::DAILY ) as $hook ) {
			$due = wp_next_scheduled( $hook );
			if ( $due && $due < time() - self::PATIENCE ) {
				wp_clear_scheduled_hook( $hook );
				self::request();
			}
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::DAILY );
		wp_clear_scheduled_hook( self::RETRY );
	}

	public static function send_if_due() {
		if ( ! self::$due ) {
			return;
		}
		// The browser gets its page now and does not wait for the centre.
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}
		self::send();
	}

	/**
	 * @return bool Whether the centre has it.
	 */
	public static function send() {
		self::$due = false;
		if ( ! self::is_on() || ! Relevant_Beacon_State::plugins() ) {
			return false;
		}
		try {
			$done = self::attempt( true );
		} catch ( Throwable $error ) {
			// Whatever goes wrong here must never be the site's problem.
			$done = false;
		}
		$done ? delete_option( self::FAILED ) : self::retry_later();
		return $done;
	}

	/**
	 * @param bool $may_renew Whether a new id may be made and tried once.
	 * @return bool
	 */
	private static function attempt( $may_renew ) {
		$address = Relevant_Beacon_Address::get();
		if ( '' === $address ) {
			return false;
		}
		$identity = Relevant_Beacon_Identity::get();
		$signal   = Relevant_Beacon_Signal::build( $identity );
		$response = self::post( $address, $signal, $identity['token'] );
		$status   = (int) wp_remote_retrieve_response_code( $response );
		$answer   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 === $status && ! empty( $answer['ok'] ) ) {
			Relevant_Beacon_State::forget_events( wp_list_pluck( $signal['events'], 'id' ) );
			Relevant_Beacon_State::drop_deleted();
			return true;
		}
		$code = isset( $answer['code'] ) ? $answer['code'] : '';
		if ( $may_renew && in_array( $code, array( 'plugin_monitor_address_changed', 'plugin_monitor_token' ), true ) ) {
			$before = Relevant_Beacon_Identity::made_for();
			Relevant_Beacon_Identity::renew( home_url() === $before ? '' : $before );
			return self::attempt( false );
		}
		if ( '' === $code ) {
			// Not an answer of the centre's: it may be somewhere else now.
			Relevant_Beacon_Address::expire();
		}
		return false;
	}

	/**
	 * @param string $address Centre.
	 * @param array  $signal  Signal.
	 * @param string $token   Token.
	 * @return array|WP_Error
	 */
	private static function post( $address, $signal, $token ) {
		return wp_remote_post(
			$address . 'signal',
			array(
				'timeout'             => self::TIMEOUT,
				'redirection'         => 0,
				'user-agent'          => self::user_agent(),
				'limit_response_size' => 4096,
				'headers'             => array(
					'Content-Type'           => 'application/json',
					'X-Plugin-Monitor-Token' => $token,
				),
				'body'                => wp_json_encode( $signal ),
			)
		);
	}

	/**
	 * Three more tries, further and further apart; then the daily signal.
	 */
	private static function retry_later() {
		$failed = (int) get_option( self::FAILED, 0 );
		if ( isset( self::DELAYS[ $failed ] ) && ! wp_next_scheduled( self::RETRY ) ) {
			wp_schedule_single_event( time() + self::DELAYS[ $failed ], self::RETRY );
			update_option( self::FAILED, $failed + 1, false );
		}
	}
}
