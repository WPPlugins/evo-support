<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Department_Rules {

	const OPTION = 'evo_support_department_rules';

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
	}

	public static function all(): array {
		$option = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();

		return array(
			'on'   => ! array_key_exists( 'on', $option ) || ! empty( $option['on'] ),
			'list' => array_values( array_filter( (array) ( $option['list'] ?? array() ), 'is_array' ) ),
		);
	}

	public static function save( array $fields ): array {
		$kept = self::all();

		if ( array_key_exists( 'on', $fields ) ) {
			$kept['on'] = (bool) $fields['on'];
		}
		if ( isset( $fields['list'] ) && is_array( $fields['list'] ) ) {
			$kept['list'] = self::check( $fields['list'] );
		}

		update_option( self::OPTION, $kept, false );

		return self::all();
	}

	public static function check( array $rules ): array {
		$out  = array();
		$seen = array();

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) || null === Evo_Support_Departments::get( absint( $rule['department'] ?? 0 ) ) ) {
				continue;
			}

			$conditions = array();
			foreach ( (array) ( $rule['conditions'] ?? array() ) as $condition ) {
				$checked = is_array( $condition ) ? self::condition( $condition ) : null;
				if ( null !== $checked ) {
					$conditions[] = $checked;
				}
			}
			if ( empty( $conditions ) ) {
				continue;
			}

			$id = sanitize_key( (string) ( $rule['id'] ?? '' ) );
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = 'p' . strtolower( wp_generate_password( 8, false ) );
			}
			$seen[ $id ] = true;

			$out[] = array(
				'id'         => $id,
				'department' => absint( $rule['department'] ),
				'conditions' => $conditions,
			);
		}

		return $out;
	}

	private static function condition( array $condition ): ?array {
		$type  = (string) ( $condition['type'] ?? '' );
		$value = $condition['value'] ?? '';

		switch ( $type ) {
			case 'page':
				$kinds = (array) Evo_Support_Invitations::conditions()['page'];
				$value = in_array( (string) $value, $kinds, true ) ? (string) $value : null;
				break;
			case 'url':
				$value = trim( sanitize_text_field( (string) $value ) );
				$value = '' === $value ? null : mb_substr( (string) preg_replace( '#^https?://#i', '', $value ), 0, 190 );
				break;
			case 'base':
				$value = in_array( absint( $value ), Evo_Support_Knowledge_Bases::ids(), true ) ? absint( $value ) : null;
				break;
			case 'category':
				$value = sanitize_title( (string) $value );
				$value = '' === $value ? null : $value;
				break;
			default:
				$value = null;
		}

		return null === $value ? null : array(
			'type'  => $type,
			'value' => $value,
		);
	}

	public static function active( string $website = '' ): array {
		$kept    = self::all();
		$offered = Evo_Support_Offers::get( $website )['departments'];

		if ( ! $kept['on'] || count( $offered ) < 2 ) {
			return array();
		}

		return array_values(
			array_filter(
				$kept['list'],
				static function ( $rule ) use ( $offered ) {
					return in_array( (int) $rule['department'], $offered, true );
				}
			)
		);
	}

	public static function department( string $id ): int {
		$kept = self::all();
		$id   = sanitize_key( $id );

		if ( preg_match( '/^code-([0-9]{1,10})$/D', $id, $named ) && Evo_Support_Websites::THIS_SITE !== Evo_Support_Websites::here() ) {
			return null !== Evo_Support_Departments::get( (int) $named[1] ) ? (int) $named[1] : 0;
		}

		if ( ! $kept['on'] || '' === $id ) {
			return 0;
		}

		foreach ( $kept['list'] as $rule ) {
			if ( $id === (string) $rule['id'] ) {
				return (int) $rule['department'];
			}
		}

		return 0;
	}

	public static function department_removed( int $id ): void {
		$kept         = self::all();
		$kept['list'] = array_values(
			array_filter(
				$kept['list'],
				static function ( $rule ) use ( $id ) {
					return (int) $rule['department'] !== $id;
				}
			)
		);

		update_option( self::OPTION, $kept, false );
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Department_Rules', 'init' ) );
