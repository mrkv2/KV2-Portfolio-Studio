<?php
defined( 'ABSPATH' ) || exit;

$image_ids = array_unique( array_filter( array_merge( array( $featured_id ), $before_ids, $after_ids ) ) );
$credits = $copyrights = $licenses = array();
foreach ( $image_ids as $id ) {
	$credits[]    = get_post_meta( $id, '_kv2ps_credit', true ) ?: $settings['image_credit'];
	$copyrights[] = get_post_meta( $id, '_kv2ps_copyright', true ) ?: $settings['image_copyright'];
	$licenses[]   = get_post_meta( $id, '_kv2ps_license_url', true ) ?: $settings['image_license_url'];
}
$credits = array_unique( array_filter( $credits ) );
$copyrights = array_unique( array_filter( $copyrights ) );
$licenses = array_values( array_unique( array_filter( $licenses ) ) );
if ( $credits || $copyrights || $licenses ) :
	?>
	<p class="kv2ps-photo-credit"><?php esc_html_e( 'Crédits photos', 'kv2-portfolio-studio' ); ?> · <?php echo esc_html( implode( ', ', $credits ) ); ?>
		<?php if ( $copyrights ) : ?> © <?php echo esc_html( implode( ', ', $copyrights ) ); ?><?php endif; ?>
		<?php foreach ( $licenses as $i => $license ) : ?>
			<a href="<?php echo esc_url( $license ); ?>"><?php echo esc_html( $i ? sprintf( __( 'Licence %d', 'kv2-portfolio-studio' ), $i + 1 ) : __( 'Conditions d’utilisation', 'kv2-portfolio-studio' ) ); ?></a>
		<?php endforeach; ?>
	</p>
<?php endif; ?>
