<?php
defined( 'ABSPATH' ) || exit;

$groups = array(
	__( 'Avant', 'kv2-portfolio-studio' ) => array_slice( $before_ids, $pair_count ),
	__( 'Après', 'kv2-portfolio-studio' ) => array_slice( $after_ids, $pair_count ),
);
if ( $hero_image_id ) {
	foreach ( $groups as $label => $ids ) {
		$groups[ $label ] = array_diff( $ids, array( $hero_image_id ) );
	}
}
if ( $pair_count && $featured_id && ! in_array( $featured_id, array_merge( $before_ids, $after_ids ), true ) ) {
	$groups[ __( 'Vue d’ensemble', 'kv2-portfolio-studio' ) ] = array( $featured_id );
}
$groups = array_filter( $groups );
if ( $pair_count <= 1 && ! $groups ) {
	return;
}
if ( $before_ids && $after_ids ) {
	$gallery_title = $pair_count ? __( 'Autres vues de la réalisation', 'kv2-portfolio-studio' ) : __( 'Avant / après', 'kv2-portfolio-studio' );
} else {
	$gallery_title = $after_ids ? __( 'Résultat final', 'kv2-portfolio-studio' ) : __( 'État initial', 'kv2-portfolio-studio' );
}
?>
<section class="kv2ps-plates" aria-labelledby="kv2ps-photos-title">
	<h2 id="kv2ps-photos-title"><?php echo esc_html( $gallery_title ); ?></h2>
	<?php for ( $pair = 1; $pair < $pair_count; $pair++ ) { include KV2PS_DIR . 'templates/project-slider.php'; } ?>
	<div class="kv2ps-photo-groups">
		<?php foreach ( $groups as $label => $ids ) : ?>
			<div><?php if ( count( $groups ) > 1 || $pair_count ) : ?><h3><?php echo esc_html( $label ); ?></h3><?php endif; ?>
				<div class="kv2ps-plates-grid">
					<?php foreach ( $ids as $id ) : ?>
						<figure><?php echo wp_get_attachment_image( $id, 'large', false, array( 'loading' => 'lazy' ) ); ?>
							<?php if ( wp_get_attachment_caption( $id ) ) : ?><figcaption><?php echo esc_html( wp_get_attachment_caption( $id ) ); ?></figcaption><?php endif; ?>
						</figure>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
