<?php
/** Disposable WordPress fixture. Record outgoing messages before any transport runs. */
if ( ! defined( 'ABSPATH' ) || 'http://127.0.0.1:8123' !== home_url() ) { return; }
add_filter( 'pre_wp_mail', static function ( $unused, $args ) {
	$files = array_map( 'filesize', array_values( (array) $args['attachments'] ) );
	$calls = get_option( 'kv2ps_test_mail', array() );
	$calls[] = array( 'body' => $args['message'], 'files' => $files );
	update_option( 'kv2ps_test_mail', $calls );
	return true;
}, 10, 2 );
