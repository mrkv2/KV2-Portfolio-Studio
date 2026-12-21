<?php
/** Visit the case, follow its CTA and submit the real CF7 endpoint on localhost only. */
require __DIR__ . '/wp-navigation-check.php';
$url = hrefs( $x, '//a[contains(@class,"kv2ps-button--form")]' )[0];
nav_expect( false !== strpos( $url, 'kv2ps_projet=' . $m['case_id'] ) && false !== strpos( $x->document->textContent, 'Demander un devis pour un fauteuil similaire' ), 'Missing contextual CTA.' );
foreach ( array( $m['contact'], $m['contact'] . '?kv2ps_projet=999999' ) as $plain ) {
	$other = page_dom( $plain );
	nav_expect( ! $other->query( '//input[@name="kv2ps_photo" or @name="kv2ps_projet"]' )->length, 'Unrelated visits should use the original form.' );
}
$project = page_dom( $url );
nav_expect( $project->evaluate( 'string(//p[@class="kv2ps-quote-reference"]/a/@href)' ) === $m['case'], 'Project reference should be visible inside the form.' );
$fields = array( 'your-name' => 'Camille Test', 'your-email' => 'camille@example.org', 'your-prestations' => 'Mon fauteuil similaire' );
foreach ( $project->query( '//form[.//input[@name="kv2ps_projet"]]//input[@type="hidden"]' ) as $field ) {
	$fields[ $field->getAttribute( 'name' ) ] = $field->getAttribute( 'value' );
}
$fields['kv2ps_project_title'] = 'UNTRUSTED';
$fields['kv2ps_project_url'] = 'https://example.net/untrusted';
nav_expect( $project->query( '//input[@type="file" and @name="kv2ps_photo"]' )->length === 1, 'Expected one native optional upload.' );
foreach ( array( true, false ) as $attach ) {
	$payload = $fields;
	if ( $attach ) {
		$payload['kv2ps_photo'] = new CURLFile( __DIR__ . '/../assets/review-sources/hauts-de-seine-services.png', 'image/png', 'fauteuil.png' );
	}
	$ch = curl_init( 'http://127.0.0.1:8123/wp-json/contact-form-7/v1/contact-forms/' . (int) $m['form'] . '/feedback' );
	curl_setopt_array( $ch, array( CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_REFERER => $url, CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/133.0.0.0 Safari/537.36' ) );
	$response = json_decode( curl_exec( $ch ), true );
	nav_expect( 'mail_sent' === ( $response['status'] ?? '' ), 'CF7 submission result: ' . json_encode( $response ) );
	curl_close( $ch );
}
