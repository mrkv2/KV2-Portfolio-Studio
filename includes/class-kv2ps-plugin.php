<?php

defined( 'ABSPATH' ) || exit;

final class KV2PS_Plugin {
	const PROFILE_UPHOLSTERY = 'upholstery';
	const PROFILE_ROOFING    = 'roofing';

	private static $instance;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ), 5 );
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( 'KV2PS_Post_Types', 'register' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'pre_get_posts', array( $this, 'configure_archive_query' ) );
		add_filter( 'posts_where', array( $this, 'extend_portfolio_search' ), 10, 2 );
		add_filter( 'template_include', array( $this, 'template_include' ) );
		add_shortcode( 'kv2_portfolio', array( $this, 'portfolio_shortcode' ) );
		add_action( 'update_option_kv2ps_settings', array( __CLASS__, 'maybe_flush_routing_rules' ), 10, 3 );

		KV2PS_Image_Metadata::init();
		KV2PS_Compatibility::init();
		KV2PS_SEO::init();
		KV2PS_Schema::init();
		KV2PS_Redirects::init();

		if ( is_admin() ) {
			KV2PS_Admin::init();
		}
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'kv2-portfolio-studio', false, dirname( plugin_basename( KV2PS_FILE ) ) . '/languages' );
	}

	public static function activate() {
		KV2PS_Post_Types::register();
		flush_rewrite_rules();

		if ( false === get_option( 'kv2ps_settings', false ) ) {
			add_option(
				'kv2ps_settings',
				self::default_settings()
			);
		}
		self::preserve_meudon_consent();
		update_option( 'kv2ps_version', KV2PS_VERSION );
	}

	private static function preserve_meudon_consent() {
		$project = get_page_by_path( 'restauration-fauteuil-tonneau-art-deco-meudon', OBJECT, array( KV2PS_Post_Types::POST_TYPE ) );
		if ( $project ) {
			add_post_meta( $project->ID, '_kv2ps_testimonial_visibility', 'anonymous', true );
		}
	}

	public function maybe_upgrade() {
		$installed_version = (string) get_option( 'kv2ps_version', '1.0.0' );
		if ( version_compare( $installed_version, KV2PS_VERSION, '>=' ) ) {
			return;
		}

		$settings = get_option( 'kv2ps_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$legacy_display = array(
			'archive_layout'         => 'grid',
			'archive_columns'        => '2',
			'archive_image_ratio'    => '3-2',
			'archive_card_style'     => 'elevated',
			'archive_posts_per_page' => '8',
			'archive_load_mode'      => 'paged',
		);
		$uses_legacy_defaults = true;
		foreach ( $legacy_display as $key => $value ) {
			if ( isset( $settings[ $key ] ) && (string) $settings[ $key ] !== $value ) {
				$uses_legacy_defaults = false;
				break;
			}
		}

		if ( $uses_legacy_defaults && version_compare( $installed_version, '1.2.3-t92.1', '<' ) ) {
			$settings = array_merge(
				$settings,
				array(
					'archive_layout'         => 'masonry',
					'archive_columns'        => '3',
					'archive_image_ratio'    => 'auto',
					'archive_card_style'     => 'classic',
					'archive_posts_per_page' => '12',
					'archive_load_mode'      => 'button',
				)
			);
		}

		foreach ( array( 'archive_show_filters', 'archive_show_search', 'archive_show_cta' ) as $key ) {
			if ( ! isset( $settings[ $key ] ) ) {
				$settings[ $key ] = '1';
			}
		}

		if ( version_compare( $installed_version, '1.1.6', '<' ) ) {
			$defaults = self::default_settings();
			if ( ! isset( $settings['phone'] ) ) {
				$settings['phone'] = $defaults['phone'];
			}
			if ( ! isset( $settings['ctc_trigger'] ) ) {
				$settings['ctc_trigger'] = 'ctc_greetings';
			}

			if ( empty( $settings['cta_title'] ) || 'Vous avez un projet similaire ?' === $settings['cta_title'] ) {
				$settings['cta_title'] = $defaults['cta_title'];
			}
			if ( empty( $settings['cta_text'] ) || 'Parlons de votre meuble, de vos contraintes et du résultat souhaité.' === $settings['cta_text'] ) {
				$settings['cta_text'] = $defaults['cta_text'];
			}
			foreach ( array( 'portfolio_page_url', 'cta_process_title', 'cta_process_steps', 'cta_benefits', 'cta_show_opening_status' ) as $key ) {
				if ( ! isset( $settings[ $key ] ) ) {
					$settings[ $key ] = $defaults[ $key ];
				}
			}
		}

		if ( version_compare( $installed_version, '1.1.7', '<' ) ) {
			$defaults = self::default_settings();
			foreach ( array( 'portfolio_seo_title', 'portfolio_meta_description', 'redirect_archive_to_portfolio' ) as $key ) {
				if ( ! isset( $settings[ $key ] ) ) {
					$settings[ $key ] = $defaults[ $key ];
				}
			}
			if ( empty( $settings['archive_title'] ) || 'Nos réalisations' === $settings['archive_title'] ) {
				$settings['archive_title'] = $defaults['archive_title'];
			}
			$settings['rank_math_schema'] = '1';
		}

		if ( version_compare( $installed_version, '1.1.8', '<' ) ) {
			$defaults = self::default_settings();
			foreach ( array( 'routing_mode', 'single_slug', 'legacy_shortcode_alias' ) as $key ) {
				if ( ! isset( $settings[ $key ] ) ) {
					$settings[ $key ] = $defaults[ $key ];
				}
			}
		}

		if ( version_compare( $installed_version, '1.2.0', '<' ) ) {
			$profile                      = self::business_profile( $settings );
			$settings['business_profile'] = $profile;
			if ( self::PROFILE_ROOFING === $profile ) {
				$defaults     = self::default_settings();
				$legacy_values = array(
					'archive_title'              => array( '', 'Nos réalisations', 'Nos réalisations de tapisserie d’ameublement' ),
					'portfolio_page_url'         => array( '', home_url( '/realisation-tapisserie/' ) ),
					'portfolio_seo_title'        => array( '', 'Réalisations de tapisserie d’ameublement | ' . get_bloginfo( 'name' ) ),
					'portfolio_meta_description' => array( '', 'Découvrez nos réalisations de tapisserie d’ameublement : fauteuils, chaises et canapés restaurés, cannage, rempaillage et réfection complète.' ),
					'accent_color'               => array( '', '#9b6b43' ),
					'cta_title'                  => array( '', 'Vous avez un projet similaire ?', 'Un meuble à restaurer ?' ),
					'cta_text'                   => array( '', 'Parlons de votre meuble, de vos contraintes et du résultat souhaité.', 'Chaise, fauteuil, canapé ou tapis — cannage, rempaillage et réfection complète.' ),
					'single_slug'                => array( '', 'realisation' ),
				);
				foreach ( $legacy_values as $key => $legacy ) {
					$current = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
					if ( in_array( $current, $legacy, true ) ) {
						$settings[ $key ] = $defaults[ $key ];
					}
				}
				foreach ( array( 'archive_intro', 'phone', 'whatsapp', 'cta_process_title', 'cta_process_steps', 'cta_benefits', 'cta_primary_label', 'cta_secondary_label', 'form_url', 'contact_url' ) as $key ) {
					if ( empty( $settings[ $key ] ) ) {
						$settings[ $key ] = $defaults[ $key ];
					}
				}
				if ( self::detect_published_page( 'realisations-couvreur' ) ) {
					$settings['routing_mode']                  = 'existing_page';
					$settings['redirect_archive_to_portfolio'] = '0';
				}
			}
		}

		update_option( 'kv2ps_settings', $settings );
		self::preserve_meudon_consent();
		update_option( 'kv2ps_version', KV2PS_VERSION );
	}

	public static function default_settings() {
		$profile        = self::detect_business_profile();
		$profile_data   = self::profile_defaults( $profile );
		$protected_page = self::detect_published_page( 'realisations' );
		if ( self::PROFILE_ROOFING === $profile ) {
			$protected_page = self::detect_published_page( 'realisations-couvreur' ) ?: $protected_page;
		}
		$catalogue = self::PROFILE_UPHOLSTERY === $profile ? self::detect_published_page( 'realisations-tapissier' ) : '';
		$existing_page = $catalogue ?: ( $protected_page ?: self::detect_published_page( self::PROFILE_ROOFING === $profile ? 'realisations-couvreur' : 'realisation-tapisserie' ) );
		return array(
			'business_profile'           => $profile,
			'archive_title'              => $profile_data['archive_title'],
			'archive_intro'              => $profile_data['archive_intro'],
			'portfolio_page_url'         => $existing_page ?: home_url( $profile_data['portfolio_path'] ),
			'portfolio_seo_title'        => $profile_data['portfolio_seo_title'],
			'portfolio_meta_description' => $profile_data['portfolio_meta_description'],
			'routing_mode'               => $protected_page ? 'existing_page' : 'standard',
			'single_slug'                => $profile_data['single_slug'],
			'redirect_archive_to_portfolio' => $protected_page ? '0' : '1',
			'legacy_shortcode_alias'     => '0',
			'contact_url'                => home_url( '/contact/' ),
			'phone'                      => $profile_data['phone'],
			'whatsapp'                   => $profile_data['whatsapp'],
			'accent_color'               => $profile_data['accent_color'],
			'rank_math_schema'           => '1',
			'image_schema'               => '1',
			'archive_layout'             => 'masonry',
			'archive_columns'            => '3',
			'archive_image_ratio'        => 'auto',
			'archive_card_style'         => 'classic',
			'archive_posts_per_page'     => '12',
			'archive_load_mode'          => 'button',
			'archive_show_filters'       => '1',
			'archive_show_search'        => '1',
			'archive_show_cta'           => '1',
			'before_after_mode'          => 'columns',
			'cta_title'                  => $profile_data['cta_title'],
			'cta_text'                   => $profile_data['cta_text'],
			'cta_process_title'          => $profile_data['cta_process_title'],
			'cta_process_steps'          => $profile_data['cta_process_steps'],
			'cta_benefits'               => $profile_data['cta_benefits'],
			'cta_show_opening_status'    => '1',
			'cta_primary_action'         => 'click_to_chat',
			'cta_primary_label'          => $profile_data['cta_primary_label'],
			'cta_secondary_enabled'      => '1',
			'cta_secondary_label'        => $profile_data['cta_secondary_label'],
			'form_url'                   => home_url( $profile_data['form_path'] ),
			'ctc_trigger'                => 'ctc_greetings',
			'image_creator_type'         => 'Organization',
			'image_creator_name'         => get_bloginfo( 'name' ),
			'image_creator_url'          => home_url( '/' ),
			'image_credit'               => get_bloginfo( 'name' ),
			'image_copyright'            => get_bloginfo( 'name' ),
			'image_license_url'          => '',
			'image_acquire_license_url'  => '',
			'legacy_redirects'           => '1',
		);
	}

	public static function business_profile( $settings = null ) {
		if ( null === $settings ) {
			$settings = get_option( 'kv2ps_settings', array() );
		}
		$profile = is_array( $settings ) && isset( $settings['business_profile'] ) ? sanitize_key( $settings['business_profile'] ) : '';
		return in_array( $profile, array( self::PROFILE_UPHOLSTERY, self::PROFILE_ROOFING ), true ) ? $profile : self::detect_business_profile();
	}

	public static function detect_business_profile() {
		$site_url = home_url( '/' );
		$host     = function_exists( 'wp_parse_url' ) ? wp_parse_url( $site_url, PHP_URL_HOST ) : parse_url( $site_url, PHP_URL_HOST );
		$host     = strtolower( (string) $host );
		$site_name = strtolower( (string) get_bloginfo( 'name' ) );
		if ( false !== strpos( $host, 'ets-mon-toit' ) || preg_match( '/\b(couvreur|toiture|zinguerie)\b/u', $site_name ) ) {
			return self::PROFILE_ROOFING;
		}
		return self::PROFILE_UPHOLSTERY;
	}

	public static function profile_defaults( $profile = '' ) {
		$profile  = in_array( $profile, array( self::PROFILE_UPHOLSTERY, self::PROFILE_ROOFING ), true ) ? $profile : self::detect_business_profile();
		$site_name = get_bloginfo( 'name' );
		if ( self::PROFILE_ROOFING === $profile ) {
			return array(
				'archive_title'              => 'Nos réalisations de couverture et de zinguerie',
				'archive_intro'              => 'Découvrez les chantiers réalisés par ETS Mon Toit dans les Yvelines (78), les Hauts-de-Seine (92) et le Val-d’Oise (95) : rénovation de toiture, recherche de fuite, couverture, zinguerie et pose de fenêtres de toit.',
				'portfolio_path'             => '/realisations-couvreur/',
				'portfolio_seo_title'        => 'Réalisations de toiture, couverture et zinguerie | ETS Mon Toit',
				'portfolio_meta_description' => 'Découvrez les réalisations d’ETS Mon Toit : rénovation de toiture, zinguerie, étanchéité, recherche de fuite et pose de Velux dans les 78, 92 et 95.',
				'single_slug'                => 'chantier',
				'phone'                      => '01 84 19 07 62',
				'whatsapp'                   => '+33698549645',
				'accent_color'               => '#DCA54A',
				'cta_title'                  => 'Un projet de toiture ?',
				'cta_text'                   => 'Fuite, rénovation, couverture, zinguerie ou fenêtre de toit : échangeons sur votre chantier.',
				'cta_process_title'          => 'Comment se déroule votre projet',
				'cta_process_steps'          => "Vous nous envoyez des photos et votre ville via WhatsApp ou le formulaire.\nNous analysons votre demande et convenons d’un rendez-vous si nécessaire.\nVous recevez un devis gratuit et détaillé.\nAprès validation, nous planifions et réalisons les travaux.",
				'cta_benefits'               => "Devis gratuit\nIntervention rapide\nCouverture et zinguerie",
				'cta_primary_label'          => 'Envoyer des photos sur WhatsApp',
				'cta_secondary_label'        => 'Demander un devis gratuit',
				'form_path'                  => '/#devis',
			);
		}

		return array(
			'archive_title'              => 'Nos réalisations de tapisserie d’ameublement',
			'archive_intro'              => '',
			'portfolio_path'             => '/realisation-tapisserie/',
			'portfolio_seo_title'        => 'Réalisations de tapisserie d’ameublement | ' . $site_name,
			'portfolio_meta_description' => 'Découvrez nos réalisations de tapisserie d’ameublement : fauteuils, chaises et canapés restaurés, cannage, rempaillage et réfection complète.',
			'single_slug'                => 'realisation',
			'phone'                      => '',
			'whatsapp'                   => '',
			'accent_color'               => '#9b6b43',
			'cta_title'                  => 'Un meuble à restaurer ?',
			'cta_text'                   => 'Chaise, fauteuil, canapé ou tapis — cannage, rempaillage et réfection complète.',
			'cta_process_title'          => 'Comment ça se passe',
			'cta_process_steps'          => "Vous envoyez des photos via le formulaire ou WhatsApp.\nNous vous donnons une estimation rapide.\nNous récupérons vos meubles sur rendez-vous.\nNous les livrons une fois restaurés.",
			'cta_benefits'               => "Devis gratuit\nEnlèvement + livraison\nPaiement jusqu’à 12 fois avec Alma",
			'cta_primary_label'          => 'Échanger sur WhatsApp',
			'cta_secondary_label'        => 'Envoyer une demande',
			'form_path'                  => '/contact/',
		);
	}

	private static function detect_published_page( $path ) {
		if ( ! function_exists( 'get_page_by_path' ) || ! function_exists( 'get_permalink' ) ) {
			return '';
		}
		$page = get_page_by_path( $path, OBJECT, 'page' );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			return (string) get_permalink( $page->ID );
		}
		return '';
	}

	public static function maybe_flush_routing_rules( $old_value, $new_value, $option ) {
		unset( $option );
		$old_value = is_array( $old_value ) ? $old_value : array();
		$new_value = is_array( $new_value ) ? $new_value : array();
		foreach ( array( 'business_profile', 'routing_mode', 'single_slug' ) as $key ) {
			if ( (string) ( isset( $old_value[ $key ] ) ? $old_value[ $key ] : '' ) !== (string) ( isset( $new_value[ $key ] ) ? $new_value[ $key ] : '' ) ) {
				KV2PS_Post_Types::register();
				flush_rewrite_rules();
				return;
			}
		}
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public function enqueue_frontend_assets() {
		global $post;
		$has_shortcode = is_singular() && $post instanceof WP_Post && (
			has_shortcode( $post->post_content, 'kv2_portfolio' )
			|| ( KV2PS_Compatibility::legacy_alias_registered() && has_shortcode( $post->post_content, 'wp_portfolio' ) )
		);
		if ( is_singular( KV2PS_Post_Types::POST_TYPE ) || is_post_type_archive( KV2PS_Post_Types::POST_TYPE ) || is_tax( KV2PS_Post_Types::taxonomies() ) || $has_shortcode ) {
			$this->enqueue_styles();
		}
		if ( is_singular( KV2PS_Post_Types::POST_TYPE ) ) {
			wp_enqueue_style( 'kv2ps-atelier', KV2PS_URL . 'assets/atelier.css', array( 'kv2ps-frontend' ), KV2PS_VERSION );
		}
	}

	/** Identify a short editorial introduction without moving galleries, embeds or multi-block content. */
	public static function is_intro_content( $content ) {
		$text = trim( $content );
		if ( preg_match( '#^<!-- wp:paragraph(?:\s+\{[^<>]*\})? -->\s*(.*?)\s*<!-- /wp:paragraph -->$#s', $text, $match ) ) {
			$text = trim( $match[1] );
		}
		if ( preg_match( '#^<p(?:\s+[^<>]*)?>(.*)</p>$#is', $text, $match ) ) {
			$text = trim( preg_replace( '#</?(?:a|strong|em|b|i|span|small|sup|sub|mark|u|s)(?:\s+[^<>]*)?\s*>#i', '', $match[1] ) );
		}
		return '' !== $text && ! preg_match( '/[<>\[\]]|\R\s*\R|^https?:\/\//i', $text ) && 1 === preg_match( '/^.{1,600}$/us', $text );
	}

	private function enqueue_styles() {
		wp_enqueue_style( 'kv2ps-frontend', KV2PS_URL . 'assets/frontend.css', array(), KV2PS_VERSION );
		wp_enqueue_script( 'kv2ps-frontend', KV2PS_URL . 'assets/frontend.js', array(), KV2PS_VERSION, true );
		$settings = wp_parse_args( get_option( 'kv2ps_settings', array() ), self::default_settings() );
		$accent   = isset( $settings['accent_color'] ) ? sanitize_hex_color( $settings['accent_color'] ) : '';

		if ( $accent ) {
			wp_add_inline_style( 'kv2ps-frontend', ':root{--kv2ps-accent:' . $accent . ';}' );
		}
	}

	public static function settings() {
		$defaults = self::default_settings();
		$settings = wp_parse_args( get_option( 'kv2ps_settings', array() ), $defaults );
		// Resolve the real published catalogue, including sites carrying an obsolete stored URL.
		$preferred = $defaults['portfolio_page_url'];
		if ( rtrim( $preferred, '/' ) === rtrim( home_url( '/realisations-tapissier/' ), '/' ) ) {
			$configured = $settings['portfolio_page_url'];
			if ( $configured !== $preferred ) {
				$obsolete = array( home_url( '/realisation-tapisserie' ), home_url( '/realisations' ) );
				$id = $configured && ! in_array( rtrim( $configured, '/' ), $obsolete, true ) ? url_to_postid( $configured ) : 0;
				if ( ! $id || 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
					$settings['portfolio_page_url'] = $preferred;
				}
			}
		}
		if ( isset( $settings['cta_benefits'] ) && self::PROFILE_UPHOLSTERY === $settings['business_profile'] ) {
			$settings['cta_benefits'] = preg_replace( '/^Paiement en 4 fois(?=\r?$)/mu', 'Paiement jusqu’à 12 fois avec Alma', $settings['cta_benefits'] );
		}
		return $settings;
	}

	public function configure_archive_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_post_type_archive( KV2PS_Post_Types::POST_TYPE ) || $query->is_tax( KV2PS_Post_Types::taxonomies() ) ) ) {
			return;
		}
		$settings = wp_parse_args( get_option( 'kv2ps_settings', array() ), self::default_settings() );
		$query->set( 'posts_per_page', max( 1, min( 48, absint( $settings['archive_posts_per_page'] ) ) ) );

		$service = isset( $_GET['kv2ps_service'] ) && is_string( $_GET['kv2ps_service'] ) ? sanitize_title( wp_unslash( $_GET['kv2ps_service'] ) ) : '';
		$search  = isset( $_GET['kv2ps_search'] ) && is_string( $_GET['kv2ps_search'] ) ? sanitize_text_field( wp_unslash( $_GET['kv2ps_search'] ) ) : '';

		if ( $service ) {
			$tax_query   = (array) $query->get( 'tax_query' );
			$tax_query[] = array(
				'taxonomy' => 'kv2_service',
				'field'    => 'slug',
				'terms'    => $service,
			);
			$query->set( 'tax_query', $tax_query );
		}
		if ( $search ) {
			$query->set( 'kv2ps_search_term', $search );
		}
	}

	public function extend_portfolio_search( $where, $query ) {
		$search       = $query->get( 'kv2ps_search_term' );
		$is_portfolio = KV2PS_Post_Types::POST_TYPE === $query->get( 'post_type' )
			|| $query->is_post_type_archive( KV2PS_Post_Types::POST_TYPE )
			|| $query->is_tax( KV2PS_Post_Types::taxonomies() );
		if ( ! is_string( $search ) || '' === trim( $search ) || ! $is_portfolio ) {
			return $where;
		}

		global $wpdb;
		$search    = sanitize_text_field( $search );
		$text_like = '%' . $wpdb->esc_like( $search ) . '%';
		$slug_like = '%' . $wpdb->esc_like( sanitize_title( $search ) ) . '%';
		$where    .= $wpdb->prepare(
			" AND (
				{$wpdb->posts}.post_title LIKE %s
				OR {$wpdb->posts}.post_excerpt LIKE %s
				OR {$wpdb->posts}.post_content LIKE %s
				OR EXISTS (
					SELECT 1
					FROM {$wpdb->term_relationships} kv2ps_tr
					INNER JOIN {$wpdb->term_taxonomy} kv2ps_tt ON kv2ps_tt.term_taxonomy_id = kv2ps_tr.term_taxonomy_id
					INNER JOIN {$wpdb->terms} kv2ps_t ON kv2ps_t.term_id = kv2ps_tt.term_id
					WHERE kv2ps_tr.object_id = {$wpdb->posts}.ID
					AND kv2ps_tt.taxonomy IN ('kv2_service','kv2_ville','kv2_meuble','kv2_style','kv2_technique')
					AND (
						kv2ps_tt.taxonomy <> 'kv2_ville'
						OR NOT EXISTS (
							SELECT 1 FROM {$wpdb->postmeta} kv2ps_private_city
							WHERE kv2ps_private_city.post_id = {$wpdb->posts}.ID
							AND kv2ps_private_city.meta_key = '_kv2ps_confidential'
							AND kv2ps_private_city.meta_value = '1'
						)
					)
					AND (kv2ps_t.name LIKE %s OR kv2ps_t.slug LIKE %s)
				)
				OR EXISTS (
					SELECT 1
					FROM {$wpdb->postmeta} kv2ps_pm
					WHERE kv2ps_pm.post_id = {$wpdb->posts}.ID
					AND kv2ps_pm.meta_key IN ('_kv2ps_city','_kv2ps_department','_kv2ps_postal_code')
					AND kv2ps_pm.meta_value LIKE %s
					AND NOT EXISTS (
						SELECT 1 FROM {$wpdb->postmeta} kv2ps_private_meta
						WHERE kv2ps_private_meta.post_id = {$wpdb->posts}.ID
						AND kv2ps_private_meta.meta_key = '_kv2ps_confidential'
						AND kv2ps_private_meta.meta_value = '1'
					)
				)
			)",
			$text_like,
			$text_like,
			$text_like,
			$text_like,
			$slug_like,
			$text_like
		);

		return $where;
	}

	public function template_include( $template ) {
		$plugin_template = '';

		if ( is_singular( KV2PS_Post_Types::POST_TYPE ) ) {
			$plugin_template = 'single-kv2_realisation.php';
		} elseif ( is_post_type_archive( KV2PS_Post_Types::POST_TYPE ) || is_tax( KV2PS_Post_Types::taxonomies() ) ) {
			$plugin_template = 'archive-kv2_realisation.php';
		}

		if ( ! $plugin_template ) {
			return $template;
		}

		$theme_template = locate_template( 'kv2-portfolio-studio/' . $plugin_template );
		return $theme_template ? $theme_template : KV2PS_DIR . 'templates/' . $plugin_template;
	}

	public function portfolio_shortcode( $atts, $content = null, $shortcode_tag = 'kv2_portfolio' ) {
		unset( $content, $shortcode_tag );
		$this->enqueue_styles();
		$settings = self::settings();
		$atts     = KV2PS_Compatibility::normalize_legacy_atts( $atts );
		$legacy_tax_query = KV2PS_Compatibility::legacy_tax_query( $atts );
		$preset   = isset( $atts['preset'] ) ? sanitize_key( $atts['preset'] ) : 'classic';
		$defaults = 'settings' === $preset
			? array(
				'limit'        => $settings['archive_posts_per_page'],
				'columns'      => $settings['archive_columns'],
				'layout'       => $settings['archive_layout'],
				'image_ratio'  => $settings['archive_image_ratio'],
				'card_style'   => $settings['archive_card_style'],
				'load_mode'    => $settings['archive_load_mode'],
				'show_filters' => $settings['archive_show_filters'],
				'show_search'  => $settings['archive_show_search'],
				'show_cta'     => $settings['archive_show_cta'],
			)
			: array(
				'limit'        => '12',
				'columns'      => '3',
				'layout'       => 'masonry',
				'image_ratio'  => 'auto',
				'card_style'   => 'classic',
				'load_mode'    => 'button',
				'show_filters' => '1',
				'show_search'  => '1',
				'show_cta'     => '1',
			);
		$atts = shortcode_atts(
			array_merge(
				$defaults,
				array(
					'preset'       => $preset,
					'service'      => '',
					'ville'        => '',
					'meuble'       => '',
					'element_toiture' => '',
					'style'        => '',
					'materiau'     => '',
					'technique'    => '',
					'show_heading' => 'auto',
					'heading'      => '',
					'intro'        => '',
				)
			),
			$atts,
			'kv2_portfolio'
		);

		$paged          = isset( $_GET['kv2ps_page'] ) ? max( 1, absint( $_GET['kv2ps_page'] ) ) : 1;
		$active_service = isset( $_GET['kv2ps_service'] ) && is_string( $_GET['kv2ps_service'] ) ? sanitize_title( wp_unslash( $_GET['kv2ps_service'] ) ) : sanitize_title( $atts['service'] );
		$search         = isset( $_GET['kv2ps_search'] ) && is_string( $_GET['kv2ps_search'] ) ? sanitize_text_field( wp_unslash( $_GET['kv2ps_search'] ) ) : '';
		$args  = array(
			'post_type'           => KV2PS_Post_Types::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 48, absint( $atts['limit'] ) ) ),
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
		);

		$taxonomy_atts            = $atts;
		$taxonomy_atts['service'] = $active_service;
		$tax_query                = KV2PS_Compatibility::shortcode_tax_query( $taxonomy_atts, $legacy_tax_query );
		$linked_term = self::linked_portfolio_term();
		if ( $linked_term ) {
			$clause = array( 'taxonomy' => $linked_term->taxonomy, 'field' => 'term_id', 'terms' => array( $linked_term->term_id ) );
			$tax_query = $tax_query ? array( 'relation' => 'AND', $tax_query, $clause ) : array( $clause );
			if ( 'kv2_ville' === $linked_term->taxonomy ) {
				$args['meta_query'] = array( 'relation' => 'OR', array( 'key' => '_kv2ps_confidential', 'compare' => 'NOT EXISTS' ), array( 'key' => '_kv2ps_confidential', 'value' => '1', 'compare' => '!=' ) );
			}
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query;
		}
		if ( $search ) {
			$args['kv2ps_search_term'] = $search;
		}

		$query   = new WP_Query( $args );
		$display = self::sanitize_display_settings( $atts );
		$key     = 'shortcode-' . substr( md5( wp_json_encode( array_diff_key( $atts, array( 'kv2ps_page' => '' ) ) ) ), 0, 10 );
		$collection_id  = 'kv2ps-' . sanitize_html_class( $key );
		$collection_url = get_permalink() . '#' . $collection_id;
		$heading_mode = strtolower( trim( (string) $atts['show_heading'] ) );
		$show_heading = 'auto' === $heading_mode
			? KV2PS_SEO::is_primary_portfolio_page() && ! KV2PS_SEO::page_has_h1()
			: self::enabled( $heading_mode );
		$heading      = trim( sanitize_text_field( $atts['heading'] ) );
		$heading      = $heading ?: trim( (string) $settings['archive_title'] );
		$intro        = trim( wp_kses_post( $atts['intro'] ) );
		$intro        = $intro ?: trim( (string) $settings['archive_intro'] );

		ob_start();
		if ( $show_heading && $heading ) {
			echo '<header class="kv2ps-shortcode-header"><div class="kv2ps-eyebrow">' . esc_html__( 'Portfolio', 'kv2-portfolio-studio' ) . '</div><h1>' . esc_html( $heading ) . '</h1>';
			if ( $intro ) {
				echo '<div class="kv2ps-lead">' . wp_kses_post( wpautop( $intro ) ) . '</div>';
			}
			echo '</header>';
		}
		if ( $linked_term ) {
			echo '<p class="kv2ps-term-filter"><strong>' . esc_html( $linked_term->name ) . '</strong> · <a href="' . esc_url( $settings['portfolio_page_url'] ) . '">' . esc_html__( 'Toutes les réalisations', 'kv2-portfolio-studio' ) . '</a></p>';
		}
		if ( $query->have_posts() ) {
			$next_url = $paged < (int) $query->max_num_pages ? add_query_arg( 'kv2ps_page', $paged + 1 ) : '';
			echo '<section id="' . esc_attr( $collection_id ) . '" class="kv2ps-collection" data-collection-key="' . esc_attr( $key ) . '" data-load-mode="' . esc_attr( $display['load_mode'] ) . '">';
			self::render_collection_controls(
				$key,
				$active_service,
				$search,
				$collection_url,
				self::enabled( $atts['show_filters'] ),
				self::enabled( $atts['show_search'] )
			);
			echo '<div class="' . esc_attr( self::collection_classes( $display ) ) . '">';
			while ( $query->have_posts() ) {
				$query->the_post();
				$this->render_card();
			}
			echo '</div>';
			if ( 'none' !== $display['load_mode'] ) {
				self::render_collection_navigation(
					$query->max_num_pages,
					$paged,
					$next_url,
					array(
						'base'   => str_replace( '999999999', '%#%', esc_url_raw( add_query_arg( 'kv2ps_page', '999999999' ) ) ),
						'format' => '',
					)
				);
			}
			echo '</section>';
			if ( self::enabled( $atts['show_cta'] ) ) {
				self::render_cta( 0 );
			}
		} else {
			echo '<p>' . esc_html__( 'Aucune réalisation disponible pour le moment.', 'kv2-portfolio-studio' ) . '</p>';
		}
		wp_reset_postdata();

		return ob_get_clean();
	}

	private static function linked_portfolio_term() {
		if ( empty( $_GET['kv2ps_term'] ) || ! is_string( $_GET['kv2ps_term'] ) || ! ctype_digit( $_GET['kv2ps_term'] ) ) {
			return null;
		}
		$term = get_term( (int) $_GET['kv2ps_term'] );
		return $term && ! is_wp_error( $term ) && in_array( $term->taxonomy, KV2PS_Post_Types::taxonomies(), true ) ? $term : null;
	}

	public static function sanitize_display_settings( $values ) {
		$settings = self::settings();
		$layout   = isset( $values['layout'] ) && in_array( $values['layout'], array( 'grid', 'tiles', 'masonry' ), true ) ? $values['layout'] : $settings['archive_layout'];
		$ratio    = isset( $values['image_ratio'] ) && in_array( $values['image_ratio'], array( 'auto', '1-1', '4-3', '3-2', '16-9' ), true ) ? $values['image_ratio'] : $settings['archive_image_ratio'];
		$card     = isset( $values['card_style'] ) && in_array( $values['card_style'], array( 'classic', 'minimal', 'elevated', 'overlay' ), true ) ? $values['card_style'] : $settings['archive_card_style'];
		$load     = isset( $values['load_mode'] ) && in_array( $values['load_mode'], array( 'none', 'paged', 'button', 'infinite' ), true ) ? $values['load_mode'] : $settings['archive_load_mode'];
		return array(
			'layout'      => $layout,
			'columns'     => max( 1, min( 3, isset( $values['columns'] ) ? absint( $values['columns'] ) : absint( $settings['archive_columns'] ) ) ),
			'image_ratio' => $ratio,
			'card_style'  => $card,
			'load_mode'   => $load,
		);
	}

	public static function collection_classes( $display ) {
		return implode(
			' ',
			array(
				'kv2ps-grid',
				'kv2ps-layout-' . sanitize_html_class( $display['layout'] ),
				'kv2ps-cols-' . absint( $display['columns'] ),
				'kv2ps-ratio-' . sanitize_html_class( $display['image_ratio'] ),
				'kv2ps-card-style-' . sanitize_html_class( $display['card_style'] ),
			)
		);
	}

	public static function render_collection_navigation( $total_pages, $current_page, $next_url = '', $pagination_args = array() ) {
		if ( $total_pages <= 1 ) {
			return;
		}
		?>
		<nav class="kv2ps-pagination" aria-label="<?php esc_attr_e( 'Pagination des réalisations', 'kv2-portfolio-studio' ); ?>">
			<?php
			echo wp_kses_post(
				paginate_links(
					wp_parse_args(
						$pagination_args,
						array(
						'total'     => (int) $total_pages,
						'current'   => (int) $current_page,
						'mid_size'  => 2,
						'prev_text' => __( 'Précédent', 'kv2-portfolio-studio' ),
						'next_text' => __( 'Suivant', 'kv2-portfolio-studio' ),
						)
					)
				)
			);
			?>
		</nav>
		<?php if ( $next_url ) : ?>
			<div class="kv2ps-progressive"><button class="kv2ps-load-more" data-next-url="<?php echo esc_url( $next_url ); ?>" type="button"><span><?php esc_html_e( 'Voir plus de réalisations', 'kv2-portfolio-studio' ); ?></span></button><p class="kv2ps-load-status" aria-live="polite"></p></div>
		<?php endif; ?>
		<?php
	}

	public static function enabled( $value ) {
		return ! in_array( strtolower( trim( (string) $value ) ), array( '', '0', 'false', 'no', 'off' ), true );
	}

	public static function render_collection_controls( $key, $active_service = '', $search = '', $base_url = '', $show_filters = true, $show_search = true ) {
		if ( ! $show_filters && ! $show_search ) {
			return;
		}

		$terms = $show_filters ? get_terms( array( 'taxonomy' => 'kv2_service', 'hide_empty' => true ) ) : array();
		$terms = is_wp_error( $terms ) ? array() : $terms;
		$base_url = $base_url ? remove_query_arg( array( 'kv2ps_page', 'kv2ps_service', 'kv2ps_search' ), $base_url ) : '';
		?>
		<div class="kv2ps-toolbar" data-kv2ps-toolbar="<?php echo esc_attr( $key ); ?>" data-active-filter="<?php echo esc_attr( $active_service ); ?>">
			<?php if ( $show_filters ) : ?>
				<nav class="kv2ps-filters" aria-label="<?php esc_attr_e( 'Filtrer les réalisations', 'kv2-portfolio-studio' ); ?>">
					<a class="kv2ps-filter<?php echo $active_service ? '' : ' is-active'; ?>" data-kv2ps-filter="" href="<?php echo esc_url( $base_url ); ?>"<?php echo $active_service ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Tous', 'kv2-portfolio-studio' ); ?></a>
					<?php foreach ( $terms as $term ) :
						$url = add_query_arg( 'kv2ps_service', $term->slug, $base_url );
						if ( $search ) {
							$url = add_query_arg( 'kv2ps_search', $search, $url );
						}
						$is_active = $active_service === $term->slug;
						?>
						<a class="kv2ps-filter<?php echo $is_active ? ' is-active' : ''; ?>" data-kv2ps-filter="<?php echo esc_attr( $term->slug ); ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $is_active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $term->name ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<?php if ( $show_search ) : ?>
				<form class="kv2ps-search" action="<?php echo esc_url( $base_url ); ?>" method="get" role="search">
					<label class="kv2ps-sr-only" for="kv2ps-search-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Rechercher dans les réalisations', 'kv2-portfolio-studio' ); ?></label>
					<?php if ( $active_service ) : ?><input name="kv2ps_service" type="hidden" value="<?php echo esc_attr( $active_service ); ?>"><?php endif; ?>
					<input id="kv2ps-search-<?php echo esc_attr( $key ); ?>" name="kv2ps_search" placeholder="<?php echo esc_attr( self::PROFILE_ROOFING === self::business_profile() ? __( 'Titre, travaux ou ville…', 'kv2-portfolio-studio' ) : __( 'Titre, service ou ville…', 'kv2-portfolio-studio' ) ); ?>" type="search" value="<?php echo esc_attr( $search ); ?>">
					<button class="kv2ps-search-submit" type="submit"><?php esc_html_e( 'Rechercher', 'kv2-portfolio-studio' ); ?></button>
				</form>
			<?php endif; ?>
			<p class="kv2ps-filter-status kv2ps-sr-only" aria-live="polite"></p>
		</div>
		<?php
	}

	public static function get_cta_config( $post_id ) {
		$settings = self::settings();
		$config   = array(
			'title'             => $settings['cta_title'],
			'text'              => $settings['cta_text'],
			'phone'             => $settings['phone'],
			'process_title'     => $settings['cta_process_title'],
			'process_steps'     => $settings['cta_process_steps'],
			'benefits'          => $settings['cta_benefits'],
			'show_opening'      => $settings['cta_show_opening_status'],
			'primary_action'    => $settings['cta_primary_action'],
			'primary_label'     => $settings['cta_primary_label'],
			'secondary_enabled' => $settings['cta_secondary_enabled'],
			'secondary_label'   => $settings['cta_secondary_label'],
			'form_url'          => $settings['form_url'] ?: $settings['contact_url'],
			'ctc_trigger'       => $settings['ctc_trigger'],
		);

		if ( get_post_meta( $post_id, '_kv2ps_cta_override', true ) ) {
			$map = array(
				'title'             => '_kv2ps_cta_title',
				'text'              => '_kv2ps_cta_text',
				'primary_action'    => '_kv2ps_cta_primary_action',
				'primary_label'     => '_kv2ps_cta_primary_label',
				'secondary_label'   => '_kv2ps_cta_secondary_label',
				'form_url'          => '_kv2ps_cta_form_url',
			);
			foreach ( $map as $key => $meta_key ) {
				$value = get_post_meta( $post_id, $meta_key, true );
				if ( '' !== $value ) {
					$config[ $key ] = $value;
				}
			}
			$config['secondary_enabled'] = get_post_meta( $post_id, '_kv2ps_cta_secondary_enabled', true ) ? '1' : '0';
		}

		return $config;
	}

	private static function cta_lines( $value ) {
		$lines = preg_split( '/\R/u', (string) $value );
		$lines = is_array( $lines ) ? array_map( 'trim', $lines ) : array();
		return array_values( array_filter( $lines, 'strlen' ) );
	}

	private static function whatsapp_icon() {
		return '<svg class="kv2ps-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35M12.04 21.5h-.01a9.47 9.47 0 0 1-4.83-1.32l-.35-.21-3.59.94.96-3.5-.23-.36A9.46 9.46 0 1 1 12.04 21.5m8.06-17.56A11.31 11.31 0 0 0 12.06.61C5.81.61.72 5.7.72 11.95c0 2 .52 3.96 1.51 5.68L.62 23.5l6.01-1.58a11.35 11.35 0 0 0 5.42 1.38h.01c6.25 0 11.34-5.09 11.34-11.34 0-3.03-1.18-5.88-3.3-8.02"/></svg>';
	}

	private static function render_opening_status() {
		if ( ! shortcode_exists( 'open_text' ) || ! shortcode_exists( 'open' ) ) {
			return;
		}

		$status_shortcode = '[open_text update="immediate"]'
			. '%if_open_now%<span class="kv2ps-cta__availability kv2ps-cta__availability--open"><span class="kv2ps-cta__status-dot" aria-hidden="true"></span><span><strong>'
			. esc_html__( 'Accueil téléphonique ouvert', 'kv2-portfolio-studio' )
			. '</strong><small>' . esc_html__( 'Nous vous répondons aujourd’hui jusqu’à %today_end%.', 'kv2-portfolio-studio' ) . '</small></span></span>'
			. '%else%<span class="kv2ps-cta__availability kv2ps-cta__availability--closed"><span class="kv2ps-cta__status-dot" aria-hidden="true"></span><span><strong>'
			. esc_html__( 'Accueil téléphonique fermé', 'kv2-portfolio-studio' )
			. '</strong><small>%if_open_later%'
			. esc_html__( 'Nous répondrons aujourd’hui à partir de %today_next%.', 'kv2-portfolio-studio' )
			. '%else%%if_open_tomorrow%'
			. esc_html__( 'Nous répondrons demain à %tomorrow_start%.', 'kv2-portfolio-studio' )
			. '%else%'
			. esc_html__( 'Nous répondrons dès la prochaine réouverture.', 'kv2-portfolio-studio' )
			. '%end%%end%</small></span></span>%end%[/open_text]';
		$hours_shortcode  = '[open sentence consolidation="separate" update="immediate"]';
		?>
		<div class="kv2ps-cta__opening" aria-label="<?php esc_attr_e( 'Disponibilité et horaires', 'kv2-portfolio-studio' ); ?>">
			<?php echo wp_kses_post( do_shortcode( $status_shortcode ) ); ?>
			<div class="kv2ps-cta__hours"><strong><?php esc_html_e( 'Horaires', 'kv2-portfolio-studio' ); ?></strong><span><?php echo wp_kses_post( do_shortcode( $hours_shortcode ) ); ?></span></div>
		</div>
		<?php
	}

	public static function render_cta( $post_id ) {
		static $instance = 0;

		$config        = KV2PS_Quote_Request::for_project( self::get_cta_config( $post_id ), $post_id );
		$process_steps = self::cta_lines( $config['process_steps'] );
		$benefits      = self::cta_lines( $config['benefits'] );
		$phone_href    = preg_replace( '/[^0-9+]/', '', (string) $config['phone'] );
		if ( ! $config['title'] && ! $config['text'] && ! $process_steps && ! $benefits ) {
			return;
		}
		$instance++;
		$title_id        = 'kv2ps-cta-title-' . $instance;
		$primary_is_chat = 'click_to_chat' === $config['primary_action'];
		$chat_class      = 'ctc_greetings' === $config['ctc_trigger'] ? 'ctc_greetings' : 'ctc_chat';
		$chat_href       = 'ctc_greetings' === $chat_class ? '#' : '#ctc_chat';
		$primary_href    = $primary_is_chat ? $chat_href : $config['form_url'];
		$primary_class   = $primary_is_chat ? $chat_class . ' kv2ps-button--whatsapp' : 'kv2ps-button--form';
		$secondary_href  = $primary_is_chat ? $config['form_url'] : $chat_href;
		$secondary_class = $primary_is_chat ? 'kv2ps-button--form' : $chat_class . ' kv2ps-button--whatsapp';
		?>
		<section class="kv2ps-cta" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
			<div class="kv2ps-container kv2ps-cta__container">
				<div class="kv2ps-cta__copy">
					<h2 id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $config['title'] ); ?></h2>
					<?php if ( $config['text'] ) : ?><p class="kv2ps-cta__intro"><?php echo esc_html( $config['text'] ); ?></p><?php endif; ?>
					<?php if ( $phone_href ) : ?><p class="kv2ps-cta__phone"><span><?php esc_html_e( 'Appelez-nous', 'kv2-portfolio-studio' ); ?></span><a href="tel:<?php echo esc_attr( $phone_href ); ?>"><?php echo esc_html( $config['phone'] ); ?></a></p><?php endif; ?>
					<?php if ( '1' === $config['show_opening'] ) : self::render_opening_status(); endif; ?>
				</div>

				<?php if ( $process_steps ) : ?>
					<div class="kv2ps-cta__process">
						<?php if ( $config['process_title'] ) : ?><h3><?php echo esc_html( $config['process_title'] ); ?></h3><?php endif; ?>
						<ol><?php foreach ( $process_steps as $step ) : ?><li><?php echo esc_html( $step ); ?></li><?php endforeach; ?></ol>
					</div>
				<?php endif; ?>

				<div class="kv2ps-cta__conversion">
					<?php if ( $benefits ) : ?><ul class="kv2ps-cta__benefits"><?php foreach ( $benefits as $benefit ) : ?><li><span aria-hidden="true">✓</span><?php echo esc_html( $benefit ); ?></li><?php endforeach; ?></ul><?php endif; ?>
					<div class="kv2ps-cta__actions">
						<a class="kv2ps-button kv2ps-cta-link <?php echo esc_attr( $primary_class ); ?>" data-kv2ps-action="<?php echo esc_attr( $config['primary_action'] ); ?>" href="<?php echo esc_url( $primary_href ); ?>"><?php if ( $primary_is_chat ) : echo self::whatsapp_icon(); endif; ?><span><?php echo esc_html( $config['primary_label'] ); ?></span></a>
						<?php if ( '1' === $config['secondary_enabled'] && $secondary_href ) : ?><a class="kv2ps-button kv2ps-button--secondary kv2ps-cta-link <?php echo esc_attr( $secondary_class ); ?>" data-kv2ps-action="<?php echo esc_attr( $primary_is_chat ? 'form' : 'click_to_chat' ); ?>" href="<?php echo esc_url( $secondary_href ); ?>"><?php if ( ! $primary_is_chat ) : echo self::whatsapp_icon(); endif; ?><span><?php echo esc_html( $config['secondary_label'] ); ?></span></a><?php endif; ?>
						<?php if ( $config['form_url'] ) : ?><small class="kv2ps-cta__form-note"><?php esc_html_e( 'Envoyez les détails et les photos de votre projet : nous pourrons vous répondre plus précisément.', 'kv2-portfolio-studio' ); ?></small><?php endif; ?>
					</div>
				</div>
			</div>
		</section>
		<?php
	}

	public function render_card( $related = false ) {
		$post_id       = get_the_ID();
		$service_terms = get_the_terms( get_the_ID(), 'kv2_service' );
		$service_terms = is_wp_error( $service_terms ) ? array() : (array) $service_terms;
		$term_labels   = array();
		$service_tax   = get_taxonomy( 'kv2_service' );
		foreach ( $service_terms as $service_term ) {
			$term_url = get_term_meta( $service_term->term_id, '_kv2ps_landing_url', true );
			if ( ! $term_url && $service_tax && $service_tax->publicly_queryable ) {
				$term_url = get_term_link( $service_term );
			}
			$term_labels[] = $term_url && ! is_wp_error( $term_url )
				? '<a href="' . esc_url( $term_url ) . '">' . esc_html( $service_term->name ) . '</a>'
				: esc_html( $service_term->name );
		}
		$terms             = implode( ', ', $term_labels );
		$service_slugs     = implode( ' ', wp_list_pluck( $service_terms, 'slug' ) );
		$confidential      = (bool) get_post_meta( $post_id, '_kv2ps_confidential', true );
		$search_taxonomies = KV2PS_Post_Types::taxonomies();
		if ( $confidential ) {
			$search_taxonomies = array_values( array_diff( $search_taxonomies, array( 'kv2_ville' ) ) );
		}
		$search_terms = wp_get_object_terms( $post_id, $search_taxonomies, array( 'fields' => 'names' ) );
		$search_terms = is_wp_error( $search_terms ) ? array() : $search_terms;
		$location     = $confidential ? array() : KV2PS_Post_Types::get_location( $post_id );
		$search_text  = implode( ' ', array_merge( array( get_the_title(), get_the_excerpt() ), $search_terms, $location ) );
		$lightbox_labels = array();
		foreach ( $search_taxonomies as $taxonomy ) {
			$taxonomy_terms = get_the_terms( $post_id, $taxonomy );
			if ( is_wp_error( $taxonomy_terms ) || ! $taxonomy_terms ) {
				continue;
			}
			foreach ( $taxonomy_terms as $taxonomy_term ) {
				$lightbox_labels[] = $taxonomy_term->name;
			}
		}
		$lightbox_meta = implode( ' • ', array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $lightbox_labels ) ) ) ) );
		$image_id      = get_post_thumbnail_id( $post_id );
		if ( ! $image_id ) {
			$after_ids  = KV2PS_Post_Types::sanitize_ids( get_post_meta( $post_id, '_kv2ps_after_images', true ) );
			$before_ids = KV2PS_Post_Types::sanitize_ids( get_post_meta( $post_id, '_kv2ps_before_images', true ) );
			$image_id   = $after_ids ? reset( $after_ids ) : ( $before_ids ? reset( $before_ids ) : 0 );
		}
		if ( ! $image_id ) {
			$source_id = absint( get_post_meta( $post_id, '_kv2ps_source_wp_portfolio_id', true ) );
			$image_id  = $source_id ? KV2PS_Importer::find_source_image_id( $source_id ) : 0;
		}
		$destination = KV2PS_Compatibility::card_destination( $post_id, $image_id );
		$link_attrs  = $destination['lightbox']
			? ' data-kv2ps-lightbox="1" data-kv2ps-lightbox-title="' . esc_attr( get_the_title() ) . '" data-kv2ps-lightbox-meta="' . esc_attr( $lightbox_meta ) . '"'
			: '';
		?>
		<article <?php post_class( 'kv2ps-card' ); ?> data-kv2ps-services="<?php echo esc_attr( $service_slugs ); ?>" data-kv2ps-search="<?php echo esc_attr( remove_accents( strtolower( $search_text ) ) ); ?>">
			<a class="kv2ps-card__image" href="<?php echo esc_url( $destination['url'] ); ?>"<?php echo $link_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-label="<?php echo esc_attr( sprintf( __( 'Voir la réalisation : %s', 'kv2-portfolio-studio' ), get_the_title() ) ); ?>">
				<?php
				if ( $image_id ) {
					$image_html = wp_get_attachment_image(
						$image_id,
						'large',
						false,
						array(
							'loading'  => 'lazy',
							'decoding' => 'async',
							'sizes'    => '(max-width: 620px) calc(100vw - 36px), (max-width: 900px) calc(50vw - 34px), 372px',
						)
					);
					/* WordPress 6.7+ prefixes lazy images with `auto`, which can
					 * reserve a 3000 x 1500 placeholder and break masonry measures. */
					$image_html = str_replace( 'sizes="auto, ', 'sizes="', $image_html );
					echo wp_kses_post( $image_html );
				} else {
					echo '<span class="kv2ps-card__placeholder" aria-hidden="true"></span>';
				}
				?>
			</a>
			<div class="kv2ps-card__body">
				<?php if ( $related && $location && ( $location['city'] || $location['department'] ) ) : ?>
					<p class="kv2ps-card-place"><?php echo esc_html( $location['city'] ? $location['city'] . ( $location['department'] ? ' (' . $location['department'] . ')' : '' ) : 'Département ' . $location['department'] ); ?></p>
				<?php elseif ( $terms ) : ?>
					<div class="kv2ps-eyebrow"><?php echo wp_kses_post( $terms ); ?></div>
				<?php endif; ?>
				<h2 class="kv2ps-card__title"><a href="<?php echo esc_url( $destination['url'] ); ?>"<?php echo $link_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $related ? KV2PS_Project_Labels::card_title( get_the_title(), $location['city'] ?? '' ) : get_the_title() ); ?></a></h2>
				<?php if ( has_excerpt() ) : ?>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</article>
		<?php
	}
}
