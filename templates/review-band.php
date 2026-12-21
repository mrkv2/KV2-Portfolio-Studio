<?php
defined( 'ABSPATH' ) || exit;
if ( ! $review ) {
	return;
}
?>
<aside class="kv2ps-review-band" aria-label="<?php esc_attr_e( 'Avis client sur cette réalisation', 'kv2-portfolio-studio' ); ?>">
	<?php include KV2PS_DIR . 'templates/review-identity.php'; ?>
	<?php if ( $review['quote'] ) : ?><p class="kv2ps-review-excerpt">«&nbsp;<?php echo esc_html( wp_trim_words( $review['quote'], 18, '…' ) ); ?>&nbsp;»</p><?php endif; ?>
	<a class="kv2ps-review-action" href="<?php echo $review['url'] ? esc_url( $review['url'] ) : '#kv2ps-avis-client'; ?>"><?php echo esc_html( $review['url'] && $review['source'] ? sprintf( __( 'Lire l’avis sur %s', 'kv2-portfolio-studio' ), $review['source'] ) : ( $review['url'] ? __( 'Voir l’avis original', 'kv2-portfolio-studio' ) : __( 'Lire le témoignage', 'kv2-portfolio-studio' ) ) ); ?><span aria-hidden="true"><?php echo $review['url'] ? '↗' : '↓'; ?></span></a>
</aside>
