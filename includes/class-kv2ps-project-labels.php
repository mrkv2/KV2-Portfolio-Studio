<?php
/** Visitor-facing labels based on the saved taxonomy and the type of destination. */
defined( 'ABSPATH' ) || exit;

final class KV2PS_Project_Labels {
	// Singular and plural labels also used for the contextual enquiry button.
	private const FURNITURE = array(
		'fauteuil' => array( 'un fauteuil similaire', 'fauteuils' ),
		'chaise'   => array( 'une chaise similaire', 'chaises' ),
		'canape'   => array( 'un canapé similaire', 'canapés' ),
		'bergere'  => array( 'une bergère similaire', 'bergères' ),
		'banquette' => array( 'une banquette similaire', 'banquettes' ),
		'coussin'  => array( 'un coussin similaire', 'coussins' ),
		'tapis'    => array( 'un tapis similaire', 'tapis' ),
	);

	private static function furniture( $name ) {
		$key = sanitize_title( $name );
		foreach ( self::FURNITURE as $singular => $labels ) {
			if ( $singular === $key || sanitize_title( $labels[1] ) === $key ) {
				return $labels;
			}
		}
		return array();
	}

	public static function city_phrase( $name ) {
		if ( 0 === stripos( $name, 'Le ' ) ) {
			return 'au ' . substr( $name, 3 );
		}
		if ( 0 === stripos( $name, 'Les ' ) ) {
			return 'aux ' . substr( $name, 4 );
		}
		return 'à ' . $name;
	}

	public static function explore( $tax, $term, $landing ) {
		$name = $term->name;
		if ( 'kv2_meuble' === $tax || 'kv2_service' === $tax ) {
			$furniture = self::furniture( $name );
			if ( $furniture ) {
				if ( $landing && 'kv2_service' === $tax && in_array( $furniture[1], array( 'fauteuils', 'canapés' ), true ) ) {
					return 'Découvrir la réfection de ' . $furniture[1];
				}
				return $landing ? 'Découvrir les prestations pour ' . $furniture[1] : 'Voir d’autres ' . $furniture[1];
			}
		}
		if ( 'kv2_meuble' === $tax && in_array( sanitize_title( $name ), array( 'fauteuil-tonneau', 'fauteuils-tonneau' ), true ) ) {
			return $landing ? 'Découvrir les prestations pour fauteuils tonneau' : 'Voir d’autres fauteuils tonneau';
		}
		if ( 'kv2_ville' === $tax ) {
			$place = KV2PS_Post_Types::term_location( $term );
			$phrase = self::city_phrase( $place['city'] );
			if ( 'hauts-de-seine' === sanitize_title( $place['city'] ) ) {
				$phrase = 'dans les Hauts-de-Seine';
			} elseif ( KV2PS_Post_Types::is_area_term( $term ) ) {
				return ( $landing ? 'Découvrir le secteur' : 'Explorer le secteur' ) . ' « ' . $name . ' »';
			}
			return ( $landing ? 'Découvrir nos prestations ' : 'Voir les réalisations ' ) . $phrase;
		}
		if ( 'kv2_style' === $tax && ! preg_match( '/\b(?:style|restauration|réfection)\b/iu', $name ) ) {
			return ( $landing ? 'Découvrir le style ' : 'Voir les réalisations de style ' ) . $name;
		}
		return ( $landing ? 'Découvrir' : 'Voir les réalisations associées à' ) . ' « ' . $name . ' »';
	}

	public static function quote_button( $id ) {
		$terms = get_the_terms( $id, 'kv2_meuble' );
		$furniture = array();
		if ( is_array( $terms ) && 1 === count( $terms ) ) {
			// A subtype such as « Fauteuil tonneau » shares the seat's enquiry wording.
			$name = explode( '-', sanitize_title( reset( $terms )->name ) );
			$furniture = self::furniture( $name[0] );
		}
		return 'Demander un devis pour ' . ( $furniture ? $furniture[0] : 'un projet similaire' );
	}

	public static function card_title( $title, $city ) {
		$text = preg_replace( '~^avant\s*[/–-]\s*après\s*[–:—-]?\s*~iu', '', wp_strip_all_tags( $title ) );
		if ( $city ) {
			$text = preg_replace( '~\s+(?:à|au|aux)\s+' . preg_quote( preg_replace( '/^(?:le|les)\s+/iu', '', $city ), '~' ) . '\s*(?:\([^)]*\))?\s*$~iu', '', $text );
		}
		return wp_trim_words( trim( $text ) ?: $title, 13, '…' );
	}

	public static function related_heading( $id, $ids ) {
		$generic = 'D’autres réalisations';
		if ( get_post_meta( $id, '_kv2ps_confidential', true ) ) {
			return $generic;
		}
		$here = KV2PS_Post_Types::get_location( $id );
		if ( ! $here['city'] ) {
			return $generic;
		}
		$city_count = 0;
		$dept_count = 0;
		foreach ( $ids as $other_id ) {
			if ( get_post_meta( $other_id, '_kv2ps_confidential', true ) ) {
				continue;
			}
			$place = KV2PS_Post_Types::get_location( $other_id );
			$same_department = $here['department'] && $here['department'] === $place['department'];
			if ( $same_department ) {
				++$dept_count;
			}
			if ( sanitize_title( $place['city'] ) === sanitize_title( $here['city'] ) && ( $same_department || ! $here['department'] || ! $place['department'] ) ) {
				++$city_count;
			}
		}
		if ( $city_count < 2 ) {
			return $generic;
		}
		$title = $generic . ' ' . self::city_phrase( $here['city'] );
		if ( $city_count === count( $ids ) ) {
			return $title;
		}
		return $title . ( '92' === $here['department'] && $dept_count === count( $ids ) ? ' et dans les Hauts-de-Seine' : ' et ailleurs' );
	}
}
