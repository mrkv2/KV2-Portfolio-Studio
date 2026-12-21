<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'http://127.0.0.1:8123' !== home_url() ) { exit( 1 ); }
$form = WPCF7_ContactForm::get_template();
$form->set_title( 'Contact Atelier' );
$mail = $form->prop( 'mail' );
$mail['body'] = 'Demande : [your-prestations]';
$mail['recipient'] = 'atelier@example.org';
$form->set_properties( array(
	'form' => '[text* your-name] [email* your-email] [textarea your-prestations] [submit "Envoyer"]', 'mail' => $mail,
) );
$form->save();
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'contact', 'post_title' => 'Contact', 'post_content' => '[contact-form-7 id="' . $form->id() . '"]' ) );
$settings = KV2PS_Plugin::settings();
$settings['form_url'] = get_permalink( $page );
update_option( 'kv2ps_settings', $settings );
$path = getenv( 'KV2PS_TEST_MANIFEST' );
$m = json_decode( file_get_contents( $path ), true );
$m['contact'] = get_permalink( $page );
$m['form'] = $form->id();
file_put_contents( $path, wp_json_encode( $m ) );
