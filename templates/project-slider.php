<?php
/** One pair of photographs. The main template supplies $pair, $before_ids and $after_ids. */
defined( 'ABSPATH' ) || exit;
$frame = wp_get_attachment_image_src( $after_ids[ $pair ], 'large' );
$ratio = $frame && $frame[1] > 0 && $frame[2] > 0 ? (int) $frame[1] . '/' . (int) $frame[2] : '4/3';
$loading = 0 === $pair ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' );
?>
<div class="kv2ps-comparison">
<div class="kv2ps-comparison-slot">
<figure class="kv2ps-before-after" style="--kv2ps-position:50%;--kv2ps-ratio:<?php echo esc_attr( $ratio ); ?>">
	<div class="kv2ps-before-after__image kv2ps-before-after__after"><?php echo wp_get_attachment_image( $after_ids[ $pair ], 'large', false, $loading ); ?><span><?php esc_html_e( 'Après', 'kv2-portfolio-studio' ); ?></span></div>
	<div class="kv2ps-before-after__image kv2ps-before-after__before"><?php echo wp_get_attachment_image( $before_ids[ $pair ], 'large', false, $loading ); ?><span><?php esc_html_e( 'Avant', 'kv2-portfolio-studio' ); ?></span></div>
	<span class="kv2ps-divider-handle" aria-hidden="true">‹ ›</span>
	<label class="screen-reader-text" for="kv2ps-comparison-<?php echo (int) $pair; ?>"><?php esc_html_e( 'Déplacer pour comparer la photo avant et la photo après', 'kv2-portfolio-studio' ); ?></label>
	<input id="kv2ps-comparison-<?php echo (int) $pair; ?>" max="100" min="0" type="range" value="50">
</figure>

</div>
<button type="button" class="kv2ps-comparison-open" aria-haspopup="dialog" hidden><?php esc_html_e( 'Comparer en grand', 'kv2-portfolio-studio' ); ?> <span aria-hidden="true">⤢</span></button>
<dialog class="kv2ps-comparison-dialog" aria-label="<?php esc_attr_e( 'Comparaison avant et après en grand', 'kv2-portfolio-studio' ); ?>">
	<div class="kv2ps-comparison-bar">
		<strong><?php esc_html_e( 'Avant / après', 'kv2-portfolio-studio' ); ?></strong>
		<button type="button" class="kv2ps-comparison-close" autofocus><?php esc_html_e( 'Fermer', 'kv2-portfolio-studio' ); ?> <span aria-hidden="true">×</span></button>
	</div>
	<div class="kv2ps-comparison-stage"></div>
	<div class="kv2ps-comparison-modes" role="group" aria-label="<?php esc_attr_e( 'Vue de la réalisation', 'kv2-portfolio-studio' ); ?>">
		<button type="button" data-position="100"><?php esc_html_e( 'Avant', 'kv2-portfolio-studio' ); ?></button>
		<button type="button" data-position="50"><?php esc_html_e( 'Comparer', 'kv2-portfolio-studio' ); ?></button>
		<button type="button" data-position="0"><?php esc_html_e( 'Après', 'kv2-portfolio-studio' ); ?></button>
	</div>
</dialog>
</div>
