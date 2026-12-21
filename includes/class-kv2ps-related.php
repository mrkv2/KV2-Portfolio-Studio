<?php
/** Select related published case studies, preferring the actual project locality. */
defined( 'ABSPATH' ) || exit;

final class KV2PS_Related {
	const LIMIT = 6;

	public static function project_ids( $post_id ) {
		$base = array(
			'post_type' => KV2PS_Post_Types::POST_TYPE, 'post_status' => 'publish', 'has_password' => false,
			'fields' => 'ids', 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'no_found_rows' => true,
			'meta_query' => array(
				array( 'relation' => 'OR', array( 'key' => '_kv2ps_publication_mode', 'compare' => 'NOT EXISTS' ), array( 'key' => '_kv2ps_publication_mode', 'compare' => '!=', 'value' => KV2PS_Compatibility::MODE_GALLERY ) ),
			),
		);
		$tiers = array();
		if ( ! get_post_meta( $post_id, '_kv2ps_confidential', true ) ) {
			$location = KV2PS_Post_Types::get_location( $post_id );
			$geo = $base;
			$geo['meta_query'][] = array( 'relation' => 'OR', array( 'key' => '_kv2ps_confidential', 'compare' => 'NOT EXISTS' ), array( 'key' => '_kv2ps_confidential', 'value' => '1', 'compare' => '!=' ) );
			$terms = get_the_terms( $post_id, 'kv2_ville' );
			$terms = is_array( $terms ) ? $terms : array();
			$city_ids = array();
			$area_ids = array();
			$parents = array_map( 'intval', wp_list_pluck( $terms, 'parent' ) );
			foreach ( $terms as $term ) {
				$place = KV2PS_Post_Types::term_location( $term );
				if ( $location['city'] && sanitize_title( $place['city'] ) === sanitize_title( $location['city'] ) ) {
					$city_ids[] = $term->term_id;
				} elseif ( KV2PS_Post_Types::is_area_term( $term ) || in_array( (int) $term->term_id, $parents, true ) ) {
					$area_ids[] = $term->term_id;
				} elseif ( ! $location['city'] ) {
					$city_ids[] = $term->term_id;
				}
			}
			if ( $location['city'] ) {
				$city = $geo;
				$city['meta_query'][] = array( 'key' => '_kv2ps_city', 'value' => $location['city'] );
				if ( $location['department'] ) {
					$city['meta_query'][] = array( 'relation' => 'OR', array( 'key' => '_kv2ps_department', 'compare' => 'NOT EXISTS' ), array( 'key' => '_kv2ps_department', 'value' => $location['department'] ) );
				}
				$tiers[] = $city;
			}
			if ( $city_ids ) {
				$tiers[] = self::term_query( $geo, 'kv2_ville', $city_ids );
			}
			if ( $location['department'] ) {
				$department = $geo;
				$department['meta_query'][] = array( 'key' => '_kv2ps_department', 'value' => $location['department'] );
				$tiers[] = $department;
				// Historic city terms such as « Levallois-Perret (92) » can predate structured addresses.
				$legacy = get_terms( array( 'taxonomy' => 'kv2_ville', 'name__like' => '(' . $location['department'] . ')', 'fields' => 'ids', 'hide_empty' => true ) );
				if ( is_array( $legacy ) ) {
					$area_ids = array_unique( array_merge( $area_ids, $legacy ) );
				}
			}
			if ( $area_ids ) {
				$tiers[] = self::term_query( $geo, 'kv2_ville', $area_ids );
			}
		}
		$services = wp_get_post_terms( $post_id, 'kv2_service', array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $services ) && $services ) {
			$tiers[] = self::term_query( $base, 'kv2_service', $services );
		}
		$tiers[] = $base;
		$ids = array();
		foreach ( $tiers as $args ) {
			$args['post__not_in'] = array_merge( array( $post_id ), $ids );
			$args['posts_per_page'] = self::LIMIT - count( $ids );
			$ids = array_merge( $ids, get_posts( $args ) );
			if ( count( $ids ) >= self::LIMIT ) {
				break;
			}
		}
		return $ids;
	}

	private static function term_query( $args, $taxonomy, $ids ) {
		$args['tax_query'] = array( array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $ids ) );
		return $args;
	}
}
