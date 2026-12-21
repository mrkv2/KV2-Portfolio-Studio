<?php
/** Technical details and image credits, independent of the amount of editorial content. */
defined( 'ABSPATH' ) || exit;

$facts = array();
if ( ! $confidential ) {
	$location = KV2PS_Post_Types::get_location( $post_id );
	if ( $location['city'] ) {
		$facts[ __( 'Lieu', 'kv2-portfolio-studio' ) ] = esc_html( $location['city'] . ( $location['department'] ? ' (' . $location['department'] . ')' : '' ) );
	}
}
$fact_labels = array(
	'duration'    => __( 'Durée', 'kv2-portfolio-studio' ),
	'materials'   => __( 'Matières et finitions', 'kv2-portfolio-studio' ),
	'work_type'   => __( 'Type de travail', 'kv2-portfolio-studio' ),
	'price_range' => __( 'Fourchette indicative', 'kv2-portfolio-studio' ),
);
foreach ( $fact_labels as $key => $label ) {
	$value = get_post_meta( $post_id, '_kv2ps_' . $key, true );
	if ( '' !== trim( (string) $value ) ) {
		$facts[ $label ] = nl2br( esc_html( $value ) );
	}
}
foreach ( KV2PS_Post_Types::taxonomies() as $taxonomy ) {
	if ( $confidential && 'kv2_ville' === $taxonomy ) {
		continue;
	}
	$object = get_taxonomy( $taxonomy );
	$terms  = get_the_terms( $post_id, $taxonomy );
	if ( ! $object || ! $terms || is_wp_error( $terms ) ) {
		continue;
	}
	$links = array();
	foreach ( $terms as $term ) {
		$url = get_term_meta( $term->term_id, '_kv2ps_landing_url', true );
		if ( ! $url && $object->publicly_queryable ) {
			$url = get_term_link( $term );
		}
		$name = esc_html( $term->name );
		$links[] = $url && ! is_wp_error( $url ) ? '<a href="' . esc_url( $url ) . '">' . $name . '</a>' : $name;
	}
	$label = 'kv2_ville' === $taxonomy ? __( 'Lieu', 'kv2-portfolio-studio' ) : $object->labels->singular_name;
	$facts[ $label ] = implode( ', ', $links );
}

if ( $facts ) :
	?>
	<section class="kv2ps-specs" aria-labelledby="kv2ps-specs-title">
		<h2 id="kv2ps-specs-title"><?php esc_html_e( 'Détails de la réalisation', 'kv2-portfolio-studio' ); ?></h2>
		<dl><?php foreach ( $facts as $label => $value ) : ?>
			<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo wp_kses_post( $value ); ?></dd></div>
		<?php endforeach; ?></dl>
	</section>
<?php endif; ?>
