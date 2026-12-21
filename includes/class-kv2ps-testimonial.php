<?php
/** Public presentation data shared by the introductory band and the full testimonial. */
defined( 'ABSPATH' ) || exit;

final class KV2PS_Testimonial {
	private static function provider( $source, $url ) {
		$key = strtolower( preg_replace( '/[^a-z0-9]+/i', '', remove_accents( $source ) ) );
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$providers = array(
			'google' => array( 'Google', array( 'google', 'avisgoogle', 'googleavis', 'googlemaps', 'avisgooglemaps', 'googlemybusiness', 'googlebusinessprofile', 'fichegoogle' ), array( 'google.com', 'google.fr', 'maps.app.goo.gl', 'g.page' ) ),
			'la-poste' => array( 'La Poste', array( 'laposte', 'avislaposte', 'laposteavis', 'lapostefr' ), array( 'laposte.fr' ) ),
			'hauts-de-seine-services' => array( 'Hauts-de-Seine Services', array( 'hautsdeseineservices', 'hautsdeseineservicesfr', 'avishautsdeseineservices', 'hautsdeseineservicesavis', 'hdsservices' ), array( 'hauts-de-seine-services.fr' ) ),
		);
		foreach ( $providers as $slug => $provider ) {
			if ( in_array( $key, $provider[1], true ) ) {
				return array( $slug, $provider[0] );
			}
		}
		foreach ( $providers as $slug => $provider ) {
			foreach ( $provider[2] as $domain ) {
				if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
					return array( $slug, $provider[0] );
				}
			}
		}
		return array( '', $source );
	}

	public static function for_project( $post_id, $confidential ) {
		if ( ! get_post_meta( $post_id, '_kv2ps_testimonial_consent', true ) ) {
			return array();
		}
		$anonymous = 'anonymous' === KV2PS_Post_Types::review_visibility( $post_id );
		$private   = $anonymous || $confidential;
		$original  = (int) get_post_meta( $post_id, '_kv2ps_testimonial_screenshot_id', true );
		$image_id  = $anonymous ? (int) get_post_meta( $post_id, '_kv2ps_testimonial_redacted_id', true ) : $original;
		if ( $confidential || ( $anonymous && $image_id === $original ) || ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
			$image_id = 0;
		}
		$quote = trim( (string) get_post_meta( $post_id, '_kv2ps_testimonial', true ) );
		$rating = (int) get_post_meta( $post_id, '_kv2ps_testimonial_rating', true );
		$rating = $rating >= 1 && $rating <= 5 ? $rating : 0;
		if ( '' === $quote && ! $image_id && ! $rating ) {
			return array();
		}
		$url = trim( (string) get_post_meta( $post_id, '_kv2ps_testimonial_source_url', true ) );
		list( $brand, $source ) = self::provider( trim( (string) get_post_meta( $post_id, '_kv2ps_testimonial_source', true ) ), $url );
		if ( $confidential || ( $private && ! $brand ) ) {
			$brand = $source = '';
		}
		$author = $private ? __( 'Client de l’atelier', 'kv2-portfolio-studio' ) : get_post_meta( $post_id, '_kv2ps_testimonial_author', true );
		if ( $anonymous && ! $confidential ) {
			$location = KV2PS_Post_Types::get_location( $post_id );
			if ( $location['city'] ) {
				$author = sprintf( __( 'Client à %s', 'kv2-portfolio-studio' ), $location['city'] . ( $location['department'] ? ' (' . $location['department'] . ')' : '' ) );
			}
		}
		$url = ! $private && preg_match( '#^https?://#i', $url ) ? $url : '';
		$date = $private ? '' : get_post_meta( $post_id, '_kv2ps_testimonial_date', true );
		return compact( 'quote', 'image_id', 'rating', 'source', 'brand', 'url', 'author', 'date', 'private' );
	}
}
