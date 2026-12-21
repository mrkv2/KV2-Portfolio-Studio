<?php
/** Source and individual rating, used at both reading levels. */
defined( 'ABSPATH' ) || exit;
?>
<div class="kv2ps-review-id">
	<?php if ( $review['brand'] ) : ?><span aria-hidden="true" class="kv2ps-review-mark kv2ps-review-mark--<?php echo esc_attr( $review['brand'] ); ?>"></span><?php endif; ?>
	<div>
		<span class="kv2ps-review-source"><?php echo esc_html( $review['source'] ?: __( 'Avis client', 'kv2-portfolio-studio' ) ); ?></span>
		<?php if ( $review['rating'] ) : ?>
			<span class="kv2ps-review-score"><strong><?php echo esc_html( sprintf( __( '%d sur 5', 'kv2-portfolio-studio' ), $review['rating'] ) ); ?></strong><span aria-hidden="true"><?php echo esc_html( str_repeat( '★', $review['rating'] ) . str_repeat( '☆', 5 - $review['rating'] ) ); ?></span></span>
		<?php endif; ?>
	</div>
</div>
