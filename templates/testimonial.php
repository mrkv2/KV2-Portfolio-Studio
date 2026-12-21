<?php
/** Full customer testimonial. */
defined( 'ABSPATH' ) || exit;
$review = $review ?? KV2PS_Testimonial::for_project( $post_id, ! empty( $confidential ) );
if ( ! $review ) {
	return;
}
$link_label = $review['source'] ? sprintf( __( 'Lire l’avis sur %s', 'kv2-portfolio-studio' ), $review['source'] ) : __( 'Lire l’avis original', 'kv2-portfolio-studio' );
?>
<section class="kv2ps-review" id="kv2ps-avis-client" aria-labelledby="kv2ps-review-title">
	<h2 id="kv2ps-review-title"><?php esc_html_e( 'L’avis du client', 'kv2-portfolio-studio' ); ?></h2>
	<?php include KV2PS_DIR . 'templates/review-identity.php'; ?>
	<?php if ( $review['image_id'] ) : ?>
		<figure class="kv2ps-review__image">
			<?php if ( $review['url'] ) : ?><a href="<?php echo esc_url( $review['url'] ); ?>" aria-label="<?php echo esc_attr( $link_label ); ?>"><?php endif; ?>
			<?php echo wp_get_attachment_image( $review['image_id'], 'large', false, array( 'alt' => $review['private'] ? __( 'Avis client anonymisé', 'kv2-portfolio-studio' ) : __( 'Capture de l’avis client', 'kv2-portfolio-studio' ), 'loading' => 'lazy' ) ); ?>
			<?php if ( $review['url'] ) : ?></a><?php endif; ?>
		</figure>
	<?php endif; ?>
	<?php if ( '' !== $review['quote'] ) : ?><blockquote><p>«&nbsp;<?php echo nl2br( esc_html( $review['quote'] ) ); ?>&nbsp;»</p></blockquote><?php endif; ?>
	<?php if ( $review['author'] || $review['date'] ) : ?><p class="kv2ps-review__byline">
		<?php if ( $review['author'] ) : ?><span><?php echo esc_html( $review['author'] ); ?></span><?php endif; ?>
		<?php if ( $review['date'] ) : ?><time datetime="<?php echo esc_attr( $review['date'] ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $review['date'] ) ); ?></time><?php endif; ?>
	</p><?php endif; ?>
	<?php if ( $review['url'] ) : ?><a class="kv2ps-review__link" href="<?php echo esc_url( $review['url'] ); ?>"><?php echo esc_html( $link_label ); ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
</section>
