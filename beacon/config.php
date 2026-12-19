<?php
/**
 * Which centre the beacon belongs to. Both values are public.
 *
 * Without a public key the beacon does nothing at all: it stores nothing and
 * sends nothing.
 *
 * @package Relevant_Beacon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// The signed file with the centre's address (Plugin Monitor → Settings).
	'address_file' => 'https://raw.githubusercontent.com/Andrusi4ka/plugin-monitor-address/main/address.json',
	// The centre's public key (same page).
	'public_key'   => 'vOxwq7AUymUTSdNprnHLnT2ODj3Qo1Ykk+cJDK03Wd4=',
);
