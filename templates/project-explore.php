<?php
/** Visible cross-links to the selected services, furniture, styles and places. */
defined( 'ABSPATH' ) || exit;
$groups = array();
$linked_city = false;
$address = $confidential ? array() : KV2PS_Post_Types::get_location( $post_id );
foreach ( array( 'kv2_service', 'kv2_meuble', 'kv2_style', 'kv2_technique', 'kv2_ville' ) as $tax ) {
	if ( $confidential && 'kv2_ville' === $tax ) {
		continue;
	}
	$object = get_taxonomy( $tax );
	$terms  = get_the_terms( $post_id, $tax );
	if ( ! $object || ! is_array( $terms ) ) {
		continue;
	}
	foreach ( $terms as $term ) {
		$landing = get_term_meta( $term->term_id, '_kv2ps_landing_url', true );
		$url = $landing;
		if ( ! $url && $object->publicly_queryable ) {
			$url = get_term_link( $term );
		}
		if ( ( ! $url || is_wp_error( $url ) ) && $portfolio_url ) {
			$url = 'kv2_service' === $tax ? add_query_arg( 'kv2ps_service', $term->slug, $portfolio_url ) : add_query_arg( 'kv2ps_term', $term->term_id, $portfolio_url );
		}
		if ( ! $url || is_wp_error( $url ) ) {
			continue;
		}
		$label = 'kv2_ville' === $tax ? __( 'Lieux', 'kv2-portfolio-studio' ) : $object->labels->singular_name;
		$groups[ $label ][] = array( 'url' => $url, 'name' => KV2PS_Project_Labels::explore( $tax, $term, (bool) $landing ) );
		if ( 'kv2_ville' === $tax ) {
			$place = KV2PS_Post_Types::term_location( $term );
			$linked_city = $linked_city || ( $address['city'] && sanitize_title( $address['city'] ) === sanitize_title( $place['city'] ) );
		}
	}
}
if ( ! $groups ) {
	return;
}
?>
<nav class="kv2ps-explore" aria-labelledby="kv2ps-explore-title">
	<h2 id="kv2ps-explore-title"><?php esc_html_e( 'Explorer les réalisations', 'kv2-portfolio-studio' ); ?></h2>
	<div class="kv2ps-explore-groups"><?php foreach ( $groups as $label => $links ) : ?>
		<div><span class="kv2ps-explore-label"><?php echo esc_html( $label ); ?></span><ul>
			<?php foreach ( $links as $link ) : ?><li><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['name'] ); ?> <span aria-hidden="true">→</span></a></li><?php endforeach; ?>
		</ul></div>
	<?php endforeach; ?></div>
</nav>
