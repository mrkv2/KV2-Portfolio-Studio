<?php

$root     = dirname( __DIR__ );
$template = file_get_contents( $root . '/templates/single-kv2_realisation.php' );
$css      = file_get_contents( $root . '/assets/frontend.css' );
$errors   = array();

$contracts = array(
	array( $css, '.single-kv2_realisation #content > .ast-container', 'Astra narrow containers must be neutralized on realization pages.' ),
	array( $css, 'max-width: none !important;', 'The realization shell must be allowed to use the full viewport width.' ),
	array( $template, 'Retour à toutes les réalisations', 'The project must link back to the portfolio.' ),
	array( $template, "'loading' => 'eager'", 'Opening artwork must be loaded eagerly.' ),
	array( $template, 'post_password_required()', 'Protected case studies must respect the post password.' ),

);

foreach ( $contracts as $contract ) {
	if ( false === strpos( $contract[0], $contract[1] ) ) {
		$errors[] = $contract[2];
	}
}

if ( $errors ) {
	fwrite( STDERR, implode( PHP_EOL, $errors ) . PHP_EOL );
	exit( 1 );
}

echo "Single layout contract checks passed.\n";

require __DIR__ . '/tapissier-92-media.php';
require __DIR__ . '/atelier-layout-fixtures.php';
