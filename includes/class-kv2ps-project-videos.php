<?php

defined( 'ABSPATH' ) || exit;

/** Videos attached to a realization through the WordPress media library. */
final class KV2PS_Project_Videos {
	const META_VIDEOS = '_kv2ps_video_ids';
	const NONCE_ACTION = 'kv2ps_save_videos';
	const NONCE_NAME = 'kv2ps_videos_nonce';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_video_meta' ), 30 );
		add_action( 'add_meta_boxes_' . KV2PS_Post_Types::POST_TYPE, array( __CLASS__, 'add_video_meta_box' ), 30 );
		add_action( 'save_post_' . KV2PS_Post_Types::POST_TYPE, array( __CLASS__, 'save_videos' ), 30 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ), 30 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend_assets' ), 30 );
	}

	public static function register_video_meta() {
		register_post_meta(
			KV2PS_Post_Types::POST_TYPE,
			self::META_VIDEOS,
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'show_in_rest'      => array(
					'schema' => array(
						'type'    => 'array',
						'context' => array( 'edit' ),
						'items'   => array( 'type' => 'integer' ),
					),
				),
				'sanitize_callback' => array( __CLASS__, 'sanitize_video_ids' ),
				'auth_callback'     => function( $allowed, $meta_key, $object_id ) {
					unset( $allowed, $meta_key );
					return $object_id && current_user_can( 'edit_post', (int) $object_id );
				},
			)
		);
	}

	public static function sanitize_video_ids( $value ) {
		$ids = KV2PS_Post_Types::sanitize_ids( $value );
		if ( ! $ids ) {
			return array();
		}

		$allowed_mimes = array(
			'video/mp4',
			'video/webm',
			'video/ogg',
			'video/quicktime',
		);
		$valid = array();
		foreach ( $ids as $attachment_id ) {
			if ( 'attachment' !== get_post_type( $attachment_id ) ) {
				continue;
			}
			$mime = (string) get_post_mime_type( $attachment_id );
			if ( in_array( $mime, $allowed_mimes, true ) ) {
				$valid[] = (int) $attachment_id;
			}
		}
		return array_values( array_unique( $valid ) );
	}

	public static function get_video_ids( $post_id ) {
		return self::sanitize_video_ids( get_post_meta( $post_id, self::META_VIDEOS, true ) );
	}

	public static function add_video_meta_box( $post ) {
		if ( KV2PS_Plugin::PROFILE_UPHOLSTERY !== KV2PS_Plugin::business_profile() ) {
			return;
		}

		add_meta_box(
			'kv2ps-project-videos',
			__( 'Vidéos de la réalisation', 'kv2-portfolio-studio' ),
			array( __CLASS__, 'render_video_meta_box' ),
			KV2PS_Post_Types::POST_TYPE,
			'normal',
			'default'
		);
	}

	public static function render_video_meta_box( $post ) {
		$ids = self::get_video_ids( $post->ID );
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="kv2ps-video-field" data-video-field>
			<p class="description"><?php esc_html_e( 'Sélectionnez une vidéo de la médiathèque ou téléversez votre fichier MP4 ou WebM. Le lecteur apparaîtra sous les photos avant et après.', 'kv2-portfolio-studio' ); ?></p>
			<input class="kv2ps-video-ids" name="kv2ps_video_ids" type="hidden" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
			<div class="kv2ps-video-preview" aria-live="polite">
				<?php foreach ( $ids as $video_id ) : ?>
					<?php echo self::admin_video_card( $video_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>
			<p><button class="button button-secondary kv2ps-select-videos" type="button"><?php esc_html_e( 'Choisir des vidéos', 'kv2-portfolio-studio' ); ?></button></p>
			<p class="description"><?php esc_html_e( 'Vous pouvez réordonner les vidéos par glisser-déposer.', 'kv2-portfolio-studio' ); ?></p>
		</div>
		<?php
	}

	private static function admin_video_card( $video_id ) {
		$url = wp_get_attachment_url( $video_id );
		if ( ! $url ) {
			return '';
		}
		$title = get_the_title( $video_id );
		$mime  = get_post_mime_type( $video_id );
		ob_start();
		?>
		<div class="kv2ps-video-item" data-id="<?php echo esc_attr( $video_id ); ?>">
			<video controls playsinline preload="metadata" src="<?php echo esc_url( $url ); ?>"></video>
			<div class="kv2ps-video-meta">
				<strong><?php echo esc_html( $title ?: basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ); ?></strong>
				<span><?php echo esc_html( $mime ); ?></span>
			</div>
			<button class="button-link-delete kv2ps-remove-video" type="button" aria-label="<?php esc_attr_e( 'Retirer la vidéo', 'kv2-portfolio-studio' ); ?>">×</button>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function save_videos( $post_id ) {
		if ( ! isset( $_POST['kv2ps_video_ids'], $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = sanitize_text_field( wp_unslash( $_POST['kv2ps_video_ids'] ) );
		$ids = $raw ? explode( ',', $raw ) : array();
		update_post_meta( $post_id, self::META_VIDEOS, self::sanitize_video_ids( $ids ) );
	}

	public static function admin_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || KV2PS_Post_Types::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_style( 'kv2ps-project-videos-admin', KV2PS_URL . 'assets/project-videos-admin.css', array(), KV2PS_VERSION );
		wp_enqueue_script(
			'kv2ps-project-videos-admin',
			KV2PS_URL . 'assets/project-videos-admin.js',
			array( 'jquery', 'media-editor', 'jquery-ui-sortable' ),
			KV2PS_VERSION,
			true
		);
		wp_localize_script(
			'kv2ps-project-videos-admin',
			'kv2psProjectVideos',
			array(
				'mediaTitle'   => __( 'Choisir les vidéos de la réalisation', 'kv2-portfolio-studio' ),
				'mediaButton'  => __( 'Ajouter ces vidéos', 'kv2-portfolio-studio' ),
				'removeLabel'  => __( 'Retirer la vidéo', 'kv2-portfolio-studio' ),
				'unknownTitle' => __( 'Vidéo de la réalisation', 'kv2-portfolio-studio' ),
			)
		);
	}

	public static function frontend_assets() {
		if ( ! is_singular( KV2PS_Post_Types::POST_TYPE ) ) {
			return;
		}
		$post_id = get_queried_object_id();
		if ( ! $post_id || ! self::get_video_ids( $post_id ) ) {
			return;
		}
		wp_enqueue_style( 'kv2ps-project-videos-frontend', KV2PS_URL . 'assets/project-videos-frontend.css', array(), KV2PS_VERSION );
	}

	public static function render_videos_section( $post_id ) {
		$ids = self::get_video_ids( $post_id );
		if ( ! $ids ) {
			return '';
		}

		ob_start();
		?>
		<section class="kv2ps-site-videos" aria-labelledby="kv2ps-site-videos-title">
			<div class="kv2ps-site-videos__heading">
				<h2 id="kv2ps-site-videos-title"><?php esc_html_e( 'La réalisation en vidéo', 'kv2-portfolio-studio' ); ?></h2>
			</div>
			<div class="kv2ps-site-videos__grid">
				<?php foreach ( $ids as $video_id ) : ?>
					<?php
					$url = wp_get_attachment_url( $video_id );
					if ( ! $url ) {
						continue;
					}
					$mime       = (string) get_post_mime_type( $video_id );
					$caption    = wp_get_attachment_caption( $video_id );
					$poster_id  = get_post_thumbnail_id( $video_id );
					$poster_url = wp_get_attachment_image_url( $poster_id ?: get_post_thumbnail_id( $post_id ), 'large' );
					?>
					<figure class="kv2ps-site-video">
						<video controls playsinline preload="metadata"<?php echo $poster_url ? ' poster="' . esc_url( $poster_url ) . '"' : ''; ?>>
							<source src="<?php echo esc_url( $url ); ?>" type="<?php echo esc_attr( $mime ); ?>">
							<?php esc_html_e( 'Votre navigateur ne peut pas lire cette vidéo.', 'kv2-portfolio-studio' ); ?>
							<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Ouvrir la vidéo', 'kv2-portfolio-studio' ); ?></a>
						</video>
						<?php if ( $caption ) : ?><figcaption><?php echo esc_html( $caption ); ?></figcaption><?php endif; ?>
					</figure>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}
}
