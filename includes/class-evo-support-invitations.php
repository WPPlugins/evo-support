<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Invitations {

	const STATS = 'evo_support_rule_stats';

	const MONTHS = 12;

	const FROM = array( 'team', 'assistant', 'either' );

	const CONDITIONS = array(
		'page'       => array( 'article', 'home' ),
		'url'        => 'text',
		'timeOnPage' => 'number',
		'pages'      => 'number',
		'timeOnSite' => 'number',
		'source'     => array( 'search', 'social', 'email', 'campaign', 'direct' ),
		'visit'      => array( 'first', 'return' ),
		'country'    => 'text',
		'device'     => array( 'phone', 'computer' ),
		'scroll'     => 'number',
		'leaving'    => 'none',
		'event'      => 'text',
	);

	public static function conditions(): array {
		$conditions = self::CONDITIONS;

		if ( class_exists( 'Evo_Support_Integrations' ) ) {
			$conditions['page'] = array_values( array_unique( array_merge( array_column( Evo_Support_Integrations::pages(), 'value' ), $conditions['page'] ) ) );

			foreach ( Evo_Support_Integrations::conditions() as $condition ) {
				$control = (array) ( $condition['control'] ?? array() );
				$type    = (string) ( $control['type'] ?? 'text' );

				$conditions[ (string) $condition['key'] ] = 'select' === $type
					? array_values( array_map( 'strval', array_column( (array) ( $control['options'] ?? array() ), 'value' ) ) )
					: ( 'number' === $type ? 'number' : 'text' );
			}
		}

		return $conditions;
	}

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function check_rules( array $rules ): array {
		$out  = array();
		$seen = array();

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}

			$id = sanitize_key( (string) ( $rule['id'] ?? '' ) );
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = 'i' . strtolower( wp_generate_password( 8, false ) );
			}
			$seen[ $id ] = true;

			$conditions = array();
			foreach ( (array) ( $rule['conditions'] ?? array() ) as $condition ) {
				$checked = is_array( $condition ) ? self::condition( $condition ) : null;
				if ( null !== $checked ) {
					$conditions[] = $checked;
				}
			}

			$from  = (string) ( $rule['from'] ?? 'team' );
			$out[] = array(
				'id'         => $id,
				'name'       => sanitize_text_field( (string) ( $rule['name'] ?? '' ) ),
				'on'         => ! array_key_exists( 'on', $rule ) || (bool) $rule['on'],
				'conditions' => $conditions,
				'text'       => sanitize_textarea_field( (string) ( $rule['text'] ?? '' ) ),
				'from'       => in_array( $from, self::FROM, true ) ? $from : 'team',
				'department' => null !== Evo_Support_Departments::get( absint( $rule['department'] ?? 0 ) ) ? absint( $rule['department'] ) : 0,
			);
		}

		return $out;
	}

	private static function condition( array $condition ): ?array {
		$type       = (string) ( $condition['type'] ?? '' );
		$conditions = self::conditions();
		if ( ! isset( $conditions[ $type ] ) || array() === $conditions[ $type ] ) {
			return null;
		}

		$takes = $conditions[ $type ];
		$value = $condition['value'] ?? '';

		if ( is_array( $takes ) ) {
			$value = in_array( (string) $value, $takes, true ) ? (string) $value : $takes[0];
		} elseif ( 'number' === $takes ) {
			$value = is_numeric( $value ) ? max( 0, 0 + $value ) : 0;
			$value = 'scroll' === $type ? min( 100, $value ) : $value;
		} elseif ( 'text' === $takes ) {
			$value = sanitize_text_field( (string) $value );
		} else {
			$value = '';
		}

		return array(
			'type'  => $type,
			'value' => $value,
		);
	}

	public static function active(): array {
		if ( ! Evo_Support_Settings::get( 'autoInvite' ) ) {
			return array();
		}

		$rules = array();
		foreach ( (array) Evo_Support_Settings::get( 'rules' ) as $rule ) {
			if ( is_array( $rule ) && ! empty( $rule['on'] ) && ! empty( $rule['conditions'] ) ) {
				$rules[] = array(
					'id'         => (string) $rule['id'],
					'conditions' => $rule['conditions'],
					'text'       => (string) $rule['text'],
					'from'       => (string) $rule['from'],
					'department' => (int) ( $rule['department'] ?? 0 ),
				);
			}
		}

		return $rules;
	}

	public static function count( string $id, string $what, ?int $now = null ): void {
		$id = sanitize_key( $id );
		if ( '' === $id || ! in_array( $what, array( 'shown', 'answered' ), true ) ) {
			return;
		}

		$month = gmdate( 'Y-m', $now ?? time() );
		$stats = get_option( self::STATS, array() );
		$stats = is_array( $stats ) ? $stats : array();

		$stats[ $month ][ $id ][ $what ] = (int) ( $stats[ $month ][ $id ][ $what ] ?? 0 ) + 1;

		krsort( $stats );
		update_option( self::STATS, array_slice( $stats, 0, self::MONTHS, true ), false );
	}

	public static function stats( ?int $now = null ): array {
		$stats = get_option( self::STATS, array() );
		$stats = is_array( $stats ) ? $stats : array();
		$month = gmdate( 'Y-m', $now ?? time() );
		$out   = array();

		foreach ( $stats as $key => $rules ) {
			foreach ( (array) $rules as $id => $counts ) {
				$out[ $id ] = $out[ $id ] ?? array(
					'shown'    => 0,
					'answered' => 0,
					'ever'     => 0,
				);

				$out[ $id ]['ever'] += (int) ( $counts['shown'] ?? 0 );
				if ( $key === $month ) {
					$out[ $id ]['shown']    = (int) ( $counts['shown'] ?? 0 );
					$out[ $id ]['answered'] = (int) ( $counts['answered'] ?? 0 );
				}
			}
		}

		return $out;
	}

	public static function uninstall(): void {
		delete_option( self::STATS );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Invitations', 'init' ) );
