<?php
/**
 * The beacon: reports to the centre (the Plugin Monitor plugin) which of our
 * plugins a site has, their versions and what happens to them. See README.md.
 *
 * Every plugin of ours brings its own copy of this folder. Each copy signs
 * in here; on "plugins_loaded" only the newest one is loaded, for all.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Relevant_Beacon_Loader', false ) ) {
	require __DIR__ . '/class-relevant-beacon-loader.php';
}

Relevant_Beacon_Loader::add( '1.2.0', __DIR__ );
