<?php
/** One pair of photographs. The main template supplies $pair, $before_ids and $after_ids. */
defined( 'ABSPATH' ) || exit;
$frame = wp_get_attachment_image_src( $after_ids[ $pair ], 'large' );
$ratio = $frame && $frame[1] > 0 && $frame[2] > 0 ? (int) $frame[1] . '/' . (int) $frame[2] : '4/3';
$loading = 0 === $pair ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' );
?>
<figure class="kv2ps-before-after" style="--kv2ps-position:50%;--kv2ps-ratio:<?php echo esc_attr( $ratio ); ?>">
	<div class="kv2ps-before-after__image kv2ps-before-after__after"><?php echo wp_get_attachment_image( $after_ids[ $pair ], 'large', false, $loading ); ?><span><?php esc_html_e( 'Après', 'kv2-portfolio-studio' ); ?></span></div>
	<div class="kv2ps-before-after__image kv2ps-before-after__before"><?php echo wp_get_attachment_image( $before_ids[ $pair ], 'large', false, $loading ); ?><span><?php esc_html_e( 'Avant', 'kv2-portfolio-studio' ); ?></span></div>
	<span class="kv2ps-divider-handle" aria-hidden="true">‹ ›</span>
	<label class="screen-reader-text" for="kv2ps-comparison-<?php echo (int) $pair; ?>"><?php esc_html_e( 'Déplacer pour comparer la photo avant et la photo après', 'kv2-portfolio-studio' ); ?></label>
	<input id="kv2ps-comparison-<?php echo (int) $pair; ?>" max="100" min="0" type="range" value="50">
</figure>
