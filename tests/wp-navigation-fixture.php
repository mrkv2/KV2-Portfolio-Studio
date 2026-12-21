<?php
/** Seed the disposable WordPress site used by the navigation integration test. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'http://127.0.0.1:8123' !== home_url() ) {
	exit( 1 );
}
$catalogue = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Toutes les réalisations', 'post_name' => 'realisations-tapissier', 'post_content' => '[kv2_portfolio]' ) );
$settings = KV2PS_Plugin::settings();
$settings['portfolio_page_url'] = home_url( '/realisation-tapisserie/' );
$settings['cta_benefits'] = "Devis gratuit\nPaiement en 4 fois";
update_option( 'kv2ps_settings', $settings );
$department = wp_insert_term( 'Hauts-de-Seine', 'kv2_ville' )['term_id'];
$city = wp_insert_term( 'Meudon (92)', 'kv2_ville', array( 'parent' => $department ) )['term_id'];
$service = wp_insert_term( 'Restauration', 'kv2_service' )['term_id'];
$style = wp_insert_term( 'Art déco', 'kv2_style' )['term_id'];
$seat = wp_insert_term( 'Fauteuil tonneau', 'kv2_meuble' )['term_id'];
$page_style = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Style Art déco', 'post_name' => 'style-art-deco' ) );
update_term_meta( $style, '_kv2ps_landing_url', get_permalink( $page_style ) );
$make = static function ( $title, $where, $dept ) {
	$id = wp_insert_post( array( 'post_type' => KV2PS_Post_Types::POST_TYPE, 'post_status' => 'publish', 'post_title' => $title, 'post_content' => 'Le projet de restauration du fauteuil.' ) );
	KV2PS_Post_Types::set_location( $id, array( 'city' => $where, 'department' => $dept ) );
	return $id;
};
$main = $make( 'Fauteuil à Meudon', 'Meudon', '92' );
foreach ( array( 'kv2_ville' => array( $city, $department ), 'kv2_style' => array( $style ), 'kv2_meuble' => array( $seat ), 'kv2_service' => array( $service ) ) as $tax => $terms ) {
	wp_set_post_terms( $main, array_map( 'intval', $terms ), $tax );
}
KV2PS_Post_Types::set_location( $main, array( 'city' => 'Meudon', 'department' => '92' ), false );
if ( 2 !== count( wp_get_post_terms( $main, 'kv2_ville' ) ) || ! get_taxonomy( 'kv2_ville' )->hierarchical || 'kv2_ville_terms' !== get_taxonomy( 'kv2_ville' )->rest_base ) {
	throw new RuntimeException( 'Native multiple places did not survive the address save.' );
}
foreach ( array( 'consent' => '1', 'rating' => 5, 'source' => 'Google Maps', 'visibility' => 'anonymous', 'source_url' => 'https://example.test/identifiant-prive' ) as $field => $value ) {
	update_post_meta( $main, '_kv2ps_testimonial_' . $field, $value );
}
update_post_meta( $main, '_kv2ps_testimonial', 'Excellent travail effectué et délais parfaitement respectés.' );
$city1 = $make( 'Premier fauteuil à Meudon', 'Meudon', '92' );
$city2 = $make( 'Second fauteuil à Meudon', 'Meudon', '92' );
$dept1 = $make( 'Bergère à Levallois-Perret', 'Levallois-Perret', '92' );
$dept2 = $make( 'Canapé à Sèvres', 'Sèvres', '92' );
$same_service = $make( 'Fauteuil à Versailles', 'Versailles', '78' );
wp_set_post_terms( $same_service, array( (int) $service ), 'kv2_service' );
$last = $make( 'Chaise à Pontoise', 'Pontoise', '95' );
$gallery = $make( 'Galerie seule', 'Meudon', '92' );
update_post_meta( $gallery, '_kv2ps_publication_mode', KV2PS_Compatibility::MODE_GALLERY );
$ids = KV2PS_Related::project_ids( $main );
if ( array( $city2, $city1, $dept2, $dept1, $same_service, $last ) !== array_map( 'intval', $ids ) ) {
	throw new RuntimeException( 'Related project order: ' . wp_json_encode( $ids ) );
}
$legacy1 = wp_insert_term( 'Levallois-Perret 92300', 'kv2_ville' )['term_id'];
$legacy2 = get_term_by( 'name', 'Levallois-Perret (92)', 'kv2_ville' )->term_id;
wp_set_post_terms( $dept1, array_map( 'intval', array( $legacy1, $legacy2, $department ) ), 'kv2_ville' );
foreach ( array( '_kv2ps_address_set', '_kv2ps_city', '_kv2ps_department' ) as $meta_key ) { delete_post_meta( $dept1, $meta_key ); }
$legacy_address = KV2PS_Post_Types::get_location( $dept1 );
if ( 'Levallois-Perret' !== $legacy_address['city'] || '92' !== $legacy_address['department'] ) {
	throw new RuntimeException( 'Historic and current terms for Levallois must resolve to one city.' );
}
$manifest = array(
	'case_id' => $main, 'related_ids' => $ids, 'case' => get_permalink( $main ), 'catalogue' => get_permalink( $catalogue ),
	'related' => array_map( 'get_permalink', $ids ), 'city' => $city, 'department' => $department,
);
file_put_contents( getenv( 'KV2PS_TEST_MANIFEST' ), wp_json_encode( $manifest ) );
