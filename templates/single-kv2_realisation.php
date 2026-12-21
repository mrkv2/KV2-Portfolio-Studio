<?php
/** Single realization. Themes may override this file in kv2-portfolio-studio/. */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();
	if ( post_password_required() ) {
		echo get_the_password_form(); // WordPress form.
		continue;
	}
	$settings      = KV2PS_Plugin::settings();
	$before_ids    = KV2PS_Post_Types::sanitize_ids( get_post_meta( $post_id, '_kv2ps_before_images', true ) );
	$after_ids     = KV2PS_Post_Types::sanitize_ids( get_post_meta( $post_id, '_kv2ps_after_images', true ) );
	$project_date  = get_post_meta( $post_id, '_kv2ps_project_date', true );
	$confidential  = (bool) get_post_meta( $post_id, '_kv2ps_confidential', true );
	$portfolio_url = ! empty( $settings['portfolio_page_url'] ) ? $settings['portfolio_page_url'] : get_post_type_archive_link( KV2PS_Post_Types::POST_TYPE );

	$featured_id   = (int) get_post_thumbnail_id( $post_id );
	$photo_ids     = array_unique( array_merge( $before_ids, $after_ids ) );
	$slider        = 'slider' === $settings['before_after_mode'] || get_post_meta( $post_id, '_kv2ps_compare_slider', true );
	$pair_count    = $slider ? min( count( $before_ids ), count( $after_ids ) ) : 0;
	$hero_image_id = 0;
	if ( ! $pair_count ) {
		if ( $featured_id && ! in_array( $featured_id, $photo_ids, true ) ) {
			$hero_image_id = $featured_id;
		} elseif ( 1 === count( $photo_ids ) ) {
			$hero_image_id = (int) reset( $photo_ids );
		}
	}

	$content = trim( (string) get_post_field( 'post_content', $post_id ) );
	$excerpt = has_excerpt() ? get_the_excerpt() : '';
	$short_intro = KV2PS_Plugin::is_intro_content( $content );
	$body_in_header = $short_intro && '' === $excerpt;
	$duplicate_intro = $short_intro && $excerpt && ! preg_match( '/<(?:a|strong|em|span|b|i|mark)\b/i', $content ) && trim( wp_strip_all_tags( strip_shortcodes( $content ) ) ) === trim( wp_strip_all_tags( $excerpt ) );
	$has_body = '' !== $content && ! $body_in_header && ! $duplicate_intro;
	$story_groups = array(
		__( 'Avant les travaux', 'kv2-portfolio-studio' ) => array( 'problem' ),
		__( 'Le travail de l’atelier', 'kv2-portfolio-studio' ) => array( 'intervention' ),
		__( 'Le résultat', 'kv2-portfolio-studio' ) => array( 'result' ),
	);
	$stories = array();
	foreach ( $story_groups as $label => $keys ) {
		foreach ( $keys as $key ) {
			$value = trim( (string) get_post_meta( $post_id, '_kv2ps_' . $key, true ) );
			if ( '' !== $value && ! in_array( $value, $stories[ $label ] ?? array(), true ) ) {
				$stories[ $label ][] = $value;
			}
		}
	}
	$notes = array_filter( array(
		__( 'État initial', 'kv2-portfolio-studio' ) => get_post_meta( $post_id, '_kv2ps_initial_state', true ),
		__( 'Contraintes particulières', 'kv2-portfolio-studio' ) => get_post_meta( $post_id, '_kv2ps_constraints', true ),
	) );
	$video_html = KV2PS_Project_Videos::render_videos_section( $post_id );
	$pair_film_and_story = $stories && $video_html && 1 === count( KV2PS_Project_Videos::get_video_ids( $post_id ) );
	?>
	<main id="primary" class="kv2ps-main kv2ps-single kv2ps-atelier">
		<article <?php post_class( 'kv2ps-project' ); ?>>
			<header class="kv2ps-opening">
				<div class="kv2ps-atelier-wrap">
					<?php if ( $portfolio_url ) : ?><a class="kv2ps-portfolio-link" href="<?php echo esc_url( $portfolio_url ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'Retour à toutes les réalisations', 'kv2-portfolio-studio' ); ?></a><?php endif; ?>
					<div class="kv2ps-opening-grid<?php echo $pair_count || $hero_image_id ? ' has-artwork' : ''; ?>">
						<div class="kv2ps-opening-copy">
							<h1><?php the_title(); ?></h1>
							<?php if ( $excerpt ) : ?><p class="kv2ps-intro"><?php echo esc_html( $excerpt ); ?></p>
							<?php elseif ( $body_in_header ) : ?><div class="kv2ps-intro"><?php the_content(); ?></div><?php endif; ?>
							<?php if ( $project_date ) : ?><p class="kv2ps-opening-date"><time datetime="<?php echo esc_attr( $project_date ); ?>"><?php echo esc_html( wp_date( 'F Y', strtotime( $project_date ) ) ); ?></time></p><?php endif; ?>
						</div>
						<?php if ( $pair_count ) : ?>
							<div class="kv2ps-frontispiece"><?php $pair = 0; include KV2PS_DIR . 'templates/project-slider.php'; ?></div>
						<?php elseif ( $hero_image_id ) : ?>
							<figure class="kv2ps-frontispiece"><?php echo wp_get_attachment_image( $hero_image_id, 'large', false, array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
								<?php if ( wp_get_attachment_caption( $hero_image_id ) ) : ?><figcaption><?php echo esc_html( wp_get_attachment_caption( $hero_image_id ) ); ?></figcaption><?php endif; ?>
							</figure>
						<?php endif; ?>
					</div>
				</div>
			</header>

			<div class="kv2ps-atelier-wrap kv2ps-project-sections">
				<?php include KV2PS_DIR . 'templates/project-photos.php'; ?>
				<?php if ( $stories || $video_html ) : ?>
					<div class="kv2ps-workshop<?php echo $pair_film_and_story ? ' has-film-and-story' : ''; ?>">
						<?php echo $video_html; // Escaped by the video renderer. ?>
						<?php if ( $stories ) : ?>
							<div class="kv2ps-narrative">
							<?php foreach ( $stories as $label => $paragraphs ) : ?>
								<section><h2><?php echo esc_html( $label ); ?></h2>
								<?php foreach ( $paragraphs as $paragraph ) : ?><p><?php echo nl2br( esc_html( $paragraph ) ); ?></p><?php endforeach; ?>
								</section>
							<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( $has_body ) : ?><div class="kv2ps-reading kv2ps-editor-content"><?php the_content(); ?></div><?php endif; ?>
				<?php if ( $notes ) : ?>
					<div class="kv2ps-project-notes"><?php foreach ( $notes as $label => $note ) : ?>
						<section><h2><?php echo esc_html( $label ); ?></h2><p><?php echo nl2br( esc_html( $note ) ); ?></p></section>
					<?php endforeach; ?></div>
				<?php endif; ?>
				<?php include KV2PS_DIR . 'templates/project-facts.php'; ?>
				<?php include KV2PS_DIR . 'templates/project-credits.php'; ?>
				<?php include KV2PS_DIR . 'templates/testimonial.php'; ?>
			</div>
		</article>

		<?php KV2PS_Plugin::render_cta( $post_id ); ?>

		<?php
		$previous_project = KV2PS_Compatibility::adjacent_case_study( $post_id, 'previous' );
		$next_project     = KV2PS_Compatibility::adjacent_case_study( $post_id, 'next' );
		if ( $previous_project || $next_project ) :
			?>
			<nav class="kv2ps-project-nav" aria-label="<?php esc_attr_e( 'Naviguer entre les réalisations', 'kv2-portfolio-studio' ); ?>">
				<div class="kv2ps-container kv2ps-project-nav__inner">
					<?php if ( $previous_project ) : ?>
						<a class="kv2ps-project-nav__link kv2ps-project-nav__link--previous" href="<?php echo esc_url( get_permalink( $previous_project ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Réalisation précédente : %s', 'kv2-portfolio-studio' ), get_the_title( $previous_project ) ) ); ?>">
							<span class="kv2ps-project-nav__arrow" aria-hidden="true">←</span><span><small><?php esc_html_e( 'Réalisation précédente', 'kv2-portfolio-studio' ); ?></small><strong><?php echo esc_html( get_the_title( $previous_project ) ); ?></strong></span>
						</a>
					<?php else : ?><span></span><?php endif; ?>
					<?php if ( $next_project ) : ?>
						<a class="kv2ps-project-nav__link kv2ps-project-nav__link--next" href="<?php echo esc_url( get_permalink( $next_project ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Réalisation suivante : %s', 'kv2-portfolio-studio' ), get_the_title( $next_project ) ) ); ?>">
							<span><small><?php esc_html_e( 'Réalisation suivante', 'kv2-portfolio-studio' ); ?></small><strong><?php echo esc_html( get_the_title( $next_project ) ); ?></strong></span><span class="kv2ps-project-nav__arrow" aria-hidden="true">→</span>
						</a>
					<?php endif; ?>
				</div>
			</nav>
			<?php
		endif;
		?>

		<?php
		$service_ids = wp_get_post_terms( $post_id, 'kv2_service', array( 'fields' => 'ids' ) );
		$related_args = array(
			'post_type'           => KV2PS_Post_Types::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => 3,
			'post__not_in'        => array( $post_id ),
			'ignore_sticky_posts' => true,
			'meta_query'          => array(
				'relation' => 'AND',
				array(
					'key'     => '_thumbnail_id',
					'compare' => 'EXISTS',
				),
				array(
					'relation' => 'OR',
					array( 'key' => '_kv2ps_publication_mode', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_kv2ps_publication_mode', 'value' => KV2PS_Compatibility::MODE_GALLERY, 'compare' => '!=' ),
				),
			),
		);
		if ( ! is_wp_error( $service_ids ) && $service_ids ) {
			$related_args['tax_query'] = array(
				array(
					'taxonomy' => 'kv2_service',
					'field'    => 'term_id',
					'terms'    => $service_ids,
				),
			);
		}
		$related = new WP_Query( $related_args );
		if ( $related->have_posts() ) :
			?>
			<section class="kv2ps-related" aria-labelledby="kv2ps-related-title"><div class="kv2ps-container"><div class="kv2ps-related__header"><div><h2 id="kv2ps-related-title"><?php esc_html_e( 'D’autres réalisations', 'kv2-portfolio-studio' ); ?></h2></div><?php if ( $portfolio_url ) : ?><a class="kv2ps-related__all" href="<?php echo esc_url( $portfolio_url ); ?>"><?php esc_html_e( 'Toutes les réalisations', 'kv2-portfolio-studio' ); ?> <span aria-hidden="true">→</span></a><?php endif; ?></div><div class="kv2ps-grid kv2ps-layout-masonry kv2ps-cols-3 kv2ps-ratio-auto kv2ps-card-style-classic">
			<?php while ( $related->have_posts() ) : $related->the_post(); KV2PS_Plugin::instance()->render_card(); endwhile; ?>
			</div></div></section>
			<?php
		endif;
		wp_reset_postdata();
		?>
		<?php if ( $portfolio_url ) : ?><nav class="kv2ps-back-bar" aria-label="<?php esc_attr_e( 'Retour au portfolio', 'kv2-portfolio-studio' ); ?>"><div class="kv2ps-container"><a class="kv2ps-back-link" href="<?php echo esc_url( $portfolio_url ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'Retour à toutes les réalisations', 'kv2-portfolio-studio' ); ?></a></div></nav><?php endif; ?>

	</main>
	<?php
endwhile;

get_footer();
