<?php
/** Exercise the actual review template and video renderer with WordPress media fixtures. */

define( 'ABSPATH', __DIR__ . '/' );
define( 'KV2PS_DIR', dirname( __DIR__ ) . '/' );
require_once KV2PS_DIR . 'includes/class-kv2ps-testimonial.php';
require_once KV2PS_DIR . 'includes/class-kv2ps-related.php';
function remove_accents( $s ) { return iconv( 'UTF-8', 'ASCII//TRANSLIT//IGNORE', $s ); }
function wp_parse_url( $s, $component ) { return parse_url( $s, $component ); }
function wp_trim_words( $s, $limit, $more ) { $words = explode( ' ', $s ); return count( $words ) > $limit ? implode( ' ', array_slice( $words, 0, $limit ) ) . $more : $s; }
function wp_list_pluck( $items, $field ) { return array_column( $items, $field ); }
require_once dirname( __DIR__ ) . '/includes/class-kv2ps-post-types.php';
require_once dirname( __DIR__ ) . '/includes/class-kv2ps-project-videos.php';

function __( $s, $domain ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html_e( $s, $domain ) { echo esc_html( $s ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s, $protocols = array() ) { return esc_attr( $s ); }
function absint( $v ) { return abs( (int) $v ); }
function get_post_field( $field, $id ) { return $GLOBALS['fixture_post'][ $field ] ?? ''; }
function wp_get_post_terms( $id, $tax, $args = array() ) { return array(); }
function is_wp_error( $value ) { return false; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['media_meta'][ $id ][ $key ] ?? ''; }
function wp_attachment_is_image( $id ) { return in_array( $id, array( 11, 14, 15 ), true ); }
function wp_get_attachment_image( $id, $size, $icon, $attr ) { return '<img data-id="' . (int) $id . '" alt="' . esc_attr( $attr['alt'] ?? '' ) . '">'; }
function get_post_type( $id ) { return in_array( $id, array( 11, 12, 13 ), true ) ? 'attachment' : 'post'; }
function get_post_mime_type( $id ) { return array( 11 => 'image/jpeg', 12 => 'video/mp4', 13 => 'video/webm' )[ $id ]; }
function wp_get_attachment_url( $id ) { return 'https://example.test/video-' . $id; }
function wp_get_attachment_caption( $id ) { return ''; }
function get_post_thumbnail_id( $id ) { return 1 === $id ? ( $GLOBALS['fixture_featured'] ?? 0 ) : 0; }
function wp_get_attachment_image_url( $id, $size ) { return false; }
function kv2_test_expect( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function kv2_review_fixture( $meta, $confidential = false ) {
	$post_id = 1;
	$GLOBALS['media_meta'][1] = $meta;
	$review = KV2PS_Testimonial::for_project( $post_id, $confidential );
	ob_start();
	include dirname( __DIR__ ) . '/templates/testimonial.php';
	return trim( ob_get_clean() );
}

$meta = array( '_kv2ps_testimonial' => 'Citation <client>.', '_kv2ps_testimonial_author' => 'Client anonyme' );
kv2_test_expect( '' === kv2_review_fixture( $meta ), 'A review requires publication consent.' );
$meta['_kv2ps_testimonial_consent'] = '1';
$html = kv2_review_fixture( $meta );
kv2_test_expect( false !== strpos( $html, 'Citation &lt;client&gt;.' ) && false !== strpos( $html, 'Client anonyme' ), 'Escape and render the original text.' );
foreach ( array( '<img', '<a ', '★', '<time' ) as $unexpected ) {
	kv2_test_expect( false === strpos( $html, $unexpected ), 'Text-only review must omit ' . $unexpected );
}
$meta['_kv2ps_testimonial_screenshot_id'] = 11;
$meta['_kv2ps_testimonial_source_url'] = 'https://example.test/review';
$meta['_kv2ps_testimonial_source'] = 'Google';
$meta['_kv2ps_testimonial_rating'] = 4;
$html = kv2_review_fixture( $meta );
kv2_test_expect( preg_match( '#<a href="https://example.test/review"[^>]*>\s*<img#', $html ) && strpos( $html, '<img' ) < strpos( $html, '<blockquote' ), 'The linked screenshot must precede the quote.' );
kv2_test_expect( false !== strpos( $html, '★★★★☆' ) && false !== strpos( $html, '4 sur 5' ), 'Rating requires both accessible text and correct stars.' );
$html = kv2_review_fixture( $meta, true );
foreach ( array( '<img', 'example.test', 'Client anonyme', 'Google' ) as $private ) {
	kv2_test_expect( false === strpos( $html, $private ), 'Confidential reviews must omit ' . $private );
}
$GLOBALS['fixture_post']['post_name'] = 'restauration-fauteuil-tonneau-art-deco-meudon';
$meta['_kv2ps_city'] = 'Meudon';
$meta['_kv2ps_department'] = '92';
$html = kv2_review_fixture( $meta );
kv2_test_expect( false !== strpos( $html, 'Client à Meudon (92)' ) && false === strpos( $html, '<img' ) && false === strpos( $html, '<a ' ), 'Anonymous legacy case must hide the original attachment and its source.' );
$meta['_kv2ps_testimonial_redacted_id'] = 11;
kv2_test_expect( false === strpos( kv2_review_fixture( $meta ), '<img' ), 'Original attachment cannot double as the redacted version.' );
$meta['_kv2ps_testimonial_redacted_id'] = 14;
kv2_test_expect( false !== strpos( kv2_review_fixture( $meta ), 'data-id="14"' ), 'Only a distinct redacted attachment may appear on an anonymous review.' );
$meta['_kv2ps_testimonial_visibility'] = 'anonymous';
$GLOBALS['fixture_post']['post_name'] = 'renamed-project';
kv2_test_expect( false === strpos( kv2_review_fixture( $meta ), '<a ' ), 'Stored visibility must survive a slug change.' );
foreach ( array( 'Google Avis' => 'google', 'Google Maps' => 'google', 'La Poste' => 'la-poste', 'Hauts-de-Seine Services' => 'hauts-de-seine-services' ) as $source => $brand ) {
	$meta['_kv2ps_testimonial_source'] = $source;
	$html = kv2_review_fixture( $meta );
	kv2_test_expect( false !== strpos( $html, 'kv2ps-review-mark--' . $brand ) && false === strpos( $html, 'example.test' ), 'Anonymous review exposes only the recognized platform.' );
}
$meta['_kv2ps_testimonial_source'] = 'Identifying text';
kv2_test_expect( false === strpos( kv2_review_fixture( $meta ), 'Identifying' ), 'Unrecognized private labels must be hidden.' );
unset( $meta['_kv2ps_testimonial_consent'] );
kv2_test_expect( '' === kv2_review_fixture( $meta ), 'Consent also protects the screenshot.' );
$GLOBALS['media_meta'][1] = array( '_kv2ps_video_ids' => array( 13, 11, 12, 13 ) );
$html = KV2PS_Project_Videos::render_videos_section( 1 );
kv2_test_expect( 2 === substr_count( $html, '<video ' ) && strpos( $html, 'video-13' ) < strpos( $html, 'video-12' ), 'Render supported videos once in their saved order.' );
kv2_test_expect( false !== strpos( $html, 'controls playsinline' ) && false === strpos( $html, 'autoplay' ), 'Visitors control playback.' );
kv2_test_expect( '' === KV2PS_Project_Videos::render_videos_section( 2 ), 'No empty video section.' );
echo "Tapissier 92 review and video rendering passed.\n";
