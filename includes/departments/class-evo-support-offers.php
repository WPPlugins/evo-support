<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Offers {

	const OPTION = 'evo_support_offers';

	const THIS_SITE = 'site';

	const MAX_QUESTION = 120;

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	private static function website( string $website ): string {
		if ( '' !== $website ) {
			return $website;
		}

		return class_exists( 'Evo_Support_Websites' ) ? Evo_Support_Websites::here() : self::THIS_SITE;
	}

	public static function get( string $website = '' ): array {
		$website = self::website( $website );
		$saved   = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? (array) ( $saved[ $website ] ?? array() ) : array();
		$known = array_map( 'intval', array_column( Evo_Support_Departments::all(), 'id' ) );

		$offered = array_values( array_intersect( array_map( 'intval', (array) ( $saved['departments'] ?? array() ) ), $known ) );
		if ( empty( $offered ) ) {
			$offered = array( (int) Evo_Support_Departments::first()['id'] );
		}

		$start = (int) ( $saved['start'] ?? 0 );

		$offer = array(
			'departments' => $offered,
			'choose'      => ! array_key_exists( 'choose', $saved ) || ! empty( $saved['choose'] ),
			'question'    => (string) ( $saved['question'] ?? '' ),
			'other'       => ! array_key_exists( 'other', $saved ) || ! empty( $saved['other'] ),
			'start'       => in_array( $start, $offered, true ) ? $start : $offered[0],
		);

		return (array) apply_filters( 'evo_support_offer', $offer, $website );
	}

	public static function save( array $fields, string $website = '' ): array {
		$website = self::website( $website );
		$option  = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();
		$offer  = self::get( $website );

		if ( isset( $fields['departments'] ) && is_array( $fields['departments'] ) ) {
			$known                = array_map( 'intval', array_column( Evo_Support_Departments::all(), 'id' ) );
			$given                = array_map( 'absint', array_filter( $fields['departments'], 'is_numeric' ) );
			$kept                 = array_values( array_intersect( array_values( array_unique( $given ) ), $known ) );
			$offer['departments'] = empty( $kept ) ? $offer['departments'] : $kept;
		}
		foreach ( array( 'choose', 'other' ) as $flag ) {
			if ( array_key_exists( $flag, $fields ) ) {
				$offer[ $flag ] = (bool) $fields[ $flag ];
			}
		}
		if ( array_key_exists( 'question', $fields ) ) {
			$offer['question'] = mb_substr( trim( sanitize_text_field( (string) $fields['question'] ) ), 0, self::MAX_QUESTION );
		}
		if ( array_key_exists( 'start', $fields ) ) {
			$offer['start'] = absint( $fields['start'] );
		}

		$option[ $website ] = array(
			'departments' => $offer['departments'],
			'choose'      => $offer['choose'],
			'question'    => $offer['question'],
			'other'       => $offer['other'],
			'start'       => in_array( (int) $offer['start'], $offer['departments'], true ) ? (int) $offer['start'] : (int) $offer['departments'][0],
		);
		update_option( self::OPTION, $option, false );

		return self::get( $website );
	}

	public static function department_removed( int $id, int $move_to ): void {
		$option = get_option( self::OPTION, array() );
		if ( ! is_array( $option ) ) {
			return;
		}

		foreach ( $option as $website => $offer ) {
			if ( ! is_array( $offer ) || ! in_array( $id, array_map( 'intval', (array) ( $offer['departments'] ?? array() ) ), true ) ) {
				continue;
			}

			$left = array_values( array_diff( array_map( 'intval', (array) $offer['departments'] ), array( $id ) ) );

			$option[ $website ]['departments'] = empty( $left ) ? array( $move_to ) : $left;
			if ( (int) ( $offer['start'] ?? 0 ) === $id ) {
				$option[ $website ]['start'] = in_array( $move_to, $option[ $website ]['departments'], true ) ? $move_to : (int) $option[ $website ]['departments'][0];
			}
		}

		update_option( self::OPTION, $option, false );
	}

	public static function start( string $website = '' ): int {
		return (int) self::get( $website )['start'];
	}

	public static function asks( string $website = '' ): bool {
		$offer = self::get( $website );

		return ! empty( $offer['choose'] ) && count( $offer['departments'] ) > 1;
	}

	public static function question( string $website = '' ): string {
		$words = (string) self::get( $website )['question'];

		return '' !== $words ? $words : __( 'What is it about?', 'evo-support' );
	}

	public static function websites_of( int $department ): array {
		$found = array();
		$keys = array_merge( array( self::THIS_SITE ), class_exists( 'Evo_Support_Websites' ) && Evo_Support_Websites::allowed() ? array_column( Evo_Support_Websites::all(), 'id' ) : array() );

		foreach ( $keys as $website ) {
			if ( in_array( $department, self::get( (string) $website )['departments'], true ) ) {
				$found[] = (string) $website;
			}
		}

		return $found;
	}

	public static function members( string $website = '' ): array {
		$ids = array();

		foreach ( self::get( $website )['departments'] as $department ) {
			$ids = array_merge( $ids, Evo_Support_Departments::members( (int) $department ) );
		}

		return array_values( array_intersect( Evo_Support_Team::members(), $ids ) );
	}

	public static function for_panel( string $website = '' ): ?array {
		$offer = self::get( $website );
		if ( count( $offer['departments'] ) < 2 ) {
			return null;
		}

		return array(
			'choose'   => self::asks( $website ),
			'question' => self::question( $website ),
			'other'    => (bool) $offer['other'],
			'start'    => (int) $offer['start'],
			'list'     => array_map(
				static function ( $id ) {
					return self::for_visitor( (int) $id );
				},
				$offer['departments']
			),
		);
	}

	public static function for_visitor( int $department ): array {
		$found = Evo_Support_Departments::get( $department );
		$card  = Evo_Support_Assistants::of_department( $department );

		return array(
			'id'      => $department,
			'name'    => Evo_Support_Departments::label( $department )['name'],
			'welcome' => $found ? (string) $found['welcome'] : '',
			'team'    => Evo_Support_Rest::team_for_visitors( $department ),
			'online'  => Evo_Support_Hours::team_answers( $department ),
			'bot'     => $card ? array(
				'id'       => (int) $card['id'],
				'name'     => (string) $card['name'],
				'photo'    => (string) $card['photo'],
				'greeting' => (string) ( $card['greeting'] ?? '' ),
				'late'     => 'late' === ( $card['when'] ?? 'first' ),
				'on'       => Evo_Support_Assistant::ready_for( array( 'department' => $department ) ),
			) : null,
			'hours'   => Evo_Support_Hours::config( null, $department ),
			'away'    => (string) Evo_Support_Scope::get( 'away', $department ),
			'logo'    => Evo_Support_Identities::logo_of( $department ),
		);
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Offers', 'init' ) );
