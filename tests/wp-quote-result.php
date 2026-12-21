<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'http://127.0.0.1:8123' !== home_url() ) { exit( 1 ); }
$m = json_decode( file_get_contents( getenv( 'KV2PS_TEST_MANIFEST' ) ), true );
$calls = get_option( 'kv2ps_test_mail', array() );
if ( 2 !== count( $calls ) || count( $calls[0]['files'] ) !== 1 || $calls[0]['files'][0] < 1 || ! empty( $calls[1]['files'] ) ) {
	throw new RuntimeException( 'Wrong message or attachment count: ' . wp_json_encode( $calls ) );
}
foreach ( $calls as $call ) {
	foreach ( array( 'Mon fauteuil similaire', 'Fauteuil à Meudon', $m['case'] ) as $text ) {
		if ( false === strpos( $call['body'], $text ) || false !== strpos( $call['body'], 'UNTRUSTED' ) ) {
			throw new RuntimeException( 'Missing canonical project reference or original request: ' . $call['body'] );
		}
	}
}
$messages = get_posts( array( 'post_type' => 'flamingo_inbound', 'post_status' => 'any', 'numberposts' => 2 ) );
if ( 2 !== count( $messages ) ) { throw new RuntimeException( 'Flamingo did not record both submissions.' ); }
foreach ( $messages as $message ) {
	$fields = get_post_meta( $message->ID, '_field_kv2ps_project_url', true );
	if ( $fields !== $m['case'] ) { throw new RuntimeException( 'Missing canonical project URL in Flamingo.' ); }
}
echo "Verified contextual email and Flamingo on disposable WordPress, with and without a photo.\n";
