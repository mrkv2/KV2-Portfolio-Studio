<?php
/** Carry a public project through the site's existing Contact Form 7 enquiry. */
defined( 'ABSPATH' ) || exit;

final class KV2PS_Quote_Request {
	const PARAM = 'kv2ps_projet';

	public static function init() {
		add_filter( 'wpcf7_contact_form_properties', array( __CLASS__, 'properties' ), 15, 2 );
		add_filter( 'wpcf7_posted_data', array( __CLASS__, 'posted_data' ) );
	}

	private static function local_page( $url ) {
		if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
			$url = home_url( $url );
		}
		if ( ! in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'https', 'http' ), true ) || strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || wp_parse_url( $url, PHP_URL_PORT ) !== wp_parse_url( home_url(), PHP_URL_PORT ) ) {
			return 0;
		}
		return url_to_postid( $url );
	}

	public static function for_project( $config, $id ) {
		if ( ! $id || ! class_exists( 'WPCF7_ContactForm' ) || ! $config['form_url'] || ! self::local_page( $config['form_url'] ) ) {
			return $config;
		}
		$config['form_url'] = add_query_arg( self::PARAM, $id, $config['form_url'] );
		$key = 'click_to_chat' === $config['primary_action'] ? 'secondary_label' : 'primary_label';
		if ( ! get_post_meta( $id, '_kv2ps_cta_override', true ) || ! get_post_meta( $id, '_kv2ps_cta_' . $key, true ) ) {
			$config[ $key ] = KV2PS_Project_Labels::quote_button( $id );
		}
		return $config;
	}

	private static function context( $form_id ) {
		$submit = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
		$data   = $submit ? $_POST : $_GET;
		$value  = $data[ self::PARAM ] ?? '';
		if ( ! is_string( $value ) || ! ctype_digit( $value ) || ! (int) $value ) {
			return null;
		}
		if ( $submit && (string) $form_id !== ( $data['_wpcf7'] ?? '' ) ) {
			return null;
		}
		$project = get_post( (int) $value );
		if ( ! $project || KV2PS_Post_Types::POST_TYPE !== $project->post_type || 'publish' !== $project->post_status || '' !== $project->post_password || KV2PS_Compatibility::is_gallery_item( $project->ID ) ) {
			return null;
		}
		$config = KV2PS_Plugin::get_cta_config( $project->ID );
		$page   = self::local_page( $config['form_url'] );
		$origin = $submit ? ( $data['kv2ps_form_page'] ?? '' ) : (string) get_queried_object_id();
		return $page && (string) $page === $origin ? $project : null;
	}

	public static function properties( $properties, $form ) {
		$template = $properties['form'] ?? '';
		if ( is_admin() || ! preg_match( '/\[textarea\*?\s/', $template ) || ! preg_match( '/\[submit[\s\]]/', $template ) || false !== strpos( $template, '[hidden kv2ps_projet ' ) ) {
			return $properties;
		}
		$project = self::context( $form->id() );
		if ( ! $project ) {
			return $properties;
		}

		$title = esc_html( get_the_title( $project ) );
		// Literal brackets in a project title must not be interpreted as CF7 tags.
		$title = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $title );
		$page  = self::local_page( KV2PS_Plugin::get_cta_config( $project->ID )['form_url'] );
		$intro = '<p class="kv2ps-quote-reference"><strong>Réalisation de référence</strong><br><a href="' . esc_url( get_permalink( $project ) ) . '">' . $title . '</a></p>';
		$tags  = sprintf( '[hidden kv2ps_projet "%d"][hidden kv2ps_form_page "%d"][hidden kv2ps_project_title][hidden kv2ps_project_url]', $project->ID, $page );
		$mail  = $properties['mail'];
		if ( ! preg_match( '/\[file\*?\s/', $template ) ) {
			$photo = '<label>Photo de votre meuble (facultatif, JPG, PNG ou WebP, 4 Mo maximum)[file kv2ps_photo filetypes:jpg|jpeg|png|webp limit:4mb]</label>';
			$template = preg_replace( '/(?=\[submit[\s\]])/', $photo . "\n\n", $template, 1 );
			$mail['attachments'] = trim( ( $mail['attachments'] ?? '' ) . "\n[kv2ps_photo]" );
		}
		$properties['form'] = $tags . "\n" . $intro . "\n" . $template;
		$mail['body'] .= empty( $mail['use_html'] )
			? "\n\nRéalisation de référence\n[kv2ps_project_title]\n[kv2ps_project_url]"
			: '<p><strong>Réalisation de référence</strong><br>[kv2ps_project_title]<br>[kv2ps_project_url]</p>';
		$properties['mail'] = $mail;
		return $properties;
	}

	public static function posted_data( $data ) {
		$form = WPCF7_ContactForm::get_current();
		if ( ! $form || false === strpos( (string) $form->prop( 'form' ), '[hidden kv2ps_projet ' ) ) {
			return $data;
		}
		$project = self::context( $form->id() );
		$data['kv2ps_project_title'] = $project ? wp_strip_all_tags( get_the_title( $project ) ) : '';
		$data['kv2ps_project_url']   = $project ? get_permalink( $project ) : '';
		return $data;
	}
}
