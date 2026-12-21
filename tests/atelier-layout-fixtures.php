<?php
/** Render the shipped template with differently populated projects. Loaded after tapissier-92-media.php. */
function get_posts( $args ) { return array(); }
function get_terms( $args ) { return array(); }
require_once KV2PS_DIR . 'includes/class-kv2ps-plugin.php';
require_once KV2PS_DIR . 'includes/class-kv2ps-project-labels.php';
require_once KV2PS_DIR . 'includes/class-kv2ps-quote-request.php';
class KV2PS_Compatibility {
	const MODE_GALLERY = 'gallery';
	public static function adjacent_case_study( $id, $direction ) { return 0; }
}
class WP_Query {
	public function have_posts() { return false; }
}
function wp_parse_args( $given, $defaults ) { return array_merge( $defaults, $given ); }
function get_option( $key, $fallback = false ) { return $fallback; }
function home_url( $path ) { return 'https://example.test' . $path; }
function get_bloginfo( $name ) { return 'Atelier'; }
function get_header() {}
function get_footer() {}
function post_password_required() { return false; }
function the_post() { $GLOBALS['loop_pending'] = false; }
function have_posts() { return $GLOBALS['loop_pending']; }
function get_the_ID() { return 1; }
function post_class( $c ) { echo 'class="' . esc_attr( $c ) . '"'; }
function has_excerpt() { return ! empty( $GLOBALS['fixture_post']['excerpt'] ); }
function get_the_excerpt() { return $GLOBALS['fixture_post']['excerpt']; }
function the_content() { echo $GLOBALS['fixture_post']['post_content']; }
function the_title() { echo 'Restauration d’un fauteuil tonneau Art déco à Meudon (92)'; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function strip_shortcodes( $s ) { return $s; }
function get_the_terms( $id, $tax ) { return array(); }
function get_taxonomy( $name ) { return false; }
function wp_get_attachment_image_src( $id, $size ) { return array( 'test.jpg', 736, 828 ); }
function wp_kses_post( $s ) { return $s; }
function esc_attr_e( $s, $domain ) { echo esc_attr( $s ); }
function shortcode_exists( $name ) { return false; }
function wp_reset_postdata() {}
function kv2_case_fixture( $fields, $meta = array(), $featured = 0 ) {
	$GLOBALS['loop_pending'] = true;
	$GLOBALS['fixture_featured'] = $featured;
	$GLOBALS['fixture_post'] = array_merge( array( 'post_name' => 'example', 'post_content' => '' ), $fields );
	$GLOBALS['media_meta'][1] = $meta;
	ob_start();
	include KV2PS_DIR . 'templates/single-kv2_realisation.php';
	return ob_get_clean();
}

$intro = '<p>La restauration d’un fauteuil tonneau à Meudon.</p>';
$case_meta = array(
	'_kv2ps_before_images' => array( 11 ), '_kv2ps_after_images' => array( 14 ),
	'_kv2ps_compare_slider' => 1, '_kv2ps_video_ids' => array( 12 ),
	'_kv2ps_problem' => 'Assise déchirée.', '_kv2ps_intervention' => 'Remplacement des mousses.',
	'_kv2ps_result' => 'Garniture remise en état.', '_kv2ps_materials' => 'Tissu Froca, finition passepoilée.',
	'_kv2ps_initial_state' => 'Tissu ancien.', '_kv2ps_duration' => 'Six semaines.',
	'_kv2ps_testimonial_consent' => 1, '_kv2ps_testimonial' => 'Excellente restauration.',
	'_kv2ps_testimonial_source' => 'Google', '_kv2ps_testimonial_rating' => 5,
	'_kv2ps_testimonial_author' => 'Private-name', '_kv2ps_testimonial_screenshot_id' => 11,
	'_kv2ps_testimonial_source_url' => 'https://example.test/private-review',
	'_kv2ps_city' => 'Meudon', '_kv2ps_department' => '92',
);
$full = kv2_case_fixture( array( 'post_name' => 'restauration-fauteuil-tonneau-art-deco-meudon', 'post_content' => $intro ), $case_meta, 14 );
kv2_test_expect( 1 === substr_count( $full, $intro ) && strpos( $full, $intro ) < strpos( $full, 'type="range"' ), 'The short post should become the introduction exactly once.' );
kv2_test_expect( 1 === substr_count( $full, 'type="range"' ) && 1 === substr_count( $full, '<video ' ), 'One primary comparator, one film.' );
kv2_test_expect( false !== strpos( $full, 'has-film-and-story' ) && false !== strpos( $full, 'Six semaines.' ), 'Paired story and film with full-width facts.' );
kv2_test_expect( false !== strpos( $full, 'kv2ps-review' ) && strpos( $full, 'kv2ps-review' ) < strpos( $full, '<section class="kv2ps-cta"' ), 'Contact should immediately follow the project and its review.' );
kv2_test_expect( false === strpos( $full, 'Private-name' ) && false === strpos( $full, 'private-review' ), 'Anonymous mode must protect the rendered page.' );

kv2_test_expect( false !== strpos( $full, '5 sur 5' ) && strpos( $full, 'kv2ps-review-band' ) < strpos( $full, 'type="range"' ), 'The individual score belongs directly under the introduction.' );
kv2_test_expect( false !== strpos( $full, 'href="#kv2ps-avis-client"' ) && 1 === substr_count( $full, 'id="kv2ps-avis-client"' ), 'Anonymous band links to one full testimonial.' );

$rich = '<h2>Contenu long</h2><p>Texte existant avec <a href="/fauteuils/">un lien</a>.</p>';
$text_only = kv2_case_fixture( array( 'post_content' => $rich ) );
kv2_test_expect( 1 === substr_count( $text_only, $rich ) && false === strpos( $text_only, 'has-artwork' ) && false === strpos( $text_only, 'class="kv2ps-workshop' ), 'Rich content survives once; no empty image or video column.' );
$after = kv2_case_fixture( array(), array( '_kv2ps_after_images' => array( 14 ) ), 14 );
kv2_test_expect( 1 === substr_count( $after, 'data-id="14"' ) && false === strpos( $after, 'type="range"' ), 'A single after photo is shown once.' );
$extra = $case_meta;
$extra['_kv2ps_after_images'][] = 15;
$extra['_kv2ps_video_ids'][] = 13;
$multi = kv2_case_fixture( array(), $extra, 0 );
kv2_test_expect( false !== strpos( $multi, 'data-id="15"' ) && 2 === substr_count( $multi, '<video ' ) && false === strpos( $multi, 'has-film-and-story' ), 'Unmatched photographs and multiple films must keep their space.' );
$facts = kv2_case_fixture( array(), array( '_kv2ps_materials' => 'Tissu' ) );
kv2_test_expect( false !== strpos( $facts, 'kv2ps-specs' ) && false === strpos( $facts, 'class="kv2ps-workshop' ), 'A sparse project must not reserve a side column.' );
kv2_test_expect( KV2PS_Plugin::is_intro_content( '<!-- wp:paragraph -->' . $intro . '<!-- /wp:paragraph -->' ) && ! KV2PS_Plugin::is_intro_content( '[gallery ids="11"]' ), 'Plain block paragraphs promote correctly and shortcodes stay in the content.' );

$formatted = '<!-- wp:paragraph {"align":"left"} --><p class="has-text-align-left">Une <strong>restauration</strong> par notre <a href="/atelier/">atelier</a>.</p><!-- /wp:paragraph -->';
kv2_test_expect( KV2PS_Plugin::is_intro_content( $formatted ) && ! KV2PS_Plugin::is_intro_content( '<p>Premier.</p><p>Second.</p>' ), 'Promote a single formatted paragraph and preserve multiple paragraphs in the body.' );
kv2_test_expect( false !== strpos( kv2_case_fixture( array( 'post_content' => $formatted ) ), $formatted ), 'Keep original links and formatting in the introduction.' );

if ( getenv( 'KV2PS_FIXTURE_OUTPUT' ) ) {
	$css = '';
	foreach ( array( 'frontend.css', 'project-videos-frontend.css', 'atelier.css' ) as $sheet ) {
		$css .= file_get_contents( KV2PS_DIR . 'assets/' . $sheet );
	}
	$js = file_get_contents( KV2PS_DIR . 'assets/frontend.js' );
	$page = '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0}' . $css . '</style><body class="single-kv2_realisation">' . $full . '<script>' . $js . '</script>';
	file_put_contents( getenv( 'KV2PS_FIXTURE_OUTPUT' ), $page );
}
echo "Atelier case study rendering passed.\n";
