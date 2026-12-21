<?php
/** Check links rendered by WordPress over HTTP, using the disposable test manifest. */
$m = json_decode( file_get_contents( getenv( 'KV2PS_TEST_MANIFEST' ) ), true );
function nav_expect( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function page_dom( $url ) {
	nav_expect( 0 === strpos( $url, 'http://127.0.0.1:8123/' ), 'Expected a local test URL: ' . $url );
	$html = file_get_contents( $url );
	nav_expect( is_string( $html ) && false !== strpos( $http_response_header[0], '200' ), 'Bad HTTP response: ' . $url );
	$d = new DOMDocument();
	@$d->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
	return new DOMXPath( $d );
}
function hrefs( $xp, $query ) {
	$out = array();
	foreach ( $xp->query( $query ) as $link ) { $out[] = $link->getAttribute( 'href' ); }
	return $out;
}
$x = page_dom( $m['case'] );
$asset = $x->query( '//link[@id="kv2ps-atelier-css"]' )->item( 0 );
nav_expect( $asset && false !== strpos( (string) file_get_contents( $asset->getAttribute( 'href' ) ), '.kv2ps-related-grid {' ), 'The live plugin stylesheet must be served from the installed plugin folder.' );
$back = hrefs( $x, '//a[contains(@class,"kv2ps-portfolio-link") or contains(@class,"kv2ps-back-link")]' );
nav_expect( $back === array( $m['catalogue'], $m['catalogue'] ), 'Both catalogue buttons must use the published page.' );
$gallery = page_dom( $back[0] );
nav_expect( $gallery->query( '//*[contains(@class,"kv2ps-collection")]' )->length > 0, 'Catalogue did not render.' );
$links = hrefs( $x, '//nav[@class="kv2ps-explore"]//a' );
nav_expect( 5 === count( array_unique( $links ) ), 'Expected service, style, seat, city and department links.' );
nav_expect( false !== strpos( $x->document->textContent, 'Voir d’autres fauteuils tonneau' ) && false !== strpos( $x->document->textContent, 'Découvrir le style Art déco' ), 'Describe filtered collection and landing-page destinations.' );
nav_expect( 'D’autres réalisations à Meudon et ailleurs' === trim( $x->evaluate( 'string(//*[@id="kv2ps-related-title"])' ) ), 'Geographic heading must describe the actual city and mixed results.' );
$places = $x->query( '//p[@class="kv2ps-card-place"]' );
nav_expect( 6 === $places->length && 'Meudon (92)' === $places->item( 0 )->textContent, 'Ranked cards need a readable city and department.' );
nav_expect( 'Second fauteuil' === $x->evaluate( 'string((//div[contains(@class,"kv2ps-related-grid")]//h2/a)[1])' ), 'Omit the repeated city from the visible card title.' );
$cards = hrefs( $x, '//div[contains(@class,"kv2ps-related-grid")]//h2/a' );
nav_expect( $cards === $m['related'], 'Expected six distinct project destinations in ranked order.' );
foreach ( array_unique( array_merge( $links, $cards ) ) as $url ) {
	$destination = page_dom( $url );
	if ( false !== strpos( $url, 'kv2ps_term=' ) ) {
		nav_expect( $destination->query( '//*[contains(@class,"kv2ps-term-filter")]' )->length > 0, 'Missing active collection filter.' );
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
		if ( (int) $query['kv2ps_term'] !== (int) $m['city'] ) { continue; }
		$titles = hrefs( $destination, '//h2[contains(@class,"kv2ps-card__title")]/a' );
		nav_expect( in_array( $m['case'], $titles, true ) && ! in_array( $cards[2], $titles, true ), 'City filter should select only its projects.' );
	}
}
nav_expect( $x->query( '//*[@id="kv2ps-avis-client"]' )->length === 1 && $x->query( '//aside[@class="kv2ps-review-band"]//a[@href="#kv2ps-avis-client"]' )->length === 1, 'Broken anonymous testimonial anchor.' );
nav_expect( false !== strpos( $x->document->textContent, 'Paiement jusqu’à 12 fois avec Alma' ), 'Existing CTA benefit was not upgraded.' );
echo "Both return buttons, five taxonomy links, six ranked project links, review anchor and Alma CTA passed.\n";
